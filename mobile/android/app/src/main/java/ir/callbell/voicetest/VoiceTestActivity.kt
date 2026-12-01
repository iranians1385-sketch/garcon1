package ir.callbell.voicetest

import android.Manifest
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.content.ServiceConnection
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.os.IBinder
import android.widget.Button
import android.widget.EditText
import android.widget.ScrollView
import android.widget.TextView
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import java.io.File

/**
 * ISOLATED TEST ACTIVITY — NOT FOR PRODUCTION
 *
 * Simple UI for Phase 1 AudioRecord testing:
 * - Start/stop recording
 * - Display live status
 * - Show metrics file path
 * - Access ADB for CPU/RAM measurement
 */
class VoiceTestActivity : AppCompatActivity() {

    private var service: VoiceTestService? = null
    private var isBound = false

    private val serviceConnection = object : ServiceConnection {
        override fun onServiceConnected(name: ComponentName?, service: IBinder?) {
            val binder = service as VoiceTestService.LocalBinder
            this@VoiceTestActivity.service = binder.getService()
            isBound = true
            updateUI("✓ Service connected")
        }

        override fun onServiceDisconnected(name: ComponentName?) {
            isBound = false
            updateUI("✗ Service disconnected")
        }
    }

    private val requestPermissionLauncher = registerForActivityResult(
        ActivityResultContracts.RequestPermission()
    ) { isGranted ->
        if (isGranted) {
            startRecording()
        } else {
            updateUI("❌ RECORD_AUDIO permission denied")
        }
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_voice_test)

        val startButton: Button = findViewById(R.id.btn_start)
        val stopButton: Button = findViewById(R.id.btn_stop)
        val statusText: TextView = findViewById(R.id.tv_status)
        val sessionNameInput: EditText = findViewById(R.id.et_session_name)
        val metricsPathText: TextView = findViewById(R.id.tv_metrics_path)
        val instructionsText: TextView = findViewById(R.id.tv_instructions)

        // Display test instructions
        instructionsText.text = """
PHASE 1 VOICE TEST — AudioRecord Prototype

Instructions:
1. Enter session name (e.g., "office_quiet", "restaurant_lunch")
2. Tap START to begin recording
3. Speak test phrases naturally (30–60 seconds)
4. Tap STOP when done
5. Metrics saved to file (see path below)

ADB Commands (run from computer):
• View live CPU: adb shell top -n 1 | grep voicetest
• View RAM: adb shell dumpsys meminfo | grep voicetest
• Pull metrics: adb pull /sdcard/Android/data/ir.callbell.voicetest/files/voicetest_metrics_*.csv

Scenarios to test:
□ Quiet office
□ Restaurant (lunch service)
□ Coffee shop (peak hours)
□ Screen on, app foreground
□ Screen locked, app background
□ Doze mode (use "adb shell dumpsys deviceidle force-idle")
        """.trimIndent()

        startButton.setOnClickListener {
            val sessionName = sessionNameInput.text.toString().ifEmpty { "session_${System.currentTimeMillis()}" }
            requestMicrophonePermissionAndStart(sessionName)
        }

        stopButton.setOnClickListener {
            stopRecording()
        }

        // Bind to service
        bindService(
            Intent(this, VoiceTestService::class.java),
            serviceConnection,
            Context.BIND_AUTO_CREATE
        )

        updateUI("Ready. Enter session name and tap START.")
    }

    private fun requestMicrophonePermissionAndStart(sessionName: String) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            if (ContextCompat.checkSelfPermission(
                    this,
                    Manifest.permission.RECORD_AUDIO
                ) == PackageManager.PERMISSION_GRANTED
            ) {
                startRecording(sessionName)
            } else {
                requestPermissionLauncher.launch(Manifest.permission.RECORD_AUDIO)
            }
        } else {
            startRecording(sessionName)
        }
    }

    private fun startRecording(sessionName: String = "session") {
        if (!isBound) {
            updateUI("❌ Service not bound")
            return
        }

        val intent = Intent(this, VoiceTestService::class.java).apply {
            action = VoiceTestService.ACTION_START
            putExtra(VoiceTestService.EXTRA_SESSION_NAME, sessionName)
            putExtra(VoiceTestService.EXTRA_SESSION_ID, System.currentTimeMillis().toString())
        }

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            startForegroundService(intent)
        } else {
            startService(intent)
        }

        updateUI("🎤 Recording started: $sessionName")
    }

    private fun startRecording() = startRecording("manual")

    private fun stopRecording() {
        if (!isBound) {
            updateUI("❌ Service not bound")
            return
        }

        val intent = Intent(this, VoiceTestService::class.java).apply {
            action = VoiceTestService.ACTION_STOP
        }
        startService(intent)

        val metricsPath = service?.getSessionMetricsPath() ?: "N/A"
        updateUI("⏹️ Recording stopped.\nMetrics: $metricsPath\n\nPull file via:\nadb pull $metricsPath")
    }

    private fun updateUI(message: String) {
        val statusText: TextView = findViewById(R.id.tv_status)
        statusText.text = message
        service?.registerStatusCallback { status ->
            runOnUiThread {
                statusText.text = status
            }
        }
    }

    override fun onDestroy() {
        if (isBound) {
            unbindService(serviceConnection)
            isBound = false
        }
        super.onDestroy()
    }
}
