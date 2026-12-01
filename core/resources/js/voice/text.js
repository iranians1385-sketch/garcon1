/**
 * Persian text utilities for the waiter voice assistant.
 * Pure functions, no DOM; shared by the NLU, the grammar builder and the tests.
 */

const CHAR_MAP = {
  'ي': 'ی', 'ى': 'ی', 'ئ': 'ی', 'ك': 'ک', 'ة': 'ه', 'ۀ': 'ه', 'ہ': 'ه',
  'أ': 'ا', 'إ': 'ا', 'ٱ': 'ا', 'ؤ': 'و',
};

const DIGIT_RE = /[۰-۹٠-٩]/g;
const toLatinDigit = (ch) => {
  const code = ch.charCodeAt(0);
  if (code >= 0x06f0 && code <= 0x06f9) return String(code - 0x06f0);
  if (code >= 0x0660 && code <= 0x0669) return String(code - 0x0660);
  return ch;
};

/**
 * Canonical form used everywhere: Persian letters, latin digits, no diacritics/tatweel,
 * ZWNJ and punctuation turned into spaces, single spaces, lower-case latin.
 * `keepAlef` keeps آ (only for display); matching always folds آ -> ا.
 */
export function normalizeFa(input, { keepAlef = false } = {}) {
  let s = String(input ?? '');
  s = s.replace(DIGIT_RE, toLatinDigit);
  s = s.replace(/[\u064B-\u065F\u0670\u06D6-\u06ED]/g, ''); // harakat
  s = s.replace(/\u0640/g, ''); // tatweel (لاتــه)
  s = s.replace(/[يىئكةۀہأإٱؤ]/g, (c) => CHAR_MAP[c] || c);
  if (!keepAlef) s = s.replace(/آ/g, 'ا');
  s = s.replace(/[\u200B-\u200F\u202A-\u202E\u2066-\u2069\uFEFF]/g, ' '); // ZWNJ & bidi marks
  s = s.replace(/[.,;:!?؟،؛«»"'()[\]{}\-_/\\|*+=<>~`@#$%^&]+/g, ' ');
  s = s.toLowerCase();
  // split glued digits and letters: "2تا" -> "2 تا", "میز4" -> "میز 4"
  s = s.replace(/(\d)([^\d\s])/g, '$1 $2').replace(/([^\d\s])(\d)/g, '$1 $2');
  return s.replace(/\s+/g, ' ').trim();
}

/** Consonant skeleton to absorb spelling variants (ط/ت, ص/س/ث, ز/ذ/ض/ظ, ح/ه, غ/ق, long vowels). */
export function skeleton(word) {
  let s = normalizeFa(word).replace(/\s+/g, '');
  s = s.replace(/[ط]/g, 'ت').replace(/[صث]/g, 'س').replace(/[ذضظ]/g, 'ز').replace(/[ح]/g, 'ه').replace(/[غ]/g, 'ق').replace(/ء/g, '');
  const head = s.slice(0, 1);
  const tail = s.slice(1).replace(/[اوی]/g, '');
  return (head + tail).replace(/(.)\1+/g, '$1');
}

export const tokenize = (s) => normalizeFa(s).split(' ').filter(Boolean);

/* ----------------------------- numbers ----------------------------- */

const UNITS = {
  'صفر': 0, 'یک': 1, 'یه': 1, 'یدونه': 1, 'یکی': 1, 'دو': 2, 'سه': 3, 'چهار': 4, 'چار': 4, 'پنج': 5,
  'شش': 6, 'شیش': 6, 'هفت': 7, 'هشت': 8, 'نه': 9, 'ده': 10, 'یازده': 11, 'دوازده': 12, 'سیزده': 13,
  'چهارده': 14, 'چارده': 14, 'پانزده': 15, 'پونزده': 15, 'شانزده': 16, 'شونزده': 16, 'هفده': 17, 'هیفده': 17,
  'هجده': 18, 'هیجده': 18, 'نوزده': 19,
};
const TENS = { 'بیست': 20, 'سی': 30, 'چهل': 40, 'پنجاه': 50, 'شصت': 60, 'هفتاد': 70, 'هشتاد': 80, 'نود': 90 };
const HUNDREDS = {
  'صد': 100, 'یکصد': 100, 'دویست': 200, 'سیصد': 300, 'چهارصد': 400, 'پانصد': 500, 'پونصد': 500,
  'ششصد': 600, 'هفتصد': 700, 'هشتصد': 800, 'نهصد': 900,
};
const ORDINALS = { 'اول': 1, 'یکم': 1, 'دوم': 2, 'سوم': 3, 'سیوم': 3 };
/** words that, glued or separate, only mark a count: "دوتا", "سه تایی", "یه دونه", "۲ عدد" */
export const COUNT_SUFFIXES = ['تا', 'تایی', 'دونه', 'دانه', 'عدد', 'تاش', 'پرس', 'پورس', 'لیوان', 'فنجون', 'فنجان', 'بشقاب'];

export const NUMBER_WORDS = [
  ...Object.keys(UNITS), ...Object.keys(TENS), ...Object.keys(HUNDREDS), ...Object.keys(ORDINALS), 'و',
];

function wordValue(w) {
  if (/^\d+$/.test(w)) return { v: parseInt(w, 10), kind: 'num' };
  if (w in UNITS) return { v: UNITS[w], kind: w === 'یه' || w === 'یدونه' || w === 'یکی' ? 'unit' : 'unit' };
  if (w in TENS) return { v: TENS[w], kind: 'ten' };
  if (w in HUNDREDS) return { v: HUNDREDS[w], kind: 'hundred' };
  return null;
}

/** "دوتا" -> {stem:"دو", suffix:"تا"}; "چهارم" -> ordinal; returns null if not numeric. */
function splitNumericToken(tok) {
  const direct = wordValue(tok);
  if (direct) return { value: direct.v, kind: direct.kind, suffix: null, ordinal: false };
  if (tok in ORDINALS) return { value: ORDINALS[tok], kind: 'unit', suffix: null, ordinal: true };
  for (const suf of ['تایی', 'تاش', 'تا', 'دونه']) {
    if (tok.length > suf.length && tok.endsWith(suf)) {
      const st = wordValue(tok.slice(0, -suf.length));
      if (st) return { value: st.v, kind: st.kind, suffix: suf, ordinal: false };
    }
  }
  for (const suf of ['مین', 'ام', 'م']) {
    if (tok.length > suf.length + 1 && tok.endsWith(suf)) {
      const st = wordValue(tok.slice(0, -suf.length));
      if (st) return { value: st.v, kind: st.kind, suffix: null, ordinal: true };
    }
  }
  return null;
}

/**
 * Parse a number starting at tokens[i]. Handles "۱۲", "بیست و پنج", "صد و بیست و سه", "دوتا", "سه تا",
 * "چهارم", "یه دونه". Returns { value, length, ordinal } or null.
 */
export function parseNumberAt(tokens, i) {
  const first = splitNumericToken(tokens[i] ?? '');
  if (!first) return null;
  let total = first.value;
  let len = 1;
  let ordinal = first.ordinal;
  let last = first;
  // compound: X و Y (only when the next part is a smaller magnitude)
  while (!last.suffix && !ordinal && tokens[i + len] === 'و') {
    const nxt = splitNumericToken(tokens[i + len + 1] ?? '');
    if (!nxt || nxt.value >= magnitudeOf(last)) break;
    total += nxt.value;
    len += 2;
    ordinal = nxt.ordinal;
    last = nxt;
  }
  // separate count suffix: "سه تا", "یه دونه", "۲ عدد"
  if (!last.suffix && !ordinal && COUNT_SUFFIXES.includes(tokens[i + len])) len += 1;
  return { value: total, length: len, ordinal };
}

const SPOKEN_DIGITS = {
  صفر: 0, یک: 1, یه: 1, یکی: 1, دو: 2, سه: 3, چار: 4, چهار: 4,
  پنج: 5, شش: 6, شیش: 6, هفت: 7, هشت: 8, نه: 9,
};

/** Parse digit-by-digit speech such as «پنج صفر شش» → 506. */
export function parseDigitSequenceAt(tokens, i) {
  let digits = '';
  while (i + digits.length < tokens.length) {
    const token = tokens[i + digits.length];
    const digit = /^\d$/.test(token) ? Number(token) : SPOKEN_DIGITS[token];
    if (digit === undefined) break;
    digits += String(digit);
  }
  if (digits.length < 2) return null;
  return { value: Number(digits), length: digits.length };
}

function magnitudeOf(part) {
  if (part.kind === 'hundred') return 100;
  if (part.kind === 'ten') return 10;
  if (part.kind === 'num') return part.value >= 100 ? 100 : part.value >= 10 ? 10 : 1;
  return part.value >= 10 ? 10 : 1;
}

/** Canonical spoken form (1–99) used to measure how confusable two numbers are by ear. */
const UNIT_FORM = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه', 'ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];
const TEN_FORM = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];
export function spokenNumber(n) {
  n = Number(n);
  if (!Number.isInteger(n) || n < 1 || n > 99) return String(n);
  if (n < 20) return UNIT_FORM[n];
  const t = Math.floor(n / 10); const u = n % 10;
  return u ? `${TEN_FORM[t]} و ${UNIT_FORM[u]}` : TEN_FORM[t];
}

/**
 * Words the small Persian model outputs instead of a number right after «میز»
 * (measured with real audio: «میز سه» → «می سریع»). Only consulted directly after a table word.
 */
export const NUMBER_MISHEARINGS = {
  'سریع': 3, 'سری': 3, 'سرو': 3, 'سرد': 3, 'ثری': 3, 'سهم': 3, 'سر': 3, 'سیع': 3,
  'دوو': 2, 'دور': 2, 'دود': 2, 'چاره': 4, 'چهارم': 4, 'پنجه': 5, 'پنجم': 5, 'شیشه': 6, 'شیشم': 6, 'ششم': 6,
  'کرد': 4, 'چار': 4, 'توی': 2, 'تو': 2, 'هفتم': 7, 'هشتم': 8, 'نهم': 9, 'دهم': 10, 'یازد': 11, 'دوازد': 12, 'سیزد': 13, 'بیس': 20, 'بیستم': 20, 'یکی': 1,
};
/** Pairs the recognizer confuses (both directions). */
export const CONFUSABLE_NUMBERS = [[2, 10], [2, 12], [3, 13], [3, 30], [13, 30], [6, 16], [6, 60], [7, 17], [8, 18], [9, 19], [4, 14], [4, 40], [5, 15], [5, 50], [1, 11], [10, 12], [11, 1], [16, 60], [20, 2], [12, 20]];

/** Persian spoken form of small integers for TTS/confirmations ("۳" -> "۳"). */
export const faDigits = (n) => String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);

/* ----------------------------- similarity ----------------------------- */

/** Optimal string alignment distance (Damerau-Levenshtein, adjacent transpositions). */
export function editDistance(a, b) {
  if (a === b) return 0;
  const n = a.length; const m = b.length;
  if (!n) return m; if (!m) return n;
  let prev2 = null; let prev = Array.from({ length: m + 1 }, (_, j) => j);
  for (let i = 1; i <= n; i++) {
    const cur = [i];
    for (let j = 1; j <= m; j++) {
      const cost = a[i - 1] === b[j - 1] ? 0 : 1;
      let v = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + cost);
      if (prev2 && i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) v = Math.min(v, prev2[j - 2] + 1);
      cur.push(v);
    }
    prev2 = prev; prev = cur;
  }
  return prev[m];
}

export function similarity(a, b) {
  if (!a || !b) return 0;
  if (a === b) return 1;
  return 1 - editDistance(a, b) / Math.max(a.length, b.length);
}
/**
 * Spoken amount in Toman: «صد و بیست هزار», «۱۲۰ هزار تومن», «یک میلیون و دویست», «120000».
 * Returns { value, start, length } for the first amount found at/after `from`, or null.
 */
export function parseAmountIn(tokens, from = 0) {
  for (let i = from; i < tokens.length; i++) {
    const n = parseNumberAt(tokens, i);
    if (!n || n.ordinal) continue;
    let value = n.value; let len = n.length;
    const mult = tokens[i + len];
    if (mult === 'هزار' || mult === 'تومنی') { value *= 1000; len++; }
    else if (mult === 'میلیون') {
      value *= 1000000; len++;
      if (tokens[i + len] === 'و') { const r = parseNumberAt(tokens, i + len + 1); if (r) { let rv = r.value; let rl = r.length; if (tokens[i + len + 1 + rl] === 'هزار') { rv *= 1000; rl++; } else if (rv < 1000) rv *= 1000; value += rv; len += 1 + rl; } }
    }
    if (['تومن', 'تومان', 'تومنش'].includes(tokens[i + len])) len++;
    return { value, start: i, length: len };
  }
  return null;
}

/** Digits said one group at a time: «صفر نهصد و دوازده سیصد و چهل و پنج ...» → "0912345..." */
export function parseDigitString(tokens) {
  let out = ''; let i = 0; let used = 0;
  while (i < tokens.length) {
    const t = tokens[i];
    if (/^\d+$/.test(t)) { out += t; i++; used++; continue; }
    if (t === 'صفر') { out += '0'; i++; used++; continue; }
    const n = parseNumberAt(tokens, i);
    if (n && !n.ordinal) { out += String(n.value); i += n.length; used++; continue; }
    i++;
  }
  return used ? out : '';
}

/** Iranian mobile normalisation (client-side mirror of the server's normalizeIranianMobile). */
export function normalizeMobile(digits) {
  let d = String(digits || '').replace(/\D/g, '');
  if (d.startsWith('0098')) d = `0${d.slice(4)}`;
  else if (d.startsWith('98') && d.length === 12) d = `0${d.slice(2)}`;
  if (d.length === 10 && d.startsWith('9')) d = `0${d}`;
  return /^09\d{9}$/.test(d) ? d : null;
}
