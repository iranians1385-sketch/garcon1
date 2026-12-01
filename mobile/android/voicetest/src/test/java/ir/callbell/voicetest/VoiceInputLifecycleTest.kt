package ir.callbell.voicetest

import java.io.File
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class VoiceInputLifecycleTest {
    @Test
    fun startingConversationOnlyWaitsForInputAndDoesNotClaimRecording() {
        val lifecycle = VoiceInputLifecycle()

        lifecycle.startSession("session-a")

        assertEquals(VoiceInputState.WAITING, lifecycle.state)
    }

    @Test
    fun completedRecordingWithPcmRequestsRecognitionExactlyOnce() {
        val lifecycle = recordingLifecycle()

        val completion = lifecycle.recordingFinished(
            "session-a",
            "recording-a",
            AudioCaptureMetrics(sampleCount = 16_000, peakAmplitude = 2_500, rmsAmplitude = 900.0)
        )
        val engine = FakeSpeechRecognizerEngine()
        val audioFile = File("recording-a.wav")
        val recognition = if (completion == RecordingCompletion.TRANSCRIBE) {
            engine.recognize(audioFile) {}
        } else {
            null
        }

        assertEquals(RecordingCompletion.TRANSCRIBE, completion)
        assertEquals(1, engine.recognizeCalls)
        assertEquals(audioFile, engine.lastFile)
        assertEquals("یک پیتزا مخصوص", recognition?.text)
        assertEquals(VoiceInputState.TRANSCRIBING, lifecycle.state)
    }

    @Test
    fun emptyAndSilentAudioAreRejectedWithAnErrorState() {
        listOf(
            AudioCaptureMetrics(sampleCount = 0, peakAmplitude = 0, rmsAmplitude = 0.0),
            AudioCaptureMetrics(sampleCount = 16_000, peakAmplitude = 0, rmsAmplitude = 0.0)
        ).forEach { metrics ->
            val lifecycle = recordingLifecycle()

            assertEquals(
                RecordingCompletion.SILENT,
                lifecycle.recordingFinished("session-a", "recording-a", metrics)
            )
            assertEquals(VoiceInputState.ERROR, lifecycle.state)
        }
    }

    @Test
    fun finalTranscriptIsDeliveredToConversationWithItsSessionId() {
        val lifecycle = recordingLifecycle()
        lifecycle.recordingFinished(
            "session-a",
            "recording-a",
            AudioCaptureMetrics(16_000, 2_500, 900.0)
        )
        var received: Pair<String, String>? = null

        val delivery = lifecycle.deliverTranscript("session-a", "recording-a", "یک پیتزا") {
                transcript, sessionId ->
            received = transcript to sessionId
            "processed"
        }

        assertEquals(TranscriptDelivery.Delivered("processed"), delivery)
        assertEquals("یک پیتزا" to "session-a", received)
        assertEquals(VoiceInputState.TRANSCRIPT_RECEIVED, lifecycle.state)
    }

    @Test
    fun recognizedVoiceTranscriptReachesConversationEngineWithoutExecutingBeforeConfirmation() {
        val assistant = ConversationalAssistant()
        val sessionId = assistant.startSession(1_000)
        val lifecycle = VoiceInputLifecycle()
        lifecycle.startSession(sessionId)
        lifecycle.requestRecording(sessionId, "recording-a")
        lifecycle.recordingStarted(sessionId, "recording-a")
        lifecycle.recordingFinished(
            sessionId,
            "recording-a",
            AudioCaptureMetrics(16_000, 2_500, 900.0)
        )

        val delivery = lifecycle.deliverTranscript(
            sessionId,
            "recording-a",
            "یک پیتزا مخصوص برای میز پنج"
        ) { transcript, expectedSession ->
            assistant.processTranscript(transcript, expectedSession, 2_000)
        }

        val turn = (delivery as TranscriptDelivery.Delivered).result
        assertEquals(ConversationState.CONFIRMING, turn.state)
        assertTrue(turn.response.contains("ثبت کنم"))
        assertTrue(assistant.orderSummaries().none { it.contains("پیتزا مخصوص") })
    }

    @Test
    fun blankFinalTranscriptAndAsrErrorAreVisibleAsFailure() {
        val blankLifecycle = recordingLifecycle()
        blankLifecycle.recordingFinished(
            "session-a",
            "recording-a",
            AudioCaptureMetrics(16_000, 2_500, 900.0)
        )
        var submitted = false
        val delivery = blankLifecycle.deliverTranscript("session-a", "recording-a", "   ") { _, _ ->
            submitted = true
        }

        assertEquals(TranscriptDelivery.Empty, delivery)
        assertFalse(submitted)
        assertEquals(VoiceInputState.ERROR, blankLifecycle.state)

        val errorLifecycle = recordingLifecycle()
        assertTrue(errorLifecycle.recordingFailed("session-a", "recording-a"))
        assertEquals(VoiceInputState.ERROR, errorLifecycle.state)
    }

    @Test
    fun permissionDenialLeavesSessionActiveButMarksVoiceInputError() {
        val lifecycle = VoiceInputLifecycle()
        lifecycle.startSession("session-a")

        assertTrue(lifecycle.permissionDenied("session-a"))
        assertEquals(VoiceInputState.ERROR, lifecycle.state)
        assertTrue(lifecycle.isSessionCurrent("session-a"))
    }

    @Test
    fun callbacksFromOldRecordingOrSessionCannotChangeCurrentState() {
        val lifecycle = recordingLifecycle()
        lifecycle.startSession("session-b")
        lifecycle.requestRecording("session-b", "recording-b")
        lifecycle.recordingStarted("session-b", "recording-b")

        assertFalse(lifecycle.recordingFailed("session-a", "recording-a"))
        assertEquals(
            RecordingCompletion.STALE,
            lifecycle.recordingFinished(
                "session-a",
                "recording-a",
                AudioCaptureMetrics(16_000, 2_500, 900.0)
            )
        )
        assertEquals(VoiceInputState.RECORDING, lifecycle.state)
        assertTrue(lifecycle.isCurrentRecording("session-b", "recording-b"))
    }

    @Test
    fun staleAsrFinalAndErrorCallbacksCannotAffectNewSession() {
        val lifecycle = recordingLifecycle()
        lifecycle.recordingFinished(
            "session-a",
            "recording-a",
            AudioCaptureMetrics(16_000, 2_500, 900.0)
        )
        lifecycle.startSession("session-b")
        lifecycle.requestRecording("session-b", "recording-b")
        lifecycle.recordingStarted("session-b", "recording-b")
        var submitted = false

        val delivery = lifecycle.deliverTranscript("session-a", "recording-a", "پیتزا") { _, _ ->
            submitted = true
        }
        val staleErrorAccepted = lifecycle.recognitionFailed("session-a", "recording-a")

        assertEquals(TranscriptDelivery.Stale, delivery)
        assertFalse(submitted)
        assertFalse(staleErrorAccepted)
        assertEquals(VoiceInputState.RECORDING, lifecycle.state)
    }

    @Test
    fun partialTranscriptIsAcceptedOnlyForCurrentTranscribingRecording() {
        val lifecycle = recordingLifecycle()
        lifecycle.recordingFinished(
            "session-a",
            "recording-a",
            AudioCaptureMetrics(16_000, 2_500, 900.0)
        )
        val partials = mutableListOf<String>()
        assertTrue(
            lifecycle.deliverPartial("session-a", "recording-a", "یک پیتزا", partials::add)
        )

        lifecycle.startSession("session-b")
        lifecycle.requestRecording("session-b", "recording-b")
        lifecycle.recordingStarted("session-b", "recording-b")
        assertFalse(
            lifecycle.deliverPartial("session-a", "recording-a", "میز پنج", partials::add)
        )
        assertEquals(listOf("یک پیتزا"), partials)
        assertEquals(VoiceInputState.RECORDING, lifecycle.state)
    }

    @Test
    fun textTranscriptStillUsesConversationEngineWithoutRecording() {
        val assistant = ConversationalAssistant()
        val sessionId = assistant.startSession(1_000)

        val turn = assistant.processTranscript("برای میز پنج یه نوشابه اضافه کن", sessionId, 2_000)

        assertEquals(IntentType.ADD_ITEM, turn.parserResult.intents.single().type)
        assertEquals(ConversationState.CONFIRMING, turn.state)
        assertTrue(assistant.orderSummaries().any { it.contains("نوشابه") }.not())
    }

    @Test
    fun closingAudioRecordResourceStopsAndReleasesItOnlyOnce() {
        var stopCalls = 0
        var releaseCalls = 0
        val resource = AudioRecordLease(
            stopIfRecording = { stopCalls++ },
            release = { releaseCalls++ }
        )

        resource.close()
        resource.close()

        assertEquals(1, stopCalls)
        assertEquals(1, releaseCalls)
    }

    private fun recordingLifecycle(): VoiceInputLifecycle =
        VoiceInputLifecycle().apply {
            startSession("session-a")
            assertTrue(requestRecording("session-a", "recording-a"))
            assertTrue(recordingStarted("session-a", "recording-a"))
        }

    private class FakeSpeechRecognizerEngine : SpeechRecognizerEngine {
        var recognizeCalls = 0
        var lastFile: File? = null

        override val id = "test"
        override val displayName = "Fake ASR"
        override val license = "test"

        override fun initialize() = 0L

        override fun recognize(
            audioFile: File,
            onPartialResult: (String) -> Unit
        ): SpeechRecognitionResult {
            recognizeCalls++
            lastFile = audioFile
            return SpeechRecognitionResult("یک پیتزا مخصوص", 1, 1_000)
        }

        override fun reset() = Unit

        override fun release() = Unit
    }
}
