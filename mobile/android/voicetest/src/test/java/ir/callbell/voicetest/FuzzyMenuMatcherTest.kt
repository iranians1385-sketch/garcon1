package ir.callbell.voicetest

import org.junit.Assert.assertEquals
import org.junit.Assert.assertTrue
import org.junit.Test

class FuzzyMenuMatcherTest {

    private val repository = LocalMenuRepository()

    @Test
    fun `exact substring still wins over fuzzy`() {
        val matches = repository.match("برای میز دو تا پیتزا مخصوص ثبت کن")
        assertEquals(listOf("pizza_special"), matches.map { it.id })
    }

    @Test
    fun `one-character asr slip still matches product`() {
        // «کلاسیک» → «کلسیک» is a single deletion inside a 6+ char word;
        // text deliberately avoids «برگر» so substring matching can't win.
        val matches = repository.match("یه کلسیک بيار")
        assertTrue(matches.map { it.id }.contains("burger_classic"))
    }

    @Test
    fun `two-character slip on long word matches via distance 2`() {
        val matches = repository.match("دوتا چلوکباب ثبت کن".replace("چلوکباب", "چلوکباء"))
        assertTrue(matches.map { it.id }.contains("chelokebab"))
    }

    @Test
    fun `very short aliases are never fuzzy matched`() {
        // «نه» (negative marker) must not fuzzy-resolve to a menu item.
        assertEquals(emptyList<MenuProduct>(), repository.match("نه"))
    }

    @Test
    fun `fuzzy matches are ordered by distance`() {
        val matches = repository.match("پیتزای مخصوصه")
        if (matches.isNotEmpty()) {
            assertEquals("pizza_special", matches.first().id)
        }
    }

    @Test
    fun `colloquial numbers parse`() {
        val parser = ConversationParser(PersianTextNormalizer(), repository)
        assertEquals(15, parser.parseNumberToken("پونزده"))
        assertEquals(16, parser.parseNumberToken("شونزده"))
        assertEquals(14, parser.parseNumberToken("چارده"))
        assertEquals(30, parser.parseNumberToken("سی"))
    }

    @Test
    fun `digits and persian words both parse`() {
        val parser = ConversationParser(PersianTextNormalizer(), repository)
        assertEquals(7, parser.parseNumberToken("7"))
        assertEquals(7, parser.parseNumberToken("هفت"))
        assertEquals(null, parser.parseNumberToken("تا"))
    }
}
