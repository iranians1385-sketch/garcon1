package ir.callbell.voicetest

import java.io.File

data class SpeechRecognitionResult(
    val text: String,
    val processingTimeMs: Long,
    val audioDurationMs: Long
)

interface SpeechRecognizerEngine {
    val id: String
    val displayName: String
    val license: String

    fun initialize(): Long
    fun recognize(audioFile: File, onPartialResult: (String) -> Unit): SpeechRecognitionResult
    fun reset()
    fun release()
}
