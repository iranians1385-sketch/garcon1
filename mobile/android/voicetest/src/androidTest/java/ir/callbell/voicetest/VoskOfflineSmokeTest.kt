package ir.callbell.voicetest

import android.content.Context
import android.util.Log
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import org.junit.Assert.assertTrue
import org.junit.Test
import org.junit.runner.RunWith

@RunWith(AndroidJUnit4::class)
class VoskOfflineSmokeTest {

    @Test
    fun installsModelAndRecognizesPersianRecordingOnDevice() {
        val context = InstrumentationRegistry.getInstrumentation().targetContext
        val installer = VoskModelInstaller(context)
        val modelInstallation = installer.install { percent, message ->
            Log.i(TAG, "INSTALL $percent% $message")
        }
        val engine: SpeechRecognizerEngine = VoskSpeechRecognizerEngine(installer)
        val memorySampler = MemoryPeakSampler(context)

        try {
            memorySampler.start()
            val modelInitMs = engine.initialize()
            val sample = modelInstallation.directory.resolve("test/test.wav")
            val result = engine.recognize(sample) {}
            val peakPssKb = memorySampler.stop()

            Log.i(
                TAG,
                "RESULT model=${VoskModelInstaller.MODEL_NAME} " +
                    "archiveBytes=${modelInstallation.archiveSizeBytes} " +
                    "installedBytes=${modelInstallation.installedSizeBytes} " +
                    "sample=${sample.name} recognizedChars=${result.text.length} " +
                    "modelInitMs=$modelInitMs " +
                    "transcriptionMs=${result.processingTimeMs} " +
                    "audioDurationMs=${result.audioDurationMs} " +
                    "peakProcessPssKb=$peakPssKb"
            )

            assertTrue("Vosk model did not initialize", modelInitMs >= 0L)
            assertTrue("Bundled Persian test recording is missing", sample.isFile)
            assertTrue("The Persian test recording is empty", result.audioDurationMs > 0L)
            assertTrue("Vosk returned no transcript", result.text.isNotBlank())
        } finally {
            memorySampler.close()
            engine.release()
        }
    }

    companion object {
        private const val TAG = "VoskOfflineSmokeTest"
    }
}
