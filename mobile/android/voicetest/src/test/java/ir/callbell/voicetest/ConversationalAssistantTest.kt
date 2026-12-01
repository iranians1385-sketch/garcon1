package ir.callbell.voicetest

import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test

class ConversationalAssistantTest {

    @Test
    fun normalizesPersianArabicLettersDigitsAndSpacingWithoutChangingWords() {
        val normalizer = PersianTextNormalizer()
        assertEquals("یک کباب 123", normalizer.normalize("يک كَباب\u200c۱۲۳"))
        assertEquals("نمی خوام", normalizer.normalize("نمی‌خوام"))
    }

    @Test
    fun parserSeparatesTwoRequestsAndExtractsTableProductAndQuantity() {
        val parser = parser()
        val result = parser.parse("برای میز پنج دو تا پیتزا مخصوص ثبت کن، راستی سفارش میز سه رو بفرست آشپزخونه")
        assertEquals(2, result.intents.size)
        assertEquals(IntentType.ADD_ITEM, result.intents[0].type)
        assertEquals(5, result.intents[0].tableNumber)
        assertEquals(2, result.intents[0].quantity)
        assertEquals(listOf("pizza_special"), result.intents[0].productIds)
        assertEquals(IntentType.SEND_ORDER, result.intents[1].type)
        assertEquals(3, result.intents[1].tableNumber)
    }

    @Test
    fun parserReadsColloquialOneWithoutConfusingItWithTable() {
        val parsed = parser().parse("برای میز پنج یه نوشابه بزن").intents.single()
        assertEquals("intent=$parsed", 5, parsed.tableNumber)
        assertEquals("intent=$parsed", 1, parsed.quantity)
    }

    @Test
    fun addRequiresConfirmationAndOnlyThenChangesFakeOrder() {
        val assistant = startedAssistant()
        val proposal = assistant.processTranscript("برای میز پنج دو تا پیتزا مخصوص ثبت کن", 2_000)
        assertEquals(ConversationState.CONFIRMING, proposal.state)
        assertTrue(proposal.response.contains("ثبت کنم"))
        assertTrue(order(assistant, 5).lines.isEmpty())

        val confirmation = assistant.processTranscript("آره", 3_000)
        assertEquals(ExecutionStatus.SUCCESS, confirmation.executionResults.single().status)
        assertEquals(listOf(OrderLine("pizza_special", 2)), order(assistant, 5).lines)
    }

    @Test
    fun affirmativeCannotFillMissingTableOrProduct() {
        val assistant = startedAssistant()
        assertTrue(assistant.processTranscript("دو تا نوشابه اضافه کن", 2_000).response.contains("کدوم میز"))
        val answer = assistant.processTranscript("آره", 3_000)
        assertTrue(answer.response.contains("شمارهٔ میز"))
        assertTrue(assistant.orderStore.allOrders().all { it.lines.isEmpty() })
    }

    @Test
    fun asksWhichTableWhenMissingAndResumesSameActionAfterClarification() {
        val assistant = startedAssistant()
        val question = assistant.processTranscript("دو تا نوشابه اضافه کن", 2_000)
        assertEquals(ClarificationType.TABLE, question.pendingClarification)
        val summary = assistant.processTranscript("میز پنج", 3_000)
        assertEquals(ConversationState.CONFIRMING, summary.state)
        assertTrue(summary.response.contains("نوشابه"))
        assertTrue(order(assistant, 5).lines.isEmpty())
        assistant.processTranscript("بله", 4_000)
        assertEquals(2, order(assistant, 5).lines.single().quantity)
    }

    @Test
    fun ambiguousDooghIsClarifiedAndNotSilentlyChosen() {
        val assistant = startedAssistant()
        val question = assistant.processTranscript("برای میز پنج یه دوغ اضافه کن", 2_000)
        assertEquals(ClarificationType.PRODUCT, question.pendingClarification)
        assertTrue(question.response.contains("محلی یا بطری"))
        assertTrue(order(assistant, 5).lines.isEmpty())

        val summary = assistant.processTranscript("محلی", 3_000)
        assertEquals("doogh_local", summary.pendingAction?.productId)
        assertEquals(1, summary.pendingAction?.quantity)
        assistant.processTranscript("آره", 4_000)
        assertEquals("doogh_local", order(assistant, 5).lines.single().productId)
    }

    @Test
    fun clarificationAsksForMissingQuantity() {
        val assistant = startedAssistant()
        val question = assistant.processTranscript("برای میز پنج پیتزا مخصوص اضافه کن", 2_000)
        assertEquals(ClarificationType.QUANTITY, question.pendingClarification)
        assertTrue(question.response.contains("چند تا"))
        val summary = assistant.processTranscript("دو تا", 3_000)
        assertEquals(2, summary.pendingAction?.quantity)
        assertEquals(ConversationState.CONFIRMING, summary.state)
    }

    @Test
    fun correctionReplacesPendingQuantityAndInvalidatesPreviousAction() {
        val assistant = startedAssistant()
        val original = assistant.processTranscript("برای میز پنج دو تا پیتزا بزن", 2_000)
        val oldActionId = original.pendingAction!!.actionId
        val corrected = assistant.processTranscript("نه، منظورم سه تا بود", 3_000)
        assertEquals(3, corrected.pendingAction?.quantity)
        assertTrue(oldActionId != corrected.pendingAction?.actionId)
        assertTrue(order(assistant, 5).lines.isEmpty())
        assistant.processTranscript("آره", 4_000)
        assertEquals(3, order(assistant, 5).lines.single().quantity)
    }

    @Test
    fun negativeQuantityCorrectionKeepsAddPendingUntilFreshConfirmation() {
        val assistant = startedAssistant()
        val proposal = assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)
        val corrected = assistant.processTranscript("نه دوتا", 3_000)

        assertEquals(2, corrected.pendingAction?.quantity)
        assertTrue(proposal.pendingAction!!.actionId != corrected.pendingAction?.actionId)
        assertTrue(order(assistant, 5).lines.isEmpty())

        val confirmation = assistant.processTranscript("آره", 4_000)
        assertEquals(ExecutionStatus.SUCCESS, confirmation.executionResults.single().status)
        assertEquals(2, order(assistant, 5).lines.single().quantity)
    }

    @Test
    fun negativeOneThenThreeCorrectsToLastQuantity() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)

        val corrected = assistant.processTranscript("نه یکی، سه تا", 3_000)

        assertEquals(3, corrected.pendingAction?.quantity)
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun explicitNegativeCancelCancelsInsteadOfChangingQuantity() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)

        val cancelled = assistant.processTranscript("نه، لغوش کن", 3_000)

        assertNull(cancelled.pendingAction)
        assertEquals(1, cancelled.responses.size)
        assertTrue(cancelled.response.contains("لغو"))
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun colloquialCancelInvalidatesPendingBeforeItsTimeout() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)

        val cancelled = assistant.processTranscript("ولش", 3_000)

        assertNull(cancelled.pendingAction)
        assertEquals(1, cancelled.responses.size)
        assertTrue(cancelled.response.contains("لغو"))
    }

    @Test
    fun cancelledPendingActionCannotProduceMessageAtItsOldDeadline() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)
        assistant.processTranscript("ولش", 3_000)

        val lateEvent = assistant.processTranscript("آره", 32_000)

        assertFalse(lateEvent.response.contains("زمان تأیید"))
        assertTrue(lateEvent.executionResults.isEmpty())
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun cancellingAtDeadlineDoesNotAlsoEmitTimeout() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)

        val cancelled = assistant.processTranscript("ولش نفهمیدی", 32_000)

        assertNull(cancelled.pendingAction)
        assertEquals(1, cancelled.responses.size)
        assertFalse(cancelled.response.contains("زمان تأیید"))
        assertTrue(cancelled.response.contains("لغو"))
    }

    @Test
    fun expiredPendingActionTimesOutOnlyOnceAndLateConfirmationCannotExecute() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)

        val expired = assistant.processTranscript("آره", 32_000)
        val lateEvent = assistant.processTranscript("آره", 33_000)

        assertEquals(1, expired.responses.size)
        assertTrue(expired.response.contains("زمان تأیید"))
        assertFalse(lateEvent.response.contains("زمان تأیید"))
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun tableTransferIsNotQuantityChangeAndNeverMutatesFixtureOrders() {
        val assistant = startedAssistant()
        val before = assistant.orderStore.allOrders()
        val parsed = parser().parse("سفارش‌های میز پنج رو به میز دو تغییر بده").intents.single()
        assertEquals(IntentType.MOVE_ORDER, parsed.type)
        assertEquals(5, parsed.tableNumber)
        assertEquals(2, parsed.destinationTableNumber)

        val result = assistant.processTranscript("سفارش‌های میز پنج رو به میز دو تغییر بده", 2_000)

        assertFalse(result.response.contains("چند تا"))
        assertTrue(result.response.contains("پشتیبانی"))
        assertTrue(result.executionResults.isEmpty())
        assertEquals(before, assistant.orderStore.allOrders())
    }

    @Test
    fun transcriptFromPreviousSessionCannotChangeNewConversation() {
        val assistant = startedAssistant()
        val staleSessionId = assistant.lastSessionId!!
        assistant.endSession()
        assistant.startSession(2_000)

        val result = assistant.processTranscript(
            "برای میز پنج یه نوشابه بزن",
            staleSessionId,
            3_000
        )

        assertNull(result.pendingAction)
        assertNull(assistant.pendingActionSummary)
        assertTrue(order(assistant, 5).lines.isEmpty())
        assertTrue(assistant.isSessionActive)
        assertTrue(staleSessionId != assistant.lastSessionId)
    }

    @Test
    fun transcriptWithoutSessionIdIsRejectedWithoutCreatingPendingAction() {
        val assistant = startedAssistant()
        val method = ConversationalAssistant::class.java.getMethod(
            "processTranscript",
            String::class.java,
            String::class.java,
            Long::class.javaPrimitiveType
        )

        try {
            method.invoke(assistant, "برای میز پنج یه نوشابه بزن", null, 2_000L)
            throw AssertionError("A transcript without a session ID must be rejected.")
        } catch (e: java.lang.reflect.InvocationTargetException) {
            assertTrue(e.cause is NullPointerException)
        }

        assertNull(assistant.pendingActionSummary)
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun currentSessionIdIsAcceptedForTranscript() {
        val assistant = startedAssistant()
        val sessionId = assistant.lastSessionId!!

        val result = assistant.processTranscript(
            "برای میز پنج یه نوشابه بزن",
            sessionId,
            2_000
        )

        assertEquals(ActionType.ADD_ITEM, result.pendingAction?.type)
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun callbackSessionGateAcceptsOnlyTheActiveTokenOrInactiveBenchmarkCallbacks() {
        val assistant = startedAssistant()
        val oldSessionId = assistant.lastSessionId!!
        assertTrue(assistant.isCallbackSessionCurrent(oldSessionId))
        assertFalse(assistant.isCallbackSessionCurrent(null))

        assistant.endSession()
        assistant.startSession(2_000)
        val currentSessionId = assistant.lastSessionId!!

        assertFalse(assistant.isCallbackSessionCurrent(oldSessionId))
        assertTrue(assistant.isCallbackSessionCurrent(currentSessionId))
        assertFalse(assistant.setListening(false, oldSessionId))
        assertTrue(assistant.setListening(true, currentSessionId))
        assertEquals(ConversationState.LISTENING, assistant.currentState)
    }

    @Test
    fun moveOrderExplicitlyCancelsPendingDraftWithoutExecutingEitherRequest() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه نوشابه بزن", 2_000)
        val before = assistant.orderStore.allOrders()

        val result = assistant.processTranscript(
            "سفارش‌های میز پنج رو به میز دو تغییر بده",
            3_000
        )

        assertNull(result.pendingAction)
        assertEquals(1, result.responses.size)
        assertTrue(result.response.contains("پشتیبانی"))
        assertTrue(result.response.contains("لغو"))
        assertTrue(result.executionResults.isEmpty())
        assertEquals(before, assistant.orderStore.allOrders())

        val lateConfirmation = assistant.processTranscript("آره", 4_000)
        assertTrue(lateConfirmation.executionResults.isEmpty())
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun moveOrderCancelsPendingClarificationInsteadOfUsingItsTableNumbersAsAnAnswer() {
        val assistant = startedAssistant()
        val clarification = assistant.processTranscript("دو تا نوشابه اضافه کن", 2_000)
        assertEquals(ClarificationType.TABLE, clarification.pendingClarification)
        val before = assistant.orderStore.allOrders()

        val result = assistant.processTranscript(
            "سفارش‌های میز پنج رو به میز دو تغییر بده",
            3_000
        )

        assertNull(result.pendingAction)
        assertNull(result.pendingClarification)
        assertEquals(1, result.responses.size)
        assertTrue(result.response.contains("پشتیبانی"))
        assertTrue(result.response.contains("لغو"))
        assertTrue(result.executionResults.isEmpty())
        assertEquals(before, assistant.orderStore.allOrders())

        val lateConfirmation = assistant.processTranscript("آره", 4_000)
        assertTrue(lateConfirmation.executionResults.isEmpty())
        assertTrue(assistant.orderStore.allOrders().all { it.lines.isEmpty() })
    }

    @Test
    fun correctionChangesTableAndRequiresFreshConfirmation() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه نوشابه بزن", 2_000)
        val corrected = assistant.processTranscript("نه، منظورم میز شش بود", 3_000)
        assertEquals(6, corrected.pendingAction?.tableNumber)
        assertTrue(order(assistant, 5).lines.isEmpty())
        assertTrue(order(assistant, 6).lines.isEmpty())
        assistant.processTranscript("آره", 4_000)
        assertEquals("cola", order(assistant, 6).lines.single().productId)
    }

    @Test
    fun contextFollowsExplicitTableChangeAndDoesNotLeakAcrossTables() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)
        assistant.processTranscript("آره", 3_000)
        assistant.processTranscript("برای میز دو یه نوشابه بزن", 4_000)
        assistant.processTranscript("آره", 5_000)
        val next = assistant.processTranscript("یه دوغ هم اضافه کن", 6_000)
        assertEquals(2, next.pendingAction?.tableNumber)
        assertEquals(1, order(assistant, 5).lines.single().quantity)
        assertTrue(order(assistant, 2).lines.any { it.productId == "cola" })
    }

    @Test
    fun ambiguousRecentItemReferenceRequiresClarification() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه پیتزا بزن", 2_000)
        assistant.processTranscript("آره", 3_000)
        assistant.processTranscript("یه نوشابه هم اضافه کن", 4_000)
        assistant.processTranscript("آره", 5_000)
        val remove = assistant.processTranscript("اون یکی رو حذف کن", 6_000)
        assertEquals(ClarificationType.TARGET_ITEM, remove.pendingClarification)
        assertTrue(remove.response.contains("کدوم آیتم"))
        assertEquals(2, order(assistant, 5).lines.size)
    }

    @Test
    fun multipleOpenOrdersMustBeSelectedExplicitly() {
        val assistant = startedAssistant()
        assistant.addOpenOrderForTest(5, "fixture-order-five-second")
        val question = assistant.processTranscript("برای میز پنج یه نوشابه بزن", 2_000)
        assertEquals(ClarificationType.ORDER, question.pendingClarification)
        assertTrue(question.response.contains("چند سفارش باز"))
        assertTrue(assistant.orderStore.allOrders().all { it.lines.isEmpty() })

        val summary = assistant.processTranscript("دومی", 3_000)
        assertEquals("fixture-order-five-second", summary.pendingAction?.orderId)
        assistant.processTranscript("آره", 4_000)
        assertEquals("cola", assistant.orderStore.order("fixture-order-five-second")!!.lines.single().productId)
        assertTrue(assistant.orderStore.order("fixture-order-5")!!.lines.isEmpty())
    }

    @Test
    fun supportsChangeRemoveAndModifierWithExistingItems() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج دو تا پیتزا بزن", 2_000)
        assistant.processTranscript("آره", 3_000)

        assistant.processTranscript("تعداد پیتزاهای میز پنج رو از دو به سه تغییر بده", 4_000)
        assistant.processTranscript("آره", 5_000)
        assertEquals(3, order(assistant, 5).lines.single().quantity)

        assistant.processTranscript("پیتزا رو بدون پنیر کن", 6_000)
        assistant.processTranscript("آره", 7_000)
        assertTrue("بدون پنیر" in order(assistant, 5).lines.single().modifiers)

        assistant.processTranscript("پیتزا رو حذف کن", 8_000)
        assistant.processTranscript("آره", 9_000)
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun sendOrderRequiresConfirmationAndOnlySuccessReportsSent() {
        val assistant = startedAssistant()
        val proposal = assistant.processTranscript("سفارش میز سه رو بفرست آشپزخونه", 2_000)
        assertEquals(ActionType.SEND_ORDER, proposal.pendingAction?.type)
        assertFalse(order(assistant, 3).isSentToKitchen)
        val result = assistant.processTranscript("آره", 3_000)
        assertTrue(result.response.contains("ارسال شد"))
        assertTrue(order(assistant, 3).isSentToKitchen)
    }

    @Test
    fun cancelAndNegativeConfirmationNeverExecutePendingAction() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج دو تا پیتزا بزن", 2_000)
        val canceled = assistant.processTranscript("نه، فعلاً نفرست", 3_000)
        assertTrue(canceled.response.contains("لغو"))
        assertNull(canceled.pendingAction)
        assertTrue(order(assistant, 5).lines.isEmpty())

        assistant.processTranscript("برای میز پنج یه نوشابه بزن", 4_000)
        assistant.processTranscript("نه", 5_000)
        assertTrue(order(assistant, 5).lines.isEmpty())
    }

    @Test
    fun combinedAffirmationAndNewRequestAreProcessedSeparately() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه دوغ محلی اضافه کن", 2_000)
        val result = assistant.processTranscript(
            "آره، راستی سفارش میز سه رو هم بفرست آشپزخونه",
            3_000
        )
        assertEquals(ExecutionStatus.SUCCESS, result.executionResults.single().status)
        assertEquals("doogh_local", order(assistant, 5).lines.single().productId)
        assertEquals(ActionType.SEND_ORDER, result.pendingAction?.type)
        assertEquals(3, result.pendingAction?.tableNumber)
        assertFalse(order(assistant, 3).isSentToKitchen)
        val sent = assistant.processTranscript("بله", 4_000)
        assertTrue(order(assistant, 3).isSentToKitchen)
        assertTrue(sent.response.contains("ارسال شد"))
    }

    @Test
    fun pendingAndSessionExpirationPreventStaleExecution() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه نوشابه بزن", 2_000)
        val expired = assistant.processTranscript("آره", 33_000)
        assertTrue(expired.response.contains("زمان تأیید گذشت"))
        assertTrue(order(assistant, 5).lines.isEmpty())

        assistant.processTranscript("برای میز پنج یه نوشابه بزن", 40_000)
        val sessionExpired = assistant.processTranscript("آره", 10 * 60_000L + 40_000L)
        assertFalse(assistant.isSessionActive)
        assertTrue(order(assistant, 5).lines.isEmpty())
        assertTrue(sessionExpired.response.contains("زمان مکالمه"))
    }

    @Test
    fun expiredTableReferenceCannotBeReused() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه نوشابه بزن", 2_000)
        assistant.processTranscript("آره", 3_000)
        val next = assistant.processTranscript("یه پیتزا اضافه کن", 5 * 60_000L + 4_000L)
        assertEquals(ClarificationType.TABLE, next.pendingClarification)
        assertNull(next.pendingAction?.tableNumber)
    }

    @Test
    fun unsupportedRequestDoesNotMutateFixture() {
        val assistant = startedAssistant()
        val result = assistant.processTranscript("صورتحساب میز پنج رو ببند", 2_000)
        assertTrue(result.response.contains("پشتیبانی"))
        assertTrue(assistant.orderStore.allOrders().all { it.lines.isEmpty() })
        assertTrue(result.executionResults.isEmpty())
    }

    @Test
    fun validatorRejectsUnavailableProductPermissionAndInvalidModifier() {
        val unavailable = MenuProduct("sold_out", "غذای ناموجود", listOf("غذای ناموجود"), category = "غذا", available = false)
        val menu = LocalMenuRepository(products = LocalMenuRepository.fixtureProducts() + unavailable)
        val assistant = ConversationalAssistant(menu = menu).apply { startSession(1_000) }
        val noStock = assistant.processTranscript("برای میز پنج یه غذای ناموجود اضافه کن", 2_000)
        assertTrue(noStock.response.contains("موجود نیست"))
        assertTrue(order(assistant, 5).lines.isEmpty())

        val denied = startedAssistant()
        denied.setPermissionForTest(ActionType.ADD_ITEM, false)
        val deniedTurn = denied.processTranscript("برای میز پنج یه نوشابه اضافه کن", 2_000)
        assertTrue(deniedTurn.response.contains("اجازه"))
        assertTrue(order(denied, 5).lines.isEmpty())
    }

    @Test
    fun failedAndUnknownExecutorResultsNeverClaimSuccessOrRetry() {
        val failedAssistant = startedAssistant()
        failedAssistant.processTranscript("برای میز پنج یه نوشابه اضافه کن", 2_000)
        failedAssistant.setNextExecutionOutcome(ExecutionStatus.FAILURE)
        val failure = failedAssistant.processTranscript("آره", 3_000)
        assertEquals(ExecutionStatus.FAILURE, failure.executionResults.single().status)
        assertFalse(failure.response.contains("ثبت شد"))
        assertTrue(order(failedAssistant, 5).lines.isEmpty())

        val unknownAssistant = startedAssistant()
        unknownAssistant.processTranscript("برای میز پنج یه نوشابه اضافه کن", 2_000)
        unknownAssistant.setNextExecutionOutcome(ExecutionStatus.UNKNOWN)
        val unknown = unknownAssistant.processTranscript("آره", 3_000)
        assertEquals(ExecutionStatus.UNKNOWN, unknown.executionResults.single().status)
        assertTrue(unknown.response.contains("دوباره ارسال نمی‌کنم"))
        assertTrue(order(unknownAssistant, 5).lines.isEmpty())
    }

    @Test
    fun executorIsIdempotentForRepeatedActionId() {
        val store = FakeOrderStore()
        val menu = LocalMenuRepository()
        val action = OrderAction(
            actionId = "stable-id",
            type = ActionType.ADD_ITEM,
            tableNumber = 5,
            orderId = "fixture-order-5",
            productId = "cola",
            quantity = 1,
            sourceTurnId = "turn"
        )
        val validated = OrderActionValidator(store, menu).validate(action)
        val validatedAction = validated.action!!
        val executor = FakeOrderExecutor(store)
        val first = executor.execute(validatedAction)
        val second = executor.execute(validatedAction)
        assertEquals(ExecutionStatus.SUCCESS, first.status)
        assertEquals(first, second)
        assertEquals(1, store.order("fixture-order-5")!!.lines.single().quantity)
    }

    @Test
    fun tableAndOrderValidationRejectMismatchedReferences() {
        val store = FakeOrderStore()
        val action = OrderAction(
            type = ActionType.ADD_ITEM,
            tableNumber = 6,
            orderId = "fixture-order-5",
            productId = "cola",
            quantity = 1,
            sourceTurnId = "turn"
        )
        assertFalse(OrderActionValidator(store, LocalMenuRepository()).validate(action).valid)
    }

    @Test
    fun endAndRestartIsolatesConversationContextButKeepsFakeOrders() {
        val assistant = startedAssistant()
        assistant.processTranscript("برای میز پنج یه نوشابه اضافه کن", 2_000)
        assistant.processTranscript("آره", 3_000)
        assistant.endSession()
        assistant.startSession(4_000)
        val next = assistant.processTranscript("یه پیتزا اضافه کن", 5_000)
        assertEquals(ClarificationType.TABLE, next.pendingClarification)
        assertNull(next.currentTable)
        assertTrue(order(assistant, 5).lines.isNotEmpty())
    }

    @Test
    fun parserRegressionCoversThirtySixUtteranceVariants() {
        val cases = listOf(
            "برای میز پنج دو تا پیتزا مخصوص ثبت کن" to IntentType.ADD_ITEM,
            "یه نوشابه هم به سفارش میز سه اضافه کن" to IntentType.ADD_ITEM,
            "سفارش میز هفت رو بفرست آشپزخونه" to IntentType.SEND_ORDER,
            "تعداد برگرهای میز چهار رو از دو به سه تغییر بده" to IntentType.CHANGE_QUANTITY,
            "برای میز دو یک چلوکباب ثبت کن" to IntentType.ADD_ITEM,
            "برای میز پنج دوغ اضافه کن" to IntentType.ADD_ITEM,
            "دوغ رو حذف کن" to IntentType.REMOVE_ITEM,
            "اون یکی رو بدون پنیر کن" to IntentType.SET_MODIFIER,
            "آره" to IntentType.ANSWER_YES,
            "نه" to IntentType.ANSWER_NO,
            "فعلا نفرست" to IntentType.CANCEL_PENDING,
            "صورتحساب میز پنج رو ببند" to IntentType.UNSUPPORTED,
            "وضعیت سفارش میز دو چطوره" to IntentType.ASK_STATUS,
            "نه منظورم سه تا بود" to IntentType.CORRECT_PREVIOUS,
            "برای میز شش یه کولا بزن" to IntentType.ADD_ITEM,
            "سفارش میز سه رو ارسال کن" to IntentType.SEND_ORDER,
            "برای میز یک یه برگر کلاسیک اضافه کن" to IntentType.ADD_ITEM,
            "برای میز دو چلوکباب و دوغ اضافه کن" to IntentType.ADD_ITEM,
            "برای میز چهار پیتزا بدون قارچ ثبت کن" to IntentType.ADD_ITEM,
            "برای میز نه یک نوشابه بزن" to IntentType.ADD_ITEM,
            "برای میز هشت یه پیتزا اضافه کن" to IntentType.ADD_ITEM,
            "برای میز هفت دو نوشابه اضافه کن" to IntentType.ADD_ITEM,
            "برای میز شش یه چلوکباب بزن" to IntentType.ADD_ITEM,
            "برای میز سه یه برگر بزن" to IntentType.ADD_ITEM,
            "برای میز دو یه دوغ محلی بزن" to IntentType.ADD_ITEM,
            "برای میز یک یه دوغ بطری ثبت کن" to IntentType.ADD_ITEM,
            "برای میز پنج پیتزا رو از دو به سه تغییر بده" to IntentType.CHANGE_QUANTITY,
            "برای میز سه نوشابه رو حذف کن" to IntentType.REMOVE_ITEM,
            "برای میز چهار برگر رو بدون پنیر کن" to IntentType.SET_MODIFIER,
            "برای میز پنج سفارش رو بفرست آشپزخانه" to IntentType.SEND_ORDER,
            "لغو کن" to IntentType.CANCEL_PENDING,
            "برای میز دو یه نوشابه اضافه نکن" to IntentType.ADD_ITEM,
            "این جمله نامفهومه" to IntentType.UNKNOWN,
            "میز پنج سفارش بازه" to IntentType.ASK_STATUS,
            "نه میز شش" to IntentType.CORRECT_PREVIOUS,
            "برای میز پنج یک پیتزا اضافه کن" to IntentType.ADD_ITEM
        )
        assertEquals(36, cases.size)
        val parser = parser()
        cases.forEachIndexed { index, (utterance, expected) ->
            val result = parser.parse(utterance)
            assertNotNull("Scenario ${index + 1} has no parse result: $utterance", result.intents.firstOrNull())
            assertEquals("Scenario ${index + 1}: $utterance", expected, result.intents.first().type)
            if (index == 31) assertTrue(result.intents.first().negated)
            assertEquals(utterance, result.rawTranscript)
        }
    }

    private fun startedAssistant(): ConversationalAssistant =
        ConversationalAssistant().apply { startSession(1_000) }

    private fun parser(): ConversationParser {
        val normalizer = PersianTextNormalizer()
        return ConversationParser(normalizer, LocalMenuRepository(normalizer))
    }

    private fun order(assistant: ConversationalAssistant, table: Int): FakeOrder =
        assistant.orderStore.openOrders(table).single()
}
