package ir.callbell.voicetest

import org.junit.Assert.assertEquals
import org.junit.Test

class SessionCallbackContractTest {
    @Test
    fun recordingCallbacksCarryTheSessionCapturedForThatRecording() {
        val listener = VoiceTestService.RecordingListener::class.java
        val callbackNames = setOf(
            "onStatus",
            "onRecordingStarted",
            "onRecordingFinished",
            "onRecordingError"
        )

        listener.methods
            .filter { it.name in callbackNames }
            .forEach { callback ->
                assertEquals(
                    "${callback.name} must receive the captured session ID",
                    String::class.java,
                    callback.parameterTypes.firstOrNull()
                )
                assertEquals(
                    "${callback.name} must receive the recording generation ID",
                    String::class.java,
                    callback.parameterTypes.getOrNull(1)
                )
            }
    }
}
