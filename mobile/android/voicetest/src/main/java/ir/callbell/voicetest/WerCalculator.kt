package ir.callbell.voicetest

/**
 * Word/character error rate over normalized Persian text.
 *
 * Both sides run through [PersianTextNormalizer] first so Arabic/Persian
 * character variants, digits, and punctuation never count as errors.
 */
class WerCalculator(
    private val normalizer: PersianTextNormalizer = PersianTextNormalizer()
) {
    data class ErrorRates(
        val wordErrorRate: Double,
        val characterErrorRate: Double,
        val referenceWords: Int,
        val substitutions: Int,
        val deletions: Int,
        val insertions: Int
    )

    fun errorRates(reference: String, hypothesis: String): ErrorRates {
        val referenceTokens = normalizer.tokens(reference)
        val hypothesisTokens = normalizer.tokens(hypothesis)
        val (substitutions, deletions, insertions) = alignmentOperations(
            referenceTokens,
            hypothesisTokens
        )
        val wordErrorRate = when {
            referenceTokens.isEmpty() && hypothesisTokens.isEmpty() -> 0.0
            referenceTokens.isEmpty() -> 1.0
            else -> (substitutions + deletions + insertions).toDouble() / referenceTokens.size
        }
        return ErrorRates(
            wordErrorRate = wordErrorRate,
            characterErrorRate = characterErrorRate(reference, hypothesis),
            referenceWords = referenceTokens.size,
            substitutions = substitutions,
            deletions = deletions,
            insertions = insertions
        )
    }

    fun wordErrorRate(reference: String, hypothesis: String): Double =
        errorRates(reference, hypothesis).wordErrorRate

    fun characterErrorRate(reference: String, hypothesis: String): Double {
        // Spaces are kept: splitting/merging tokens is a real recognition change.
        val referenceChars = normalizer.normalize(reference).toList()
        val hypothesisChars = normalizer.normalize(hypothesis).toList()
        if (referenceChars.isEmpty()) {
            return if (hypothesisChars.isEmpty()) 0.0 else 1.0
        }
        val (substitutions, deletions, insertions) = alignmentOperations(
            referenceChars,
            hypothesisChars
        )
        return (substitutions + deletions + insertions).toDouble() / referenceChars.size
    }

    /**
     * Levenshtein alignment backtrace: returns (substitutions, deletions, insertions)
     * where deletions drop reference tokens and insertions add hypothesis tokens.
     */
    private fun <T> alignmentOperations(reference: List<T>, hypothesis: List<T>): Triple<Int, Int, Int> {
        val rows = reference.size + 1
        val columns = hypothesis.size + 1
        val costs = Array(rows) { IntArray(columns) }
        for (i in 0 until rows) costs[i][0] = i
        for (j in 0 until columns) costs[0][j] = j
        for (i in 1 until rows) {
            for (j in 1 until columns) {
                val substitutionCost = costs[i - 1][j - 1] +
                    if (reference[i - 1] == hypothesis[j - 1]) 0 else 1
                costs[i][j] = minOf(
                    substitutionCost,
                    costs[i - 1][j] + 1,
                    costs[i][j - 1] + 1
                )
            }
        }
        var substitutions = 0
        var deletions = 0
        var insertions = 0
        var i = reference.size
        var j = hypothesis.size
        while (i > 0 || j > 0) {
            when {
                i > 0 && j > 0 && costs[i][j] == costs[i - 1][j - 1] +
                    if (reference[i - 1] == hypothesis[j - 1]) 0 else 1 -> {
                    if (reference[i - 1] != hypothesis[j - 1]) substitutions++
                    i--
                    j--
                }
                i > 0 && costs[i][j] == costs[i - 1][j] + 1 -> {
                    deletions++
                    i--
                }
                else -> {
                    insertions++
                    j--
                }
            }
        }
        return Triple(substitutions, deletions, insertions)
    }
}
