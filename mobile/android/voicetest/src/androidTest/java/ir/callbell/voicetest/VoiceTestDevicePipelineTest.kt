package ir.callbell.voicetest

import android.Manifest
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.content.ServiceConnection
import android.content.pm.PackageManager
import android.os.IBinder
import android.util.Log
import androidx.core.content.ContextCompat
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import java.io.File
import java.util.UUID
import java.util.concurrent.CountDownLatch
import java.util.concurrent.TimeUnit
import java.util.concurrent.atomic.AtomicReference
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertTrue
import org.junit.Assume.assumeTrue
import org.junit.Test
import org.junit.runner.RunWith

@RunWith(AndroidJUnit4::class)
class VoiceTestDevicePipelineTest {
    @Test
    fun microphoneRecordingProducesPcmThatVoskCanConsume() {
        val context = InstrumentationRegistry.getInstrumentation().targetContext
        assumeTrue(
            "AudioRecord smoke test requires RECORD_AUDIO to be granted by the device user",
            ContextCompat.checkSelfPermission(context, Manifest.permission.RECORD_AUDIO) ==
                PackageManager.PERMISSION_GRANTED
        )

        val started = CountDownLatch(1)
        val finished = CountDownLatch(1)
        val serviceReady = CountDownLatch(1)
        val serviceRef = AtomicReference<VoiceTestService>()
        val recordingRef = AtomicReference<File>()
        val metricsRef = AtomicReference<AudioCaptureMetrics>()
        val errorRef = AtomicReference<String>()
        val expectedRecordingId = UUID.randomUUID().toString()
        var bound = false
        var startRequested = false
        var engine: SpeechRecognizerEngine? = null

        val listener = object : VoiceTestService.RecordingListener {
            override fun onStatus(sessionId: String?, recordingId: String, message: String) = Unit

            override fun onRecordingStarted(
                sessionId: String?,
                recordingId: String,
                sampleRate: Int,
                channelCount: Int,
                bitsPerSample: Int,
                recordingState: Int
            ) {
                if (recordingId == expectedRecordingId) started.countDown()
            }

            override fun onRecordingFinished(
                sessionId: String?,
                recordingId: String,
                file: File,
                audioDurationMs: Long,
                metrics: AudioCaptureMetrics
            ) {
                if (recordingId != expectedRecordingId) return
                recordingRef.set(file)
                metricsRef.set(metrics)
                finished.countDown()
            }

            override fun onRecordingError(sessionId: String?, recordingId: String, message: String) {
                if (recordingId != expectedRecordingId) return
                errorRef.set(message)
                finished.countDown()
            }
        }

        val connection = object : ServiceConnection {
            override fun onServiceConnected(name: ComponentName?, binder: IBinder?) {
                val service = (binder as? VoiceTestService.LocalBinder)?.getService() ?: return
                serviceRef.set(service)
                service.setRecordingListener(listener)
                serviceReady.countDown()
            }

            override fun onServiceDisconnected(name: ComponentName?) {
                serviceRef.set(null)
            }
        }

        try {
            bound = context.bindService(
                Intent(context, VoiceTestService::class.java),
                connection,
                Context.BIND_AUTO_CREATE
            )
            assertTrue("VoiceTestService could not be bound", bound)
            assertTrue("VoiceTestService did not connect", serviceReady.await(10, TimeUnit.SECONDS))

            val startIntent = Intent(context, VoiceTestService::class.java).apply {
                action = VoiceTestService.ACTION_START
                putExtra(VoiceTestService.EXTRA_SESSION_NAME, "device-qa")
                putExtra(VoiceTestService.EXTRA_CONVERSATION_SESSION_ID, null as String?)
                putExtra(VoiceTestService.EXTRA_RECORDING_ID, expectedRecordingId)
            }
            context.startForegroundService(startIntent)
            startRequested = true
            assertTrue("AudioRecord did not report started", started.await(10, TimeUnit.SECONDS))
            Thread.sleep(2_000)
            context.startService(
                Intent(context, VoiceTestService::class.java).apply {
                    action = VoiceTestService.ACTION_STOP
                }
            )
            assertTrue("Recording did not complete", finished.await(15, TimeUnit.SECONDS))
            assertTrue("Recording failed: ${errorRef.get()}", errorRef.get() == null)

            val metrics = metricsRef.get()
            val audioFile = recordingRef.get()
            assertNotNull("Recording file missing", audioFile)
            assertTrue("AudioRecord returned no PCM samples", metrics.sampleCount > 0)
            assertTrue("PCM recording file is empty", audioFile!!.length() > 44L)

            val modelInstaller = VoskModelInstaller(context)
            assertNotNull("Offline Vosk model is not installed", modelInstaller.installedModel())
            val voskEngine = VoskSpeechRecognizerEngine(modelInstaller)
            engine = voskEngine
            voskEngine.initialize()
            val result = voskEngine.recognize(audioFile) {}
            assertTrue("Vosk received no audio duration", result.audioDurationMs > 0)
            Log.i(
                "VoiceTestDevicePipeline",
                "Real AudioRecord/Vosk pass: samples=${metrics.sampleCount}, " +
                    "peak=${metrics.peakAmplitude}, rms=${metrics.rmsAmplitude}, " +
                    "audioMs=${result.audioDurationMs}, transcriptChars=${result.text.length}"
            )
        } finally {
            engine?.release()
            serviceRef.get()?.setRecordingListener(null)
            if (startRequested && finished.count > 0L) {
                context.startService(
                    Intent(context, VoiceTestService::class.java).apply {
                        action = VoiceTestService.ACTION_STOP
                    }
                )
            }
            if (bound) context.unbindService(connection)
            recordingRef.get()?.delete()
        }
    }
}
