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
import android.os.Handler
import android.os.IBinder
import android.os.Looper
import androidx.annotation.RequiresPermission
import androidx.core.app.NotificationCompat
import androidx.core.content.ContextCompat
import java.io.File
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import kotlin.math.sqrt

/**
 * ISOLATED TEST SERVICE — NOT FOR PRODUCTION
 *
 * Minimal foreground service for Phase 1 AudioRecord + VAD testing.
 * - Captures audio at 16 kHz, 16-bit mono
 * - Computes frame energy every 20 ms
 * - Classifies speech/silence using fixed threshold
 * - Logs metrics to local file (not audio)
 * - Does NOT integrate with production order system
 *
 * Purpose: Measure CPU, RAM, battery, and VAD accuracy on real devices.
 */
class VoiceTestService : Service() {

    private val binder = LocalBinder()
    private var audioRecord: AudioRecord? = null
    private var isRecording = false
    private lateinit var metricsFile: File
    private var sessionStartTime = 0L
    private var frameCount = 0
    private val energyBuffer = mutableListOf<Float>()
    private var statusCallback: ((String) -> Unit)? = null

    inner class LocalBinder : Binder() {
        fun getService(): VoiceTestService = this@VoiceTestService
    }

    companion object {
        private const val NOTIFICATION_ID = 9001
        private const val CHANNEL_ID = "voice_test_v1"
        private const val SAMPLE_RATE = 16000
        private const val FRAME_SIZE = 320 // 20 ms at 16 kHz
        private const val BYTES_PER_SAMPLE = 2 // 16-bit
        private const val BUFFER_SIZE = FRAME_SIZE * BYTES_PER_SAMPLE
        private const val ENERGY_THRESHOLD = 500f // Tunable

        // Commands
        const val ACTION_START = "ir.callbell.voicetest.START"
        const val ACTION_STOP = "ir.callbell.voicetest.STOP"
        const val ACTION_GET_STATUS = "ir.callbell.voicetest.GET_STATUS"

        // Extras
        const val EXTRA_SESSION_NAME = "session_name"
        const val EXTRA_SESSION_ID = "session_id"
    }

    override fun onCreate() {
        super.onCreate()
        createNotificationChannel()
        metricsFile = File(
            getExternalFilesDir(null),
            "voicetest_metrics_${System.currentTimeMillis()}.csv"
        )
        writeMetricsHeader()
    }

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        return when (intent?.action) {
            ACTION_START -> {
                val sessionName = intent.getStringExtra(EXTRA_SESSION_NAME) ?: "session"
                val sessionId = intent.getStringExtra(EXTRA_SESSION_ID) ?: ""
                startListening(sessionName, sessionId)
                START_STICKY
            }

            ACTION_STOP -> {
                stopListening()
                START_NOT_STICKY
            }

            else -> START_NOT_STICKY
        }
    }

    @RequiresPermission(Manifest.permission.RECORD_AUDIO)
    private fun startListening(sessionName: String, sessionId: String) {
        if (isRecording) {
            updateStatus("Already recording")
            return
        }

        try {
            audioRecord = AudioRecord(
                MediaRecorder.AudioSource.MIC,
                SAMPLE_RATE,
                android.media.AudioFormat.CHANNEL_IN_MONO,
                android.media.AudioFormat.ENCODING_PCM_16BIT,
                BUFFER_SIZE * 4
            )

            if (audioRecord?.state != AudioRecord.STATE_INITIALIZED) {
                updateStatus("❌ AudioRecord init failed")
                return
            }

            audioRecord?.startRecording()
            isRecording = true
            sessionStartTime = System.currentTimeMillis()
            frameCount = 0
            energyBuffer.clear()

            updateStatus("🎤 Listening… (Session: $sessionName)")
            startForeground(createNotification("Recording…"))

            // Start capture loop in background thread
            Thread {
                captureAudioLoop()
            }.start()

        } catch (e: Exception) {
            updateStatus("❌ Start failed: ${e.message}")
            isRecording = false
        }
    }

    private fun captureAudioLoop() {
        val buffer = ShortArray(FRAME_SIZE)

        while (isRecording) {
            try {
                val bytesRead = audioRecord?.read(buffer, 0, FRAME_SIZE) ?: 0

                if (bytesRead > 0) {
                    frameCount++
                    val energy = calculateFrameEnergy(buffer)
                    val isSpeech = energy > ENERGY_THRESHOLD
                    energyBuffer.add(energy)

                    // Log every 50 frames (~1 second)
                    if (frameCount % 50 == 0) {
                        val elapsedMs = System.currentTimeMillis() - sessionStartTime
                        val avgEnergy = energyBuffer.takeLast(50).average().toFloat()
                        logMetric(frameCount, elapsedMs, energy, isSpeech, avgEnergy)
                        updateStatus("🎤 Frame: $frameCount, Energy: ${"%.0f".format(energy)}, Avg: ${"%.0f".format(avgEnergy)}")
                    }
                }
            } catch (e: Exception) {
                updateStatus("❌ Capture error: ${e.message}")
                break
            }
        }
    }

    private fun calculateFrameEnergy(samples: ShortArray): Float {
        var sum = 0.0
        for (sample in samples) {
            sum += (sample.toDouble() / 32768.0).pow(2)
        }
        val rms = sqrt(sum / samples.size)
        return (rms * 10000).toFloat() // Scale to readable range
    }

    private fun stopListening() {
        if (!isRecording) return

        isRecording = false
        audioRecord?.stop()
        audioRecord?.release()
        audioRecord = null

        val elapsedSec = (System.currentTimeMillis() - sessionStartTime) / 1000.0
        updateStatus("⏹️ Stopped. Frames: $frameCount, Duration: ${"%.1f".format(elapsedSec)}s")
        stopForeground(STOP_FOREGROUND_REMOVE)
    }

    private fun writeMetricsHeader() {
        metricsFile.writeText(
            "timestamp,frame_id,elapsed_ms,frame_energy,is_speech,avg_energy_50\n"
        )
    }

    private fun logMetric(
        frameId: Int,
        elapsedMs: Long,
        energy: Float,
        isSpeech: Boolean,
        avgEnergy: Float
    ) {
        val line =
            "${SimpleDateFormat("HH:mm:ss.SSS", Locale.US).format(Date())},$frameId,$elapsedMs,${"%.2f".format(energy)},$isSpeech,${"%.2f".format(avgEnergy)}\n"
        metricsFile.appendText(line)
    }

    private fun updateStatus(message: String) {
        statusCallback?.invoke(message)
    }

    fun registerStatusCallback(callback: (String) -> Unit) {
        statusCallback = callback
    }

    fun getSessionMetricsPath(): String = metricsFile.absolutePath

    @SuppressLint("NewApi")
    private fun createNotification(text: String): Notification {
        val intent = Intent(this, VoiceTestActivity::class.java)
        val pendingIntent = PendingIntent.getActivity(this, 0, intent, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)

        val notif = NotificationCompat.Builder(this, CHANNEL_ID)
            .setContentTitle("Voice Test Service")
            .setContentText(text)
            .setSmallIcon(android.R.drawable.ic_dialog_info)
            .setContentIntent(pendingIntent)
            .build()

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            startForeground(NOTIFICATION_ID, notif, ServiceInfo.FOREGROUND_SERVICE_TYPE_MICROPHONE)
        } else {
            startForeground(NOTIFICATION_ID, notif)
        }

        return notif
    }

    private fun createNotificationChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            val channel = android.app.NotificationChannel(
                CHANNEL_ID,
                "Voice Test",
                NotificationManager.IMPORTANCE_LOW
            )
            getSystemService(NotificationManager::class.java)?.createNotificationChannel(channel)
        }
    }

    override fun onBind(intent: Intent?): IBinder = binder

    override fun onDestroy() {
        stopListening()
        super.onDestroy()
    }
}
