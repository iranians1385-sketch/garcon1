package ir.callbell.voicetest

import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class ConversationScenarioCoverageTest {
    private data class Scenario(
        val name: String,
        val turns: List<String>,
        val responseContains: String,
        val pending: ClarificationType? = null,
        val expectedLines: Map<String, List<OrderLine>> = emptyMap(),
        val menu: LocalMenuRepository? = null,
        val startSession: Boolean = true,
        val prepare: (ConversationalAssistant) -> Unit = {}
    )

    @Test
    fun allThirtySevenConversationalScenariosPreserveSafeOrderState() {
        val cases = listOf(
            Scenario(
                "01 add and confirm",
                listOf("برای میز پنج دو تا پیتزا مخصوص ثبت کن", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("pizza_special", 2)))
            ),
            Scenario(
                "02 retain table for contextual addition",
                listOf(
                    "برای میز پنج یه پیتزا بزن", "آره",
                    "یه دوغ محلی هم اضافه کن", "آره"
                ),
                "ثبت شد",
                expectedLines = mapOf(
                    "fixture-order-5" to listOf(
                        OrderLine("pizza_special", 1),
                        OrderLine("doogh_local", 1)
                    )
                )
            ),
            Scenario(
                "defer second table until first action is confirmed",
                listOf(
                    "برای میز پنج یه پیتزا بزن، راستی برای میز سه یه نوشابه اضافه کن",
                    "آره"
                ),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("pizza_special", 1)))
            ),
            Scenario(
                "03 correct pending quantity",
                listOf("برای میز پنج دو تا پیتزا بزن", "نه، سه تا", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("pizza_special", 3)))
            ),
            Scenario(
                "04 correct pending table",
                listOf("برای میز پنج یه نوشابه بزن", "نه، میز شش", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-6" to listOf(OrderLine("cola", 1)))
            ),
            Scenario(
                "05 clarify missing table",
                listOf("دو تا نوشابه اضافه کن", "میز پنج", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("cola", 2)))
            ),
            Scenario(
                "06 clarify ambiguous doogh",
                listOf("برای میز پنج یه دوغ اضافه کن", "بطری", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("doogh_bottle", 1)))
            ),
            Scenario(
                "07 clarify missing quantity",
                listOf("برای میز پنج پیتزا اضافه کن", "سه تا", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("pizza_special", 3)))
            ),
            Scenario(
                "08 confirm kitchen send",
                listOf("سفارش میز سه رو بفرست آشپزخونه", "آره"),
                "ارسال شد"
            ),
            Scenario(
                "09 cancel kitchen send",
                listOf("سفارش میز سه رو بفرست آشپزخونه", "نه، فعلاً نفرست"),
                "لغو"
            ),
            Scenario(
                "10 remove existing product",
                listOf("برای میز پنج یه پیتزا بزن", "آره", "پیتزا رو حذف کن", "آره"),
                "حذف شد"
            ),
            Scenario(
                "11 change quantity",
                listOf(
                    "برای میز پنج دو تا پیتزا بزن", "آره",
                    "تعداد پیتزاهای میز پنج رو از دو به سه تغییر بده", "آره"
                ),
                "تغییر کرد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("pizza_special", 3)))
            ),
            Scenario(
                "12 set supported modifier",
                listOf("برای میز پنج یه پیتزا بزن", "آره", "پیتزا رو بدون پنیر کن", "آره"),
                "تغییر ثبت شد",
                expectedLines = mapOf(
                    "fixture-order-5" to listOf(
                        OrderLine("pizza_special", 1, setOf("بدون پنیر"))
                    )
                )
            ),
            Scenario(
                "13 select one of multiple orders",
                listOf("برای میز پنج یه نوشابه بزن", "دومی", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-five-second" to listOf(OrderLine("cola", 1))),
                prepare = { it.addOpenOrderForTest(5, "fixture-order-five-second") }
            ),
            Scenario(
                "14 table context does not cross sessions",
                listOf("برای میز پنج یه نوشابه بزن", "آره", "/end", "/start", "یه پیتزا اضافه کن"),
                "برای کدوم میز؟",
                ClarificationType.TABLE,
            ),
            Scenario(
                "15 ask on ambiguous recent item",
                listOf(
                    "برای میز پنج یه پیتزا بزن", "آره",
                    "یه نوشابه اضافه کن", "آره",
                    "اون یکی رو حذف کن"
                ),
                "کدوم آیتم",
                ClarificationType.TARGET_ITEM
            ),
            Scenario(
                "16 reject unsupported request",
                listOf("صورتحساب میز پنج رو ببند"),
                "پشتیبانی"
            ),
            Scenario(
                "17 recover from unknown utterance",
                listOf("امروز هوا چطوره"),
                "متوجه نشدم"
            ),
            Scenario(
                "18 expire pending confirmation",
                listOf("برای میز پنج یه نوشابه بزن", "/wait/31000", "آره"),
                "زمان تأیید گذشت"
            ),
            Scenario(
                "19 expire table reference",
                listOf("برای میز پنج یه نوشابه بزن", "آره", "/wait/300000", "یه پیتزا اضافه کن"),
                "برای کدوم میز؟",
                ClarificationType.TABLE
            ),
            Scenario(
                "20 reject unavailable product",
                listOf("برای میز پنج یه غذای ناموجود اضافه کن"),
                "موجود نیست",
                menu = LocalMenuRepository(
                    products = LocalMenuRepository.fixtureProducts() + MenuProduct(
                        "sold_out", "غذای ناموجود", listOf("غذای ناموجود"),
                        category = "غذا", available = false
                    )
                )
            ),
            Scenario(
                "21 reject operation without permission",
                listOf("برای میز پنج یه نوشابه اضافه کن"),
                "اجازه",
                prepare = { it.setPermissionForTest(ActionType.ADD_ITEM, false) }
            ),
            Scenario(
                "22 report executor failure",
                listOf("/fail", "برای میز پنج یه نوشابه اضافه کن", "آره"),
                "ناموفق"
            ),
            Scenario(
                "23 report unknown executor result",
                listOf("/unknown", "برای میز پنج یه نوشابه اضافه کن", "آره"),
                "دوباره ارسال نمی‌کنم"
            ),
            Scenario(
                "24 affirmative without pending question",
                listOf("آره"),
                "سؤالی"
            ),
            Scenario(
                "25 affirmative cannot answer table clarification",
                listOf("دو تا نوشابه اضافه کن", "آره"),
                "شمارهٔ میز",
                pending = ClarificationType.TABLE
            ),
            Scenario(
                "26 correct table while quantity is pending",
                listOf("برای میز پنج پیتزا اضافه کن", "نه، میز شش", "دو تا", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-6" to listOf(OrderLine("pizza_special", 2)))
            ),
            Scenario(
                "27 cancel product clarification",
                listOf("برای میز پنج یه دوغ اضافه کن", "لغو کن"),
                "لغو",
                expectedLines = emptyMap()
            ),
            Scenario(
                "28 select local doogh",
                listOf("برای میز پنج یه دوغ اضافه کن", "محلی", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("doogh_local", 1)))
            ),
            Scenario(
                "29 select first of multiple orders",
                listOf("برای میز پنج یه نوشابه بزن", "اولی", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("cola", 1))),
                prepare = { it.addOpenOrderForTest(5, "fixture-order-five-second") }
            ),
            Scenario(
                "30 explicit new table wins over old context",
                listOf(
                    "برای میز پنج یه پیتزا بزن", "آره",
                    "برای میز دو یه نوشابه بزن", "آره",
                    "یه دوغ محلی اضافه کن", "آره"
                ),
                "ثبت شد",
                expectedLines = mapOf(
                    "fixture-order-5" to listOf(OrderLine("pizza_special", 1)),
                    "fixture-order-2" to listOf(
                        OrderLine("cola", 1),
                        OrderLine("doogh_local", 1)
                    )
                )
            ),
            Scenario(
                "31 confirm first intent and clarify second separately",
                listOf(
                    "برای میز پنج یه دوغ محلی اضافه کن",
                    "آره، راستی سفارش میز سه رو هم بفرست آشپزخونه"
                ),
                "بفرستم؟",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("doogh_local", 1)))
            ),
            Scenario(
                "32 negated add is never executed",
                listOf("برای میز دو یه نوشابه اضافه نکن"),
                "اجرا نکردم",
                expectedLines = emptyMap()
            ),
            Scenario(
                "33 parse Persian digits",
                listOf("برای میز ۵ ۲ تا پیتزا اضافه کن", "آره"),
                "ثبت شد",
                expectedLines = mapOf("fixture-order-5" to listOf(OrderLine("pizza_special", 2)))
            ),
            Scenario(
                "34 require a session",
                listOf("برای میز پنج یه نوشابه بزن"),
                "شروع مکالمه",
                startSession = false
            ),
            Scenario(
                "35 reset session clears pending action",
                listOf("برای میز پنج یه نوشابه بزن", "/end", "/start", "آره"),
                "سؤالی",
                expectedLines = emptyMap()
            ),
            Scenario(
                "36 reject expired table reference",
                listOf("برای میز پنج یه پیتزا بزن", "آره", "/wait/301000", "یه نوشابه اضافه کن"),
                "برای کدوم میز؟",
                ClarificationType.TABLE
            )
        )

        assertEquals(37, cases.size)
        cases.forEachIndexed { index, scenario ->
            val menu = scenario.menu ?: LocalMenuRepository()
            val assistant = ConversationalAssistant(menu = menu)
            if (scenario.startSession) assistant.startSession(1_000)
            scenario.prepare(assistant)
            var now = 2_000L
            var last: ConversationTurn? = null
            scenario.turns.forEach { line ->
                when {
                    line == "/no-session" -> assistant.endSession()
                    line == "/start" -> assistant.startSession(now)
                    line == "/end" -> assistant.endSession()
                    line.startsWith("/wait/") -> now += line.removePrefix("/wait/").toLong()
                    line == "/fail" -> assistant.setNextExecutionOutcome(ExecutionStatus.FAILURE)
                    line == "/unknown" -> assistant.setNextExecutionOutcome(ExecutionStatus.UNKNOWN)
                    else -> last = assistant.processTranscript(line, now)
                }
                now += 1_000L
            }
            val result = last ?: throw AssertionError(
                "Scenario ${index + 1}: ${scenario.name} produced no turn"
            )
            assertTrue(
                "Scenario ${index + 1}: ${scenario.name}; response=${result.response}",
                result.response.contains(scenario.responseContains)
            )
            assertEquals(
                "Scenario ${index + 1}: ${scenario.name}",
                scenario.pending,
                result.pendingClarification
            )
            scenario.expectedLines.forEach { (orderId, expected) ->
                assertEquals(
                    "Scenario ${index + 1}: ${scenario.name} / $orderId",
                    expected,
                    assistant.orderStore.order(orderId)!!.lines
                )
            }
            assistant.orderStore.allOrders().forEach { order ->
                assertTrue(order.tableNumber in 1..10)
                order.lines.forEach { line ->
                    assertTrue("unknown product committed in ${scenario.name}", menu.product(line.productId) != null)
                    assertTrue(line.quantity in 1..99)
                }
            }
            if (result.executionResults.any { it.status == ExecutionStatus.SUCCESS }) {
                assertTrue(
                    "Success may only follow a validated fixture mutation: ${scenario.name}",
                    assistant.orderStore.allOrders().flatMap { it.lines }
                        .all { menu.product(it.productId) != null }
                )
            }
        }
    }

    @Test
    fun unknownExecutorOutcomeIsNotAutomaticallyRetriedByNextTurn() {
        val assistant = ConversationalAssistant().apply { startSession(1_000) }
        assistant.setNextExecutionOutcome(ExecutionStatus.UNKNOWN)
        assistant.processTranscript("برای میز پنج یه نوشابه اضافه کن", 2_000)
        val unknown = assistant.processTranscript("آره", 3_000)
        val next = assistant.processTranscript("آره", 4_000)
        assertEquals(ExecutionStatus.UNKNOWN, unknown.executionResults.single().status)
        assertTrue(next.executionResults.isEmpty())
        assertFalse(next.response.contains("ثبت شد"))
        assertTrue(assistant.orderStore.order("fixture-order-5")!!.lines.isEmpty())
    }

    @Test
    fun compoundUtteranceCannotMutateSecondTableBeforeItsOwnConfirmation() {
        val assistant = ConversationalAssistant().apply { startSession(1_000) }
        val initial = assistant.processTranscript(
            "برای میز پنج یه پیتزا بزن، راستی برای میز سه یه نوشابه اضافه کن",
            2_000
        )
        assertTrue(initial.response.contains("ثبت کنم"))

        val firstConfirmation = assistant.processTranscript("آره", 3_000)
        assertEquals(ExecutionStatus.SUCCESS, firstConfirmation.executionResults.single().status)
        assertTrue(assistant.pendingActionSummary!!.contains("میز 3"))
        assertEquals(
            listOf(OrderLine("pizza_special", 1)),
            assistant.orderStore.order("fixture-order-5")!!.lines
        )
        assertTrue(assistant.orderStore.order("fixture-order-3")!!.lines.isEmpty())

        val secondConfirmation = assistant.processTranscript("آره", 4_000)
        assertEquals(ExecutionStatus.SUCCESS, secondConfirmation.executionResults.single().status)
        assertEquals(
            listOf(OrderLine("cola", 1)),
            assistant.orderStore.order("fixture-order-3")!!.lines
        )
    }
}
