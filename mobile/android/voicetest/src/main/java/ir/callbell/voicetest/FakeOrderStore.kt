package ir.callbell.voicetest

class FakeOrderStore {
    val restaurantId: String = "fixture-restaurant"
    val employeeId: String = "fixture-employee"
    private val orders = linkedMapOf<String, FakeOrder>()
    private val permissions = mutableSetOf("ADD_ITEM", "CHANGE_QUANTITY", "REMOVE_ITEM", "SET_MODIFIER", "SEND_ORDER")
    private val completedActions = mutableSetOf<String>()

    init {
        (1..10).forEach { table ->
            val id = "fixture-order-$table"
            orders[id] = FakeOrder(id = id, tableNumber = table)
        }
    }

    fun allOrders(): List<FakeOrder> = orders.values.toList()

    fun openOrders(tableNumber: Int): List<FakeOrder> =
        orders.values.filter { it.tableNumber == tableNumber && it.isOpen }

    fun order(orderId: String): FakeOrder? = orders[orderId]

    fun hasExecuted(actionId: String): Boolean = actionId in completedActions

    fun setPermission(actionType: ActionType, allowed: Boolean) {
        val permission = actionType.name
        if (allowed) permissions += permission else permissions -= permission
    }

    fun hasPermission(actionType: ActionType): Boolean = actionType.name in permissions

    fun addOpenOrder(tableNumber: Int, orderId: String = "fixture-order-$tableNumber-${orders.size + 1}") {
        require(tableNumber in 1..10)
        require(orderId !in orders)
        orders[orderId] = FakeOrder(id = orderId, tableNumber = tableNumber)
    }

    fun reset() {
        orders.clear()
        completedActions.clear()
        (1..10).forEach { table ->
            val id = "fixture-order-$table"
            orders[id] = FakeOrder(id = id, tableNumber = table)
        }
        permissions.clear()
        permissions.addAll(setOf("ADD_ITEM", "CHANGE_QUANTITY", "REMOVE_ITEM", "SET_MODIFIER", "SEND_ORDER"))
    }

    internal fun markExecuted(actionId: String) {
        completedActions += actionId
    }

    internal fun updateOrder(order: FakeOrder) {
        orders[order.id] = order
    }
}

data class ActionValidation(
    val valid: Boolean,
    val action: OrderAction? = null,
    val message: String
)

class OrderActionValidator(
    private val store: FakeOrderStore,
    private val menu: LocalMenuRepository
) {
    fun validate(action: OrderAction): ActionValidation {
        if (action.restaurantId != store.restaurantId || action.employeeId != store.employeeId) {
            return ActionValidation(false, message = "رستوران یا کارمند آزمایشی معتبر نیست.")
        }
        val table = action.tableNumber
            ?: return ActionValidation(false, message = "شمارهٔ میز مشخص نیست.")
        if (table !in 1..10) return ActionValidation(false, message = "این شمارهٔ میز در دادهٔ آزمایشی وجود ندارد.")
        if (!store.hasPermission(action.type)) {
            return ActionValidation(false, message = "اجازهٔ انجام این عملیات در آزمون داده نشده است.")
        }
        if (store.hasExecuted(action.actionId)) {
            return ActionValidation(false, message = "این درخواست قبلاً پردازش شده است.")
        }

        val order = if (action.orderId != null) {
            store.order(action.orderId)
                ?.takeIf { it.isOpen && it.tableNumber == table }
                ?: return ActionValidation(false, message = "سفارش باز معتبر برای این میز پیدا نشد.")
        } else {
            val matches = store.openOrders(table)
            if (matches.size != 1) {
                return ActionValidation(false, message = "برای این میز دقیقاً یک سفارش باز پیدا نشد.")
            }
            matches.single()
        }

        when (action.type) {
            ActionType.ADD_ITEM -> {
                val product = action.productId?.let(menu::product)
                    ?: return ActionValidation(false, message = "محصول معتبر انتخاب نشده است.")
                if (!product.available) {
                    return ActionValidation(false, message = "${product.officialName} در منوی آزمایشی موجود نیست.")
                }
                val quantity = action.quantity
                    ?: return ActionValidation(false, message = "تعداد مشخص نیست.")
                if (quantity !in 1..99) return ActionValidation(false, message = "تعداد باید بین ۱ تا ۹۹ باشد.")
                val modifier = action.modifier
                if (modifier != null && modifier !in product.allowedModifiers) {
                    return ActionValidation(false, message = "این تغییر برای ${product.officialName} مجاز نیست.")
                }
            }
            ActionType.CHANGE_QUANTITY, ActionType.REMOVE_ITEM, ActionType.SET_MODIFIER -> {
                val product = action.productId?.let(menu::product)
                    ?: return ActionValidation(false, message = "محصول هدف مشخص نیست.")
                if (order.lines.none { it.productId == product.id }) {
                    return ActionValidation(false, message = "${product.officialName} در این سفارش ثبت نشده است.")
                }
                if (action.type == ActionType.CHANGE_QUANTITY &&
                    (action.quantity == null || action.quantity !in 1..99)
                ) {
                    return ActionValidation(false, message = "تعداد جدید باید بین ۱ تا ۹۹ باشد.")
                }
                if (action.type == ActionType.SET_MODIFIER) {
                    val modifier = action.modifier
                        ?: return ActionValidation(false, message = "تغییر موردنظر مشخص نیست.")
                    if (modifier !in product.allowedModifiers) {
                        return ActionValidation(false, message = "این تغییر برای ${product.officialName} مجاز نیست.")
                    }
                }
            }
            ActionType.SEND_ORDER -> {
                if (order.isSentToKitchen) {
                    return ActionValidation(false, message = "این سفارش قبلاً به آشپزخونه ارسال شده است.")
                }
            }
        }
        return ActionValidation(true, action.copy(orderId = order.id), "اعتبارسنجی موفق بود.")
    }
}

class FakeOrderExecutor(private val store: FakeOrderStore) {
    private val results = linkedMapOf<String, ExecutionResult>()
    private var nextOutcome: ExecutionStatus? = null

    fun setNextOutcome(status: ExecutionStatus) {
        nextOutcome = status
    }

    fun execute(action: OrderAction): ExecutionResult {
        results[action.actionId]?.let { return it }
        if (store.hasExecuted(action.actionId)) {
            return ExecutionResult(action.actionId, ExecutionStatus.FAILURE, "این درخواست قبلاً اجرا شده است.")
        }

        val outcome = nextOutcome ?: ExecutionStatus.SUCCESS
        nextOutcome = null
        if (outcome == ExecutionStatus.SUCCESS) apply(action)
        val message = when (outcome) {
            ExecutionStatus.SUCCESS -> "عملیات آزمایشی با موفقیت انجام شد."
            ExecutionStatus.FAILURE -> "عملیات آزمایشی ناموفق بود؛ سفارش تغییر نکرد."
            ExecutionStatus.UNKNOWN -> "نتیجهٔ عملیات آزمایشی نامشخص است؛ اجرای دوباره انجام نمی‌شود."
        }
        return ExecutionResult(action.actionId, outcome, message).also {
            results[action.actionId] = it
            store.markExecuted(action.actionId)
        }
    }

    private fun apply(action: OrderAction) {
        val orderId = action.orderId ?: return
        val order = store.order(orderId) ?: return
        val productId = action.productId
        val lines = order.lines.toMutableList()
        when (action.type) {
            ActionType.ADD_ITEM -> {
                val index = lines.indexOfFirst { it.productId == productId && it.modifiers == setOfNotNull(action.modifier) }
                if (index >= 0) {
                    val old = lines[index]
                    lines[index] = old.copy(quantity = old.quantity + (action.quantity ?: 0))
                } else if (productId != null) {
                    lines += OrderLine(productId, action.quantity ?: 1, setOfNotNull(action.modifier))
                }
            }
            ActionType.CHANGE_QUANTITY -> {
                val index = lines.indexOfFirst { it.productId == productId }
                if (index >= 0) lines[index] = lines[index].copy(quantity = action.quantity ?: lines[index].quantity)
            }
            ActionType.REMOVE_ITEM -> lines.removeAll { it.productId == productId }
            ActionType.SET_MODIFIER -> {
                val index = lines.indexOfFirst { it.productId == productId }
                if (index >= 0) {
                    val line = lines[index]
                    lines[index] = line.copy(modifiers = line.modifiers + action.modifier.orEmpty())
                }
            }
            ActionType.SEND_ORDER -> store.updateOrder(order.copy(isSentToKitchen = true))
        }
        if (action.type != ActionType.SEND_ORDER) store.updateOrder(order.copy(lines = lines))
    }
}
