package ir.callbell.voicetest

import java.util.UUID

enum class ConversationState {
    IDLE,
    LISTENING,
    TRANSCRIBING,
    UNDERSTANDING,
    CLARIFYING,
    CONFIRMING,
    VALIDATING,
    EXECUTING,
    SPEAKING,
    RECOVERY
}

enum class IntentType {
    ADD_ITEM,
    CHANGE_QUANTITY,
    REMOVE_ITEM,
    SET_MODIFIER,
    SEND_ORDER,
    MOVE_ORDER,
    CANCEL_PENDING,
    CORRECT_PREVIOUS,
    ANSWER_YES,
    ANSWER_NO,
    ASK_STATUS,
    UNSUPPORTED,
    UNKNOWN
}

enum class ClarificationType {
    TABLE,
    PRODUCT,
    QUANTITY,
    ORDER,
    TARGET_ITEM,
    MODIFIER
}

enum class ActionType {
    ADD_ITEM,
    CHANGE_QUANTITY,
    REMOVE_ITEM,
    SET_MODIFIER,
    SEND_ORDER
}

enum class ExecutionStatus {
    SUCCESS,
    FAILURE,
    UNKNOWN
}

data class ParsedIntent(
    val type: IntentType,
    val tableNumber: Int? = null,
    val productIds: List<String> = emptyList(),
    val quantity: Int? = null,
    val modifier: String? = null,
    val negated: Boolean = false,
    val originalSegment: String,
    val destinationTableNumber: Int? = null
)

data class ParserResult(
    val rawTranscript: String,
    val normalizedTranscript: String,
    val intents: List<ParsedIntent>
)

data class OrderAction(
    val actionId: String = UUID.randomUUID().toString(),
    val type: ActionType,
    val restaurantId: String = "fixture-restaurant",
    val employeeId: String = "fixture-employee",
    val tableNumber: Int? = null,
    val orderId: String? = null,
    val productId: String? = null,
    val quantity: Int? = null,
    val modifier: String? = null,
    val sourceTurnId: String,
    val requiresConfirmation: Boolean = true
) {
    fun summary(menu: LocalMenuRepository): String {
        val productName = productId?.let(menu::displayName).orEmpty()
        val quantityText = quantity?.let { "$it " }.orEmpty()
        val tableText = tableNumber?.let { "میز $it" } ?: "میز نامشخص"
        return when (type) {
            ActionType.ADD_ITEM ->
                "$quantityText$productName برای $tableText"
            ActionType.CHANGE_QUANTITY ->
                "تعداد $productName برای $tableText به ${quantity ?: "؟"}"
            ActionType.REMOVE_ITEM ->
                "حذف $productName از $tableText"
            ActionType.SET_MODIFIER ->
                "$productName برای $tableText ${modifier.orEmpty()}"
            ActionType.SEND_ORDER ->
                "ارسال سفارش $tableText به آشپزخونه"
        }
    }
}

data class OrderLine(
    val productId: String,
    val quantity: Int,
    val modifiers: Set<String> = emptySet()
)

data class FakeOrder(
    val id: String,
    val tableNumber: Int,
    val isOpen: Boolean = true,
    val isSentToKitchen: Boolean = false,
    val lines: List<OrderLine> = emptyList()
)

data class ExecutionResult(
    val actionId: String,
    val status: ExecutionStatus,
    val message: String
)

data class ConversationTurn(
    val turnId: String,
    val rawTranscript: String,
    val normalizedTranscript: String,
    val parserResult: ParserResult,
    val state: ConversationState,
    val responses: List<String>,
    val pendingAction: OrderAction?,
    val pendingClarification: ClarificationType?,
    val executionResults: List<ExecutionResult>,
    val currentTable: Int?,
    val currentOrderId: String?,
    val orderSummaries: List<String>
) {
    val response: String
        get() = responses.joinToString(" ")
}

data class ConversationTimeouts(
    val pendingMs: Long = 30_000L,
    val referenceMs: Long = 5 * 60_000L,
    val inactiveSessionMs: Long = 10 * 60_000L
)
