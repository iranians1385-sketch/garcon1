package ir.callbell.voicetest

import java.util.concurrent.atomic.AtomicBoolean

enum class VoiceInputState {
    INACTIVE,
    WAITING,
    STARTING,
    RECORDING,
    TRANSCRIBING,
    TRANSCRIPT_RECEIVED,
    ERROR
}

data class AudioCaptureMetrics(
    val sampleCount: Long,
    val peakAmplitude: Int,
    val rmsAmplitude: Double
)

enum class RecordingCompletion {
    TRANSCRIBE,
    SILENT,
    STALE
}

sealed class TranscriptDelivery<out T> {
    data class Delivered<T>(val result: T) : TranscriptDelivery<T>()
    object Empty : TranscriptDelivery<Nothing>()
    object Stale : TranscriptDelivery<Nothing>()
}

class VoiceInputLifecycle(
    private val silenceRmsThreshold: Double = 80.0
) {
    @Volatile
    var state: VoiceInputState = VoiceInputState.INACTIVE
        private set

    private var sessionId: String? = null
    private var recordingId: String? = null

    @Synchronized
    fun startSession(newSessionId: String) {
        require(newSessionId.isNotBlank())
        sessionId = newSessionId
        recordingId = null
        state = VoiceInputState.WAITING
    }

    @Synchronized
    fun endSession() {
        sessionId = null
        recordingId = null
        state = VoiceInputState.INACTIVE
    }

    @Synchronized
    fun requestRecording(expectedSessionId: String, newRecordingId: String): Boolean {
        if (!isSessionCurrent(expectedSessionId) || newRecordingId.isBlank()) return false
        if (state !in setOf(
                VoiceInputState.WAITING,
                VoiceInputState.TRANSCRIPT_RECEIVED,
                VoiceInputState.ERROR
            )
        ) return false

        recordingId = newRecordingId
        state = VoiceInputState.STARTING
        return true
    }

    @Synchronized
    fun recordingStarted(expectedSessionId: String, expectedRecordingId: String): Boolean {
        if (!isCurrentRecording(expectedSessionId, expectedRecordingId) ||
            state != VoiceInputState.STARTING
        ) return false
        state = VoiceInputState.RECORDING
        return true
    }

    @Synchronized
    fun recordingFinished(
        expectedSessionId: String,
        expectedRecordingId: String,
        metrics: AudioCaptureMetrics
    ): RecordingCompletion {
        if (!isCurrentRecording(expectedSessionId, expectedRecordingId) ||
            state != VoiceInputState.RECORDING
        ) return RecordingCompletion.STALE

        if (metrics.sampleCount <= 0 || metrics.rmsAmplitude < silenceRmsThreshold) {
            state = VoiceInputState.ERROR
            return RecordingCompletion.SILENT
        }

        state = VoiceInputState.TRANSCRIBING
        return RecordingCompletion.TRANSCRIBE
    }

    @Synchronized
    fun recordingFailed(expectedSessionId: String, expectedRecordingId: String): Boolean {
        if (!isCurrentRecording(expectedSessionId, expectedRecordingId) ||
            state !in setOf(VoiceInputState.STARTING, VoiceInputState.RECORDING)
        ) return false
        state = VoiceInputState.ERROR
        return true
    }

    @Synchronized
    fun permissionDenied(expectedSessionId: String): Boolean {
        if (!isSessionCurrent(expectedSessionId)) return false
        state = VoiceInputState.ERROR
        return true
    }

    @Synchronized
    fun beginRecognition(expectedSessionId: String, expectedRecordingId: String): Boolean {
        if (!isSessionCurrent(expectedSessionId) || expectedRecordingId.isBlank()) return false
        if (recordingId != expectedRecordingId) {
            if (state !in setOf(
                    VoiceInputState.WAITING,
                    VoiceInputState.TRANSCRIPT_RECEIVED,
                    VoiceInputState.ERROR
                )
            ) return false
            recordingId = expectedRecordingId
            state = VoiceInputState.TRANSCRIBING
            return true
        }
        if (state == VoiceInputState.TRANSCRIBING) return true
        if (state in setOf(
                VoiceInputState.WAITING,
                VoiceInputState.TRANSCRIPT_RECEIVED,
                VoiceInputState.ERROR
            )
        ) {
            state = VoiceInputState.TRANSCRIBING
            return true
        }
        return false
    }

    @Synchronized
    fun deliverPartial(
        expectedSessionId: String,
        expectedRecordingId: String,
        partial: String,
        updatePartial: (String) -> Unit
    ): Boolean {
        if (!isCurrentRecording(expectedSessionId, expectedRecordingId) ||
            state != VoiceInputState.TRANSCRIBING ||
            partial.isBlank()
        ) return false
        updatePartial(partial)
        return true
    }

    @Synchronized
    fun <T> deliverTranscript(
        expectedSessionId: String,
        expectedRecordingId: String,
        transcript: String,
        processTranscript: (String, String) -> T
    ): TranscriptDelivery<T> {
        if (!isCurrentRecording(expectedSessionId, expectedRecordingId) ||
            state != VoiceInputState.TRANSCRIBING
        ) return TranscriptDelivery.Stale
        if (transcript.isBlank()) {
            state = VoiceInputState.ERROR
            return TranscriptDelivery.Empty
        }

        state = VoiceInputState.TRANSCRIPT_RECEIVED
        return TranscriptDelivery.Delivered(processTranscript(transcript, expectedSessionId))
    }

    @Synchronized
    fun recognitionFailed(expectedSessionId: String, expectedRecordingId: String): Boolean {
        if (!isCurrentRecording(expectedSessionId, expectedRecordingId) ||
            state != VoiceInputState.TRANSCRIBING
        ) return false
        state = VoiceInputState.ERROR
        return true
    }

    @Synchronized
    fun isSessionCurrent(expectedSessionId: String): Boolean =
        sessionId == expectedSessionId && expectedSessionId.isNotBlank()

    @Synchronized
    fun isCurrentRecording(expectedSessionId: String, expectedRecordingId: String): Boolean =
        isSessionCurrent(expectedSessionId) &&
            recordingId == expectedRecordingId &&
            expectedRecordingId.isNotBlank()
}

internal class AudioRecordLease(
    private val stopIfRecording: () -> Unit,
    private val release: () -> Unit
) {
    private val closed = AtomicBoolean(false)

    fun close() {
        if (!closed.compareAndSet(false, true)) return
        try {
            stopIfRecording()
        } finally {
            release()
        }
    }
}
