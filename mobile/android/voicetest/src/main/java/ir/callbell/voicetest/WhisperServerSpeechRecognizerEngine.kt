package ir.callbell.voicetest

import android.os.SystemClock
import java.io.File

/**
 * Server-side Whisper engine for the benchmark app. Audio is uploaded to the
 * garcon.pro ASR service; [processingTimeMs] therefore measures the full
 * end-to-end round trip (upload + server decoding), which is the latency the
 * waiter would actually feel.
 */
class WhisperServerSpeechRecognizerEngine(
    private val clientProvider: () -> WhisperServerAsrClient
) : SpeechRecognizerEngine {
    private var endpointUsable = false

    override val id = "whisper-server-small-fa"
    override val displayName = "Whisper سروری (garcon.pro)"
    override val license = "MIT (faster-whisper)"

    override fun initialize(): Long {
        val started = SystemClock.elapsedRealtime()
        if (!clientProvider().endpoint.isUsable()) {
            throw IllegalStateException("نشانی یا توکن سرور ASR تنظیم نشده است.")
        }
        endpointUsable = true
        return SystemClock.elapsedRealtime() - started
    }

    override fun recognize(
        audioFile: File,
        onPartialResult: (String) -> Unit
    ): SpeechRecognitionResult {
        if (!endpointUsable) initialize()
        onPartialResult("در حال ارسال صدا به سرور…")
        val started = SystemClock.elapsedRealtime()
        val transcription = clientProvider().transcribe(audioFile)
        onPartialResult("پاسخ سرور دریافت شد؛ در حال نمایش…")
        val roundTripMs = SystemClock.elapsedRealtime() - started
        return SpeechRecognitionResult(
            text = transcription.text,
            processingTimeMs = roundTripMs,
            audioDurationMs = if (transcription.durationMs > 0L) {
                transcription.durationMs
            } else {
                wavDurationMs(audioFile)
            }
        )
    }

    override fun reset() = Unit

    override fun release() {
        endpointUsable = false
    }

    /** Local fallback so RTF stays meaningful even if the server omits duration. */
    private fun wavDurationMs(audioFile: File): Long {
        // WAV header: byte rate (int at offset 28) gives bytes-per-second.
        return audioFile.inputStream().use { input ->
            val header = ByteArray(44)
            if (input.read(header) < 44) return@use 0L
            val byteRate = (header[28].toInt() and 0xFF) or
                ((header[29].toInt() and 0xFF) shl 8) or
                ((header[30].toInt() and 0xFF) shl 16) or
                ((header[31].toInt() and 0xFF) shl 24)
            if (byteRate <= 0) 0L else (audioFile.length() - 44) * 1000L / byteRate
        }
    }
}
