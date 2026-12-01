package ir.callbell.voicetest

import android.util.Log
import org.json.JSONObject
import java.io.BufferedOutputStream
import java.io.File
import java.io.IOException
import java.net.HttpURLConnection
import java.net.URL
import java.util.UUID

/**
 * Thin HTTP client for the garcon.pro ASR microservice (multipart WAV upload).
 * Follows the HttpURLConnection style of [VoskModelInstaller]: no extra dependency.
 */
class WhisperServerAsrClient(
    val endpoint: AsrServerConfig.Endpoint,
    private val connectTimeoutMs: Int = 10_000,
    private val readTimeoutMs: Int = 60_000
) {
    data class Transcription(
        val text: String,
        val language: String,
        val durationMs: Long,
        val serverProcessingMs: Long,
        val model: String
    )

    fun healthCheck(): Boolean {
        val normalized = endpoint.url.trim().removeSuffix("/")
        val healthUrl = if (normalized.endsWith("/v1/transcribe")) {
            normalized.removeSuffix("/v1/transcribe") + "/health"
        } else {
            normalized.substringBeforeLast("/") + "/health"
        }
        val connection = URL(healthUrl).openConnection() as HttpURLConnection
        return try {
            connection.connectTimeout = connectTimeoutMs
            connection.readTimeout = 5_000
            connection.requestMethod = "GET"
            connection.connect()
            connection.responseCode == HttpURLConnection.HTTP_OK
        } finally {
            connection.disconnect()
        }
    }

    fun transcribe(audioFile: File): Transcription {
        if (!endpoint.isUsable()) {
            throw IllegalStateException("نشانی یا توکن سرور ASR تنظیم نشده است.")
        }
        if (!audioFile.isFile) {
            throw IllegalStateException("فایل صوتی برای ارسال یافت نشد.")
        }
        val boundary = "garcon-asr-${UUID.randomUUID()}"
        val connection = URL(endpoint.url).openConnection() as HttpURLConnection
        try {
            connection.connectTimeout = connectTimeoutMs
            connection.readTimeout = readTimeoutMs
            connection.requestMethod = "POST"
            connection.doOutput = true
            connection.setRequestProperty("Content-Type", "multipart/form-data; boundary=$boundary")
            connection.setRequestProperty("X-ASR-Token", endpoint.token)

            BufferedOutputStream(connection.outputStream).use { output ->
                writeMultipartField(output, boundary, "audio", audioFile)
                output.write("--$boundary--\r\n".toByteArray(Charsets.US_ASCII))
            }

            val status = connection.responseCode
            val body = (if (status in 200..299) connection.inputStream else connection.errorStream)
                ?.bufferedReader(Charsets.UTF_8)?.use { it.readText() }
                .orEmpty()
            if (status != HttpURLConnection.HTTP_OK) {
                throw IOException("سرور ASR پاسخ HTTP $status داد: ${errorDetail(body, status)}")
            }
            val json = JSONObject(body)
            return Transcription(
                text = json.optString("text").trim(),
                language = json.optString("language", "fa"),
                durationMs = json.optLong("duration_ms", 0L),
                serverProcessingMs = json.optLong("processing_ms", 0L),
                model = json.optString("model", "small")
            )
        } catch (e: IOException) {
            Log.w(TAG, "ASR upload failed", e)
            throw e
        } finally {
            connection.disconnect()
        }
    }

    private fun writeMultipartField(
        output: BufferedOutputStream,
        boundary: String,
        name: String,
        file: File
    ) {
        output.write("--$boundary\r\n".toByteArray(Charsets.US_ASCII))
        output.write(
            "Content-Disposition: form-data; name=\"$name\"; filename=\"${file.name}\"\r\n"
                .toByteArray(Charsets.US_ASCII)
        )
        output.write("Content-Type: audio/wav\r\n\r\n".toByteArray(Charsets.US_ASCII))
        file.inputStream().use { input -> input.copyTo(output, DEFAULT_BUFFER_SIZE) }
        output.write("\r\n".toByteArray(Charsets.US_ASCII))
    }

    private fun errorDetail(body: String, status: Int): String = try {
        JSONObject(body).optString("detail").ifBlank { "HTTP $status" }
    } catch (_: Exception) {
        body.take(120).ifBlank { "HTTP $status" }
    }

    companion object {
        private const val TAG = "WhisperAsrClient"
    }
}
