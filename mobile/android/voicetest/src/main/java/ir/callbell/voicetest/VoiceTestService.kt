package ir.callbell.voicetest

import android.Manifest
import android.annotation.SuppressLint
import android.app.Notification
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.media.AudioRecord
import android.media.MediaRecorder
import android.os.Binder
import android.os.Build
import android.os.Environment
import android.os.Handler
import android.os.IBinder
import android.os.Looper
import android.os.SystemClock
import android.util.Log
import androidx.annotation.RequiresPermission
import androidx.core.app.NotificationCompat
import java.io.BufferedOutputStream
import java.io.File
import java.io.FileOutputStream
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.concurrent.atomic.AtomicBoolean
import kotlin.math.pow
import kotlin.math.sqrt

class VoiceTestService : Service() {

    interface RecordingListener {
        fun onStatus(sessionId: String?, recordingId: String, message: String)
        fun onRecordingStarted(
            sessionId: String?,
            recordingId: String,
            sampleRate: Int,
            channelCount: Int,
            bitsPerSample: Int,
            recordingState: Int
        )
        fun onRecordingFinished(
            sessionId: String?,
            recordingId: String,
            file: File,
            audioDurationMs: Long,
            metrics: AudioCaptureMetrics
        )
        fun onRecordingError(sessionId: String?, recordingId: String, message: String)
    }

    private val binder = LocalBinder()
    private val mainHandler = Handler(Looper.getMainLooper())
    private val recording = AtomicBoolean(false)
    @Volatile private var audioRecord: AudioRecord? = null
    @Volatile private var audioRecordLease: AudioRecordLease? = null
    @Volatile private var listener: RecordingListener? = null
    @Volatile private var recordingSessionId: String? = null
    @Volatile private var recordingId: String = ""
    private var captureThread: Thread? = null
    private var metricsFile: File? = null
    private var lastRecordingFile: File? = null
    private var recordingFile: File? = null
    private var rawPcmFile: File? = null
    private var sessionStartTime = 0L
    private var frameCount = 0
    private var totalPcmBytes = 0L
    private var currentSessionName = "recording"

    inner class LocalBinder : Binder() {
        fun getService(): VoiceTestService = this@VoiceTestService
    }

    companion object {
        private const val NOTIFICATION_ID = 9001
        private const val CHANNEL_ID = "voice_test_v1"
        private const val SAMPLE_RATE = 16_000
        private const val FRAME_SIZE = 320
        private const val BYTES_PER_SAMPLE = 2
        private const val BUFFER_SIZE = FRAME_SIZE * BYTES_PER_SAMPLE
        private const val ENERGY_THRESHOLD = 500f
        private const val RECORDING_DIRECTORY = "recordings"
        private const val WAV_HEADER_SIZE = 44L
        private const val TAG = "VoiceTestAudio"

        const val ACTION_START = "ir.callbell.voicetest.START"
        const val ACTION_STOP = "ir.callbell.voicetest.STOP"
        const val EXTRA_SESSION_NAME = "session_name"
        const val EXTRA_CONVERSATION_SESSION_ID = "conversation_session_id"
        const val EXTRA_RECORDING_ID = "recording_id"
    }

    override fun onCreate() {
        super.onCreate()
        createNotificationChannel()
        val metricsDirectory = getExternalFilesDir(null) ?: filesDir
        metricsFile = File(metricsDirectory, "voicetest_metrics_${System.currentTimeMillis()}.csv")
        metricsFile?.writeText(
            "timestamp,frame_id,elapsed_ms,frame_energy,is_speech,avg_energy_50\n"
        )
        lastRecordingFile = recordingDirectory().listFiles()
            ?.filter { it.isFile && it.extension.equals("wav", ignoreCase = true) }
            ?.maxByOrNull { it.lastModified() }
    }

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        return when (intent?.action) {
            ACTION_START -> {
                startListening(
                    intent.getStringExtra(EXTRA_SESSION_NAME) ?: "recording",
                    intent.getStringExtra(EXTRA_CONVERSATION_SESSION_ID),
                    intent.getStringExtra(EXTRA_RECORDING_ID).orEmpty()
                )
                START_NOT_STICKY
            }
            ACTION_STOP -> {
                stopListening()
                START_NOT_STICKY
            }
            else -> START_NOT_STICKY
        }
    }

    @RequiresPermission(Manifest.permission.RECORD_AUDIO)
    private fun startListening(
        sessionName: String,
        callbackSessionId: String?,
        callbackRecordingId: String
    ) {
        if (recording.get()) {
            updateStatus(recordingSessionId, recordingId, "در حال ضبط هستید.")
            return
        }

        try {
            recordingSessionId = callbackSessionId
            recordingId = callbackRecordingId
            val directory = recordingDirectory()
            if (!directory.exists() && !directory.mkdirs()) {
                throw IllegalStateException("ساخت پوشهٔ ضبط ناموفق بود.")
            }
            val safeName = sessionName.replace(Regex("[^A-Za-z0-9_-]"), "_").take(40)
            val stamp = SimpleDateFormat("yyyyMMdd_HHmmss_SSS", Locale.US).format(Date())
            recordingFile = File(directory, "${safeName}_$stamp.wav")
            rawPcmFile = File(directory, ".$safeName-$stamp.pcm")
            totalPcmBytes = 0L
            frameCount = 0
            currentSessionName = sessionName
            createNotification("در حال آماده‌سازی میکروفون…")

            val recorder = AudioRecord(
                MediaRecorder.AudioSource.MIC,
                SAMPLE_RATE,
                android.media.AudioFormat.CHANNEL_IN_MONO,
                android.media.AudioFormat.ENCODING_PCM_16BIT,
                BUFFER_SIZE * 4
            )
            val lease = AudioRecordLease(
                stopIfRecording = {
                    if (recorder.recordingState == AudioRecord.RECORDSTATE_RECORDING) {
                        try {
                            recorder.stop()
                        } catch (_: IllegalStateException) {
                        }
                    }
                },
                release = recorder::release
            )
            audioRecord = recorder
            audioRecordLease = lease
            Log.i(
                TAG,
                "AudioRecord created: state=${recorder.state}, recordingState=${recorder.recordingState}, " +
                    "sampleRate=$SAMPLE_RATE, channels=1, encoding=PCM16"
            )
            if (recorder.state != AudioRecord.STATE_INITIALIZED) {
                releaseAudioRecord(recorder)
                throw IllegalStateException("راه‌اندازی میکروفون ناموفق بود.")
            }

            recorder.startRecording()
            check(recorder.recordingState == AudioRecord.RECORDSTATE_RECORDING) {
                "AudioRecord شروع به ضبط نکرد."
            }
            recording.set(true)
            sessionStartTime = SystemClock.elapsedRealtime()
            Log.i(
                TAG,
                "AudioRecord recording: state=${recorder.state}, recordingState=${recorder.recordingState}"
            )
            mainHandler.post {
                listener?.onRecordingStarted(
                    callbackSessionId,
                    callbackRecordingId,
                    SAMPLE_RATE,
                    1,
                    16,
                    recorder.recordingState
                )
            }
            updateStatus(
                callbackSessionId,
                callbackRecordingId,
                "در حال ضبط؛ تمام صدا برای ASR ذخیره می‌شود و VAD آن را حذف نمی‌کند."
            )
            captureThread = Thread({
                captureAudioLoop(recorder, lease, callbackSessionId, callbackRecordingId)
            }, "VoiceTestAudioCapture").also {
                it.start()
            }
        } catch (e: Exception) {
            recording.set(false)
            Log.e(TAG, "AudioRecord initialization/start failed", e)
            audioRecord?.let { releaseAudioRecord(it) }
            stopForegroundCompat()
            rawPcmFile?.delete()
            updateError(callbackSessionId, callbackRecordingId, e.message ?: "شروع ضبط ناموفق بود.")
        }
    }

    private fun captureAudioLoop(
        recorder: AudioRecord,
        lease: AudioRecordLease,
        callbackSessionId: String?,
        callbackRecordingId: String
    ) {
        val buffer = ShortArray(FRAME_SIZE)
        val energyWindow = ArrayDeque<Float>()
        var error: Exception? = null
        var sampleCount = 0L
        var peakAmplitude = 0
        var sumSquares = 0.0
        try {
            val pcmFile = rawPcmFile ?: throw IllegalStateException("فایل ضبط ساخته نشد.")
            BufferedOutputStream(FileOutputStream(pcmFile)).use { output ->
                while (recording.get()) {
                    val samplesRead = recorder.read(buffer, 0, buffer.size)
                    if (samplesRead < 0) {
                        if (recording.get()) error = IllegalStateException(
                            "خواندن صدا از میکروفون ناموفق بود ($samplesRead)."
                        )
                        break
                    }
                    if (samplesRead == 0) continue

                    sampleCount += samplesRead
                    for (i in 0 until samplesRead) {
                        val sample = buffer[i].toInt()
                        peakAmplitude = maxOf(peakAmplitude, kotlin.math.abs(sample))
                        sumSquares += sample.toDouble() * sample
                    }
                    val pcmBytes = ByteArray(samplesRead * BYTES_PER_SAMPLE)
                    for (i in 0 until samplesRead) {
                        val sample = buffer[i].toInt()
                        pcmBytes[i * 2] = sample.toByte()
                        pcmBytes[i * 2 + 1] = (sample shr 8).toByte()
                    }
                    output.write(pcmBytes)
                    totalPcmBytes += pcmBytes.size

                    frameCount++
                    val energy = calculateFrameEnergy(buffer, samplesRead)
                    energyWindow.addLast(energy)
                    if (energyWindow.size > 50) energyWindow.removeFirst()
                    if (frameCount % 50 == 0) {
                        val elapsedMs = SystemClock.elapsedRealtime() - sessionStartTime
                        val average = energyWindow.average().toFloat()
                        logMetric(frameCount, elapsedMs, energy, energy > ENERGY_THRESHOLD, average)
                        updateStatus(
                            callbackSessionId,
                            callbackRecordingId,
                            "ضبط «$currentSessionName»؛ انرژی: ${"%.0f".format(Locale.US, energy)}. " +
                                "VAD فقط ثبت می‌شود و صدایی را حذف نمی‌کند."
                        )
                        Log.i(
                            TAG,
                            "AudioRecord read: samples=$sampleCount, peak=$peakAmplitude, " +
                                "rms=${if (sampleCount == 0L) 0.0 else sqrt(sumSquares / sampleCount)}, " +
                                "recordingState=${recorder.recordingState}"
                        )
                    }
                }
                output.flush()
            }
        } catch (e: Exception) {
            Log.e(TAG, "Reading PCM from AudioRecord failed", e)
            error = e
        } finally {
            recording.set(false)
            try {
                lease.close()
            } catch (e: Exception) {
                Log.e(TAG, "Releasing AudioRecord failed", e)
                if (error == null) error = e
            }
            if (audioRecord === recorder) {
                audioRecord = null
                audioRecordLease = null
            }

            val wavFile = recordingFile
            val rawFile = rawPcmFile
            val finalizeError = if (error == null && wavFile != null && rawFile != null) {
                try {
                    writeWavFile(rawFile, wavFile, totalPcmBytes)
                    rawFile.delete()
                    null
                } catch (e: Exception) {
                    e
                }
            } else {
                rawFile?.delete()
                error ?: IllegalStateException("فایل ضبط‌شده ساخته نشد.")
            }
            if (finalizeError != null) {
                Log.e(TAG, "Finalizing PCM recording failed", finalizeError)
            }
            val durationMs = totalPcmBytes * 1_000L / (SAMPLE_RATE * BYTES_PER_SAMPLE)
            val metrics = AudioCaptureMetrics(
                sampleCount = sampleCount,
                peakAmplitude = peakAmplitude,
                rmsAmplitude = if (sampleCount == 0L) 0.0 else sqrt(sumSquares / sampleCount)
            )
            Log.i(
                TAG,
                "Recording complete: samples=${metrics.sampleCount}, peak=${metrics.peakAmplitude}, " +
                    "rms=${metrics.rmsAmplitude}, durationMs=$durationMs, bytes=$totalPcmBytes"
            )
            if (finalizeError == null && wavFile != null) {
                lastRecordingFile = wavFile
                stopForegroundCompat()
                mainHandler.post {
                    listener?.onRecordingFinished(
                        callbackSessionId,
                        callbackRecordingId,
                        wavFile,
                        durationMs,
                        metrics
                    )
                    updateStatus(
                        callbackSessionId,
                        callbackRecordingId,
                        "ضبط تمام شد: ${"%.1f".format(Locale.US, durationMs / 1000.0)} ثانیه."
                    )
                }
            } else {
                stopForegroundCompat()
                mainHandler.post {
                    updateError(
                        callbackSessionId,
                        callbackRecordingId,
                        finalizeError?.message ?: "ذخیرهٔ فایل WAV ناموفق بود."
                    )
                }
            }
        }
    }

    private fun stopListening() {
        if (!recording.getAndSet(false)) return
        updateStatus(recordingSessionId, recordingId, "ضبط متوقف شد؛ در حال نهایی‌کردن فایل صوتی…")
        try {
            audioRecord?.stop()
        } catch (_: IllegalStateException) {
            // The capture thread reports errors from an already-stopped recorder.
        }
    }

    private fun releaseAudioRecord(recorder: AudioRecord) {
        val lease = audioRecordLease
        if (audioRecord === recorder && lease != null) {
            lease.close()
            audioRecord = null
            audioRecordLease = null
        } else {
            recorder.release()
        }
    }

    private fun calculateFrameEnergy(samples: ShortArray, sampleCount: Int): Float {
        var sum = 0.0
        for (index in 0 until sampleCount) {
            sum += (samples[index].toDouble() / 32768.0).pow(2)
        }
        return (sqrt(sum / sampleCount) * 10000).toFloat()
    }

    private fun logMetric(
        frameId: Int,
        elapsedMs: Long,
        energy: Float,
        isSpeech: Boolean,
        avgEnergy: Float
    ) {
        val line = "${SimpleDateFormat("HH:mm:ss.SSS", Locale.US).format(Date())}," +
            "$frameId,$elapsedMs,${"%.2f".format(Locale.US, energy)},$isSpeech," +
            "${"%.2f".format(Locale.US, avgEnergy)}\n"
        synchronized(this) {
            metricsFile?.appendText(line)
        }
    }

    private fun writeWavFile(pcmFile: File, wavFile: File, pcmBytes: Long) {
        require(pcmBytes <= 0xFFFF_FFFFL - WAV_HEADER_SIZE) { "ضبط برای WAV بیش از حد طولانی است." }
        FileOutputStream(wavFile).use { output ->
            output.write(createWavHeader(pcmBytes))
            pcmFile.inputStream().use { input -> input.copyTo(output) }
            output.fd.sync()
        }
    }

    private fun createWavHeader(pcmBytes: Long): ByteArray {
        val header = ByteArray(WAV_HEADER_SIZE.toInt())
        fun putAscii(offset: Int, value: String) {
            value.toByteArray(Charsets.US_ASCII).copyInto(header, offset)
        }
        fun putUInt16(offset: Int, value: Int) {
            header[offset] = value.toByte()
            header[offset + 1] = (value shr 8).toByte()
        }
        fun putUInt32(offset: Int, value: Long) {
            for (i in 0..3) header[offset + i] = (value shr (8 * i)).toByte()
        }

        putAscii(0, "RIFF")
        putUInt32(4, pcmBytes + 36)
        putAscii(8, "WAVE")
        putAscii(12, "fmt ")
        putUInt32(16, 16)
        putUInt16(20, 1)
        putUInt16(22, 1)
        putUInt32(24, SAMPLE_RATE.toLong())
        putUInt32(28, SAMPLE_RATE.toLong() * BYTES_PER_SAMPLE)
        putUInt16(32, BYTES_PER_SAMPLE)
        putUInt16(34, 16)
        putAscii(36, "data")
        putUInt32(40, pcmBytes)
        return header
    }

    private fun recordingDirectory(): File {
        val root = getExternalFilesDir(Environment.DIRECTORY_MUSIC) ?: filesDir
        return File(root, RECORDING_DIRECTORY)
    }

    private fun updateStatus(sessionId: String?, callbackRecordingId: String, message: String) {
        mainHandler.post { listener?.onStatus(sessionId, callbackRecordingId, message) }
    }

    private fun updateError(sessionId: String?, callbackRecordingId: String, message: String) {
        mainHandler.post {
            listener?.onRecordingError(sessionId, callbackRecordingId, message)
        }
    }

    fun setRecordingListener(recordingListener: RecordingListener?) {
        listener = recordingListener
    }

    fun getLastRecordingFile(): File? = lastRecordingFile?.takeIf { it.isFile }

    fun getMetricsFile(): File? = metricsFile

    @SuppressLint("NewApi")
    private fun createNotification(text: String): Notification {
        val intent = Intent(this, VoiceTestActivity::class.java)
        val pendingIntent = PendingIntent.getActivity(
            this,
            0,
            intent,
            PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE
        )
        val notification = NotificationCompat.Builder(this, CHANNEL_ID)
            .setContentTitle("Voice Test")
            .setContentText(text)
            .setSmallIcon(android.R.drawable.ic_dialog_info)
            .setContentIntent(pendingIntent)
            .build()

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            startForeground(
                NOTIFICATION_ID,
                notification,
                ServiceInfo.FOREGROUND_SERVICE_TYPE_MICROPHONE
            )
        } else {
            startForeground(NOTIFICATION_ID, notification)
        }
        return notification
    }

    private fun stopForegroundCompat() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.N) {
            stopForeground(STOP_FOREGROUND_REMOVE)
        } else {
            @Suppress("DEPRECATION")
            stopForeground(true)
        }
    }

    private fun createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = android.app.NotificationChannel(
                CHANNEL_ID,
                "Voice Test",
                NotificationManager.IMPORTANCE_LOW
            )
            getSystemService(NotificationManager::class.java)
                ?.createNotificationChannel(channel)
        }
    }

    override fun onBind(intent: Intent?): IBinder = binder

    override fun onDestroy() {
        stopListening()
        super.onDestroy()
    }

}
