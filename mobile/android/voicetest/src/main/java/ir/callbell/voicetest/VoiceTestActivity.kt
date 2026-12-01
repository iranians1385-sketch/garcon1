package ir.callbell.voicetest

import android.Manifest
import android.app.Dialog
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.content.ServiceConnection
import android.content.pm.ApplicationInfo
import android.content.pm.PackageManager
import android.media.MediaPlayer
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.os.Build
import android.os.Bundle
import android.os.Environment
import android.os.IBinder
import android.util.Log
import android.view.View
import android.view.WindowManager
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.ProgressBar
import android.widget.Spinner
import android.widget.TextView
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import org.vosk.LibVosk
import org.vosk.LogLevel
import java.io.File
import java.io.FileOutputStream
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.concurrent.ExecutorService
import java.util.concurrent.Executors

class VoiceTestActivity : AppCompatActivity() {

    companion object {
        const val ACTION_DEBUG_INSTALL_VOSK_MODEL =
            "ir.callbell.voicetest.DEBUG_INSTALL_VOSK_MODEL"
        const val ACTION_DEBUG_RUN_OFFLINE_SMOKE_TEST =
            "ir.callbell.voicetest.DEBUG_RUN_OFFLINE_SMOKE_TEST"
        private const val DEVICE_BENCHMARK_TAG = "VoskDeviceBenchmark"
        private const val MAX_CONVERSATION_ENTRIES = 24
        private const val ENGINE_WHISPER_POSITION = 1
    }

    private val worker: ExecutorService = Executors.newSingleThreadExecutor()
    private lateinit var modelInstaller: VoskModelInstaller
    private lateinit var engine: SpeechRecognizerEngine
    private val werCalculator = WerCalculator()
    private lateinit var asrServerConfig: AsrServerConfig
    private lateinit var whisperEngine: WhisperServerSpeechRecognizerEngine
    private val voskEngine by lazy { VoskSpeechRecognizerEngine(modelInstaller) }
    private val initializedEngines = mutableSetOf<String>()
    private lateinit var memorySampler: MemoryPeakSampler
    private lateinit var conversationalAssistant: ConversationalAssistant
    private lateinit var assistantDialog: Dialog
    private lateinit var assistantDialogContent: View
    private val voiceInputLifecycle = VoiceInputLifecycle()
    private var service: VoiceTestService? = null
    private var isBound = false
    private var isBusy = false
    private var isRecording = false
    private var activeRecordingSessionId: String? = null
    private var activeRecordingId: String? = null
    private var activeRecognitionRequestId: String? = null
    private var permissionRequestSessionId: String? = null
    private var isEngineInitialized = false
    private var modelInitializationMs = 0L
    private var installedModel: InstalledVoskModel? = null
    private var currentRecordingFile: File? = null
    private var currentRecognition: SpeechRecognitionResult? = null
    private var currentPeakPssKb = 0
    private var currentPlayer: MediaPlayer? = null
    private var currentTestCaseLabel = "test-1"
    private val conversationHistory = mutableListOf<String>()

    private val testSentences = listOf(
        "برای میز پنج دو تا پیتزا مخصوص ثبت کن.",
        "یه نوشابه هم به سفارش میز سه اضافه کن.",
        "سفارش میز هفت رو بفرست آشپزخونه.",
        "تعداد برگرهای میز چهار رو از دو به سه تغییر بده.",
        "برای میز دو یک چلوکباب و دو تا دوغ ثبت کن."
    )

    private val requestPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { granted ->
        val expectedSessionId = permissionRequestSessionId
        permissionRequestSessionId = null
        if (expectedSessionId != activeConversationSessionId()) {
            setStatus("وضعیت مکالمه هنگام درخواست مجوز تغییر کرد؛ درخواست قدیمی نادیده گرفته شد.")
            return@registerForActivityResult
        }
        if (granted) {
            startRecording(expectedSessionId)
        } else {
            expectedSessionId?.let(voiceInputLifecycle::permissionDenied)
            setStatus("مجوز میکروفون داده نشد؛ برای ورودی صوتی مجوز را فعال کن.")
            renderConversationState()
        }
    }

    private val serviceConnection = object : ServiceConnection {
        override fun onServiceConnected(name: ComponentName?, binder: IBinder?) {
            val localBinder = binder as? VoiceTestService.LocalBinder
            service = localBinder?.getService()
            isBound = service != null
            service?.setRecordingListener(recordingListener)
            if (isCurrentEngineCallback(null)) {
                service?.getLastRecordingFile()?.let { setCurrentRecording(it) }
                updateButtons()
            }
        }

        override fun onServiceDisconnected(name: ComponentName?) {
            service?.setRecordingListener(null)
            service = null
            isBound = false
            if (isCurrentEngineCallback(null)) {
                updateButtons()
                setStatus("ارتباط با سرویس ضبط قطع شد.")
            }
        }
    }

    private val recordingListener = object : VoiceTestService.RecordingListener {
        override fun onStatus(sessionId: String?, recordingId: String, message: String) {
            if (!isCurrentRecordingCallback(sessionId, recordingId)) return
            if (sessionId != null &&
                voiceInputLifecycle.state !in setOf(VoiceInputState.STARTING, VoiceInputState.RECORDING)
            ) return
            setStatus(message)
        }

        override fun onRecordingStarted(
            sessionId: String?,
            recordingId: String,
            sampleRate: Int,
            channelCount: Int,
            bitsPerSample: Int,
            recordingState: Int
        ) {
            if (!isCurrentRecordingCallback(sessionId, recordingId)) return
            if (sessionId != null) {
                if (!voiceInputLifecycle.recordingStarted(sessionId, recordingId)) return
                conversationalAssistant.setListening(true, sessionId)
                renderConversationState()
            }
            Log.i(
                "VoiceTestPipeline",
                "Recording started: sampleRate=$sampleRate, channels=$channelCount, " +
                    "bitsPerSample=$bitsPerSample, recordingState=$recordingState"
            )
            setStatus(
                "میکروفون فعال است؛ ${sampleRate}Hz، ${channelCount} کاناله، PCM$bitsPerSample. " +
                    "پس از گفتن فرمان «توقف ضبط» را بزن."
            )
        }

        override fun onRecordingFinished(
            sessionId: String?,
            recordingId: String,
            file: File,
            audioDurationMs: Long,
            metrics: AudioCaptureMetrics
        ) {
            if (!isCurrentRecordingCallback(sessionId, recordingId)) return
            val completion = if (sessionId != null) {
                voiceInputLifecycle.recordingFinished(sessionId, recordingId, metrics)
            } else if (metrics.sampleCount <= 0 || metrics.rmsAmplitude < 80.0) {
                RecordingCompletion.SILENT
            } else {
                RecordingCompletion.TRANSCRIBE
            }
            if (completion == RecordingCompletion.STALE) return
            isRecording = false
            sessionId?.let { conversationalAssistant.setListening(false, it) }
            setCurrentRecording(file)
            findViewById<TextView>(R.id.tv_recording).text =
                "مدت: ${formatSeconds(audioDurationMs)} ثانیه\nفایل: ${file.name}"
            renderConversationState()
            updateButtons()
            Log.i(
                "VoiceTestPipeline",
                "Recording delivered: samples=${metrics.sampleCount}, peak=${metrics.peakAmplitude}, " +
                    "rms=${metrics.rmsAmplitude}, durationMs=$audioDurationMs"
            )
            if (completion == RecordingCompletion.SILENT) {
                setStatus("صدای قابل‌استفاده‌ای دریافت نشد؛ نزدیک‌تر صحبت کن و دوباره ضبط کن.")
            } else if (sessionId != null) {
                if (!selectedEngineReady() || isBusy) {
                    voiceInputLifecycle.recognitionFailed(sessionId, recordingId)
                    setStatus(
                        if (!selectedEngineReady()) {
                            "ضبط انجام شد، اما موتور انتخابی آماده نیست: ${selectedEngineReadinessMessage()}"
                        } else {
                            "ضبط انجام شد، اما موتور مشغول است؛ این فایل را پس از پایان کار دوباره تشخیص بده."
                        }
                    )
                    renderConversationState()
                } else {
                    setStatus("ضبط کامل شد؛ تشخیص گفتار روی دستگاه شروع می‌شود.")
                    recognizeCurrentRecording(sessionId, recordingId)
                }
            } else {
                setStatus("فایل WAV ذخیره شد؛ برای این آزمون، «تبدیل ضبط به متن» را بزن.")
            }
        }

        override fun onRecordingError(sessionId: String?, recordingId: String, message: String) {
            if (!isCurrentRecordingCallback(sessionId, recordingId)) return
            isRecording = false
            sessionId?.let {
                voiceInputLifecycle.recordingFailed(it, recordingId)
                conversationalAssistant.setListening(false, it)
            }
            Log.e("VoiceTestPipeline", "Recording failed: $message")
            setStatus("خطای ضبط: $message")
            renderConversationState()
            updateButtons()
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_voice_test)

        LibVosk.setLogLevel(LogLevel.WARNINGS)
        modelInstaller = VoskModelInstaller(this)
        asrServerConfig = AsrServerConfig(this)
        whisperEngine = WhisperServerSpeechRecognizerEngine {
            WhisperServerAsrClient(asrServerConfig.load())
        }
        engine = voskEngine
        memorySampler = MemoryPeakSampler(this)
        conversationalAssistant = ConversationalAssistant()

        setupTestSentences()
        setupAssistantDialog()
        setupConversationUi()
        setupEngineSpinner()
        setupAsrServerUi()
        findViewById<Button>(R.id.btn_install_model).setOnClickListener { installModel() }
        findViewById<Button>(R.id.btn_start).setOnClickListener { requestRecordingPermission() }
        findViewById<Button>(R.id.btn_stop).setOnClickListener { stopRecording() }
        findViewById<Button>(R.id.btn_play).setOnClickListener { playRecording() }
        findViewById<Button>(R.id.btn_delete_recording).setOnClickListener { confirmDeleteRecording() }
        findViewById<Button>(R.id.btn_use_sample).setOnClickListener { loadOfficialSample() }
        findViewById<Button>(R.id.btn_recognize).setOnClickListener { recognizeCurrentRecording() }
        findViewById<Button>(R.id.btn_save_result).setOnClickListener { saveBenchmarkResult() }
        findViewById<Button>(R.id.btn_compare_engines).setOnClickListener { runEngineComparison() }

        bindService(
            Intent(this, VoiceTestService::class.java),
            serviceConnection,
            Context.BIND_AUTO_CREATE
        )
        runDebugActionOrRefresh(intent?.action)
    }

    private fun setupAssistantDialog() {
        assistantDialog = Dialog(this)
        assistantDialogContent = layoutInflater.inflate(R.layout.dialog_voice_assistant, null, false)
        assistantDialog.setContentView(assistantDialogContent)
        assistantDialog.setCancelable(false)
        assistantDialog.setCanceledOnTouchOutside(false)
        assistantDialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
        assistantDialog.setOnShowListener {
            assistantDialog.window?.apply {
                setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))
                setDimAmount(0.62f)
                setLayout(
                    (resources.displayMetrics.widthPixels * 0.92f).toInt(),
                    (resources.displayMetrics.heightPixels * 0.78f).toInt()
                )
                setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_ADJUST_RESIZE)
            }
        }
    }

    private fun <T : View> conversationView(id: Int): T =
        assistantDialogContent.findViewById<T>(id)
            ?: error("Conversation view $id is missing from dialog_voice_assistant.")

    private fun setupConversationUi() {
        findViewById<Button>(R.id.btn_open_assistant).setOnClickListener {
            if (!assistantDialog.isShowing) assistantDialog.show()
        }
        conversationView<Button>(R.id.btn_close_assistant).setOnClickListener {
            if (isRecording && activeRecordingSessionId != null) {
                setStatus("برای بستن دستیار، ابتدا ضبط مکالمه را متوقف کن.")
            } else {
                assistantDialog.dismiss()
            }
        }
        conversationView<Button>(R.id.btn_conversation_start).setOnClickListener {
            if (isBusy || conversationalAssistant.isSessionActive) return@setOnClickListener
            val sessionId = conversationalAssistant.startSession()
            voiceInputLifecycle.startSession(sessionId)
            conversationHistory.clear()
            appendConversationEntry("دستیار", "من آماده‌ام؛ بگو چه سفارشی داری.")
            renderConversationState()
            setStatus("مکالمه شروع شد؛ برای گفتار «شروع ضبط گفتار» را بزن یا متن وارد کن.")
        }
        conversationView<Button>(R.id.btn_conversation_end).setOnClickListener {
            stopRecordingForSessionChange()
            voiceInputLifecycle.endSession()
            conversationalAssistant.endSession()
            setBusy(false)
            renderConversationState()
            setStatus("مکالمه پایان یافت؛ سفارش‌های ساختگی باقی ماندند.")
        }
        conversationView<Button>(R.id.btn_submit_transcript).setOnClickListener {
            val transcript = conversationView<EditText>(R.id.et_manual_transcript)
                .text.toString().trim()
            if (transcript.isBlank()) {
                setStatus("برای آزمایش، یک متن وارد کن.")
                return@setOnClickListener
            }
            if (!conversationalAssistant.isSessionActive) {
                setStatus("ابتدا مکالمه را شروع کن.")
                return@setOnClickListener
            }
            submitConversationTranscript(transcript)
        }
        conversationView<Button>(R.id.btn_reset_conversation).setOnClickListener {
            val wasActive = conversationalAssistant.isSessionActive
            stopRecordingForSessionChange()
            voiceInputLifecycle.endSession()
            conversationalAssistant.endSession()
            if (wasActive) {
                voiceInputLifecycle.startSession(conversationalAssistant.startSession())
            }
            setBusy(false)
            conversationHistory.clear()
            conversationView<TextView>(R.id.tv_conversation_transcript).text =
                "متن خام و نرمال‌شدهٔ آخرین نوبت اینجا نمایش داده می‌شود."
            conversationView<TextView>(R.id.tv_conversation_response).text = "پاسخ دستیار"
            renderConversationState()
            setStatus("بافت مکالمه پاک شد؛ سفارش‌های ساختگی تغییر نکردند.")
        }
        conversationView<Button>(R.id.btn_reset_fixture).setOnClickListener {
            stopRecordingForSessionChange()
            voiceInputLifecycle.endSession()
            conversationalAssistant.resetFixture()
            setBusy(false)
            conversationHistory.clear()
            appendConversationEntry("دستیار", "داده‌های سفارش آزمایشی بازنشانی شد.")
            renderConversationState()
            setStatus("مکالمه پایان یافت و سفارش‌های ساختگی بازنشانی شدند.")
        }
        renderConversationState()
    }

    private fun submitConversationTranscript(transcript: String) {
        val sessionId = conversationalAssistant.lastSessionId ?: return
        setBusy(true)
        conversationalAssistant.setTranscribing(true, sessionId)
        renderConversationState()
        worker.execute {
            val result = conversationalAssistant.processTranscript(
                transcript,
                sessionId
            )
            runOnUiThread {
                if (isFinishing || isDestroyed ||
                    !conversationalAssistant.isSessionCurrent(sessionId)
                ) return@runOnUiThread
                setBusy(false)
                conversationView<EditText>(R.id.et_manual_transcript).text.clear()
                renderConversationTurn(result)
                setStatus("متن آزمایشی به موتور مکالمهٔ محلی فرستاده شد.")
            }
        }
    }

    private fun isCurrentRecordingCallback(sessionId: String?, recordingId: String): Boolean {
        val current = !isFinishing &&
            !isDestroyed &&
            recordingId.isNotBlank() &&
            activeRecordingId == recordingId &&
            activeRecordingSessionId == sessionId &&
            conversationalAssistant.isCallbackSessionCurrent(sessionId)
        if (!current) Log.w("VoiceTestPipeline", "Rejected stale recording callback")
        return current
    }

    private fun isCurrentRecognitionCallback(
        sessionId: String?,
        recordingId: String?,
        requestId: String
    ): Boolean {
        val current = activeRecognitionRequestId == requestId &&
            isCurrentEngineCallback(sessionId) &&
            activeRecordingSessionId == sessionId &&
            (recordingId == null || activeRecordingId == recordingId) &&
            (sessionId == null ||
                (recordingId != null &&
                    conversationalAssistant.isSessionCurrent(sessionId) &&
                    voiceInputLifecycle.isCurrentRecording(sessionId, recordingId)))
        if (!current) Log.w("VoiceTestPipeline", "Rejected stale ASR callback")
        return current
    }

    private fun isCurrentEngineCallback(sessionId: String?): Boolean =
        !isFinishing && !isDestroyed &&
            conversationalAssistant.isCallbackSessionCurrent(sessionId)

    private fun renderConversationTurn(turn: ConversationTurn) {
        conversationView<TextView>(R.id.tv_conversation_transcript).text =
            "متن خام: ${turn.rawTranscript}\n" +
                "متن نرمال‌شده: ${turn.normalizedTranscript}\n" +
                "برداشت: ${turn.parserResult.intents.joinToString(" | ") { intent -> intent.type.name }}"
        conversationView<TextView>(R.id.tv_conversation_response).text =
            turn.response.ifBlank { "پاسخی تولید نشد." }
        appendConversationEntry("گارسون", turn.rawTranscript)
        turn.responses.forEach { appendConversationEntry("دستیار", it) }
        renderConversationState(turn)
    }

    private fun appendConversationEntry(speaker: String, text: String) {
        conversationHistory += "$speaker: $text"
        while (conversationHistory.size > MAX_CONVERSATION_ENTRIES) {
            conversationHistory.removeAt(0)
        }
        conversationView<TextView>(R.id.tv_conversation_history).text =
            conversationHistory.joinToString("\n")
    }

    private fun renderConversationState(turn: ConversationTurn? = null) {
        val active = conversationalAssistant.isSessionActive
        val state = turn?.state ?: conversationalAssistant.currentState
        val conversationStateLabel = when (state) {
            ConversationState.IDLE -> if (active) "منتظر ورودی" else "شروع نشده"
            ConversationState.LISTENING -> "در حال ضبط"
            ConversationState.TRANSCRIBING -> "در حال تبدیل صدا به متن"
            ConversationState.UNDERSTANDING -> "در حال فهم درخواست"
            ConversationState.CLARIFYING -> "منتظر پاسخ روشن‌کننده"
            ConversationState.CONFIRMING -> "منتظر تأیید"
            ConversationState.VALIDATING -> "در حال اعتبارسنجی"
            ConversationState.EXECUTING -> "در حال اجرای شبیه‌سازی"
            ConversationState.SPEAKING -> "پاسخ آماده است"
            ConversationState.RECOVERY -> "نیازمند اصلاح یا تلاش دوباره"
        }
        val voiceStateLabel = when (voiceInputLifecycle.state) {
            VoiceInputState.INACTIVE -> "مکالمه شروع نشده"
            VoiceInputState.WAITING -> "جلسه فعال؛ ضبط شروع نشده"
            VoiceInputState.STARTING -> "در حال آماده‌سازی میکروفون"
            VoiceInputState.RECORDING -> "در حال ضبط"
            VoiceInputState.TRANSCRIBING -> "در حال تبدیل گفتار به متن"
            VoiceInputState.TRANSCRIPT_RECEIVED -> "متن دریافت شد"
            VoiceInputState.ERROR -> "خطا؛ ضبط یا تشخیص کامل نشد"
        }
        val stateLabel = if (active && voiceInputLifecycle.state == VoiceInputState.ERROR) {
            "خطای ورودی صوتی"
        } else {
            conversationStateLabel
        }
        val statusText =
            "وضعیت مکالمه: $stateLabel${if (active) " | فعال" else ""}\nورودی صوتی: $voiceStateLabel"
        conversationView<TextView>(R.id.tv_conversation_state).text = statusText
        findViewById<TextView>(R.id.tv_home_assistant_status).text = statusText
        findViewById<Button>(R.id.btn_open_assistant).text =
            if (active) "ادامهٔ مکالمه با دستیار" else "باز کردن دستیار صوتی"
        conversationView<TextView>(R.id.tv_pending_action).text =
            turn?.pendingAction?.let { action ->
                val clarification = turn.pendingClarification
                "در انتظار: ${action.summary(conversationalAssistant.menu)}" +
                    if (clarification == null) " | تأیید لازم است" else " | پاسخ: ${clarificationLabel(clarification)}"
            } ?: conversationalAssistant.pendingActionSummary?.let {
                "در انتظار تأیید: $it"
            } ?: "درخواست در انتظار: ندارد"
        conversationView<TextView>(R.id.tv_fake_orders).text =
            conversationalAssistant.orderSummaries().joinToString("\n")
        conversationView<Button>(R.id.btn_conversation_start).isEnabled = !isBusy && !active
        conversationView<Button>(R.id.btn_conversation_end).isEnabled = !isBusy && active
        conversationView<Button>(R.id.btn_submit_transcript).isEnabled = !isBusy && active
    }

    private fun clarificationLabel(type: ClarificationType): String = when (type) {
        ClarificationType.TABLE -> "شمارهٔ میز"
        ClarificationType.PRODUCT -> "انتخاب محصول"
        ClarificationType.QUANTITY -> "تعداد"
        ClarificationType.ORDER -> "انتخاب سفارش"
        ClarificationType.TARGET_ITEM -> "انتخاب آیتم"
        ClarificationType.MODIFIER -> "نوع تغییر"
    }

    private fun runDebugActionOrRefresh(action: String?) {
        if ((applicationInfo.flags and ApplicationInfo.FLAG_DEBUGGABLE) == 0) {
            refreshModelStatus()
            return
        }
        when (action) {
            ACTION_DEBUG_INSTALL_VOSK_MODEL ->
                refreshModelStatus { installModel() }
            ACTION_DEBUG_RUN_OFFLINE_SMOKE_TEST ->
                refreshModelStatus { runOfflineSmokeTest() }
            else -> refreshModelStatus()
        }
    }

    private fun setupTestSentences() {
        val spinner = findViewById<Spinner>(R.id.spinner_test_sentence)
        spinner.adapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            testSentences
        ).also {
            it.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }
        spinner.onItemSelectedListener = object : android.widget.AdapterView.OnItemSelectedListener {
            override fun onItemSelected(
                parent: android.widget.AdapterView<*>?,
                view: android.view.View?,
                position: Int,
                id: Long
            ) {
                val sentence = testSentences[position]
                findViewById<TextView>(R.id.tv_selected_sentence).text =
                    "جملهٔ آزمون ${position + 1}:\n$sentence"
                findViewById<EditText>(R.id.et_reference_text).setText(sentence)
            }

            override fun onNothingSelected(parent: android.widget.AdapterView<*>?) = Unit
        }
    }

    private fun setupEngineSpinner() {
        val spinner = findViewById<Spinner>(R.id.spinner_engine)
        spinner.adapter = ArrayAdapter(
            this,
            android.R.layout.simple_spinner_item,
            listOf(voskEngine.displayName, whisperEngine.displayName)
        ).also {
            it.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item)
        }
        spinner.onItemSelectedListener = object : android.widget.AdapterView.OnItemSelectedListener {
            override fun onItemSelected(
                parent: android.widget.AdapterView<*>?,
                view: android.view.View?,
                position: Int,
                id: Long
            ) {
                engine = if (position == ENGINE_WHISPER_POSITION) whisperEngine else voskEngine
                findViewById<TextView>(R.id.tv_engine).text =
                    "موتور: ${engine.displayName} | مجوز: ${engine.license}"
                updateButtons()
            }

            override fun onNothingSelected(parent: android.widget.AdapterView<*>?) = Unit
        }
        findViewById<TextView>(R.id.tv_engine).text =
            "موتور: ${engine.displayName} | مجوز: ${engine.license}"
    }

    private fun setupAsrServerUi() {
        val endpoint = asrServerConfig.load()
        findViewById<EditText>(R.id.et_asr_url).setText(endpoint.url)
        findViewById<EditText>(R.id.et_asr_token).setText(endpoint.token)
        findViewById<Button>(R.id.btn_save_asr).setOnClickListener {
            asrServerConfig.save(
                findViewById<EditText>(R.id.et_asr_url).text.toString(),
                findViewById<EditText>(R.id.et_asr_token).text.toString()
            )
            setStatus("تنظیمات سرور ASR ذخیره شد.")
            updateButtons()
        }
        findViewById<Button>(R.id.btn_test_asr).setOnClickListener {
            setBusy(true)
            worker.execute {
                val healthy = try {
                    WhisperServerAsrClient(asrServerConfig.load()).healthCheck()
                } catch (_: Exception) {
                    false
                }
                runOnUiThread {
                    setBusy(false)
                    setStatus(
                        if (healthy) {
                            "سرور ASR در دسترس است."
                        } else {
                            "سرور ASR پاسخ نداد؛ نشانی/توکن یا استقرار سرویس را بررسی کن."
                        }
                    )
                }
            }
        }
    }

    private fun selectedEngineReady(): Boolean = when (engine) {
        voskEngine -> installedModel != null
        whisperEngine -> asrServerConfig.load().isUsable()
        else -> false
    }

    private fun selectedEngineReadinessMessage(): String = when (engine) {
        voskEngine -> "ابتدا مدل Vosk را نصب کنید."
        whisperEngine -> "نشانی و توکن سرور ASR را تنظیم کن (بخش سرور Whisper)."
        else -> "موتور تشخیص انتخاب نشده است."
    }

    private fun refreshModelStatus(afterCheck: (() -> Unit)? = null) {
        setBusy(true)
        worker.execute {
            try {
                val model = modelInstaller.installedModel()
                runOnUiThread {
                    installedModel = model
                    showModelStatus(model)
                    setBusy(false)
                    afterCheck?.invoke()
                }
            } catch (e: Exception) {
                runOnUiThread {
                    setStatus("بررسی مدل ناموفق بود: ${e.message}")
                    setBusy(false)
                }
            }
        }
    }

    private fun installModel() {
        if (isBusy || installedModel != null) return
        val progress = findViewById<ProgressBar>(R.id.progress_model)
        progress.progress = 0
        progress.visibility = ProgressBar.VISIBLE
        setBusy(true)
        findViewById<TextView>(R.id.tv_model_status).text = "مدل در حال نصب است…"

        worker.execute {
            try {
                val model = modelInstaller.install { percent, message ->
                    runOnUiThread {
                        progress.progress = percent
                        findViewById<TextView>(R.id.tv_model_status).text = message
                    }
                }
                runOnUiThread {
                    installedModel = model
                    showModelStatus(model)
                    progress.visibility = ProgressBar.GONE
                    setStatus("مدل نصب شد؛ از این پس تشخیص گفتار بدون اینترنت انجام می‌شود.")
                    setBusy(false)
                }
            } catch (e: Exception) {
                runOnUiThread {
                    progress.visibility = ProgressBar.GONE
                    findViewById<TextView>(R.id.tv_model_status).text =
                        "نصب مدل ناموفق بود: ${e.message ?: "خطای نامشخص"}"
                    setStatus("خطای نصب مدل: ${e.message ?: "خطای نامشخص"}")
                    setBusy(false)
                }
            }
        }
    }

    private fun showModelStatus(model: InstalledVoskModel?) {
        val status = findViewById<TextView>(R.id.tv_model_status)
        val installButton = findViewById<Button>(R.id.btn_install_model)
        if (model == null) {
            status.text = "مدل نصب نشده است؛ نصب اولیه برای دریافت مدل به اینترنت نیاز دارد."
            installButton.isEnabled = !isBusy
        } else {
            status.text = "آمادهٔ آفلاین | فایل فشرده: ${formatMegabytes(model.archiveSizeBytes)} MB" +
                " | نصب‌شده: ${formatMegabytes(model.installedSizeBytes)} MB"
            installButton.text = "مدل Vosk نصب شده است"
            installButton.isEnabled = false
        }
        updateButtons()
    }

    private fun requestRecordingPermission() {
        val expectedSessionId = activeConversationSessionId()
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.RECORD_AUDIO) ==
            PackageManager.PERMISSION_GRANTED
        ) {
            startRecording(expectedSessionId)
        } else {
            permissionRequestSessionId = expectedSessionId
            requestPermissionLauncher.launch(Manifest.permission.RECORD_AUDIO)
        }
    }

    private fun startRecording(expectedSessionId: String?) {
        if (isRecording || isBusy) return
        if (expectedSessionId != activeConversationSessionId()) {
            setStatus("وضعیت مکالمه هنگام درخواست مجوز تغییر کرد؛ دوباره ضبط را شروع کن.")
            return
        }
        val position = findViewById<Spinner>(R.id.spinner_test_sentence).selectedItemPosition
        currentTestCaseLabel = "test-${position + 1}"
        val conversationSessionId = expectedSessionId
        val recordingId = java.util.UUID.randomUUID().toString()
        if (conversationSessionId != null &&
            !voiceInputLifecycle.requestRecording(conversationSessionId, recordingId)
        ) {
            setStatus("شروع ضبط برای این مکالمه ممکن نیست؛ یک‌بار مکالمه را تازه کن.")
            renderConversationState()
            return
        }
        activeRecordingSessionId = conversationSessionId
        activeRecordingId = recordingId
        activeRecognitionRequestId = null
        val intent = Intent(this, VoiceTestService::class.java).apply {
            action = VoiceTestService.ACTION_START
            putExtra(VoiceTestService.EXTRA_SESSION_NAME, "test-${position + 1}")
            putExtra(VoiceTestService.EXTRA_CONVERSATION_SESSION_ID, conversationSessionId)
            putExtra(VoiceTestService.EXTRA_RECORDING_ID, recordingId)
        }
        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                startForegroundService(intent)
            } else {
                startService(intent)
            }
            renderConversationState()
            isRecording = true
            currentRecognition = null
            findViewById<TextView>(R.id.tv_partial_result).text =
                "صدا کامل ضبط می‌شود؛ VAD ورودی تشخیص را فیلتر نمی‌کند."
            setStatus("در حال آماده‌سازی AudioRecord؛ ضبط هنوز تأیید نشده است…")
            updateButtons()
        } catch (e: Exception) {
            isRecording = false
            conversationSessionId?.let {
                voiceInputLifecycle.recordingFailed(it, recordingId)
                conversationalAssistant.setListening(false, it)
            }
            if (activeRecordingId == recordingId) {
                activeRecordingSessionId = null
                activeRecordingId = null
            }
            Log.e("VoiceTestPipeline", "Unable to start recording service", e)
            setStatus("شروع ضبط ناموفق بود: ${e.message}")
            renderConversationState()
        }
    }

    private fun stopRecording() {
        if (!isRecording) return
        val intent = Intent(this, VoiceTestService::class.java).apply {
            action = VoiceTestService.ACTION_STOP
        }
        try {
            startService(intent)
            setStatus("ضبط متوقف شد؛ فایل در حال نهایی‌شدن است…")
        } catch (e: Exception) {
            setStatus("توقف ضبط ناموفق بود: ${e.message}")
        }
    }

    private fun stopRecordingForSessionChange() {
        if (isRecording) stopRecording()
        isRecording = false
        activeRecordingSessionId = null
        activeRecordingId = null
        activeRecognitionRequestId = null
    }

    private fun activeConversationSessionId(): String? =
        conversationalAssistant.lastSessionId
            ?.takeIf(conversationalAssistant::isSessionCurrent)

    private fun loadOfficialSample() {
        if (isBusy || installedModel == null) {
            setStatus("برای بارگذاری نمونه، ابتدا مدل را نصب کنید.")
            return
        }
        setBusy(true)
        worker.execute {
            try {
                val sample = File(installedModel!!.directory, "test/test.wav")
                val reference = File(installedModel!!.directory, "test/test.txt")
                if (!sample.isFile) throw IllegalStateException("نمونهٔ صوتی در فایل مدل وجود ندارد.")
                val directory = recordingDirectory()
                if (!directory.exists() && !directory.mkdirs()) {
                    throw IllegalStateException("ساخت پوشهٔ ضبط ناموفق بود.")
                }
                val destination = File(directory, "vosk_official_fa_test.wav")
                sample.inputStream().use { input ->
                    FileOutputStream(destination).use { output -> input.copyTo(output) }
                }
                val referenceText = if (reference.isFile) {
                    reference.readText(Charsets.UTF_8).trim()
                } else {
                    ""
                }
                runOnUiThread {
                    setCurrentRecording(destination)
                    currentTestCaseLabel = "vosk-official-sample"
                    if (referenceText.isNotBlank()) {
                        findViewById<EditText>(R.id.et_reference_text).setText(referenceText)
                    }
                    findViewById<TextView>(R.id.tv_recording).text =
                        "نمونهٔ گفتار فارسی همراه مدل Vosk\nفایل: ${destination.name}"
                    setStatus("نمونهٔ فارسی بارگذاری شد و برای آزمون تکرارپذیر آماده است.")
                    setBusy(false)
                }
            } catch (e: Exception) {
                runOnUiThread {
                    setStatus("بارگذاری نمونه ناموفق بود: ${e.message}")
                    setBusy(false)
                }
            }
        }
    }

    private fun runOfflineSmokeTest() {
        val conversationSessionId = conversationalAssistant.lastSessionId
            ?.takeIf(conversationalAssistant::isSessionCurrent)
        setBusy(true)
        setStatus("آزمون آفلاین نمونهٔ فارسی شروع شد؛ هیچ درخواست شبکه‌ای انجام نمی‌شود.")
        engine = voskEngine
        findViewById<Spinner>(R.id.spinner_engine).setSelection(0, false)
        initializedEngines.add(voskEngine.id)
        worker.execute {
            try {
                val model = modelInstaller.installedModel()
                    ?: throw IllegalStateException("مدل نصب نیست؛ ابتدا مدل را با اینترنت نصب کنید.")
                val sample = File(model.directory, "test/test.wav")
                val reference = File(model.directory, "test/test.txt")
                if (!sample.isFile) throw IllegalStateException("نمونهٔ صوتی مدل پیدا نشد.")

                memorySampler.start()
                val initMs = voskEngine.initialize()
                isEngineInitialized = true
                modelInitializationMs = initMs
                val result = voskEngine.recognize(sample) {}
                val peakPssKb = memorySampler.stop()
                val referenceText = reference.takeIf { it.isFile }
                    ?.readText(Charsets.UTF_8)
                    ?.trim()
                    .orEmpty()
                val realTimeFactor = result.processingTimeMs.toDouble() /
                    result.audioDurationMs.coerceAtLeast(1L)
                val record = "model=${VoskModelInstaller.MODEL_NAME} " +
                    "archiveBytes=${model.archiveSizeBytes} " +
                    "installedBytes=${model.installedSizeBytes} " +
                    "license=${engine.license} modelInitMs=$initMs " +
                    "transcriptionMs=${result.processingTimeMs} " +
                    "audioDurationMs=${result.audioDurationMs} " +
                    "rtf=${"%.4f".format(Locale.US, realTimeFactor)} " +
                    "peakProcessPssKb=$peakPssKb referenceChars=${referenceText.length} " +
                    "recognizedChars=${result.text.length}"
                Log.i(DEVICE_BENCHMARK_TAG, record)

                runOnUiThread {
                    if (!isCurrentEngineCallback(conversationSessionId)) {
                        return@runOnUiThread
                    }
                    installedModel = model
                    setCurrentRecording(sample)
                    currentTestCaseLabel = "vosk-official-sample"
                    currentRecognition = result
                    currentPeakPssKb = peakPssKb
                    findViewById<EditText>(R.id.et_reference_text).setText(referenceText)
                    findViewById<EditText>(R.id.et_corrected_text).setText(result.text)
                    findViewById<TextView>(R.id.tv_recording).text =
                        "نمونهٔ گفتار فارسی همراه مدل Vosk\nفایل: ${sample.name}"
                    findViewById<TextView>(R.id.tv_result).text =
                        result.text.ifBlank { "متنی تشخیص داده نشد." }
                    findViewById<TextView>(R.id.tv_benchmark).text =
                        "مدل: ${engine.displayName}\n" +
                            "راه‌اندازی مدل: ${initMs} ms\n" +
                            "زمان پردازش: ${result.processingTimeMs} ms\n" +
                            "مدت صدا: ${result.audioDurationMs} ms\n" +
                            "RTF: ${"%.4f".format(Locale.US, realTimeFactor)}\n" +
                            "اوج حافظهٔ کل فرایند (PSS): ${formatMegabytes(peakPssKb * 1024L)} MB\n" +
                            "اندازهٔ ZIP: ${formatMegabytes(model.archiveSizeBytes)} MB؛ " +
                            "اندازهٔ نصب: ${formatMegabytes(model.installedSizeBytes)} MB"
                    setBusy(false)
                    setStatus("آزمون آفلاین کامل شد؛ جزئیات دقیق در Logcat با برچسب $DEVICE_BENCHMARK_TAG است.")
                }
            } catch (e: Exception) {
                memorySampler.stop()
                Log.e(DEVICE_BENCHMARK_TAG, "Offline smoke test failed", e)
                runOnUiThread {
                    if (!isCurrentEngineCallback(conversationSessionId)) {
                        return@runOnUiThread
                    }
                    setStatus("آزمون آفلاین ناموفق بود: ${e.message}")
                    setBusy(false)
                }
            }
        }
    }

    private fun recognizeCurrentRecording(
        expectedSessionId: String? = activeConversationSessionId(),
        expectedRecordingId: String? = null
    ) {
        val audioFile = currentRecordingFile
        if (audioFile == null || !audioFile.isFile) {
            setStatus("ابتدا ضبط کنید یا نمونهٔ فارسی را بارگذاری کنید.")
            return
        }
        if (!selectedEngineReady() || isBusy) {
            setStatus(selectedEngineReadinessMessage())
            return
        }

        if (isRecording) {
            setStatus("ابتدا ضبط را متوقف کن تا فایل صوتی کامل شود.")
            return
        }
        val conversationSessionId = expectedSessionId
        val recordingId = expectedRecordingId ?: activeRecordingId
        val recognitionRequestId = java.util.UUID.randomUUID().toString()
        if (conversationSessionId != null) {
            if (!conversationalAssistant.isSessionCurrent(conversationSessionId)) {
                setStatus("نتیجهٔ ضبط به مکالمهٔ فعال تعلق ندارد.")
                return
            }
            val scopedRecordingId = recordingId
                ?: java.util.UUID.randomUUID().toString().also {
                    activeRecordingSessionId = conversationSessionId
                    activeRecordingId = it
                }
            if (!voiceInputLifecycle.beginRecognition(conversationSessionId, scopedRecordingId)) {
                setStatus("شناسهٔ ضبط برای این مکالمه معتبر نیست؛ دوباره ضبط کن.")
                renderConversationState()
                return
            }
            activeRecordingSessionId = conversationSessionId
            activeRecordingId = scopedRecordingId
        }
        val recognitionRecordingId = if (conversationSessionId != null) {
            activeRecordingId
        } else {
            recordingId
        }
        activeRecognitionRequestId = recognitionRequestId
        setBusy(true)
        currentRecognition = null
        findViewById<Button>(R.id.btn_save_result).isEnabled = false
        findViewById<TextView>(R.id.tv_result).text = "در حال تشخیص آفلاین…"
        findViewById<TextView>(R.id.tv_partial_result).text = "مدل روی گوشی پردازش می‌کند…"
        conversationSessionId?.let {
            conversationalAssistant.setTranscribing(true, it)
        }
        renderConversationState()

        val activeEngine = engine
        worker.execute {
            try {
                memorySampler.start()
                val initMs = activeEngine.initialize()
                isEngineInitialized = true
                initializedEngines.add(activeEngine.id)
                modelInitializationMs = initMs
                if (!isCurrentRecognitionCallback(
                        conversationSessionId,
                        recognitionRecordingId,
                        recognitionRequestId
                    )
                ) {
                    memorySampler.stop()
                    return@execute
                }
                if (isCurrentRecognitionCallback(
                        conversationSessionId,
                        recognitionRecordingId,
                        recognitionRequestId
                    )
                ) {
                    runOnUiThread {
                        if (!isCurrentRecognitionCallback(
                                conversationSessionId,
                                recognitionRecordingId,
                                recognitionRequestId
                            )
                        ) {
                            return@runOnUiThread
                        }
                        setStatus("مدل آماده شد؛ تشخیص گفتار فقط روی همین گوشی انجام می‌شود.")
                    }
                }
                val result = engine.recognize(audioFile) { partial ->
                    if (isCurrentRecognitionCallback(
                            conversationSessionId,
                            recognitionRecordingId,
                            recognitionRequestId
                        )
                    ) {
                        if (conversationSessionId != null && recognitionRecordingId != null &&
                            !voiceInputLifecycle.deliverPartial(
                                conversationSessionId,
                                recognitionRecordingId,
                                partial
                            ) { value ->
                                runOnUiThread {
                                    if (!isCurrentRecognitionCallback(
                                            conversationSessionId,
                                            recognitionRecordingId,
                                            recognitionRequestId
                                        ) || voiceInputLifecycle.state != VoiceInputState.TRANSCRIBING
                                    ) {
                                        return@runOnUiThread
                                    }
                                    findViewById<TextView>(R.id.tv_partial_result).text =
                                        "متن موقت: $value"
                                }
                            }
                        ) {
                            return@recognize
                        }
                        if (conversationSessionId == null) {
                            runOnUiThread {
                                if (!isCurrentRecognitionCallback(
                                        conversationSessionId,
                                        recognitionRecordingId,
                                        recognitionRequestId
                                    )
                                ) {
                                    return@runOnUiThread
                                }
                                findViewById<TextView>(R.id.tv_partial_result).text =
                                    "متن موقت: $partial"
                            }
                        }
                    }
                }
                val peakPssKb = memorySampler.stop()
                if (!isCurrentRecognitionCallback(
                        conversationSessionId,
                        recognitionRecordingId,
                        recognitionRequestId
                    )
                ) {
                    return@execute
                }
                val delivery = if (conversationSessionId != null && recognitionRecordingId != null) {
                    voiceInputLifecycle.deliverTranscript(
                        conversationSessionId,
                        recognitionRecordingId,
                        result.text
                    ) { transcript, sessionId ->
                        conversationalAssistant.processTranscript(transcript, sessionId)
                    }
                } else {
                    null
                }
                if (delivery is TranscriptDelivery.Delivered) {
                    Log.i(
                        "VoiceTestPipeline",
                        "ASR final transcript delivered to conversation: chars=${result.text.length}"
                    )
                } else if (delivery == TranscriptDelivery.Empty) {
                    Log.w("VoiceTestPipeline", "ASR returned an empty transcript")
                } else if (delivery == TranscriptDelivery.Stale) {
                    Log.w("VoiceTestPipeline", "ASR final rejected as stale")
                }
                runOnUiThread {
                    if (!isCurrentRecognitionCallback(
                            conversationSessionId,
                            recognitionRecordingId,
                            recognitionRequestId
                        )
                    ) {
                        return@runOnUiThread
                    }
                    currentRecognition = result
                    currentPeakPssKb = peakPssKb
                    findViewById<TextView>(R.id.tv_result).text =
                        result.text.ifBlank { "متنی تشخیص داده نشد." }
                    findViewById<EditText>(R.id.et_corrected_text).setText(result.text)
                    val realTimeFactor = if (result.audioDurationMs > 0) {
                        result.processingTimeMs.toDouble() / result.audioDurationMs
                    } else {
                        Double.NaN
                    }
                    findViewById<TextView>(R.id.tv_benchmark).text =
                        "مدل: ${activeEngine.displayName}\n" +
                            "راه‌اندازی مدل: ${modelInitializationMs} ms\n" +
                            "زمان پردازش: ${result.processingTimeMs} ms\n" +
                            "مدت صدا: ${result.audioDurationMs} ms\n" +
                            "RTF: ${"%.3f".format(Locale.US, realTimeFactor)}\n" +
                            "اوج حافظهٔ کل فرایند (PSS): ${formatMegabytes(peakPssKb * 1024L)} MB\n" +
                            "اندازهٔ ZIP: ${formatMegabytes(installedModel!!.archiveSizeBytes)} MB؛ " +
                            "اندازهٔ نصب: ${formatMegabytes(installedModel!!.installedSizeBytes)} MB"
                    findViewById<Button>(R.id.btn_save_result).isEnabled = true
                    val conversationTurn = (delivery as? TranscriptDelivery.Delivered)?.result
                    if (conversationTurn != null) {
                        renderConversationTurn(conversationTurn)
                    }
                    setBusy(false)
                    when (delivery) {
                        TranscriptDelivery.Empty -> {
                            findViewById<TextView>(R.id.tv_result).text =
                                "گفتاری تشخیص داده نشد؛ دوباره و واضح‌تر صحبت کن."
                            setStatus("Vosk متن قابل‌استفاده‌ای برنگرداند؛ سفارش اجرا نشد.")
                        }
                        TranscriptDelivery.Stale -> {
                            setStatus("نتیجهٔ تشخیص قدیمی بود و به مکالمه فرستاده نشد.")
                        }
                        is TranscriptDelivery.Delivered ->
                            setStatus("متن تشخیص‌شده به مکالمهٔ محلی رسید؛ هیچ سفارش واقعی اجرا نمی‌شود.")
                        null -> {
                            findViewById<TextView>(R.id.tv_result).text =
                                result.text.ifBlank { "متنی تشخیص داده نشد." }
                            setStatus("تشخیص تمام شد. نتیجه و اصلاح دستی را در CSV ثبت کنید.")
                        }
                    }
                }
            } catch (e: Exception) {
                val peakPssKb = memorySampler.stop()
                Log.e("VoiceTestPipeline", "ASR pipeline failed", e)
                runOnUiThread {
                    if (!isCurrentRecognitionCallback(
                            conversationSessionId,
                            recognitionRecordingId,
                            recognitionRequestId
                        )
                    ) {
                        return@runOnUiThread
                    }
                    if (conversationSessionId != null && recognitionRecordingId != null) {
                        voiceInputLifecycle.recognitionFailed(
                            conversationSessionId,
                            recognitionRecordingId
                        )
                        conversationalAssistant.setTranscribing(false, conversationSessionId)
                    }
                    currentPeakPssKb = peakPssKb
                    findViewById<TextView>(R.id.tv_result).text = "خطای تشخیص: ${e.message}"
                    setBusy(false)
                    renderConversationState()
                    setStatus("تشخیص ناموفق بود: ${e.message}")
                }
            }
        }
    }

    private fun saveBenchmarkResult() {
        val result = currentRecognition ?: return
        val file = currentRecordingFile ?: return
        val corrected = findViewById<EditText>(R.id.et_corrected_text).text.toString()
        val reference = findViewById<EditText>(R.id.et_reference_text).text.toString()
        try {
            appendBenchmarkRow(
                engine,
                result,
                file,
                reference,
                corrected,
                currentTestCaseLabel,
                modelInitializationMs,
                currentPeakPssKb
            )
            setStatus(
                "نتیجهٔ آزمون در ${benchmarkFile().absolutePath} ثبت شد." +
                    werSuffix(reference, result.text)
            )
        } catch (e: Exception) {
            setStatus("ثبت CSV ناموفق بود: ${e.message}")
        }
    }

    private fun benchmarkFile(): File = File(
        getExternalFilesDir(null) ?: filesDir,
        "voicetest_asr_benchmark.csv"
    )

    private fun werSuffix(reference: String, recognized: String): String =
        if (reference.isBlank()) "" else {
            val rates = werCalculator.errorRates(reference, recognized)
            " | WER: ${"%.1f".format(Locale.US, rates.wordErrorRate * 100)}%"
        }

    private fun appendBenchmarkRow(
        asrEngine: SpeechRecognizerEngine,
        result: SpeechRecognitionResult,
        file: File,
        reference: String,
        corrected: String,
        testCase: String,
        initMs: Long,
        peakPssKb: Int,
        archiveBytes: Long = 0L,
        installedBytes: Long = 0L
    ) {
        val benchmarkFile = benchmarkFile()
        val header =
            "timestamp,engine,model,license,model_archive_bytes,model_installed_bytes," +
                "recording,reference,recognized,corrected,model_init_ms,processing_ms," +
                "audio_duration_ms,rtf,peak_process_pss_kb,test_case,wer,cer\n"
        if (!benchmarkFile.exists()) benchmarkFile.writeText(header)
        val realTimeFactor = if (result.audioDurationMs > 0) {
            result.processingTimeMs.toDouble() / result.audioDurationMs
        } else {
            0.0
        }
        val rates = werCalculator.errorRates(reference, result.text)
        val columns = listOf(
            SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss.SSSZ", Locale.US).format(Date()),
            asrEngine.id,
            if (asrEngine === voskEngine) VoskModelInstaller.MODEL_NAME else asrEngine.id,
            asrEngine.license,
            archiveBytes.toString(),
            installedBytes.toString(),
            file.name,
            reference,
            result.text,
            corrected,
            initMs.toString(),
            result.processingTimeMs.toString(),
            result.audioDurationMs.toString(),
            "%.4f".format(Locale.US, realTimeFactor),
            peakPssKb.toString(),
            testCase,
            if (reference.isBlank()) "" else "%.4f".format(Locale.US, rates.wordErrorRate),
            if (reference.isBlank()) "" else "%.4f".format(Locale.US, rates.characterErrorRate)
        )
        benchmarkFile.appendText(columns.joinToString(",") { csvField(it) } + "\n")
    }

    /**
     * Runs both engines on the current recording, appends one CSV row per
     * engine, and shows a side-by-side WER summary.
     */
    private fun runEngineComparison() {
        val audioFile = currentRecordingFile
        if (audioFile == null || !audioFile.isFile) {
            setStatus("ابتدا ضبط کنید یا نمونهٔ فارسی را بارگذاری کنید.")
            return
        }
        if (installedModel == null) {
            setStatus("برای مقایسه، مدل آفلاین Vosk هم باید نصب باشد.")
            return
        }
        if (!asrServerConfig.load().isUsable()) {
            setStatus("برای مقایسه، نشانی و توکن سرور Whisper را تنظیم کن.")
            return
        }
        if (isRecording) {
            setStatus("ابتدا ضبط را متوقف کن.")
            return
        }
        val reference = findViewById<EditText>(R.id.et_reference_text).text.toString()
        setBusy(true)
        findViewById<TextView>(R.id.tv_result).text = "در حال اجرای هر دو موتور…"
        findViewById<TextView>(R.id.tv_compare).text = "مقایسه در جریان است…"
        worker.execute {
            try {
                val runs = mutableListOf<SpeechRecognitionResult>()
                val peaks = mutableListOf<Int>()
                for (candidate in listOf<SpeechRecognizerEngine>(voskEngine, whisperEngine)) {
                    val initMs = candidate.initialize()
                    initializedEngines.add(candidate.id)
                    if (candidate === voskEngine) modelInitializationMs = initMs
                    memorySampler.start()
                    val result = candidate.recognize(audioFile) {}
                    peaks.add(memorySampler.stop())
                    runs.add(result)
                }
                runOnUiThread {
                    if (isFinishing || isDestroyed) return@runOnUiThread
                    val voskResult = runs[0]
                    val whisperResult = runs[1]
                    val voskRates = werCalculator.errorRates(reference, voskResult.text)
                    val whisperRates = werCalculator.errorRates(reference, whisperResult.text)
                    appendBenchmarkRow(
                        voskEngine, voskResult, audioFile, reference, "", "compare",
                        modelInitializationMs, peaks[0],
                        installedModel?.archiveSizeBytes ?: 0L,
                        installedModel?.installedSizeBytes ?: 0L
                    )
                    appendBenchmarkRow(
                        whisperEngine, whisperResult, audioFile, reference, "", "compare",
                        0L, peaks[1]
                    )
                    findViewById<TextView>(R.id.tv_result).text =
                        "Vosk: ${voskResult.text.ifBlank { "—" }}\n" +
                            "Whisper: ${whisperResult.text.ifBlank { "—"}}"
                    findViewById<TextView>(R.id.tv_compare).text =
                        comparisonSummary(voskRates, whisperRates)
                    findViewById<Button>(R.id.btn_save_result).isEnabled = false
                    setBusy(false)
                    setStatus("مقایسه کامل شد؛ دو ردیف (test_case=compare) در CSV ثبت شد.")
                }
            } catch (e: Exception) {
                memorySampler.stop()
                Log.e("VoiceTestPipeline", "Engine comparison failed", e)
                runOnUiThread {
                    if (isFinishing || isDestroyed) return@runOnUiThread
                    findViewById<TextView>(R.id.tv_compare).text = "مقایسه ناموفق بود."
                    setBusy(false)
                    setStatus("مقایسه موتورها ناموفق بود: ${e.message}")
                }
            }
        }
    }

    private fun comparisonSummary(
        voskRates: WerCalculator.ErrorRates,
        whisperRates: WerCalculator.ErrorRates
    ): String {
        fun line(label: String, rates: WerCalculator.ErrorRates) =
            "$label: WER ${"%.1f".format(Locale.US, rates.wordErrorRate * 100)}% " +
                "(حذف ${rates.deletions}، جایگزینی ${rates.substitutions}، افزودن ${rates.insertions})"
        val better = when {
            whisperRates.wordErrorRate < voskRates.wordErrorRate -> "برندهٔ این نوبت: Whisper سروری"
            voskRates.wordErrorRate < whisperRates.wordErrorRate -> "برندهٔ این نوبت: Vosk آفلاین"
            else -> "هر دو موتور هم‌سان بودند"
        }
        return "مقایسهٔ موتورها روی همین ضبط:\n" +
            line("Vosk آفلاین", voskRates) + "\n" +
            line("Whisper سروری", whisperRates) + "\n" +
            better
    }

    private fun playRecording() {
        val file = currentRecordingFile
        if (file == null || !file.isFile) {
            setStatus("فایل صوتی برای پخش پیدا نشد.")
            return
        }
        stopPlayer()
        try {
            currentPlayer = MediaPlayer().apply {
                setDataSource(file.absolutePath)
                setOnPreparedListener { it.start() }
                setOnCompletionListener { stopPlayer() }
                setOnErrorListener { _, what, extra ->
                    setStatus("پخش ضبط ناموفق بود (کد $what/$extra).")
                    stopPlayer()
                    true
                }
                prepareAsync()
            }
            setStatus("در حال آماده‌سازی پخش ضبط…")
        } catch (e: Exception) {
            stopPlayer()
            setStatus("پخش ضبط ناموفق بود: ${e.message}")
        }
    }

    private fun confirmDeleteRecording() {
        val file = currentRecordingFile ?: return
        AlertDialog.Builder(this)
            .setTitle("حذف فایل صوتی")
            .setMessage("فقط فایل ${file.name} حذف شود؟")
            .setNegativeButton("لغو", null)
            .setPositiveButton("حذف") { _, _ ->
                if (file.delete()) {
                    setCurrentRecording(null)
                    findViewById<TextView>(R.id.tv_recording).text = "فایل صوتی حذف شد."
                    setStatus("فایل انتخاب‌شده حذف شد.")
                } else {
                    setStatus("حذف فایل صوتی ناموفق بود.")
                }
            }
            .show()
    }

    private fun setCurrentRecording(file: File?) {
        currentRecordingFile = file?.takeIf { it.isFile }
        currentRecognition = null
        findViewById<Button>(R.id.btn_save_result).isEnabled = false
        findViewById<TextView>(R.id.tv_result).text = "متن نهایی تشخیص‌شده"
        if (currentRecordingFile != null) {
            findViewById<TextView>(R.id.tv_recording).text =
                "فایل آمادهٔ پخش و تشخیص: ${currentRecordingFile!!.name}"
        }
        updateButtons()
    }

    private fun recordingDirectory(): File {
        val root = getExternalFilesDir(Environment.DIRECTORY_MUSIC) ?: filesDir
        return File(root, "recordings")
    }

    private fun setBusy(busy: Boolean) {
        isBusy = busy
        updateButtons()
        renderConversationState()
    }

    private fun updateButtons() {
        if (isFinishing || isDestroyed) return
        val modelAvailable = installedModel != null
        findViewById<Button>(R.id.btn_start).isEnabled = !isBusy && !isRecording
        findViewById<Button>(R.id.btn_stop).isEnabled = isRecording
        findViewById<Button>(R.id.btn_play).isEnabled =
            !isBusy && currentRecordingFile?.isFile == true
        findViewById<Button>(R.id.btn_delete_recording).isEnabled =
            !isBusy && currentRecordingFile?.isFile == true
        findViewById<Button>(R.id.btn_use_sample).isEnabled = !isBusy && modelAvailable
        findViewById<Button>(R.id.btn_recognize).isEnabled =
            !isBusy && !isRecording && selectedEngineReady() &&
                currentRecordingFile?.isFile == true
        findViewById<Button>(R.id.btn_compare_engines).isEnabled =
            !isBusy && !isRecording && modelAvailable &&
                asrServerConfig.load().isUsable() && currentRecordingFile?.isFile == true
        findViewById<Button>(R.id.btn_save_result).isEnabled =
            !isBusy && currentRecognition != null
        findViewById<Button>(R.id.btn_install_model).isEnabled = !isBusy && !modelAvailable
        conversationView<Button>(R.id.btn_conversation_start).isEnabled =
            !isBusy && !conversationalAssistant.isSessionActive
        conversationView<Button>(R.id.btn_conversation_end).isEnabled =
            !isBusy && conversationalAssistant.isSessionActive
        conversationView<Button>(R.id.btn_submit_transcript).isEnabled =
            !isBusy && conversationalAssistant.isSessionActive
    }

    private fun setStatus(message: String) {
        if (!isFinishing && !isDestroyed) {
            findViewById<TextView>(R.id.tv_status).text = message
        }
    }

    private fun stopPlayer() {
        currentPlayer?.run {
            try {
                if (isPlaying) stop()
            } catch (_: IllegalStateException) {
                // The player may already have completed or failed.
            }
            release()
        }
        currentPlayer = null
    }

    private fun csvField(value: String): String =
        "\"${value.replace("\"", "\"\"").replace("\r", " ").replace("\n", " ")}\""

    private fun formatSeconds(milliseconds: Long): String =
        "%.1f".format(Locale.US, milliseconds / 1000.0)

    private fun formatMegabytes(bytes: Long): String =
        "%.1f".format(Locale.US, bytes / (1024.0 * 1024.0))

    override fun onDestroy() {
        if (::assistantDialog.isInitialized && assistantDialog.isShowing) {
            assistantDialog.dismiss()
        }
        stopPlayer()
        voiceInputLifecycle.endSession()
        conversationalAssistant.endSession()
        service?.setRecordingListener(null)
        if (isBound) {
            unbindService(serviceConnection)
            isBound = false
        }
        memorySampler.close()
        val enginesToRelease = listOf(voskEngine, whisperEngine)
            .filter { it.id in initializedEngines }
        if (enginesToRelease.isNotEmpty()) {
            worker.execute {
                enginesToRelease.forEach(SpeechRecognizerEngine::release)
            }
        }
        worker.shutdown()
        super.onDestroy()
    }
}
