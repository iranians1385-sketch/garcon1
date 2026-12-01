package ir.callbell.voicetest

data class MenuProduct(
    val id: String,
    val officialName: String,
    val aliases: List<String>,
    val colloquialAliases: List<String> = emptyList(),
    val category: String,
    val available: Boolean = true,
    val allowedModifiers: Set<String> = emptySet()
)

class LocalMenuRepository(
    private val normalizer: PersianTextNormalizer = PersianTextNormalizer(),
    products: List<MenuProduct> = fixtureProducts()
) {
    private val productsById = products.associateBy(MenuProduct::id)
    private val normalizedAliases = products.flatMap { product ->
        (product.aliases + product.colloquialAliases + product.officialName)
            .map { normalizer.normalize(it) to product.id }
    }

    fun product(id: String): MenuProduct? = productsById[id]

    fun displayName(id: String): String =
        productsById[id]?.officialName ?: id

    fun match(text: String): List<MenuProduct> {
        val normalized = normalizer.normalize(text)
        val exact = normalizedAliases
            .filter { (alias, _) -> alias == normalized }
            .mapNotNull { (_, id) -> productsById[id] }
            .distinctBy(MenuProduct::id)
        if (exact.isNotEmpty()) return exact

        val matchedAliases = normalizedAliases
            .filter { (alias, _) -> alias.isNotBlank() && normalized.contains(alias) }
            .sortedByDescending { (alias, _) -> alias.length }
        val longestAliasLength = matchedAliases.firstOrNull()?.first?.length
        val substringMatches = matchedAliases
            .filter { (alias, _) -> alias.length == longestAliasLength }
            .mapNotNull { (_, id) -> productsById[id] }
            .distinctBy(MenuProduct::id)
        if (substringMatches.isNotEmpty()) return substringMatches

        return fuzzyMatches(normalized)
    }

    /**
     * Fallback for ASR slips: match alias words to transcript words with a
     * small edit distance (1, or 2 for words of 6+ characters) so
     * «پیتزا مخصوص» / «برگر کلسیک» style errors still resolve. Very short
     * alias tokens are excluded — a one-character change on «دوغ» is too
     * likely to be a different word entirely.
     */
    private fun fuzzyMatches(normalizedText: String): List<MenuProduct> {
        val textTokens = normalizedText.split(' ').filter(String::isNotBlank)
        if (textTokens.isEmpty()) return emptyList()
        val bestDistance = mutableMapOf<String, Int>()
        for ((alias, id) in normalizedAliases) {
            if (alias.isBlank()) continue
            for (aliasToken in alias.split(' ')) {
                if (aliasToken.length < MIN_FUZZY_TOKEN_LENGTH) continue
                for (textToken in textTokens) {
                    // Table numbers and quantities («دو», «دوتا», «۵») are not
                    // dish names even when they look like one («دوغ»).
                    if (textToken.length < MIN_FUZZY_TOKEN_LENGTH ||
                        textToken in PersianNumbers.words ||
                        textToken.toIntOrNull() != null
                    ) {
                        continue
                    }
                    val distance = levenshtein(aliasToken, textToken)
                    if (distance <= allowedEditDistance(aliasToken.length)) {
                        val current = bestDistance[id]
                        if (current == null || distance < current) bestDistance[id] = distance
                    }
                }
            }
        }
        return bestDistance.entries
            .sortedBy(Map.Entry<String, Int>::value)
            .mapNotNull { productsById[it.key] }
    }

    private fun allowedEditDistance(tokenLength: Int): Int =
        if (tokenLength >= 6) 2 else 1

    private fun levenshtein(first: String, second: String): Int {
        if (first == second) return 0
        if (first.isEmpty()) return second.length
        if (second.isEmpty()) return first.length
        var previous = IntArray(second.length + 1) { it }
        for (i in first.indices) {
            val current = IntArray(second.length + 1)
            current[0] = i + 1
            for (j in second.indices) {
                val substitutionCost = previous[j] +
                    if (first[i] == second[j]) 0 else 1
                current[j + 1] = minOf(
                    substitutionCost,
                    previous[j + 1] + 1,
                    current[j] + 1
                )
            }
            previous = current
        }
        return previous[second.length]
    }

    fun chooseFrom(candidates: List<String>, text: String): List<MenuProduct> {
        val normalized = normalizer.normalize(text)
        val candidateProducts = candidates.mapNotNull(productsById::get)
        val matches = candidateProducts.filter { product ->
            (product.aliases + product.colloquialAliases + product.officialName)
                .any { alias ->
                    val normalizedAlias = normalizer.normalize(alias)
                    normalized == normalizedAlias ||
                        normalizedAlias.contains(normalized) ||
                        normalized.contains(normalizedAlias)
                }
        }
        return matches.distinctBy(MenuProduct::id)
    }

    fun allProducts(): List<MenuProduct> = productsById.values.toList()

    companion object {
        private const val MIN_FUZZY_TOKEN_LENGTH = 3

        fun fixtureProducts() = listOf(
            MenuProduct(
                "pizza_special", "پیتزا مخصوص",
                listOf("پیتزا مخصوص", "پیتزای مخصوص", "پیتزا"),
                listOf("پیتزا مخصوصه"),
                "پیتزا",
                allowedModifiers = setOf("بدون پنیر", "بدون قارچ", "اضافه پنیر")
            ),
            MenuProduct(
                "doogh_local", "دوغ محلی",
                listOf("دوغ محلی", "دوغ سنتی"),
                listOf("دوغ محلیه", "دوغ"),
                "نوشیدنی"
            ),
            MenuProduct(
                "doogh_bottle", "دوغ بطری",
                listOf("دوغ بطری", "دوغ بطری شده"),
                listOf("دوغ بطریه", "دوغ"),
                "نوشیدنی"
            ),
            MenuProduct(
                "burger_classic", "برگر کلاسیک",
                listOf("برگر کلاسیک", "برگر", "برگرهای"),
                listOf("همبرگر", "برگره"),
                "برگر",
                allowedModifiers = setOf("بدون پنیر", "بدون قارچ", "اضافه پنیر")
            ),
            MenuProduct(
                "cola", "نوشابه",
                listOf("نوشابه", "کولا"),
                listOf("نوشاب", "نوشابه‌ای"),
                "نوشیدنی"
            ),
            MenuProduct(
                "chelokebab", "چلوکباب",
                listOf("چلوکباب", "چلو کباب"),
                listOf("کباب"),
                "غذای اصلی"
            )
        )
    }
}
