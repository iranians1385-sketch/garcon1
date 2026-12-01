package ir.callbell.voicetest

/**
 * Single-word Persian number vocabulary, shared by transcript parsing and
 * fuzzy menu matching (numbers must never fuzzy-resolve to a dish).
 */
object PersianNumbers {
    val byWord: Map<String, Int> = mapOf(
        "صفر" to 0, "یک" to 1, "یه" to 1, "یکی" to 1, "اول" to 1,
        "دو" to 2, "دوتا" to 2, "دوم" to 2,
        "سه" to 3, "سهتا" to 3, "چهار" to 4, "چهارتا" to 4,
        "پنج" to 5, "پنجتا" to 5, "شش" to 6, "شیش" to 6, "هفت" to 7, "هفتتا" to 7,
        "هشت" to 8, "هشتتا" to 8,
        "نه" to 9, "ده" to 10, "یازده" to 11, "دوازده" to 12,
        "سیزده" to 13, "چارده" to 14, "چهارده" to 14, "پونزده" to 15, "پانزده" to 15,
        "شانزده" to 16, "شونزده" to 16, "هفده" to 17, "هجده" to 18, "هیجده" to 18,
        "نوزده" to 19, "بیست" to 20, "سی" to 30, "چهل" to 40, "پنجاه" to 50
    )

    val words: Set<String> get() = byWord.keys
}
