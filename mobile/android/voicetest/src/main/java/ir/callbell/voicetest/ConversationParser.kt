package ir.callbell.voicetest

class ConversationParser(
    private val normalizer: PersianTextNormalizer,
    private val menu: LocalMenuRepository
) {
    fun parse(rawTranscript: String): ParserResult {
        val normalized = normalizer.normalize(rawTranscript)
        val segments = splitSegments(normalized)
        val intents = segments.mapNotNull(::parseSegment)
        return ParserResult(rawTranscript, normalized, intents)
    }

    private fun splitSegments(text: String): List<String> {
        if (text.isBlank()) return emptyList()
        return text.split(Regex("\\s+(?:راستی|بعدش)\\s+"))
            .flatMap { part ->
                val pieces = part.split(Regex("\\s+و\\s+(?=(?:سفارش|برای میز|یه |یک |دوغ|نوشابه))"))
                pieces.map(String::trim).filter(String::isNotBlank)
            }
    }

    private fun parseSegment(segment: String): ParsedIntent? {
        val tokens = normalizer.tokens(segment)
        if (tokens.isEmpty()) return null
        val lower = segment
        if (isCancel(lower)) {
            return ParsedIntent(IntentType.CANCEL_PENDING, originalSegment = segment)
        }
        if (isAffirmative(tokens)) return ParsedIntent(IntentType.ANSWER_YES, originalSegment = segment)

        val table = parseTable(segment)
        val tables = parseTables(segment)
        val products = menu.match(segment)
        val productIds = products.map(MenuProduct::id)
        val modifier = listOf("بدون پنیر", "بدون قارچ", "اضافه پنیر")
            .firstOrNull { segment.contains(normalizer.normalize(it)) }
        val quantity = parseQuantity(segment, table)
        val negated = lower.contains("نکن") || lower.contains("نمی") ||
            lower.contains("نه فعلا") || lower.contains("فعلا نه")

        if (isMoveOrder(lower)) {
            return ParsedIntent(
                IntentType.MOVE_ORDER,
                tableNumber = tables.getOrNull(0),
                originalSegment = segment,
                destinationTableNumber = tables.getOrNull(1)
            )
        }
        if (isNegative(tokens)) {
            if (tokens.firstOrNull() == "نه" &&
                (quantity != null || table != null || productIds.isNotEmpty())
            ) {
                return ParsedIntent(
                    IntentType.CORRECT_PREVIOUS,
                    table,
                    productIds,
                    quantity,
                    modifier,
                    originalSegment = segment
                )
            }
            return ParsedIntent(IntentType.ANSWER_NO, originalSegment = segment)
        }
        if (isUnsupported(lower)) {
            return ParsedIntent(IntentType.UNSUPPORTED, table, productIds, quantity, modifier, negated, segment)
        }
        if (isSendOrder(lower)) {
            return ParsedIntent(IntentType.SEND_ORDER, table, originalSegment = segment)
        }
        if (isChangeQuantity(lower)) {
            val after = Regex("""(?:به|بشه|بشه به)\s*(\S+)""").find(lower)?.groupValues?.getOrNull(1)
            val changedQuantity = after?.let(::parseNumberToken) ?: quantity
            return ParsedIntent(IntentType.CHANGE_QUANTITY, table, productIds, changedQuantity, modifier, negated, segment)
        }
        if (isRemove(lower)) {
            return ParsedIntent(IntentType.REMOVE_ITEM, table, productIds, quantity, modifier, negated, segment)
        }
        if (modifier != null && !isAdd(lower)) {
            return ParsedIntent(IntentType.SET_MODIFIER, table, productIds, quantity, modifier, negated, segment)
        }
        if (isAdd(lower) || (productIds.isNotEmpty() && table != null)) {
            return ParsedIntent(IntentType.ADD_ITEM, table, productIds, quantity, modifier, negated, segment)
        }
        if (lower.contains("وضعیت") ||
            (lower.contains("سفارش") &&
                (lower.contains("چطوره") || lower.contains("آماده") || lower.contains("سفارش بازه")))
        ) {
            return ParsedIntent(IntentType.ASK_STATUS, table, productIds, quantity, modifier, negated, segment)
        }
        if (lower.startsWith("نه ") && (quantity != null || table != null || productIds.isNotEmpty())) {
            return ParsedIntent(IntentType.CORRECT_PREVIOUS, table, productIds, quantity, modifier, false, segment)
        }
        return ParsedIntent(IntentType.UNKNOWN, table, productIds, quantity, modifier, negated, segment)
    }

    private fun parseTable(text: String): Int? {
        val match = Regex("""میز\s*(\d+|[آ-ی]+)""").find(text) ?: return null
        return parseNumberToken(match.groupValues[1])
    }

    private fun parseTables(text: String): List<Int> =
        Regex("""میز\s*(\d+|[آ-ی]+)""")
            .findAll(text)
            .mapNotNull { parseNumberToken(it.groupValues[1]) }
            .toList()

    private fun parseQuantity(text: String, table: Int?): Int? {
        val withoutTable = text.replace(Regex("""میز\s*(\d+|[آ-ی]+)"""), " ")
        val tokens = normalizer.tokens(withoutTable).toMutableList()
        val isNegativeCorrection = tokens.firstOrNull() == "نه"
        if (isNegativeCorrection) tokens.removeAt(0)
        val changedToIndex = tokens.indexOf("به")
        if (changedToIndex >= 0) {
            tokens.getOrNull(changedToIndex + 1)
                ?.let(::parseNumberToken)
                ?.takeIf { it in 1..99 && it != table }
                ?.let { return it }
        }
        val quantities = tokens.asSequence()
            .filterNot { it == "نه" }
            .mapNotNull(::parseNumberToken)
            .filter { it in 1..99 && it != table }
            .toList()
        return if (isNegativeCorrection) quantities.lastOrNull() else quantities.firstOrNull()
    }

    fun parseNumberToken(token: String): Int? {
        token.toIntOrNull()?.let { return it }
        val normalized = normalizer.normalize(token)
        return numbers[normalized]
    }

    private fun isAffirmative(tokens: List<String>): Boolean =
        tokens.firstOrNull() in setOf("آره", "اره", "بله", "حتما", "درسته", "اوکی", "باشه")

    private fun isNegative(tokens: List<String>): Boolean =
        tokens.size <= 2 && tokens.firstOrNull() in setOf("نه", "نخیر", "خیر")

    private fun isUnsupported(text: String): Boolean =
        listOf("صورتحساب", "صورت حساب", "پرداخت", "تسویه", "صندوق").any(text::contains)

    private fun isSendOrder(text: String): Boolean =
        (text.contains("بفرست") || text.contains("ارسال")) &&
            (text.contains("آشپزخونه") || text.contains("آشپزخانه") || text.contains("سفارش"))

    private fun isCancel(text: String): Boolean =
        text.contains("فعلا نفرست") || text.contains("فعلاً نفرست") ||
            text.contains("بیخیال") || text.contains("بی خیال") ||
            text.contains("ولش") || text.contains("لغو کن") || text.contains("لغوش کن") ||
            text.contains("کنسل")

    private fun isMoveOrder(text: String): Boolean =
        text.contains("سفارش") &&
            (text.contains("منتقل") || text.contains("انتقال") ||
                text.contains("جابجا") || text.contains("جابه جا") ||
                (text.contains("تغییر بده") && Regex("""به\s*میز\s*(\d+|[آ-ی]+)""").containsMatchIn(text)))

    private fun isChangeQuantity(text: String): Boolean =
        text.contains("تغییر بده") || Regex("""از\s+\S+\s+به\s+\S+""").containsMatchIn(text)

    private fun isRemove(text: String): Boolean =
        text.contains("حذف کن") || text.contains("حذفش کن") || text.contains("بردار")

    private fun isAdd(text: String): Boolean =
        listOf("اضافه کن", "ثبت کن", "بزن", "سفارش بده", "میخوام", "می خوام", "بیار")
            .any(text::contains)

    companion object {
        private val numbers = PersianNumbers.byWord
    }
}
