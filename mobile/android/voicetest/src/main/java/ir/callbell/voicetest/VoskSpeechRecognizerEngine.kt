package ir.callbell.voicetest

import android.os.SystemClock
import android.util.Log
import org.json.JSONObject
import org.vosk.Model
import org.vosk.Recognizer
import java.io.File
import java.io.RandomAccessFile

class VoskSpeechRecognizerEngine(
    private val installer: VoskModelInstaller
) : SpeechRecognizerEngine {
    companion object {
        private const val TAG = "VoiceTestVosk"
        private const val MIN_SAMPLE_RATE = 8_000L
        private const val MAX_SAMPLE_RATE = 48_000L
        private const val BYTES_PER_SAMPLE = 2
        private const val PCM_FORMAT = 1
        private const val WAV_HEADER_MIN_SIZE = 44L
        private const val PARTIAL_UPDATE_INTERVAL_MS = 250L
    }

    private data class PcmWavData(
        val offset: Long,
        val length: Long,
        val sampleRate: Int
    )

    override val id = "vosk-small-fa-0.42"
    override val displayName = "Vosk فارسی (small-fa-0.42)"
    override val license = "Apache-2.0"

    private var model: Model? = null
    private var recognizer: Recognizer? = null
    private var initializationTimeMs = 0L

    override fun initialize(): Long {
        if (model != null) return initializationTimeMs
        val installed = installer.installedModel()
            ?: throw IllegalStateException("ابتدا مدل آفلاین Vosk را نصب کنید.")
        val start = SystemClock.elapsedRealtime()
        model = Model(installed.directory.absolutePath)
        initializationTimeMs = SystemClock.elapsedRealtime() - start
        Log.i(TAG, "Vosk model initialized in ${initializationTimeMs}ms")
        return initializationTimeMs
    }

    override fun recognize(
        audioFile: File,
        onPartialResult: (String) -> Unit
    ): SpeechRecognitionResult {
        val activeModel = model ?: throw IllegalStateException("مدل Vosk مقداردهی نشده است.")
        reset()
        val start = SystemClock.elapsedRealtime()
        var activeRecognizer: Recognizer? = null
        var chunkCount = 0
        var finalizedSegmentCount = 0
        var partialUpdateCount = 0
        try {
            val (wavData, audioDataBytes) = RandomAccessFile(audioFile, "r").use { input ->
                val wavData = findPcmData(input)
                val createdRecognizer = Recognizer(activeModel, wavData.sampleRate.toFloat())
                activeRecognizer = createdRecognizer
                recognizer = createdRecognizer
                input.seek(wavData.offset)
                require(wavData.length > 0 && wavData.length % BYTES_PER_SAMPLE == 0L) {
                    "فایل ضبط‌شده صدای PCM ندارد."
                }
                Log.i(
                    TAG,
                    "Vosk recognizer ready: sampleRate=${wavData.sampleRate}, channels=1, " +
                        "encoding=PCM16, pcmBytes=${wavData.length}"
                )
                val buffer = ByteArray(8_192)
                var partialUpdateAt = start
                var audioDataBytes = 0L
                while (audioDataBytes < wavData.length) {
                    val remaining = wavData.length - audioDataBytes
                    val read = input.read(buffer, 0, minOf(buffer.size.toLong(), remaining).toInt())
                    if (read < 0) break
                    audioDataBytes += read
                    chunkCount++
                    if (createdRecognizer.acceptWaveForm(buffer, read)) {
                        finalizedSegmentCount++
                    }
                    val now = SystemClock.elapsedRealtime()
                    if (now - partialUpdateAt >= PARTIAL_UPDATE_INTERVAL_MS) {
                        val partial = JSONObject(createdRecognizer.partialResult)
                            .optString("partial")
                        if (partial.isNotBlank()) {
                            partialUpdateCount++
                            onPartialResult(partial)
                        }
                        partialUpdateAt = now
                    }
                }
                Pair(wavData, audioDataBytes)
            }
            require(audioDataBytes == wavData.length && audioDataBytes % BYTES_PER_SAMPLE == 0L) {
                "اطلاعات صوتی فایل WAV کامل یا هم‌تراز نیست."
            }
            val text = JSONObject(
                activeRecognizer?.finalResult
                    ?: throw IllegalStateException("تشخیص‌گر Vosk آماده نیست.")
            ).optString("text").trim()
            Log.i(
                TAG,
                "Vosk finalized: chunks=$chunkCount, finalizedSegments=$finalizedSegmentCount, " +
                    "partialUpdates=$partialUpdateCount, transcriptChars=${text.length}, " +
                    "pcmBytes=$audioDataBytes"
            )
            val durationMs =
                audioDataBytes * 1_000L / (wavData.sampleRate * BYTES_PER_SAMPLE)
            return SpeechRecognitionResult(
                text = text,
                processingTimeMs = SystemClock.elapsedRealtime() - start,
                audioDurationMs = durationMs
            )
        } catch (e: Exception) {
            Log.e(TAG, "Vosk recognition failed", e)
            throw e
        } finally {
            activeRecognizer?.close()
            recognizer = null
        }
    }

    override fun reset() {
        recognizer?.reset()
        recognizer?.close()
        recognizer = null
    }

    override fun release() {
        reset()
        model?.close()
        model = null
        initializationTimeMs = 0L
    }

    private fun findPcmData(input: RandomAccessFile): PcmWavData {
        require(input.length() >= WAV_HEADER_MIN_SIZE) { "فایل WAV ناقص یا خالی است." }
        require(readAscii(input, 0, 4) == "RIFF" && readAscii(input, 8, 4) == "WAVE") {
            "فایل ضبط‌شده قالب WAV معتبری ندارد."
        }

        var offset = 12L
        var sampleRate: Int? = null
        var dataChunk: Pair<Long, Long>? = null
        while (offset + 8 <= input.length()) {
            val chunkId = readAscii(input, offset, 4)
            val chunkSize = readUInt32(input, offset + 4)
            val dataOffset = offset + 8
            if (dataOffset + chunkSize > input.length()) {
                throw IllegalArgumentException("اطلاعات فایل WAV ناقص است.")
            }
            if (chunkId == "fmt ") {
                require(chunkSize >= 16) { "هدر WAV نامعتبر است." }
                val format = readUInt16(input, dataOffset)
                val channels = readUInt16(input, dataOffset + 2)
                val wavSampleRate = readUInt32(input, dataOffset + 4)
                val bitsPerSample = readUInt16(input, dataOffset + 14)
                require(format == PCM_FORMAT && channels == 1 && bitsPerSample == 16) {
                    "فایل باید PCM تک‌کاناله و ۱۶ بیت باشد."
                }
                require(wavSampleRate in MIN_SAMPLE_RATE..MAX_SAMPLE_RATE) {
                    "نرخ نمونه‌برداری WAV پشتیبانی نمی‌شود."
                }
                sampleRate = wavSampleRate.toInt()
            } else if (chunkId == "data") {
                dataChunk = Pair(dataOffset, chunkSize)
            }
            offset = dataOffset + chunkSize + (chunkSize and 1L)
        }
        val pcmSampleRate = sampleRate
            ?: throw IllegalArgumentException("تنظیمات PCM در فایل WAV پیدا نشد.")
        val pcmData = dataChunk
            ?: throw IllegalArgumentException("بخش صوتی در فایل WAV پیدا نشد.")
        return PcmWavData(pcmData.first, pcmData.second, pcmSampleRate)
    }

    private fun readAscii(input: RandomAccessFile, offset: Long, length: Int): String {
        val bytes = ByteArray(length)
        input.seek(offset)
        input.readFully(bytes)
        return String(bytes, Charsets.US_ASCII)
    }

    private fun readUInt16(input: RandomAccessFile, offset: Long): Int {
        input.seek(offset)
        return input.readUnsignedByte() or (input.readUnsignedByte() shl 8)
    }

    private fun readUInt32(input: RandomAccessFile, offset: Long): Long {
        val low = readUInt16(input, offset).toLong()
        val high = readUInt16(input, offset + 2).toLong()
        return low or (high shl 16)
    }


}
