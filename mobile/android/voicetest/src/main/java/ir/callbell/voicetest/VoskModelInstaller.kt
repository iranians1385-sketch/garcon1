package ir.callbell.voicetest

import android.content.Context
import java.io.BufferedInputStream
import java.io.BufferedOutputStream
import java.io.File
import java.io.FileInputStream
import java.io.FileOutputStream
import java.net.HttpURLConnection
import java.net.URL
import java.security.MessageDigest
import java.util.zip.ZipInputStream

data class InstalledVoskModel(
    val directory: File,
    val archiveSizeBytes: Long,
    val installedSizeBytes: Long
)

class VoskModelInstaller(context: Context) {
    private val appContext = context.applicationContext
    private val modelRoot = File(appContext.filesDir, "asr-models")
    private val modelDirectory = File(modelRoot, MODEL_NAME)

    fun installedModel(): InstalledVoskModel? {
        if (!isValidModel(modelDirectory)) return null
        return InstalledVoskModel(
            modelDirectory,
            MODEL_ARCHIVE_SIZE_BYTES,
            directorySize(modelDirectory)
        )
    }

    fun install(onProgress: (Int, String) -> Unit): InstalledVoskModel {
        installedModel()?.let { return it }

        if (!modelRoot.exists() && !modelRoot.mkdirs()) {
            throw IllegalStateException("ساخت پوشهٔ خصوصی مدل ناموفق بود.")
        }
        val requiredBytes = MODEL_MINIMUM_FREE_SPACE_BYTES
        if (modelRoot.usableSpace < requiredBytes) {
            throw IllegalStateException("فضای خالی کافی برای دریافت و نصب مدل وجود ندارد.")
        }

        val archive = File(appContext.cacheDir, "$MODEL_NAME.zip.part")
        val staging = File(modelRoot, ".$MODEL_NAME-staging")
        archive.delete()
        staging.deleteRecursively()
        staging.mkdirs()

        try {
            downloadArchive(archive, onProgress)
            verifyArchive(archive)
            extractArchive(archive, staging, onProgress)

            val extractedModel = File(staging, MODEL_NAME)
            if (!isValidModel(extractedModel)) {
                throw IllegalStateException("فایل‌های مدل پس از استخراج کامل یا معتبر نیستند.")
            }

            modelDirectory.deleteRecursively()
            if (!extractedModel.renameTo(modelDirectory)) {
                throw IllegalStateException("انتقال مدل به فضای نصب ناموفق بود.")
            }
            onProgress(100, "مدل آفلاین نصب شد.")
            return InstalledVoskModel(
                modelDirectory,
                archive.length().takeIf { it > 0L } ?: MODEL_ARCHIVE_SIZE_BYTES,
                directorySize(modelDirectory)
            )
        } finally {
            archive.delete()
            staging.deleteRecursively()
        }
    }

    private fun downloadArchive(archive: File, onProgress: (Int, String) -> Unit) {
        val connection = URL(MODEL_URL).openConnection() as HttpURLConnection
        connection.connectTimeout = 20_000
        connection.readTimeout = 60_000
        connection.instanceFollowRedirects = true
        try {
            connection.connect()
            if (connection.responseCode != HttpURLConnection.HTTP_OK) {
                throw IllegalStateException("دریافت مدل ناموفق بود (HTTP ${connection.responseCode}).")
            }

            val digest = MessageDigest.getInstance("SHA-256")
            val totalBytes = connection.contentLengthLong
            var downloadedBytes = 0L
            var lastReportedPercent = -1
            BufferedInputStream(connection.inputStream).use { input ->
                BufferedOutputStream(FileOutputStream(archive)).use { output ->
                    val buffer = ByteArray(DEFAULT_BUFFER_SIZE)
                    while (true) {
                        val read = input.read(buffer)
                        if (read < 0) break
                        digest.update(buffer, 0, read)
                        output.write(buffer, 0, read)
                        downloadedBytes += read
                        val percent = if (totalBytes > 0L) {
                            ((downloadedBytes * 85L) / totalBytes).toInt().coerceIn(0, 85)
                        } else {
                            ((downloadedBytes * 85L) / MODEL_ARCHIVE_SIZE_BYTES)
                                .toInt().coerceIn(0, 85)
                        }
                        if (percent != lastReportedPercent) {
                            onProgress(
                                percent,
                                "دریافت مدل: ${formatMegabytes(downloadedBytes)} / " +
                                    "${formatMegabytes(totalBytes.takeIf { it > 0 } ?: MODEL_ARCHIVE_SIZE_BYTES)} MB"
                            )
                            lastReportedPercent = percent
                        }
                    }
                }
            }
            val actualHash = digest.digest().joinToString("") { "%02x".format(it) }
            if (downloadedBytes != MODEL_ARCHIVE_SIZE_BYTES || actualHash != MODEL_ARCHIVE_SHA256) {
                throw IllegalStateException(
                    "اعتبارسنجی فایل مدل ناموفق بود؛ فایل ناقص یا تغییرکرده است."
                )
            }
        } finally {
            connection.disconnect()
        }
    }

    private fun verifyArchive(archive: File) {
        if (!archive.isFile || archive.length() != MODEL_ARCHIVE_SIZE_BYTES) {
            throw IllegalStateException("اندازهٔ فایل مدل با نسخهٔ رسمی مطابقت ندارد.")
        }
    }

    private fun extractArchive(
        archive: File,
        staging: File,
        onProgress: (Int, String) -> Unit
    ) {
        val canonicalStaging = staging.canonicalFile
        var extractedBytes = 0L
        var totalUncompressedBytes = 0L
        var entryCount = 0
        var lastReportedPercent = -1

        ZipInputStream(BufferedInputStream(FileInputStream(archive))).use { zip ->
            while (true) {
                val entry = zip.nextEntry ?: break
                entryCount++
                if (entryCount > MAX_ARCHIVE_ENTRIES) {
                    throw IllegalStateException("تعداد فایل‌های آرشیو مدل غیرمنتظره است.")
                }
                val normalizedName = entry.name.replace('\\', '/')
                if (!normalizedName.startsWith("$MODEL_NAME/") ||
                    normalizedName.split('/').any { it == ".." } ||
                    normalizedName.startsWith("/")
                ) {
                    throw IllegalStateException("مسیر نامعتبر در آرشیو مدل.")
                }

                val output = File(staging, normalizedName).canonicalFile
                if (!output.path.startsWith(canonicalStaging.path + File.separator)) {
                    throw IllegalStateException("مسیر استخراج مدل از پوشهٔ مقصد خارج می‌شود.")
                }
                if (entry.isDirectory) {
                    if (!output.exists() && !output.mkdirs()) {
                        throw IllegalStateException("ساخت پوشهٔ مدل ناموفق بود.")
                    }
                } else {
                    output.parentFile?.let {
                        if (!it.exists() && !it.mkdirs()) {
                            throw IllegalStateException("ساخت پوشهٔ مدل ناموفق بود.")
                        }
                    }
                    BufferedOutputStream(FileOutputStream(output)).use { fileOutput ->
                        val buffer = ByteArray(DEFAULT_BUFFER_SIZE)
                        while (true) {
                            val read = zip.read(buffer)
                            if (read < 0) break
                            extractedBytes += read
                            totalUncompressedBytes += read
                            if (totalUncompressedBytes > MODEL_UNPACKED_LIMIT_BYTES) {
                                throw IllegalStateException("اندازهٔ استخراج مدل از حد مجاز بیشتر است.")
                            }
                            fileOutput.write(buffer, 0, read)
                        }
                    }
                }
                val entrySize = entry.size
                if (entrySize > 0L) {
                    val percent = (85 + (extractedBytes * 14L / MODEL_UNPACKED_LIMIT_BYTES))
                        .toInt().coerceIn(85, 99)
                    if (percent != lastReportedPercent) {
                        onProgress(percent, "استخراج مدل: ${formatMegabytes(extractedBytes)} MB")
                        lastReportedPercent = percent
                    }
                }
                zip.closeEntry()
            }
        }
    }

    private fun isValidModel(directory: File): Boolean =
        File(directory, "am/final.mdl").isFile &&
            File(directory, "conf/model.conf").isFile &&
            File(directory, "graph/HCLr.fst").isFile

    private fun directorySize(directory: File): Long =
        directory.walkTopDown().filter { it.isFile }.sumOf { it.length() }

    private fun formatMegabytes(bytes: Long): String =
        "%.1f".format(java.util.Locale.US, bytes / (1024.0 * 1024.0))

    companion object {
        const val MODEL_NAME = "vosk-model-small-fa-0.42"
        const val MODEL_URL =
            "https://alphacephei.com/vosk/models/vosk-model-small-fa-0.42.zip"
        const val MODEL_ARCHIVE_SIZE_BYTES = 53_431_220L
        const val MODEL_ARCHIVE_SHA256 =
            "977cb5faa538f3a835ccfd35f5f6d8284b5c450b89c700b9bd4736b66536ad46"
        private const val MODEL_UNPACKED_LIMIT_BYTES = 250L * 1024 * 1024
        private const val MODEL_MINIMUM_FREE_SPACE_BYTES = 180L * 1024 * 1024
        private const val MAX_ARCHIVE_ENTRIES = 1_000
    }
}
