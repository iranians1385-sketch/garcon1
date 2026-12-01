package ir.callbell.voicetest

import java.util.UUID

class ConversationalAssistant(
    val menu: LocalMenuRepository = LocalMenuRepository(),
    val orderStore: FakeOrderStore = FakeOrderStore(),
    private val timeouts: ConversationTimeouts = ConversationTimeouts()
) {
    private val normalizer = PersianTextNormalizer()
    private val parser = ConversationParser(normalizer, menu)
    private val validator = OrderActionValidator(orderStore, menu)
    private val executor = FakeOrderExecutor(orderStore)

    private var active = false
    private var state = ConversationState.IDLE
    private var sessionId: String? = null
    private var lastActivityAt = 0L
    private var currentTable: Int? = null
    private var tableTouchedAt = 0L
    private var recentProductIds = emptyList<String>()
    private var recentOrderId: String? = null
    private var recentReferenceAt = 0L
    private var pendingAction: OrderAction? = null
    private var pendingClarification: ClarificationType? = null
    private var clarificationCandidates = emptyList<String>()
    private var clarificationCreatedAt = 0L
    private var pendingQuestionText: String? = null
    private val deferredIntents = mutableListOf<ParsedIntent>()

    val isSessionActive: Boolean get() = active
    val currentState: ConversationState get() = state
    val pendingActionSummary: String?
        get() = pendingAction?.summary(menu)
    val currentTableNumber: Int?
        get() = currentTable
    val currentOrderId: String?
        get() = recentOrderId
    val lastSessionId: String?
        get() = sessionId

    @Synchronized
    fun startSession(nowMs: Long = System.currentTimeMillis()): String {
        clearContext()
        active = true
        sessionId = UUID.randomUUID().toString()
        lastActivityAt = nowMs
        state = ConversationState.IDLE
        return sessionId!!
    }

    @Synchronized
    fun endSession() {
        clearContext()
        active = false
        sessionId = null
        state = ConversationState.IDLE
    }

    @Synchronized
    fun setListening(listening: Boolean, expectedSessionId: String): Boolean {
        if (!isSessionCurrent(expectedSessionId)) return false
        state = if (listening) ConversationState.LISTENING else ConversationState.IDLE
        return true
    }

    @Synchronized
    fun setTranscribing(transcribing: Boolean, expectedSessionId: String): Boolean {
        if (!isSessionCurrent(expectedSessionId)) return false
        state = if (transcribing) ConversationState.TRANSCRIBING else ConversationState.IDLE
        return true
    }

    @Synchronized
    fun isSessionCurrent(expectedSessionId: String): Boolean =
        active && sessionId == expectedSessionId

    @Synchronized
    fun isCallbackSessionCurrent(expectedSessionId: String?): Boolean =
        if (expectedSessionId == null) !active else active && sessionId == expectedSessionId

    @Synchronized
    fun processTranscript(
        transcript: String,
        expectedSessionId: String,
        nowMs: Long = System.currentTimeMillis()
    ): ConversationTurn {
        val turnId = UUID.randomUUID().toString()
        val parsed = parser.parse(transcript)
        if (!active) {
            return turn(
                turnId, transcript, parsed,
                listOf("برای شروع، دکمهٔ شروع مکالمه را بزن."),
                ConversationState.IDLE,
                emptyList()
            )
        }
        if (expectedSessionId.isBlank() || sessionId != expectedSessionId) {
            return turn(
                turnId, transcript, parsed,
                listOf("شناسهٔ مکالمه معتبر نیست؛ این نوبت نادیده گرفته شد."),
                state,
                emptyList()
            )
        }

        if (lastActivityAt > 0L && nowMs - lastActivityAt >= timeouts.inactiveSessionMs) {
            endSession()
            return turn(
                turnId, transcript, parsed,
                listOf("زمان مکالمه تمام شد؛ برای ادامه دوباره شروعش کن."),
                ConversationState.IDLE,
                emptyList()
            )
        }
        lastActivityAt = nowMs

        val responses = mutableListOf<String>()
        val results = mutableListOf<ExecutionResult>()
        state = ConversationState.UNDERSTANDING

        var intents = parsed.intents
        val isPendingCancellation = pendingAction != null &&
            intents.firstOrNull()?.type == IntentType.CANCEL_PENDING
        if (pendingAction != null &&
            nowMs - clarificationCreatedAt >= timeouts.pendingMs &&
            !isPendingCancellation
        ) {
            clearPending()
            deferredIntents.clear()
            state = ConversationState.RECOVERY
            return turn(
                turnId, transcript, parsed,
                listOf("زمان تأیید گذشت؛ عملیاتی انجام نشد."),
                state,
                results
            )
        }
        if (currentTable != null &&
            nowMs - tableTouchedAt >= timeouts.referenceMs
        ) {
            invalidateTableContext()
        }
        if (recentProductIds.isNotEmpty() &&
            nowMs - recentReferenceAt >= timeouts.referenceMs
        ) {
            recentProductIds = emptyList()
            recentOrderId = null
        }

        if (pendingAction != null && intents.firstOrNull()?.type == IntentType.MOVE_ORDER) {
            clearPending()
            deferredIntents.clear()
            state = ConversationState.RECOVERY
            return turn(
                turnId,
                transcript,
                parsed,
                listOf(
                    "انتقال سفارش بین میزها پشتیبانی نمی‌شه؛ درخواست قبلی برای جلوگیری از اشتباه لغو شد."
                ),
                state,
                results
            )
        }

        if (pendingAction != null && pendingClarification != null) {
            val clarificationResponse = if (intents.firstOrNull()?.type == IntentType.CANCEL_PENDING) {
                clearPending()
                deferredIntents.clear()
                Triple("باشه، درخواست در انتظار لغو شد و اجرا نشد.", null, intents.drop(1))
            } else {
                resolveClarification(parsed.normalizedTranscript, nowMs)
            }
            if (clarificationResponse != null) {
                responses += clarificationResponse.first
                clarificationResponse.second?.let(results::add)
                if (pendingAction != null) {
                    return turn(
                        turnId, transcript, parsed, responses,
                        state, results
                    )
                }
                intents = clarificationResponse.third
            }
        } else if (pendingAction != null) {
            val first = intents.firstOrNull()
            if (first?.type == IntentType.ANSWER_YES) {
                val execution = executePending(nowMs)
                responses += execution.first
                execution.second?.let(results::add)
                intents = intents.drop(1)
                if (execution.second?.status == ExecutionStatus.SUCCESS) {
                    intents = intents + deferredIntents
                    deferredIntents.clear()
                }
            } else if (first?.type == IntentType.CANCEL_PENDING) {
                clearPending()
                deferredIntents.clear()
                responses += "باشه، درخواست در انتظار لغو شد و اجرا نشد."
                intents = intents.drop(1)
            } else if (first?.type == IntentType.ANSWER_NO ||
                isCorrectionTranscript(parsed.normalizedTranscript)
            ) {
                val correction = applyCorrection(parsed, nowMs)
                if (correction != null) {
                    responses += correction
                    return turn(turnId, transcript, parsed, responses, state, results)
                }
                clearPending()
                deferredIntents.clear()
                responses += "باشه، درخواست در انتظار لغو شد و اجرا نشد."
                intents = intents.drop(1)
            } else if (first != null && first.type !in setOf(
                    IntentType.UNKNOWN, IntentType.CORRECT_PREVIOUS
                )
            ) {
                clearPending()
                deferredIntents.clear()
                responses += "درخواست قبلی لغو شد؛ درخواست جدید را بررسی می‌کنم."
            } else {
                val correction = applyCorrection(parsed, nowMs)
                if (correction != null) {
                    responses += correction
                    return turn(turnId, transcript, parsed, responses, state, results)
                }
                responses += "لطفاً بگو درخواست قبلی را تأیید می‌کنی یا لغو؟"
                state = ConversationState.CONFIRMING
                return turn(turnId, transcript, parsed, responses, state, results)
            }
        }

        if (intents.isEmpty() && responses.isEmpty()) {
            responses += "متوجه نشدم؛ می‌تونی کوتاه‌تر بگی؟"
            state = ConversationState.RECOVERY
        }

        intents.forEachIndexed { index, intent ->
            if (pendingAction != null) {
                deferredIntents += intents.drop(index)
                return@forEachIndexed
            }
            val outcome = processIntent(intent, turnId, nowMs)
            if (outcome.response.isNotBlank()) responses += outcome.response
            outcome.executionResult?.let(results::add)
        }

        if (responses.isEmpty()) responses += "درخواست جدیدی برای اجرا پیدا نکردم."
        if (pendingAction == null && state !in setOf(
                ConversationState.RECOVERY, ConversationState.IDLE
            )
        ) {
            state = ConversationState.SPEAKING
        }
        return turn(turnId, transcript, parsed, responses, state, results)
    }

    fun resetFixture() {
        orderStore.reset()
        endSession()
    }

    fun setNextExecutionOutcome(status: ExecutionStatus) {
        executor.setNextOutcome(status)
    }

    fun addOpenOrderForTest(tableNumber: Int, orderId: String) {
        orderStore.addOpenOrder(tableNumber, orderId)
    }

    fun setPermissionForTest(type: ActionType, allowed: Boolean) {
        orderStore.setPermission(type, allowed)
    }

    fun orderSummaries(): List<String> = orderStore.allOrders().map { order ->
        val lines = if (order.lines.isEmpty()) {
            "بدون آیتم"
        } else {
            order.lines.joinToString("، ") { line ->
                "${line.quantity} ${menu.displayName(line.productId)}" +
                    if (line.modifiers.isEmpty()) "" else " (${line.modifiers.joinToString("، ")})"
            }
        }
        "میز ${order.tableNumber} / ${order.id}: $lines" +
            if (order.isSentToKitchen) " | ارسال‌شده" else ""
    }

    private data class IntentOutcome(
        val response: String,
        val executionResult: ExecutionResult? = null
    )

    private fun processIntent(
        intent: ParsedIntent,
        turnId: String,
        nowMs: Long
    ): IntentOutcome {
        if (intent.negated && intent.type in setOf(
                IntentType.ADD_ITEM, IntentType.CHANGE_QUANTITY, IntentType.REMOVE_ITEM,
                IntentType.SET_MODIFIER, IntentType.SEND_ORDER
            )
        ) {
            state = ConversationState.SPEAKING
            return IntentOutcome("باشه، این درخواست رو اجرا نکردم.")
        }

        when (intent.type) {
            IntentType.CANCEL_PENDING -> {
                if (pendingAction != null) {
                    clearPending()
                    deferredIntents.clear()
                    state = ConversationState.SPEAKING
                    return IntentOutcome("باشه، درخواست در انتظار لغو شد.")
                }
                return IntentOutcome("درخواستی برای لغو وجود نداره.")
            }
            IntentType.ANSWER_YES ->
                return IntentOutcome("سؤالی برای تأیید ندارم؛ منظورت رو می‌گی؟")
            IntentType.ANSWER_NO ->
                return IntentOutcome("باشه، چیزی اجرا نکردم.")
            IntentType.UNSUPPORTED -> {
                state = ConversationState.RECOVERY
                return IntentOutcome("این درخواست در نسخهٔ آزمایشی پشتیبانی نمی‌شه؛ سفارشی تغییر نکرد.")
            }
            IntentType.MOVE_ORDER -> {
                state = ConversationState.RECOVERY
                val clarification = when {
                    intent.tableNumber == null -> "میز مبدأ مشخص نیست."
                    intent.destinationTableNumber == null -> "میز مقصد مشخص نیست."
                    else -> ""
                }
                val prefix = if (clarification.isBlank()) "" else "$clarification "
                return IntentOutcome(
                    "${prefix}انتقال سفارش بین میزها در نسخهٔ آزمایشی پشتیبانی نمی‌شه؛ هیچ تغییری انجام نشد."
                )
            }
            IntentType.ASK_STATUS -> {
                val table = intent.tableNumber ?: currentTable
                val orders = table?.let(orderStore::openOrders).orEmpty()
                state = ConversationState.SPEAKING
                return IntentOutcome(
                    if (orders.isEmpty()) "برای این میز سفارش باز پیدا نکردم."
                    else "سفارش میز $table بازه؛ ${orders.size} سفارش آزمایشی پیدا شد."
                )
            }
            IntentType.UNKNOWN, IntentType.CORRECT_PREVIOUS -> {
                state = ConversationState.RECOVERY
                return IntentOutcome("درخواست رو کامل متوجه نشدم؛ می‌تونی میز یا آیتم رو مشخص‌تر بگی؟")
            }
            IntentType.ADD_ITEM, IntentType.CHANGE_QUANTITY,
            IntentType.REMOVE_ITEM, IntentType.SET_MODIFIER, IntentType.SEND_ORDER -> Unit
        }

        val table = intent.tableNumber ?: currentTable?.takeIf {
            nowMs - tableTouchedAt < timeouts.referenceMs
        }
        if (intent.tableNumber != null) establishTable(intent.tableNumber, nowMs)

        val actionType = when (intent.type) {
            IntentType.ADD_ITEM -> ActionType.ADD_ITEM
            IntentType.CHANGE_QUANTITY -> ActionType.CHANGE_QUANTITY
            IntentType.REMOVE_ITEM -> ActionType.REMOVE_ITEM
            IntentType.SET_MODIFIER -> ActionType.SET_MODIFIER
            IntentType.SEND_ORDER -> ActionType.SEND_ORDER
            else -> return IntentOutcome("این درخواست قابل اجرا نیست.")
        }
        var productIds = intent.productIds
        if (productIds.isEmpty() && actionType in setOf(
                ActionType.CHANGE_QUANTITY, ActionType.REMOVE_ITEM, ActionType.SET_MODIFIER
            )
        ) {
            productIds = recentProductIds.filter { recentOrderId == null || orderStore.order(recentOrderId!!)?.tableNumber == table }
        }
        var productId = productIds.singleOrNull()

        val action = OrderAction(
            type = actionType,
            tableNumber = table,
            productId = productId,
            quantity = intent.quantity,
            modifier = intent.modifier,
            sourceTurnId = turnId,
            requiresConfirmation = true
        )
        return prepareAction(action, productIds, nowMs)
    }

    private fun prepareAction(
        draft: OrderAction,
        candidates: List<String>,
        nowMs: Long
    ): IntentOutcome {
        var action = draft
        if (action.tableNumber == null) {
            askFor(action, ClarificationType.TABLE, emptyList(), nowMs)
            state = ConversationState.CLARIFYING
            return IntentOutcome("برای کدوم میز؟")
        }

        if (action.type != ActionType.SEND_ORDER && action.productId == null) {
            if (candidates.size > 1) {
                val type = if (action.type in setOf(
                        ActionType.CHANGE_QUANTITY, ActionType.REMOVE_ITEM, ActionType.SET_MODIFIER
                    )
                ) ClarificationType.TARGET_ITEM else ClarificationType.PRODUCT
                askFor(action, type, candidates, nowMs)
                state = ConversationState.CLARIFYING
                val displayCandidates = candidates.map(menu::displayName)
                return IntentOutcome(
                    when {
                        type == ClarificationType.TARGET_ITEM -> "منظورت کدوم آیتمه؟"
                        displayCandidates.size == 2 && displayCandidates.all { it.contains("دوغ") } ->
                            "دوغ محلی یا بطری؟"
                        else -> "منظورت ${displayCandidates.joinToString(" یا ")}ه؟"
                    }
                )
            }
            if (candidates.size == 1) action = action.copy(productId = candidates.single())
            else if (action.type == ActionType.ADD_ITEM) {
                askFor(action, ClarificationType.PRODUCT, emptyList(), nowMs)
                state = ConversationState.CLARIFYING
                return IntentOutcome("چه محصولی اضافه کنم؟")
            } else if (recentProductIds.size > 1) {
                askFor(action, ClarificationType.TARGET_ITEM, recentProductIds, nowMs)
                state = ConversationState.CLARIFYING
                return IntentOutcome("منظورت کدوم آیتمه؟")
            } else {
                state = ConversationState.RECOVERY
                return IntentOutcome("آیتم موردنظر رو مشخص نکردی؛ کدوم محصول؟")
            }
        }

        if (action.type in setOf(ActionType.ADD_ITEM, ActionType.CHANGE_QUANTITY) &&
            action.quantity == null
        ) {
            askFor(action, ClarificationType.QUANTITY, emptyList(), nowMs)
            state = ConversationState.CLARIFYING
            return IntentOutcome("چند تا اضافه کنم؟")
        }

        if (action.type == ActionType.SET_MODIFIER && action.modifier == null) {
            askFor(action, ClarificationType.MODIFIER, emptyList(), nowMs)
            state = ConversationState.CLARIFYING
            return IntentOutcome("چه تغییری روی آیتم بدم؟")
        }

        val orders = orderStore.openOrders(action.tableNumber!!)
        if (orders.isEmpty()) {
            state = ConversationState.RECOVERY
            return IntentOutcome("برای میز ${action.tableNumber} سفارش بازی پیدا نکردم.")
        }
        if (action.orderId == null && orders.size > 1) {
            askFor(action, ClarificationType.ORDER, orders.map { it.id }, nowMs)
            state = ConversationState.CLARIFYING
            return IntentOutcome("برای میز ${action.tableNumber} چند سفارش باز هست؛ کدوم سفارش؟")
        }
        if (orders.size == 1) action = action.copy(orderId = orders.single().id)

        val validation = validator.validate(action)
        if (!validation.valid) {
            state = ConversationState.RECOVERY
            return IntentOutcome("${validation.message} هیچ تغییری انجام نشد.")
        }
        pendingAction = validation.action
        pendingClarification = null
        pendingQuestionText = pendingAction!!.summary(menu)
        clarificationCreatedAt = nowMs
        state = ConversationState.CONFIRMING
        val summary = pendingAction!!.summary(menu)
        val question = when (pendingAction!!.type) {
            ActionType.SEND_ORDER -> "$summary بفرستم؟"
            ActionType.REMOVE_ITEM -> "$summary رو حذف کنم؟"
            ActionType.CHANGE_QUANTITY -> "$summary رو ثبت کنم؟"
            else -> "$summary ثبت کنم؟"
        }
        return IntentOutcome(question)
    }

    private fun resolveClarification(
        normalizedTranscript: String,
        nowMs: Long
    ): Triple<String, ExecutionResult?, List<ParsedIntent>>? {
        val action = pendingAction ?: return null
        val clarification = pendingClarification ?: return null
        val correctedTable = parseTableFromText(normalizedTranscript)
        if (correctedTable != null && clarification != ClarificationType.TABLE) {
            if (correctedTable !in 1..10) {
                return Triple("این شمارهٔ میز در دادهٔ آزمایشی نیست؛ درخواست قبلی اجرا نشد.", null, emptyList())
            }
            clearPending()
            establishTable(correctedTable, nowMs)
            return Triple(
                confirmAction(
                    action.copy(
                        actionId = UUID.randomUUID().toString(),
                        tableNumber = correctedTable,
                        orderId = null
                    ),
                    nowMs
                ),
                null,
                emptyList()
            )
        }
        val replacement = when (clarification) {
            ClarificationType.TABLE -> {
                val table = parseTableFromText(normalizedTranscript)
                if (table != null) action.copy(actionId = UUID.randomUUID().toString(), tableNumber = table, orderId = null)
                else return Triple("شمارهٔ میز رو متوجه نشدم؛ دوباره می‌گی؟", null, emptyList())
            }
            ClarificationType.PRODUCT, ClarificationType.TARGET_ITEM -> {
                val matches = menu.chooseFrom(clarificationCandidates, normalizedTranscript)
                if (matches.size != 1) {
                    return Triple(
                        if (matches.isEmpty()) "محصول رو متوجه نشدم؛ اسمش رو دقیق‌تر می‌گی؟"
                        else "هنوز بین چند محصول مبهمه؛ اسم کاملش رو می‌گی؟",
                        null,
                        emptyList()
                    )
                }
                action.copy(actionId = UUID.randomUUID().toString(), productId = matches.single().id)
            }
            ClarificationType.QUANTITY -> {
                val quantity = parsedNumber(normalizedTranscript)
                    ?: return Triple("تعداد رو متوجه نشدم؛ چند تا؟", null, emptyList())
                action.copy(actionId = UUID.randomUUID().toString(), quantity = quantity)
            }
            ClarificationType.ORDER -> {
                val orders = action.tableNumber?.let(orderStore::openOrders).orEmpty()
                val index = when {
                    normalizedTranscript.contains("اول") -> 0
                    normalizedTranscript.contains("دوم") || normalizedTranscript.contains("دومی") -> 1
                    else -> normalizedTranscript.toIntOrNull()?.minus(1)
                } ?: return Triple("بگو سفارش اول یا دوم؟", null, emptyList())
                val chosen = orders.getOrNull(index)
                    ?: return Triple("این شمارهٔ سفارش رو پیدا نکردم؛ اولی یا دومی؟", null, emptyList())
                action.copy(actionId = UUID.randomUUID().toString(), orderId = chosen.id)
            }
            ClarificationType.MODIFIER -> {
                val modifier = listOf("بدون پنیر", "بدون قارچ", "اضافه پنیر")
                    .firstOrNull { normalizedTranscript.contains(normalizer.normalize(it)) }
                    ?: return Triple("تغییر موردنظر رو متوجه نشدم.", null, emptyList())
                action.copy(actionId = UUID.randomUUID().toString(), modifier = modifier)
            }
        }
        clearPending()
        return Triple(confirmAction(replacement, nowMs), null, emptyList())
    }

    private fun applyCorrection(parsed: ParserResult, nowMs: Long): String? {
        val old = pendingAction ?: return null
        val normalized = parsed.normalizedTranscript
        val table = parseTableFromText(normalized)
        val product = menu.match(normalized).singleOrNull()
        val quantity = if (old.type in setOf(ActionType.ADD_ITEM, ActionType.CHANGE_QUANTITY)) {
            parsed.intents.firstNotNullOfOrNull { it.quantity }
        } else {
            null
        }
        val modifier = listOf("بدون پنیر", "بدون قارچ", "اضافه پنیر")
            .firstOrNull { normalized.contains(normalizer.normalize(it)) }
        val hasCorrection = table != null || quantity != null || product != null || modifier != null
        if (!hasCorrection) return null

        var corrected = old.copy(actionId = UUID.randomUUID().toString())
        if (table != null) {
            if (table !in 1..10) return "این شمارهٔ میز در دادهٔ آزمایشی نیست؛ درخواست قبلی هنوز اجرا نشده."
            if (table != old.tableNumber) corrected = corrected.copy(tableNumber = table, orderId = null)
        }
        if (quantity != null) corrected = corrected.copy(quantity = quantity)
        if (product != null) corrected = corrected.copy(productId = product.id)
        if (modifier != null) corrected = corrected.copy(modifier = modifier)
        clearPending()
        table?.let { establishTable(it, nowMs) }
        return confirmAction(corrected, nowMs)
    }

    private fun confirmAction(action: OrderAction, nowMs: Long): String {
        val prepared = prepareAction(action, action.productId?.let(::listOf).orEmpty(), nowMs)
        return prepared.response
    }

    private fun executePending(nowMs: Long): Pair<String, ExecutionResult?> {
        val action = pendingAction
            ?: return "درخواستی برای تأیید وجود نداره." to null
        state = ConversationState.VALIDATING
        val validation = validator.validate(action)
        if (!validation.valid || validation.action == null) {
            clearPending()
            deferredIntents.clear()
            state = ConversationState.RECOVERY
            return "${validation.message} هیچ تغییری انجام نشد." to null
        }
        state = ConversationState.EXECUTING
        val result = executor.execute(validation.action)
        clearPending()
        return when (result.status) {
            ExecutionStatus.SUCCESS -> {
                currentTable = validation.action.tableNumber
                tableTouchedAt = nowMs
                recentReferenceAt = tableTouchedAt
                recentOrderId = validation.action.orderId
                validation.action.productId?.let { productId ->
                    recentProductIds = (listOf(productId) + recentProductIds.filterNot { it == productId })
                        .take(MAX_RECENT_PRODUCTS)
                }
                state = ConversationState.SPEAKING
                successResponse(validation.action) to result
            }
            ExecutionStatus.FAILURE -> {
                deferredIntents.clear()
                state = ConversationState.RECOVERY
                "عملیات ناموفق بود؛ سفارشی تغییر نکرد." to result
            }
            ExecutionStatus.UNKNOWN -> {
                deferredIntents.clear()
                state = ConversationState.RECOVERY
                "نتیجه مشخص نیست؛ برای جلوگیری از تکرار، دوباره ارسال نمی‌کنم." to result
            }
        }
    }

    private fun successResponse(action: OrderAction): String = when (action.type) {
        ActionType.ADD_ITEM -> "ثبت شد."
        ActionType.CHANGE_QUANTITY -> "تعداد تغییر کرد."
        ActionType.REMOVE_ITEM -> "آیتم حذف شد."
        ActionType.SET_MODIFIER -> "تغییر ثبت شد."
        ActionType.SEND_ORDER -> "سفارش ارسال شد."
    }

    private fun askFor(
        action: OrderAction,
        type: ClarificationType,
        candidates: List<String>,
        nowMs: Long
    ) {
        pendingAction = action
        pendingClarification = type
        clarificationCandidates = candidates
        clarificationCreatedAt = nowMs
        pendingQuestionText = action.summary(menu)
    }

    private fun establishTable(table: Int, nowMs: Long) {
        if (currentTable != null && currentTable != table) invalidateTableContext()
        currentTable = table
        tableTouchedAt = nowMs
    }

    private fun invalidateTableContext() {
        currentTable = null
        tableTouchedAt = 0L
        recentProductIds = emptyList()
        recentOrderId = null
        recentReferenceAt = 0L
    }

    private fun clearPending() {
        pendingAction = null
        pendingClarification = null
        clarificationCandidates = emptyList()
        clarificationCreatedAt = 0L
        pendingQuestionText = null
    }

    private fun clearContext() {
        state = ConversationState.IDLE
        active = false
        currentTable = null
        tableTouchedAt = 0L
        recentProductIds = emptyList()
        recentOrderId = null
        recentReferenceAt = 0L
        lastActivityAt = 0L
        deferredIntents.clear()
        clearPending()
    }

    private fun isCorrectionTranscript(text: String): Boolean =
        text.startsWith("نه ") || text.startsWith("منظورم ")

    private fun parseTableFromText(text: String): Int? {
        val match = Regex("""میز\s*(\d+|[آ-ی]+)""").find(text) ?: return null
        return parser.parseNumberToken(match.groupValues[1])
    }

    private fun parsedNumber(text: String): Int? {
        val digits = Regex("""\d+""").find(text)?.value?.toIntOrNull()
        if (digits != null) return digits
        return normalizer.tokens(text)
            .asSequence()
            .filterNot { it == "نه" }
            .mapNotNull(parser::parseNumberToken)
            .firstOrNull { it in 0..99 }
    }

    private fun resolveClarification(
        response: String,
        execution: ExecutionResult?,
        remainder: List<ParsedIntent>
    ) = Triple(response, execution, remainder)

    private fun turn(
        turnId: String,
        raw: String,
        parserResult: ParserResult,
        responses: List<String>,
        finalState: ConversationState,
        results: List<ExecutionResult>
    ): ConversationTurn = ConversationTurn(
        turnId = turnId,
        rawTranscript = raw,
        normalizedTranscript = parserResult.normalizedTranscript,
        parserResult = parserResult,
        state = finalState,
        responses = responses,
        pendingAction = pendingAction,
        pendingClarification = pendingClarification,
        executionResults = results,
        currentTable = currentTable,
        currentOrderId = recentOrderId,
        orderSummaries = orderSummaries()
    )

    companion object {
        private const val MAX_RECENT_PRODUCTS = 5
    }
}
