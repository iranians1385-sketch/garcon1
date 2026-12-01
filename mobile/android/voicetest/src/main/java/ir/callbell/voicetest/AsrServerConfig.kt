package ir.callbell.voicetest

import android.content.Context

/**
 * Endpoint + shared token for the garcon.pro Whisper ASR service.
 * Values are editable from the benchmark UI so a staging server can be
 * tested without a new build; they persist in shared preferences.
 */
class AsrServerConfig(context: Context) {
    private val preferences = context.getSharedPreferences("asr_server", Context.MODE_PRIVATE)

    data class Endpoint(val url: String, val token: String) {
        fun isUsable(): Boolean = url.startsWith("https://") && token.isNotBlank()
    }

    fun load(): Endpoint = Endpoint(
        url = preferences.getString(KEY_URL, DEFAULT_URL) ?: DEFAULT_URL,
        token = preferences.getString(KEY_TOKEN, "") ?: ""
    )

    fun save(url: String, token: String) {
        preferences.edit()
            .putString(KEY_URL, url.trim().takeIf { it.isNotBlank() } ?: DEFAULT_URL)
            .putString(KEY_TOKEN, token.trim())
            .apply()
    }

    companion object {
        const val DEFAULT_URL = "https://garcon.pro/asr/v1/transcribe"
        const val DEFAULT_HEALTH_URL = "https://garcon.pro/asr/health"
        private const val KEY_URL = "url"
        private const val KEY_TOKEN = "token"
    }
}
