package ir.callbell.voicetest

class PersianTextNormalizer {
    fun normalize(input: String): String {
        val normalized = buildString(input.length) {
            input.forEach { char ->
                when (char) {
                    '\u064A', '\u0649' -> append('\u06CC')
                    '\u0643' -> append('\u06A9')
                    '\u200C', '\u200E', '\u200F', '\uFEFF', '\u0640' -> append(' ')
                    in '\u064B'..'\u065F', '\u0670' -> Unit
                    in '\u06F0'..'\u06F9' -> append(('0'.code + char.code - '\u06F0'.code).toChar())
                    in '\u0660'..'\u0669' -> append(('0'.code + char.code - '\u0660'.code).toChar())
                    else -> append(char)
                }
            }
        }
        return normalized
            .replace(Regex("[،؛,:.!؟?\"'()\\[\\]{}]+"), " ")
            .replace(Regex("\\s+"), " ")
            .trim()
    }

    fun tokens(input: String): List<String> = normalize(input)
        .split(' ')
        .filter(String::isNotBlank)
}
