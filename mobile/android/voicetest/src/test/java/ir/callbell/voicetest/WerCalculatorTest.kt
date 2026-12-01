package ir.callbell.voicetest

import org.junit.Assert.assertEquals
import org.junit.Test

class WerCalculatorTest {

    private val calculator = WerCalculator()

    @Test
    fun `identical transcripts have zero errors`() {
        val text = "برای میز پنج دو تا پیتزا مخصوص ثبت کن"
        val rates = calculator.errorRates(text, text)
        assertEquals(0.0, rates.wordErrorRate, 1e-9)
        assertEquals(0.0, rates.characterErrorRate, 1e-9)
        assertEquals(0, rates.substitutions + rates.deletions + rates.insertions)
    }

    @Test
    fun `single word substitution counts one error`() {
        val rates = calculator.errorRates(
            "دو تا پیتزا",
            "سه تا پیتزا"
        )
        assertEquals(1.0 / 3.0, rates.wordErrorRate, 1e-9)
        assertEquals(1, rates.substitutions)
    }

    @Test
    fun `deleted word counts as deletion`() {
        val rates = calculator.errorRates(
            "برای میز دو دوغ",
            "برای میز دو"
        )
        assertEquals(1.0 / 4.0, rates.wordErrorRate, 1e-9)
        assertEquals(1, rates.deletions)
    }

    @Test
    fun `inserted word counts as insertion and can exceed one`() {
        val rates = calculator.errorRates(
            "پیتزا",
            "یه پیتزا بزرگ اضافه کن"
        )
        // One matched word + 4 insertions against a 1-word reference.
        assertEquals(4, rates.insertions)
        assertEquals(4.0, rates.wordErrorRate, 1e-9)
    }

    @Test
    fun `normalization makes digit variants equal but word suffix still counts`() {
        // ٥ (Arabic-Indic) normalizes to the same "5" as ۵ (Persian digit);
        // «پیتزای» vs «پیتزا» stays one substitution out of 5 reference words.
        val rates = calculator.errorRates(
            "برای میز ۵ پیتزا مخصوص",
            "برای میز ٥ پیتزای مخصوص"
        )
        assertEquals(1.0 / 5.0, rates.wordErrorRate, 1e-9)
        assertEquals(1, rates.substitutions)
    }

    @Test
    fun `empty reference with non-empty hypothesis is full error`() {
        assertEquals(1.0, calculator.wordErrorRate("", "پیتزا"), 1e-9)
    }

    @Test
    fun `both empty is perfect`() {
        val rates = calculator.errorRates("", "")
        assertEquals(0.0, rates.wordErrorRate, 1e-9)
        assertEquals(0.0, rates.characterErrorRate, 1e-9)
    }

    @Test
    fun `punctuation and zwnj differences are ignored`() {
        assertEquals(
            0.0,
            calculator.wordErrorRate(
                "پیتزا مخصوص، برای میز ۲.",
                "پیتزا مخصوص برای میز ۲"
            ),
            1e-9
        )
    }

    @Test
    fun `character error rate is finer than word error rate`() {
        val word = calculator.wordErrorRate("چلوکباب", "چلو کباب")
        val character = calculator.characterErrorRate("چلوکباب", "چلو کباب")
        // Token split = 1 substitution + 1 insertion (WER 2.0);
        // at character level it is a single inserted space (1 of 7 chars).
        assertEquals(2.0, word, 1e-9)
        assertEquals(1.0 / 7.0, character, 1e-9)
    }
}
