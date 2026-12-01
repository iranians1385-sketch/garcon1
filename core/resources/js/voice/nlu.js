/**
 * Deterministic, on-device Persian command understanding for the waiter voice assistant.
 *
 *   const nlu = createNlu({ menu, tables });
 *   const cmd = nlu.parse('برای میز چهار دو تا لاته اضافه کن', { orders, currentOrderId });
 *
 * Extending: add an entry to INTENTS (id, phrases, mutating) and handle the id in
 * voice/executor.js. Phrases are written in natural Persian; they are normalized automatically
 * (ZWNJ, آ, ي/ك, digits) and they also feed the speech-recognizer grammar.
 */
import {
  normalizeFa, skeleton, parseNumberAt, parseDigitSequenceAt, similarity, COUNT_SUFFIXES, NUMBER_WORDS,
  NUMBER_MISHEARINGS, CONFUSABLE_NUMBERS, spokenNumber, parseDigitString, normalizeMobile, parseAmountIn,
} from './text.js';
import { resolveConfig } from './variants.js';

/** Payment methods exactly as OrderPayment::METHODS (cash, card_transfer, pos, open_account). */
export const PAYMENT_METHODS = [
  { key: 'card_transfer', label: 'کارت به کارت', words: ['کارت به کارت', 'کارتبکارت', 'کارت بکارت', 'انتقال', 'واریز', 'شبا'] },
  { key: 'pos', label: 'دستگاه پوز', words: ['کارتخوان', 'کارت خوان', 'پوز', 'دستگاه', 'کارت', 'کارتی'] },
  { key: 'cash', label: 'نقدی', words: ['نقدی', 'نقد', 'کش', 'پول نقد', 'اسکناس'] },
  { key: 'open_account', label: 'حساب باز', words: ['حساب باز', 'نسیه', 'دفتری', 'بعدا میده', 'بعدا میدن', 'به حساب', 'قرض'] },
];
export const YES_RE = /(^| )(اره|آره|آری|بله|اوهوم|اوکی|اوکیه|درسته|درست|اره درسته|تایید|تأیید|تاییده|بزن|ثبت کن|ثبتش کن|انجام بده|باشه|حتما|اره بزن|بفرست|بفرستش|حله|ثبت)( |$)/;
const STANDALONE_YES = new Set(['اره', 'آره', 'آری', 'بله', 'اوهوم', 'اوکی', 'اوکیه', 'درسته', 'درست', 'اره درسته', 'تایید', 'تاییده', 'بزن', 'ثبت کن', 'ثبتش کن', 'انجام بده', 'باشه', 'حتما', 'اره بزن', 'بفرست', 'بفرستش', 'حله', 'ثبت'].map((x) => normalizeFa(x)));
export const isStandaloneConfirmation = (text) => STANDALONE_YES.has(normalizeFa(text));
/** confirmation-only vocabulary: tiny dedicated grammar for hands-free «آره / نه / لغو» after the card */
export const CONFIRM_WORDS = ['آره', 'اره', 'آری', 'بله', 'باشه', 'اوکی', 'تایید', 'درسته', 'درست', 'بفرست', 'بفرستش', 'ثبت', 'کن', 'بزن', 'حله', 'نه', 'نخیر', 'خیر', 'لغو', 'کنسل', 'بیخیال', 'اشتباه', 'عوض', 'صبر'];
export const CONFIRM_CANCEL_RE = /(^| )(لغو|کنسل|بیخیال|بی خیال)( |$)/;
const NO_RE = /(^| )(نه|خیر|نخیر|نمیخواد|نمی خواد|اشتباه|غلط)( |$)/;
export function detectPaymentMethods(tokens) {
  const norm = ` ${tokens.join(' ')} `;
  const found = [];
  let rest = norm;
  for (const m of PAYMENT_METHODS) {
    for (const w of m.words) {
      const k = ` ${N(w)} `;
      const at = rest.indexOf(k);
      if (at >= 0) { found.push({ key: m.key, label: m.label, pos: at }); rest = rest.slice(0, at) + ' '.repeat(k.length) + rest.slice(at + k.length); break; }
    }
  }
  return found.sort((a, b) => a.pos - b.pos);
}

export function commandGuard(text, ctx = {}) {
  const normalized = N(String(text || '')).trim();
  if (!normalized) return { isCommand: false, confidence: 0, reason: 'empty', intent: null, parsed: null };

  const menu = Array.isArray(ctx.menu) ? ctx.menu : Array.isArray(ctx.menu?.menu) ? ctx.menu.menu : Array.isArray(ctx.menu?.items) ? ctx.menu.items : [];
  const tables = Array.isArray(ctx.tables) ? ctx.tables : Array.isArray(ctx.tables?.tables) ? ctx.tables.tables : [];
  const safeCtx = { orders: ctx.orders || [], currentOrderId: ctx.currentOrderId || null, sttConfidence: ctx.sttConfidence ?? 1, menu, tables };
  const nlu = createNlu({ menu: safeCtx.menu, tables: safeCtx.tables });
  const parsed = nlu.parse(normalized, safeCtx);
  const cueWords = ['میز', 'سفارش', 'اضافه', 'بفرست', 'ثبت', 'پرداخت', 'تسویه', 'حذف', 'لغو', 'وضعیت', 'مرحله', 'مشتری', 'یادداشت', 'ببر', 'جابجا', 'تحویل', 'آماده', 'بگو', 'بیار', 'زیر', 'دار', 'نه'];
  const shortWords = ['آره', 'نه', 'بله', 'باشه'];
  const casual = /(^| )(سلام|درود|چه خبر|خوبی|چطوری|چطور|مرسی|ممنون|خیلی خوب|دستیار|تو کی هستی|یادت باشه|بگو|بفرست|درسته|تایید)( |$)/;
  const directCommand = /(^(|.* )(اضافه|حذف|ثبت|تایید|بفرست|پرداخت|لغو|وضعیت|مرحله|آماده|تحویل|رد|سفارش|میز|به این سفارش)( |$))/;
  const commandIntent = parsed.intent && parsed.intent !== 'unknown';
  const hasCueWord = normalized.split(/\s+/).some((w) => cueWords.includes(w) || /\d/.test(w));
  const hasDirective = directCommand.test(normalized) || hasCueWord;
  let score = 0;
  if (commandIntent) score += 2.4;
  if (parsed.table || parsed.orderId || parsed.orderType || parsed.target) score += 1.5;
  if ((parsed.items || []).length) score += 1.9;
  if (parsed.unknown?.length) score -= 0.8;
  if (hasDirective) score += 1.5;
  if (shortWords.some((w) => normalized === w || normalized.startsWith(w + ' '))) score -= 0.4;
  if (casual.test(normalized)) score -= 1.4;
  if (!hasDirective && !commandIntent && !(parsed.items || []).length && !parsed.table && !parsed.target) score -= 0.8;
  const isCommand = score >= 2.8 && (commandIntent || hasDirective || (parsed.items || []).length > 0);
  return {
    isCommand,
    confidence: Math.max(0, Math.min(1, Number((score / 6).toFixed(3)))),
    reason: isCommand ? 'likely-command' : 'not-command',
    intent: parsed.intent,
    parsed,
  };
}

/** Quantities above this are almost always mis-recognitions («سی» for «سه»): asked, never auto-sent. */
export const MAX_REALISTIC_QTY = 20;

/* ------------------------------------------------------------------ intents */

export const INTENTS = [
  {
    id: 'next_step', mutating: true, label: 'مرحله بعد',
    phrases: ['مرحله بعد', 'مرحله بعدی', 'ببر مرحله بعد', 'جلو ببر', 'ببرش جلو', 'وضعیت بعدی', 'برو مرحله بعد'],
  },
  {
    id: 'send_prep', mutating: true, label: 'ارسال برای آماده‌سازی',
    phrases: [
      'بفرست آشپزخانه', 'بفرست آشپزخونه', 'بفرست برای آماده‌سازی', 'برای آماده‌سازی', 'به آماده‌سازی', 'آماده‌سازی',
      'بفرست بار', 'بفرست کافه بار', 'بفرست برای بار', 'بفرست تو بار', 'بفرست تولید', 'بفرست آشپز', 'بفرست برای پخت',
      'تایید کن', 'تاییدش کن', 'تأیید کن', 'قبول کن', 'ارسال کن', 'ارسالش کن', 'بفرستش', 'بفرست',
    ],
  },
  {
    id: 'mark_ready', mutating: true, label: 'آماده شد',
    phrases: ['آماده شد', 'حاضر شد', 'آماده‌ست', 'آماده است', 'آمادس', 'بزن آماده'],
  },
  {
    id: 'complete', mutating: true, label: 'تحویل / تکمیل',
    phrases: ['تحویل شد', 'تحویل دادم', 'تحویل بده', 'تحویلش بده', 'تکمیل کن', 'تکمیلش کن', 'تمومش کن', 'ببندش', 'تموم شد'],
  },
  {
    id: 'status', mutating: false, label: 'وضعیت سفارش',
    phrases: [
      'وضعیت', 'وضع', 'چی شد', 'کجاست', 'کجای کاره', 'چه خبر', 'به کجا رسید', 'در چه حاله', 'چه حاله', 'چه مرحله',
      'آماده شده', 'حاضره', 'یا نه', 'چیا داره', 'چی سفارش داده', 'چی داره', 'بخون', 'استاتوس',
      'وضعیت میزها', 'وضعیت میز ها', 'وضعیت میزهای باز', 'وضعیت همه میزها', 'وضعیت همه میز ها',
    ],
  },
  {
    id: 'remove_items', mutating: true, label: 'حذف آیتم',
    phrases: ['حذف کن', 'حذفش کن', 'حذف', 'کم کن', 'بردار', 'پاک کن', 'نمیخواد', 'نمی‌خواد', 'نمیخوان', 'کنسل کن', 'لغو کن'],
  },
  {
    id: 'pay', mutating: true, label: 'ثبت پرداخت',
    phrases: ['پرداخت شد', 'پرداخت کرد', 'پرداخت کردن', 'حساب کرد', 'حساب کردن', 'تسویه شد', 'تسویه کرد', 'پول داد', 'پولشو داد', 'پرداخت', 'تسویه', 'حساب شد'],
  },
  {
    id: 'set_customer', mutating: true, label: 'مشتری سفارش',
    phrases: ['مشتری', 'به اسم', 'اسمش', 'شماره مشتری', 'شمارش', 'باشگاه'],
  },
  {
    id: 'note', mutating: true, label: 'یادداشت سفارش',
    phrases: ['یادداشت', 'توضیح', 'توضیحات', 'بنویس که', 'یادداشت کن'],
  },
  {
    id: 'move_table', mutating: true, label: 'جابجایی میز',
    phrases: ['ببر میز', 'منتقل کن', 'جابجا کن', 'عوض کن میز', 'تغییر میز', 'جابجایی میز', 'انتقال به میز', 'ببرش میز', 'منتقلش کن', 'رفتن میز', 'نشستن میز'],
  },
  {
    id: 'resolve_call', mutating: true, label: 'رسیدگی به درخواست گارسون',
    phrases: ['رسیدگی شد', 'رسیدم', 'رفتم سر میز', 'درخواست گارسون', 'صدا زدن', 'کی صدا زده', 'درخواست‌ها'],
  },
  {
    id: 'add_items', mutating: true, label: 'افزودن به سفارش',
    phrases: [
      'اضافه کن', 'اضافه کنید', 'اضافه', 'اضافش کن', 'بزن', 'بزنید', 'ثبت کن', 'ثبت کنید', 'ثبت', 'بیار', 'بیارید', 'میخوام',
      'می‌خوام', 'میخواد', 'میخوان', 'بنویس', 'بذار', 'سفارش بده', 'سفارش بدید', 'وارد کن',
    ],
  },
];

const CONTEXT_PHRASES = ['بیرون بر', 'بیرونبر', 'بی برو', 'بیرون ببر', 'برای بیرون', 'این سفارش', 'همین سفارش', 'این میز', 'همین میز', 'اینجا', 'همینجا', 'سفارش جاری', 'سفارش باز'];
const GENERIC_PREFIX = new Set(['قهوه', 'نوشیدنی', 'دسر', 'کیک']);
const TABLE_WORDS = ['میز', 'میزه', 'میزو', 'میزی', 'تیبل'];
/** heard instead of «میز» – accepted ONLY when a number (or number mishearing) follows */
const TABLE_WORDS_WEAK = ['می', 'میس', 'میض', 'مین', 'میزا', 'ميز'];
/** marker words that attach variants/add-ons to the item before them */
const ATTR_MARKERS = { 'با': 'with', 'همراه': 'with', 'همراهش': 'with', 'بدون': 'without', 'بی': 'without' };
/** words that are fillers for parsing but must NOT be in the recognizer grammar (they eat «میز سه») */
const GRAMMAR_EXCLUDE = new Set(['سریع', 'فوری']);
/** words after which a bare number is probably a table whose «میز» was not heard */
const IMPLICIT_TABLE_LEAD = new Set(['برای', 'واسه', 'به', 'سفارش', 'بری']);
const ORDER_WORDS = ['سفارش', 'فاکتور', 'اردر', 'اوردر'];
const SEPARATORS = ['و', 'بعلاوه', 'هم'];
const FILLERS = [
  'برای', 'واسه', 'به', 'رو', 'را', 'از', 'لطفا', 'لطفاً', 'دیگه', 'دیگر', 'که', 'این', 'همین', 'اون', 'شماره', 'کن',
  'کنید', 'بکن', 'بده', 'بدید', 'من', 'ما', 'تو', 'توی', 'داخل', 'اینجا', 'آقا', 'خانم', 'مرسی', 'ممنون', 'بی‌زحمت',
  'بیزحمت', 'بری', 'اِ', 'ا', 'اه', 'اوم', 'ام', 'امم', 'هوم', 'چیزه', 'چیز', 'یعنی', 'ببین', 'ببینید', 'مثلا', 'مثلاً', 'آهان',
  'راستی', 'حالا', 'اصلا', 'اصلاً', 'دیگه', 'عزیزم', 'جان', 'داداش', 'خواهش', 'میکنم', 'بعدش', 'بعد', 'همم', 'اممم', 'سریع', 'فوری', 'الان', 'سلام', 'خب', 'باشه', 'آره', 'میشه', 'لطف', 'مال', 'سفارش', 'میز', 'بگو', 'رو',
];

const N = (s) => normalizeFa(s);
const phraseList = (arr) => [...new Set(arr.map(N).filter(Boolean))].sort((a, b) => b.length - a.length);
const COMPILED_INTENTS = INTENTS.map((it) => ({ ...it, compiled: phraseList(it.phrases) }));
const CONTEXT_N = phraseList(CONTEXT_PHRASES);
const SEPARATOR_SET = new Set(SEPARATORS.map(N));
const FILLER_SET = new Set(FILLERS.map(N).flatMap((f) => f.split(' ')));
const INTENT_WORDS = new Set(COMPILED_INTENTS.flatMap((it) => it.compiled.flatMap((p) => p.split(' '))));

const containsPhrase = (hay, phrase) => (` ${hay} `).includes(` ${phrase} `);

function markPhrase(tokens, phrase, mark) {
  const parts = phrase.split(' ');
  for (let i = 0; i + parts.length <= tokens.length; i++) {
    if (parts.every((w, k) => tokens[i + k] === w)) for (let k = 0; k < parts.length; k++) mark(i + k);
  }
}

/** All non-menu vocabulary the recognizer should know (feeds the Vosk grammar). */
export function commandVocabulary() {
  const words = new Set();
  const add = (s) => {
    normalizeFa(s, { keepAlef: true }).split(' ').forEach((w) => w && !/^\d+$/.test(w) && words.add(w));
    const zw = String(s).trim();
    if (zw.includes('\u200c') && !zw.includes(' ')) words.add(zw); // keep «آماده‌سازی» as one token too
  };
  INTENTS.forEach((it) => it.phrases.forEach(add));
  [...CONTEXT_PHRASES, ...TABLE_WORDS, ...ORDER_WORDS, ...FILLERS, ...SEPARATORS, ...COUNT_SUFFIXES, ...NUMBER_WORDS, ...Object.keys(ATTR_MARKERS)].forEach(add);
  ['دوتا', 'سه‌تا', 'یه‌دونه', 'آشپزخانه', 'آشپزخونه', 'بفرست', 'برای', 'اضافه', 'اضافی', 'سایز', 'کدوم', 'هزار', 'میلیون', 'تومن', 'تومان',
    'نصفش', 'بقیه', 'بقیش', 'باقی', 'آقای', 'خانم', 'اسم', 'شماره', 'مشتری', 'بدون', 'اره', 'آره', 'بله', 'نه', 'تایید', 'درسته', 'لغو', 'بیخیال', 'همه', 'کل'].forEach(add);
  PAYMENT_METHODS.forEach((m) => m.words.forEach(add));
  return [...words].filter((w) => !GRAMMAR_EXCLUDE.has(w));
}

/* ------------------------------------------------------------------ menu index */

const WEAK_ATTR = new Set(['بدون', 'با', 'اضافه', 'اضافی', 'نوع', 'سایز']);
const attrTokens = (label) => N(label).replace(/[()]/g, ' ').split(' ').filter((w) => w && !FILLER_SET.has(w) || w === 'بدون');

function buildVariantIndex(m) {
  const groups = Array.isArray(m.variant_options) ? m.variant_options : [];
  const out = [];
  groups.forEach((g) => {
    const opts = (Array.isArray(g.options) ? g.options : Object.values(g.options || {})).map((label) => attrTokens(label));
    const titleTokens = new Set(attrTokens(g.title || ''));
    opts.forEach((tokens, idx) => {
      // a token shared by every option of the group («شیر» in نوع شیر) does not identify an option
      const info = tokens.filter((t) => !WEAK_ATTR.has(t) && opts.filter((o) => o.includes(t)).length < opts.length);
      // words of the group title («سیروپ» in «بدون سیروپ») count half: «سیروپ کارامل» → کارامل
      const weight = Object.fromEntries(info.map((t) => [t, titleTokens.has(t) ? 0.5 : 1]));
      out.push({ kind: 'option', groupId: String(g.id), idx, label: g.options[idx], tokens, info, weight, titleTokens: [...titleTokens], generic: tokens.filter((t) => !info.includes(t) && !WEAK_ATTR.has(t)) });
    });
  });
  return out;
}

function buildExtraIndex(m) {
  return (Array.isArray(m.extras) ? m.extras : []).filter((e) => e && e.active !== false && e.active !== 0)
    .map((e) => { const tokens = attrTokens(e.title); const info = tokens.filter((t) => !['اضافه', 'اضافی', 'با'].includes(t)); return { kind: 'extra', id: Number(e.id), label: e.title, tokens, info: info.length ? info : tokens }; });
}

const SIM_ATTR = 0.82;
/** «با» as the recognizer often hears it before an option («رگولار باز سیروپ کارامل») */
const MISHEARD_WITH = new Set(['باز', 'بار', 'بات', 'باش']);
const hits = (w, t) => tokenSim(w, t) >= SIM_ATTR;

/**
 * Match spoken words to the item's variant options and add-ons.
 * Returns picks {groupId: idx}, extras [ids], removed [ids] («بدون X» for an add-on),
 * ambiguous [groupIds] (heard something for the group but cannot tell which option – asked, never guessed),
 * consumed word indexes.
 */
function matchAttrs(entry, words) {
  const res = { picks: {}, extras: [], removed: [], ambiguous: [], consumed: new Set() };
  const ws = words.map((w, i) => ({ w, i })).filter((x) => x.w === 'بدون' || !FILLER_SET.has(x.w));
  const strong = (t) => t !== 'بدون';
  const coverOf = (c) => c.info.filter((t) => ws.some((x) => !res.consumed.has(x.i) && hits(x.w, t))).reduce((s, t) => s + (c.weight?.[t] ?? 1), 0);
  const heardTok = (t) => ws.some((x) => !res.consumed.has(x.i) && hits(x.w, t));
  const strongCover = (c) => c.info.filter((t) => strong(t) && !((c.weight?.[t] ?? 1) < 1) && heardTok(t)).length
    + (c.tokens.length && c.info.length && c.info.every((t) => !strong(t) || (c.weight?.[t] ?? 1) < 1) && c.tokens.every(heardTok) ? 1 : 0);
  const consume = (c) => ws.forEach((x) => { if (c.tokens.some((t) => hits(x.w, t))) res.consumed.add(x.i); });

  // add-ons first when fully covered («بدون شکر» must not become «بدون سیروپ»)
  for (const e of entry.extras || []) {
    if (e.info.length && e.info.every((t) => ws.some((x) => !res.consumed.has(x.i) && hits(x.w, t)))) {
      const negated = !e.tokens.includes('بدون') && ws.some((x) => x.w === 'بدون');
      (negated ? res.removed : res.extras).push(e.id); consume(e);
      if (negated) ws.forEach((x) => { if (x.w === 'بدون') res.consumed.add(x.i); });
    }
  }
  const groups = [...new Set(entry.options.map((o) => o.groupId))];
  for (const gid of groups) {
    const opts = entry.options.filter((o) => o.groupId === gid);
    const scored = opts.map((o) => ({ o, sc: strongCover(o), cv: coverOf(o) })).filter((r) => r.sc > 0);
    if (scored.length) {
      scored.sort((a, b) => b.cv - a.cv || (a.o.info.length - a.cv) - (b.o.info.length - b.cv));
      const top = scored[0];
      const tied = scored.filter((r) => r.cv === top.cv && (r.o.info.length - r.cv) === (top.o.info.length - top.cv));
      if (tied.length === 1) res.picks[gid] = top.o.idx; else res.ambiguous.push(gid);
      tied.forEach((r) => consume(r.o));
    } else if (opts.some((o) => o.generic.some((t) => ws.some((x) => !res.consumed.has(x.i) && hits(x.w, t))))) {
      // e.g. only «شیر» was heard for «نوع شیر»
      res.ambiguous.push(gid);
      opts.forEach((o) => o.generic.forEach((t) => ws.forEach((x) => { if (hits(x.w, t)) res.consumed.add(x.i); })));
    }
  }
  // group-title words («سیروپ», «سایز») of the groups we touched are part of the phrase, not unknown words
  const touched = new Set([...Object.keys(res.picks), ...res.ambiguous]);
  entry.options.forEach((o) => { if (touched.has(o.groupId)) (o.titleTokens || []).forEach((t) => ws.forEach((x) => { if (hits(x.w, t)) res.consumed.add(x.i); })); });
  return res;
}

/** strongest similarity of the words to a distinguishing option / add-on word of the entry */
function attrStrength(entry, words) {
  if (!entry) return 0;
  let best = 0;
  [...entry.options, ...(entry.extras || [])].forEach((c) => c.info.forEach((t) => { if ((c.weight?.[t] ?? 1) < 1) return; words.forEach((w) => { best = Math.max(best, tokenSim(w, t)); }); }));
  return best;
}

/** true when every meaningful word of `words` is an option/add-on of the entry */
function isAttrWords(entry, words) {
  if (!entry || (!entry.options.length && !(entry.extras || []).length)) return false;
  const ws = words.filter((w) => w === 'بدون' || !FILLER_SET.has(w));
  if (!ws.length) return false;
  const all = [...entry.options, ...(entry.extras || [])];
  return ws.every((w) => w === 'بدون' || /^\d+$/.test(w) || all.some((c) => c.tokens.some((t) => hits(w, t))))
    && ws.some((w) => w !== 'بدون' && all.some((c) => c.tokens.some((t) => hits(w, t))));
}

function buildMenuIndex(menu = []) {
  return menu
    .filter((m) => m && m.id && m.name)
    .map((m) => {
      const norm = N(m.name);
      const tokens = norm.split(' ').filter(Boolean);
      return { menu: m, norm, tokens, compact: tokens.join(''), skel: skeleton(norm), options: buildVariantIndex(m), extras: buildExtraIndex(m) };
    });
}

function tokenSim(a, b) {
  if (a === b) return 1;
  return Math.max(similarity(a, b), 0.96 * similarity(skeleton(a), skeleton(b)));
}

function scorePhrase(tokens, entry) {
  const compact = tokens.join('');
  const s1 = Math.max(similarity(compact, entry.compact), 0.97 * similarity(skeleton(compact), entry.skel));
  let sum = 0; const used = new Set();
  for (const t of tokens) {
    let best = 0; let bi = -1;
    entry.tokens.forEach((et, i) => { const v = tokenSim(t, et); if (v > best) { best = v; bi = i; } });
    sum += best; if (best >= 0.8) used.add(bi);
  }
  const p = sum / tokens.length;
  const c = used.size / entry.tokens.length;
  const s2 = p >= 0.8 ? 0.72 * p + 0.28 * c : p * 0.7;
  return Math.max(s1, s2);
}

const MATCH_MIN = 0.74;
const EXACT = 0.97;

function rankSpan(tokens, index) {
  return index
    .map((entry) => ({ entry, score: scorePhrase(tokens, entry) }))
    .filter((r) => r.score >= MATCH_MIN)
    .sort((a, b) => b.score - a.score || a.entry.tokens.length - b.entry.tokens.length);
}

/** Split a run of words into menu items (dynamic programming, longest good matches win). */
function segmentSpan(tokens, index) {
  const n = tokens.length;
  const best = Array(n + 1).fill(-Infinity); const back = Array(n + 1).fill(null);
  best[0] = 0;
  for (let i = 1; i <= n; i++) {
    if (best[i - 1] - 0.12 > best[i]) { best[i] = best[i - 1] - 0.12; back[i] = { from: i - 1, skip: true }; }
    for (let len = 1; len <= Math.min(6, i); len++) {
      const seg = tokens.slice(i - len, i);
      const ranked = rankSpan(seg, index);
      if (!ranked.length) continue;
      const gain = (ranked[0].score - 0.6) * len;
      if (best[i - len] + gain > best[i]) { best[i] = best[i - len] + gain; back[i] = { from: i - len, ranked, seg }; }
    }
  }
  const parts = [];
  for (let i = n; i > 0;) { const b = back[i]; parts.unshift(b.skip ? { skip: tokens[i - 1] } : { ranked: b.ranked, seg: b.seg }); i = b.from; }
  return parts;
}

/* ------------------------------------------------------------------ tables */

/** Latin words staff type in table names, as Persian speakers say them */
export const LATIN_SPOKEN = { vip: ['وی آی پی', 'وی ای پی', 'ویآیپی', 'وی پی'], terrace: ['تراس'], roof: ['روف'], lounge: ['لانژ'], bar: ['بار'], garden: ['گاردن'], hall: ['هال'], room: ['روم'], box: ['باکس'], a: ['آ', 'ای'], b: ['بی'], c: ['سی'], d: ['دی'] };
/** «میز3», «میز۳», «Table-3», «VIP2» → «میز 3», «table 3», «vip 2» (digits ASCII, letters/digits split) */
export function canonicalTableLabel(raw) {
  return N(String(raw || '').replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)))
    .toLowerCase().replace(/[-_#.]/g, ' ').replace(/(\d)(\D)/g, '$1 $2').replace(/(\D)(\d)/g, '$1 $2').replace(/\s+/g, ' ').trim();
}
function tableNameSequences(nameTokens) {
  if (!nameTokens.length) return [];
  let seqs = [[]];
  nameTokens.forEach((w) => {
    const alts = [w, ...(LATIN_SPOKEN[w] || []).map((x) => N(x))];
    seqs = seqs.flatMap((sq) => alts.map((a) => [...sq, ...a.split(' ')]));
  });
  return seqs.slice(0, 12);
}
function buildTableIndex(tables = []) {
  return tables.map((t) => {
    const label = canonicalTableLabel(t.label || t.name || t.code || '');
    const num = label.match(/\d+/);
    const explicit = Number(t.number ?? t.table_number);
    const nameTokens = label.split(' ').filter((w) => w && !TABLE_WORDS.includes(w) && !/^\d+$/.test(w));
    return {
      table: t, label, number: num ? parseInt(num[0], 10) : (explicit > 0 ? explicit : null),
      nameTokens,
      nameSeqs: tableNameSequences(nameTokens),
    };
  });
}

/* ------------------------------------------------------------------ parser */

export function createNlu({ menu = [], tables = [] } = {}) {
  const index = buildMenuIndex(menu.filter((m) => m.active !== false));
  const fullIndex = buildMenuIndex(menu);
  const tableIndex = buildTableIndex(tables);
  // item names that contain separators/fillers («سیب و به», «کوکی قهوه و پنیر») are locked first
  // numbers that occur inside option labels, keyed by value → neighbouring words
  const optionNumbers = new Map();
  index.forEach((e) => e.options.forEach((o) => o.tokens.forEach((t, k) => {
    if (/^\d+$/.test(t)) { const v = Number(t); optionNumbers.set(v, [...(optionNumbers.get(v) || []), ...o.tokens.filter((x, j) => j !== k)]); }
  })));
  const lockedNames = index.filter((e) => e.tokens.length > 1 && e.tokens.some((w) => SEPARATOR_SET.has(w) || FILLER_SET.has(w) || INTENT_WORDS.has(w)));

  /** numbers a spoken table can legally be: seating tables ∪ tables of active orders */
  function validTableNumbers(orders = []) {
    const set = new Set(tableIndex.filter((t) => t.number).map((t) => t.number));
    orders.forEach((o) => { if (o.type === 'on-table' && Number(o.table_number) > 0) set.add(Number(o.table_number)); });
    return set;
  }

  function readTableNumber(tokens, j) {
    const num = parseNumberAt(tokens, j);
    if (num && !num.ordinal) return { value: num.value, length: num.length, misheard: false };
    if (num && num.ordinal) return { value: num.value, length: num.length, misheard: false };
    const w = tokens[j];
    if (w && NUMBER_MISHEARINGS[w] !== undefined) return { value: NUMBER_MISHEARINGS[w], length: 1, misheard: w };
    return null;
  }

  /** Validate / snap a heard table number. Never silent: snapped or invalid results carry flags. */
  function resolveTableNumber(n, orders, extra = {}) {
    const valid = validTableNumbers(orders);
    const mk = (num, more = {}) => {
      const hit = tableIndex.find((t) => t.number === num) || null;
      return { number: num, table: hit?.table || null, label: hit?.table?.label || `میز ${num}`, ...extra, ...more };
    };
    if (!valid.size || valid.has(n)) return mk(n);
    const confusable = new Set(CONFUSABLE_NUMBERS.filter((p) => p.includes(n)).map((p) => (p[0] === n ? p[1] : p[0])));
    const ranked = [...valid].map((m) => ({ m, s: confusable.has(m) ? 1 : similarity(spokenNumber(n), spokenNumber(m)) }))
      .sort((a, b) => b.s - a.s || a.m - b.m);
    const close = ranked.filter((r) => r.s >= 0.6);
    const suggestions = (close.length ? close : ranked).slice(0, 6).map((r) => r.m);
    if (close.length === 1 || (close.length > 1 && close[0].s === 1 && close[1].s < 1)) {
      return mk(close[0].m, { snapped: true, heardNumber: n, suggestions });
    }
    return { number: n, table: null, label: `میز ${n}`, invalid: true, heardNumber: n, suggestions, ...extra };
  }

  function findTable(tokens, used, orders = []) {
    for (let i = 0; i < tokens.length; i++) {
      let tw = tokens[i]; let glued = null;
      // «میزسه», «میز۳» glued by the recognizer/keyboard
      const g = TABLE_WORDS.find((t) => tw.length > t.length && tw.startsWith(t) && readTableNumber([tw.slice(t.length)], 0));
      if (g) { glued = readTableNumber([tw.slice(g.length)], 0); tw = g; }
      const strongWord = TABLE_WORDS.includes(tw);
      const weakWord = !strongWord && TABLE_WORDS_WEAK.includes(tw);
      if (!strongWord && !weakWord) continue;
      let j = i + 1;
      if (tokens[j] === 'شماره') j++;
      const num = glued ? { ...glued, length: 0 } : readTableNumber(tokens, j);
      if (num) {
        // weak word («می») only with a real number word, or a mishearing that is a valid table
        if (weakWord && num.misheard && !validTableNumbers(orders).has(num.value) && validTableNumbers(orders).size) continue;
        for (let k = i; k < j + num.length; k++) used.add(k);
        const flags = {};
        if (num.length > 1 && COUNT_SUFFIXES.includes(tokens[j + num.length - 1])) {
          used.delete(j + num.length - 1);
          // «میز شیش تا اسپرسو»: the recognizer merged «میز شش، شش تا» – the count is likely the same number (asked)
          if (!parseNumberAt(tokens, j + num.length)) flags.mergedQty = num.value;
        }
        if (num.misheard) flags.misheard = num.misheard;
        if (weakWord) flags.weakTableWord = tw;
        return resolveTableNumber(num.value, orders, flags);
      }
      const name = tokens[j];
      if (strongWord && name) {
        const hit = tableIndex.find((t) => t.nameTokens.length && t.nameTokens.some((w) => tokenSim(w, name) >= 0.85));
        if (hit) { used.add(i); used.add(j); return { number: hit.number, table: hit.table, label: hit.table.label }; }
      }
    }
    for (let i = 0; i < tokens.length; i++) {
      let seqLen = 0;
      const hit = tableIndex.find((t) => (t.nameSeqs || [t.nameTokens]).some((sq) => sq.length && sq.every((w, k) => tokenSim(w, tokens[i + k] || '') >= 0.88) && (seqLen = sq.length)));
      if (hit) {
        for (let k = 0; k < seqLen; k++) used.add(i + k);
        // «بالکن دو», «وی آی پی دو»: a named area with several numbered tables → pick by the number after the name
        const after = readTableNumber(tokens, i + seqLen);
        if (after) {
          const same = tableIndex.find((t) => t.number === after.value && t.nameTokens.join(' ') === hit.nameTokens.join(' '));
          if (same) { for (let k = 0; k < after.length; k++) used.add(i + seqLen + k); return { number: same.number, table: same.table, label: same.table.label || same.table.name || same.label }; }
        }
        return { number: hit.number, table: hit.table, label: hit.table.label || hit.table.name || hit.label };
      }
    }
    // «میز» lost by the recognizer: «برای سیزده سه تا اسپرسو», «به چار دوتا لاته», «سفارش سرو بفرست»
    const valid = validTableNumbers(orders);
    for (let i = 0; i < tokens.length; i++) {
      if (!IMPLICIT_TABLE_LEAD.has(tokens[i - 1] ?? '')) continue;
      const num = readTableNumber(tokens, i);
      if (!num || num.length !== 1) continue; // «دو تا …» is a quantity
      const next = tokens[i + 1] ?? '';
      const nextNum = parseNumberAt(tokens, i + 1);
      const fused = num.misheard && /رو$|رد$/.test(num.misheard);
      const looksTable = (nextNum && !nextNum.ordinal) || ['رو', 'را'].includes(next) || INTENT_WORDS.has(next) || fused;
      if (!looksTable || (valid.size && !valid.has(num.value))) continue;
      used.add(i); if (['رو', 'را'].includes(next)) used.add(i + 1);
      return resolveTableNumber(num.value, orders, { implicit: true, ...(num.misheard ? { misheard: num.misheard } : {}) });
    }
    return null;
  }

  /** «بیرون‌بر», «تیک اوی» → takeaway; «ارسالی», «پیک», «دلیوری», «تحویلی», «سفارش ارسال» → delivery */
  function findOrderType(tokens, used) {
    for (let i = 0; i < tokens.length; i++) {
      if (used.has(i)) continue;
      const w = tokens[i]; const nx = tokens[i + 1] || ''; const pv = tokens[i - 1] || '';
      const two = (n, type) => { used.add(i); if (n === 2) used.add(i + 1); return type; };
      if (w === 'بیرونبر' || w === 'takeaway' || w === 'بیرونبری') return two(1, 'takeaway');
      if (w === 'بیرون' && ['بر', 'ببر', 'بری', 'ببرم'].includes(nx)) return two(2, 'takeaway');
      if (w === 'تیک' && ['اوی', 'اوت', 'اوی'].includes(nx)) return two(2, 'takeaway');
      if (['ارسالی', 'دلیوری', 'پیکی', 'تحویلی', 'delivery'].includes(w)) return two(1, 'delivery');
      if (w === 'پیک' && !['رسید', 'اومد', 'امد'].includes(nx)) return two(1, 'delivery');
      if (w === 'ارسال' && /^(سفارش|سفارشای|سفارشهای|سفارشهایی|برای|با)$/.test(pv) && !/^(اماده|آماده|اشپزخونه|آشپزخونه|آشپزخانه|اشپزخانه|بار|اماده سازی)/.test(tokens[i + 2] || nx)) return two(1, 'delivery');
    }
    return null;
  }
  function markLast(tokens, used) {
    const i = tokens.findIndex((w, k) => !used.has(k) && /^(آخر|اخر|آخری|اخری|آخرین|اخرین)$/.test(w));
    if (i < 0) return false; used.add(i); return true;
  }
  /** «برای آقای احمدی», «به اسم سارا», «مال خانم رضایی» → name (not a menu word / number) */
  function findTypeCustomer(tokens, used) {
    for (let i = 0; i < tokens.length - 1; i++) {
      if (used.has(i) || !/^(برای|به|مال|بنام|واسه|واسه ی)$/.test(tokens[i])) continue;
      let j = i + 1;
      if (tokens[i] === 'به' && /^(اسم|نام)$/.test(tokens[j] || '')) j++;
      else if (tokens[i] === 'به') continue;
      let title = '';
      if (/^(آقای|اقای|آقا|اقا|خانم|خانوم)$/.test(tokens[j] || '')) { title = tokens[j]; j++; }
      const name = tokens[j];
      if (!name || used.has(j) || parseNumberAt(tokens, j) || TABLE_WORDS.includes(name) || INTENT_WORDS.has(name) || FILLER_SET.has(name)) continue;
      if (!title && index.some((e) => e.tokens.some((w) => tokenSim(w, name) >= 0.9))) continue;
      for (let k = i; k <= j; k++) used.add(k);
      return { name, title };
    }
    return null;
  }
  function resolveTypeTarget(orders, type, cust, last, intentId) {
    let pool = orders.filter((o) => o.type === type).sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)));
    if (cust) {
      const byName = pool.filter((o) => N(o.customer_name || '').split(' ').some((w) => w && tokenSim(w, cust.name) >= 0.8));
      if (byName.length) return { target: byName[0], list: byName.length > 1 && intentId === 'status' && !last ? byName : null };
      if (intentId === 'add_items') return { target: null, list: null }; // new order for this customer
      return { target: null, list: null };
    }
    if (intentId === 'add_items' && !last) return { target: null, list: null }; // «یه لاته بیرون‌بر» = new order
    if (last || pool.length === 1) return { target: pool[0] || null, list: null };
    if (intentId === 'status') return { target: null, list: pool };
    return { target: null, list: pool.length ? pool : null };
  }

  function findOrderId(tokens, used) {
    for (let i = 0; i < tokens.length - 1; i++) {
      if (!ORDER_WORDS.includes(tokens[i])) continue;
      let j = i + 1; if (tokens[j] === 'شماره') j++;
      if (/^\d{2,}$/.test(tokens[j] || '')) { for (let k = i; k <= j; k++) used.add(k); return parseInt(tokens[j], 10); }
      const digitSequence = parseDigitSequenceAt(tokens, j);
      const w = digitSequence || parseNumberAt(tokens, j);
      // words: with «شماره» any number; bare «سفارش صد و دو» only ≥ 10 and not a count («سفارش دو تا لاته»)
      if (w && !w.ordinal && (tokens[i + 1] === 'شماره' || (w.value >= 10 && !COUNT_SUFFIXES.includes(tokens[j + w.length] || '')))) {
        for (let k = i; k < j + w.length; k++) used.add(k); return w.value;
      }
    }
    return null;
  }

  function detectIntent(norm, hasItems) {
    const hit = {};
    for (const it of COMPILED_INTENTS) {
      const phrase = it.compiled.find((p) => containsPhrase(norm, p));
      if (phrase) hit[it.id] = phrase;
    }
    const prepExplicit = hit.send_prep && !['بفرست', 'بفرستش', 'ارسال کن', 'ارسالش کن'].includes(hit.send_prep);
    const question = /وضعیت|چی شد|کجاست|یا نه|چه حال|چه خبر|کجای/.test(norm);
    if (hit.pay && !hasItems) return { id: 'pay' };
    if (hit.move_table) return { id: 'move_table' };
    if (hit.resolve_call && !hasItems) return { id: 'resolve_call' };
    if (hit.note && !hasItems) return { id: 'note' };
    if (hit.set_customer && !hasItems && !hit.send_prep && !hit.status) return { id: 'set_customer' };
    if (hit.next_step) return { id: 'next_step' };
    if (hit.status && (question || (!hasItems && !hit.mark_ready && !hit.send_prep && !hit.complete))) return { id: 'status' };
    if (hit.remove_items && hasItems) return { id: 'remove_items' };
    if (hit.remove_items && /لغو|کنسل/.test(norm)) return { id: 'cancel_order' };
    if (hit.complete) return { id: 'complete' };
    if (hit.mark_ready && !hasItems) return { id: 'mark_ready' };
    if (hasItems) return { id: 'add_items', thenSend: Boolean(prepExplicit) };
    if (hit.send_prep) return { id: 'send_prep' };
    if (hit.add_items) return { id: 'add_items' };
    return { id: 'unknown' };
  }

  /** Non-item slots for the dialog intents (payment method/amounts, phone, note, yes/no). */
  function extractSlots(intent, tokens, used) {
    const norm = tokens.join(' ');
    const slots = {};
    const methods = detectPaymentMethods(tokens);
    if (methods.length) slots.methods = methods;
    const phoneDigits = normalizeMobile(parseDigitString(tokens.filter((w, i) => !used.has(i))));
    if (phoneDigits) slots.phone = phoneDigits;
    const nameMatch = norm.match(/(?:به اسم|اسمش|اسم|آقای|اقای|خانم|خانوم)\s+(.+?)(?:\s+(?:شماره|با شماره|هست|است|ه|رو|را)\b|$)/);
    if (nameMatch) slots.name = nameMatch[1].replace(/\d+/g, '').trim();
    if (intent === 'note') {
      const m = norm.match(/(?:یادداشت(?: کن)?|توضیح(?:ات)?|بنویس که)\s*:?\s*(.+)$/);
      if (m) slots.note = m[1].replace(/^(?:برای|میز \S+)\s+/, '').trim();
    }
    if (YES_RE.test(norm)) slots.yes = true;
    if (NO_RE.test(norm)) slots.no = true;
    return slots;
  }

  /** items are copied by the UI ({...it}); re-attach the hidden index entry */
  function entryOf(item) {
    if (!item._entry) {
      const e = fullIndex.find((x) => Number(x.menu.id) === Number(item.menuId));
      if (e) Object.defineProperty(item, '_entry', { value: e, enumerable: false, writable: true });
    }
    return item._entry;
  }

  /** (Re)compute variant/add-on state of an item via the panel's pricing logic. */
  function configure(item, { picks, extras, ambiguous } = {}) {
    entryOf(item);
    item.picks = item.picks || {}; item.extraIds = item.extraIds || [];
    if (picks) item.picks = { ...picks };
    if (extras) item.extraIds = [...new Set(extras.map(Number))];
    if (ambiguous) item.ambiguousGroups = ambiguous.filter((g) => item.picks[g] === undefined);
    else item.ambiguousGroups = (item.ambiguousGroups || []).filter((g) => item.picks[g] === undefined);
    const menuEntry = item._entry?.menu || menu.find((m) => Number(m.id) === Number(item.menuId));
    const cfg = resolveConfig(menuEntry, { picks: item.picks, extras: item.extraIds });
    const needs = [...new Set([...cfg.missing, ...item.ambiguousGroups, ...cfg.conflicts])];
    Object.assign(item, {
      variantId: cfg.variantId,
      variantLabel: cfg.variantText,
      extrasLabel: cfg.extrasLabel,
      unitPrice: cfg.unitPrice,
      basePrice: cfg.basePrice,
      extraIds: cfg.extras,
      groups: cfg.groupsView.map((g) => ({ ...g, missing: needs.includes(g.id), selected: needs.includes(g.id) ? null : g.selected })),
      extrasView: cfg.extrasView,
      needsChoice: needs,
      invalidCombo: cfg.invalid,
      extraViolations: cfg.extraViolations,
      complete: !needs.length && !cfg.invalid && !cfg.extraViolations.length,
    });
    return item;
  }

  /**
   * Generic names («کروسان», «چیزکیک», «شکلاتی») match a whole family. Never guess inside a family:
   * every entry that contains all heard words is a candidate unless the heard words ARE one item's full name.
   */
  function familyOf(heard, ranked) {
    const hw = N(heard).split(' ').filter((w) => w && !FILLER_SET.has(w) && !/^\d+$/.test(w));
    if (!hw.length || !ranked) return [];
    const compact = hw.join('');
    if (ranked.some((r) => r.entry.compact === compact)) return []; // exact full name said
    return ranked.filter((r) => hw.every((w) => r.entry.tokens.some((t) => tokenSim(w, t) >= 0.88)));
  }

  function makeItem(entry, score, heard, qty, ranked = null) {
    const fam = familyOf(heard, ranked);
    const near = ranked ? ranked.filter((r) => r.score >= score - 0.05 && r.score >= 0.78) : [];
    const close = fam.length > 1 ? [...fam, ...near.filter((r) => !fam.includes(r))] : near;
    const ambiguous = fam.length > 1 || (score < EXACT && close.length > 1);
    const q = qty || 1;
    const item = {
      menuId: entry.menu.id, name: entry.menu.name, price: entry.menu.price, qty: q, qtyGiven: qty != null,
      qtyUnusual: q > MAX_REALISTIC_QTY,
      score: Number(score.toFixed(3)), heard, ambiguous,
      candidates: (ambiguous ? close : (ranked || []).slice(0, 3)).slice(0, 8)
        .map((r) => ({ menuId: r.entry.menu.id, name: r.entry.menu.name, price: r.entry.menu.price ?? null, image: r.entry.menu.image || r.entry.menu.image_url || r.entry.menu.thumb || null, sub: r.entry.menu.category_name || r.entry.menu.category || '', score: Number(r.score.toFixed(3)) })),
      picks: {}, extraIds: [], ambiguousGroups: [], removedExtraIds: [],
    };
    Object.defineProperty(item, '_entry', { value: entry, enumerable: false, writable: true });
    return configure(item);
  }

  function applyAttrs(item, words, marker = null) {
    const ws = marker === 'without' ? ['بدون', ...words] : words;
    const r = matchAttrs(entryOf(item), ws);
    const picks = { ...item.picks, ...r.picks };
    const extras = [...item.extraIds.filter((id) => !r.removed.includes(id)), ...r.extras];
    item.removedExtraIds = [...new Set([...(item.removedExtraIds || []), ...r.removed])];
    configure(item, { picks, extras, ambiguous: [...(item.ambiguousGroups || []), ...r.ambiguous] });
    item.saidAttrs = true;
    return ws.filter((w, i) => !r.consumed.has(i) && w !== 'بدون' && !FILLER_SET.has(w));
  }

  function extractItems(tokens, used) {
    const skip = new Set(used);
    const norm = tokens.join(' ');
    COMPILED_INTENTS.forEach((it) => it.compiled.forEach((p) => { if (containsPhrase(norm, p)) markPhrase(tokens, p, (k) => skip.add(k)); }));
    CONTEXT_N.forEach((p) => markPhrase(tokens, p, (k) => skip.add(k)));
    // generic category words before a real item name are noise («قهوه اسپرسو», «نوشیدنی لاته»)
    tokens.forEach((w, k) => {
      if (GENERIC_PREFIX.has(w) && !used.has(k) && tokens[k + 1] && (rankSpan([tokens[k + 1]], index)[0]?.score || 0) >= 0.95
        && !index.some((e) => e.tokens[0] === w && e.tokens.length > 1 && tokenSim(e.tokens[1], tokens[k + 1]) >= 0.88)) skip.add(k);
    });
    // locked multi-word names
    const locked = new Map();
    for (const e of lockedNames) {
      for (let i = 0; i + e.tokens.length <= tokens.length; i++) {
        if (e.tokens.every((w, k) => !used.has(i + k) && tokenSim(w, tokens[i + k]) >= 0.86)) {
          locked.set(i, e); for (let k = 0; k < e.tokens.length; k++) { skip.delete(i + k); }
          i += e.tokens.length - 1;
        }
      }
    }

    const items = []; const unknown = [];
    let qty = null; let span = [];
    let carry = null; // last item of the previous span (for «لاته بزرگ و شیر بادام»)

    const segmentWords = (words, firstQty) => {
      const parts = segmentSpan(words, index);
      let last = null; let pending = [];
      const settle = () => {
        if (!pending.length) return;
        if (last) { const left = applyAttrs(last, pending); if (left.length) unknown.push(left.join(' ')); } else unknown.push(pending.join(' '));
        pending = [];
      };
      parts.forEach((part, pi) => {
        if (part.skip) { if (!(last && MISHEARD_WITH.has(part.skip))) pending.push(part.skip); return; }
        if (last && isAttrWords(last._entry, part.seg) && (part.ranked[0].score < 1 || attrStrength(last._entry, part.seg) >= 0.92)) { pending.push(...part.seg); return; }
        settle();
        const top = part.ranked[0];
        last = makeItem(top.entry, top.score, part.seg.join(' '), pi === 0 ? firstQty : null, part.ranked);
        items.push(last);
      });
      settle();
      return last;
    };

    const flush = (postQty = null, viaSeparator = false) => {
      if (span.length) {
        // split at attribute markers: [words] (marker words)*
        const chunks = [{ marker: null, words: [] }];
        span.forEach((w) => { if (typeof w === 'object') chunks.push({ marker: w.marker, words: [] }); else chunks[chunks.length - 1].words.push(w); });
        let last = null;
        chunks.forEach((c, ci) => {
          if (!c.words.length) return;
          const host = last || (ci === 0 && carry && qty === null ? carry : null) || (ci > 0 ? carry : null);
          const asItems = rankSpan(c.words, index)[0];
          const preferAttr = c.marker !== null || (ci === 0 && qty === null && (!asItems || asItems.score < EXACT));
          if (host && preferAttr && isAttrWords(host._entry, c.marker === 'without' ? ['بدون', ...c.words] : c.words)) {
            const left = applyAttrs(host, c.words, c.marker);
            if (left.length) unknown.push(left.join(' '));
            last = host;
            return;
          }
          if (ci === 0 && !last && qty === null && !asItems && host === null && c.marker === null) { /* fallthrough */ }
          const got = segmentWords(c.marker === 'without' ? c.words : c.words, ci === 0 ? qty : null);
          if (got) last = got;
          else if (c.marker && host) { const left = applyAttrs(host, c.words, c.marker); if (left.length) unknown.push(left.join(' ')); last = host; }
        });
        if (postQty && last && !qty) { last.qty = postQty; last.qtyGiven = true; last.qtyUnusual = postQty > MAX_REALISTIC_QTY; }
        carry = last || carry;
      }
      if (!viaSeparator) carry = span.length ? carry : carry;
      span = []; qty = null;
    };

    // numbers that are part of an option label («هفتاد روبوستا» → «70 روبوستا»)
    const optionNumberAhead = (value, nextWord) => nextWord && optionNumbers.get(value)?.some((t) => hits(nextWord, t));

    for (let i = 0; i < tokens.length; i++) {
      if (locked.has(i)) {
        const e = locked.get(i);
        flush();
        const it = makeItem(e, 1, e.tokens.join(' '), qty);
        items.push(it); carry = it;
        qty = null;
        i += e.tokens.length - 1;
        continue;
      }
      if (skip.has(i)) continue;
      const w = tokens[i];
      const num = parseNumberAt(tokens, i);
      if (num && !num.ordinal) {
        const end = i + num.length;
        if (num.length === 1 && optionNumberAhead(num.value, tokens[end])) { span.push(String(num.value)); continue; }
        const isPostfix = span.length && qty === null && (end >= tokens.length || SEPARATOR_SET.has(tokens[end]) || skip.has(end));
        if (isPostfix) flush(num.value); else { flush(); carry = null; qty = num.value; }
        i = end - 1;
        continue;
      }
      if (ATTR_MARKERS[w]) { span.push({ marker: ATTR_MARKERS[w] }); continue; }
      if (SEPARATOR_SET.has(w)) { flush(null, true); continue; }
      if (FILLER_SET.has(w) || COUNT_SUFFIXES.includes(w)) continue;
      span.push(w);
    }
    flush();
    return { items, unknown: unknown.filter((u) => u.split(' ').some((x) => !FILLER_SET.has(x) && !INTENT_WORDS.has(x))) };
  }

  /**
   * @param {string} text  transcript or typed text
   * @param {{orders?:Array, currentOrderId?:number|null, sttConfidence?:number}} ctx
   */
  function parse(text, ctx = {}) {
    const normalized = N(text);
    const tokens = normalized.split(' ').filter(Boolean);
    const used = new Set();
    const table = findTable(tokens, used, ctx.orders || []);
    const orderId = findOrderId(tokens, used);
    const orderType = findOrderType(tokens, used);
    const wantLast = orderType ? markLast(tokens, used) : false;
    const typeCustomer = orderType ? findTypeCustomer(tokens, used) : null;
    const explicitContext = CONTEXT_N.some((p) => containsPhrase(normalized, p));
    const extracted = extractItems(tokens, used);
    const { items } = extracted;
    let { unknown } = extracted;
    let intent = detectIntent(normalized, items.length > 0);
    const moveSecondTable = intent.id === 'move_table'
      ? findTable(tokens.map((w, i) => (used.has(i) ? '' : w)), new Set(), ctx.orders || [])
      : null;
    const allTables = intent.id === 'status'
      && /(^| )(?:همه |تمام |کل )?(?:میزها|میزهای|میز ها|میز های)( |$)/.test(normalized);
    if (allTables) {
      const ignorable = new Set(['همه', 'تمام', 'کل', 'میزها', 'میزهای', 'میز', 'ها', 'های', 'رو', 'را', 'بیاورد', 'بیاره', 'بیار', 'بگو', 'بگه', 'بده', 'باز']);
      unknown = unknown.filter((phrase) => phrase.split(' ').some((word) => !ignorable.has(word)));
    }
    // Recoverable fragments — «میز چهار», «سفارش میز دو», «میزه کرد», «مرحله»:
    // never a dead «متوجه نشدم»; read the status (safe, non-mutating) or move the state machine one step.
    // `intentRecovered` tells the dialog that «میز پنج» here may be an ANSWER, not a new command.
    let intentRecovered = false;
    if (intent.id === 'unknown' && !items.length && !/^(حذف|لغو|کنسل)/.test(normalized)) {
      if (table || orderId) { intent = { id: 'status' }; intentRecovered = true; }
      else if (/^مرحله( بعدی)?$/.test(normalized.trim())) { intent = { id: 'next_step' }; intentRecovered = true; }
    }

    const orders = ctx.orders || [];
    let target = null; let targetSource = null;
    if (orderId) {
      target = orders.find((o) => Number(o.id) === orderId) || { id: orderId, missing: true };
      targetSource = 'order_id';
    } else if (intent.id === 'move_table' && table && !moveSecondTable && ctx.currentOrderId
      && !/میز\s+\S+\s+(?:رو|را)\s+(?:ببر|منتقل|جابجا)/.test(normalized)) {
      target = orders.find((o) => Number(o.id) === Number(ctx.currentOrderId)) || { id: Number(ctx.currentOrderId), missing: true };
      targetSource = explicitContext ? 'context' : 'implicit_context';
    } else if (table) {
      const onTable = orders.filter((o) => o.type === 'on-table' && (
        (table.table && o.table_id && Number(o.table_id) === Number(table.table.id))
        || (table.number && o.table_number && Number(o.table_number) === Number(table.number))));
      target = onTable.sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)))[0] || null;
      targetSource = 'table';
    } else if (ctx.currentOrderId && !allTables) {
      target = orders.find((o) => Number(o.id) === Number(ctx.currentOrderId)) || { id: Number(ctx.currentOrderId), missing: true };
      targetSource = explicitContext ? 'context' : 'implicit_context';
    }

    const matchScore = items.length ? items.reduce((s, it) => s + it.score, 0) / items.length : 1;
    const confidence = Number((matchScore * (ctx.sttConfidence ?? 1)).toFixed(3));
    const issues = [];
    let listOrders = null;
    if (allTables) {
      target = null; targetSource = null;
      listOrders = orders.filter((o) => o.type === 'on-table')
        .sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)));
    } else if (orderType && !orderId && !table && (!target || (targetSource === 'implicit_context' && target.type !== orderType))) {
      const r = resolveTypeTarget(orders, orderType, typeCustomer, wantLast, intent.id);
      target = r.target; targetSource = r.target ? 'order_type' : null; listOrders = r.list;
    }
    if (intent.id === 'unknown') issues.push('unknown_intent');
    if (['add_items', 'remove_items'].includes(intent.id) && !items.length) issues.push('no_items');
    if (items.some((it) => it.ambiguous)) issues.push('ambiguous_item');
    if (unknown.length) issues.push('unrecognized_words');
    if (intent.id !== 'unknown' && !target && !(intent.id === 'add_items' && (table || orderType)) && !(intent.id === 'status' && listOrders)) issues.push('no_target');
    if (target?.missing) issues.push('target_not_active');
    if (table?.invalid) issues.push('table_invalid');
    // «هشت تا» heard as «هشتاد»: unrealistic tens → the unit, flagged
    const TENS_TO_UNIT = { 30: 3, 40: 4, 50: 5, 60: 6, 70: 7, 80: 8, 90: 9 };
    items.forEach((it) => { if (it.qty > MAX_REALISTIC_QTY && TENS_TO_UNIT[it.qty]) { it.heardQty = it.qty; it.qty = TENS_TO_UNIT[it.qty]; it.qtyUnusual = false; it.qtyUncertain = true; issues.push('qty_uncertain'); } });
    if (table?.mergedQty && items.length && !items[0].qtyGiven) {
      items[0].qty = table.mergedQty; items[0].qtyUncertain = true; items[0].qtyUnusual = table.mergedQty > MAX_REALISTIC_QTY;
      issues.push('qty_uncertain');
    }
    if (table?.snapped || table?.misheard || table?.weakTableWord || table?.implicit) issues.push('table_uncertain');
    if (items.some((it) => it.qtyUnusual)) issues.push('qty_unusual');
    if (items.some((it) => !it.complete)) issues.push('needs_choice');

    const slots = extractSlots(intent.id, tokens, used);
    if (intent.id === 'move_table') {
      // «سفارش میز چهار رو ببر میز هفت»: first table = source, second = destination
      if (orderId && table) slots.toTable = table;
      else if (moveSecondTable) slots.toTable = moveSecondTable;
      else if (table && !/میز\s+\S+\s+(?:رو|را)\s+(?:ببر|منتقل|جابجا)/.test(normalized)) slots.toTable = table;
      if (!target && issues.includes('no_target') && !table) { /* source from context */ }
    }
    return {
      text, normalized, intent: intent.id, thenSend: Boolean(intent.thenSend), slots, intentRecovered,
      mutating: intent.id === 'cancel_order' || (INTENTS.find((x) => x.id === intent.id)?.mutating ?? false),
      table, orderId, target, targetSource, items, unknown, confidence, issues,
      orderType: orderType || null, orderCustomer: typeCustomer, listOrders, allTables,
    };
  }

  /** Recognizer grammar: commands + numbers + menu names + variant options + table names. */
  let grammarCache = null;
  function grammarWords() {
    if (grammarCache) return grammarCache;
    const words = new Set(commandVocabulary());
    const add = (s) => normalizeFa(s, { keepAlef: true }).replace(/[()]/g, ' ').replace(/(\d)(\D)/g, '$1 $2').split(' ').forEach((w) => {
      if (!w) return;
      // «رگولار 50», «۲۰۰میل» → the recognizer must also know «پنجاه», «دویست»
      if (/^\d+$/.test(w)) { if (Number(w) > 0 && Number(w) < 10000) { try { String(spokenNumber(Number(w))).split(' ').forEach((x) => x && words.add(x)); } catch { /* ignore */ } } return; }
      words.add(w);
    });
    ['میزها', 'میزهای', 'همه', 'تمام'].forEach(add);
    const spoken = new Set();
    fullIndex.forEach((e) => { normalizeFa(`${e.menu.name} ${e.options.map((o) => o.label).join(' ')}`, { keepAlef: true }).split(' ').forEach((w) => spoken.add(w)); });
    const addTitle = (t) => normalizeFa(t, { keepAlef: true }).split(' ').forEach((w) => { if (w && !/^\d+$/.test(w) && (NUMBER_MISHEARINGS[w] === undefined || spoken.has(w))) words.add(w); });
    fullIndex.forEach((e) => {
      add(e.menu.name);
      e.options.forEach((o) => add(o.label));
      (e.menu.variant_options || []).forEach((g) => addTitle(g.title || ''));
      e.extras.forEach((x) => add(x.label));
      (e.menu.extra_groups || []).forEach((g) => add(g.title || ''));
    });
    tables.forEach((t) => {
      const lab = canonicalTableLabel(t.label || t.name || t.code || '');
      add(lab);
      (lab.match(/\d+/g) || []).forEach((d) => { try { add(spokenNumber(Number(d))); } catch { /* ignore */ } });
      lab.split(' ').forEach((w) => (LATIN_SPOKEN[w] || []).forEach(add));
    });
    ['بیرون', 'بر', 'بیرونبر', 'ارسالی', 'ارسال', 'پیک', 'دلیوری', 'تحویلی', 'آخر', 'آخری', 'آقای', 'خانم', 'آدرس', 'سفارشای', 'باز'].forEach(add);
    // dialog vocabulary: payment methods/amounts, customer and yes/no answers
    PAYMENT_METHODS.forEach((m) => { add(m.label); m.words.forEach(add); });
    ['نصفش', 'نصف', 'بقیه', 'بقیش', 'ترکیبی', 'هزار', 'میلیون', 'تومن', 'تومان', 'مشتری', 'شماره', 'اسم', 'بدون', 'آره', 'اره', 'بله', 'نه', 'تایید', 'درسته', 'لغو', 'یادداشت', 'ببر', 'منتقل', 'رسیدگی', 'گارسون', 'صفر', 'اولی', 'دومی', 'سومی', 'چهارمی', 'پنجمی', 'آخری', 'رد', 'کن', 'بیخیال', 'نخیر', 'بفرست', 'باشه', 'بیرون', 'بر', ...CONFIRM_WORDS].forEach(add);
    grammarCache = [...words].filter((w) => !GRAMMAR_EXCLUDE.has(w) && !/[()]/.test(w));
    return grammarCache;
  }

  /**
   * Answer to «کدوم کروسان؟»: ordinal («اولی», «سومی»), number («دو»), or the distinguishing words
   * («شکلاتی», «پسته»). Returns the candidate index or null (asked again, never guessed).
   */
  function answerItem(item, text) {
    const cands = item?.candidates || [];
    if (!cands.length) return null;
    const toks = N(text).split(' ').filter(Boolean);
    const ORD = { اولی: 0, اول: 0, اولیش: 0, یکمی: 0, دومی: 1, دوم: 1, دومیش: 1, سومی: 2, سوم: 2, چهارمی: 3, چهارم: 3, پنجمی: 4, پنجم: 4, ششمی: 5, آخری: -1, اخری: -1, آخر: -1 };
    for (const t of toks) if (ORD[t] !== undefined) { const k = ORD[t] < 0 ? cands.length - 1 : ORD[t]; if (k < cands.length) return k; }
    const head = new Set(N(item.heard || '').split(' '));
    const words = toks.filter((w) => !head.has(w) && !FILLER_SET.has(w) && !['همون', 'همین', 'اون', 'این', 'یه', 'یک', 'دونه', 'تا', 'لطفا'].includes(w));
    let best = -1; let bs = 0; let second = 0;
    if (words.length) {
      cands.forEach((c, k) => {
        const e = fullIndex.find((x) => Number(x.menu.id) === Number(c.menuId));
        if (!e) return;
        const dist = e.tokens.filter((w) => !head.has(w));
        const sub = dist.length ? { ...e, tokens: dist, compact: dist.join(''), skel: skeleton(dist.join(' ')) } : null;
        const v = Math.max(sub ? scorePhrase(words, sub) : 0, scorePhrase(toks, e));
        if (v > bs) { second = bs; bs = v; best = k; } else if (v > second) second = v;
      });
      if (bs >= 0.78 && bs - second >= 0.06) return best;
    }
    // bare number = position («دو» → second chip) when it is not part of any candidate name
    if (toks.length <= 2) {
      const n = parseNumberAt(toks, 0);
      if (n && !n.ordinal && n.value >= 1 && n.value <= cands.length) return n.value - 1;
    }
    return null;
  }

  /** Re-score an item against a specific menu entry (used when the user taps an alternative). */
  function itemFor(menuId, qty = 1) {
    const e = fullIndex.find((x) => Number(x.menu.id) === Number(menuId));
    return e ? makeItem(e, 1, e.menu.name, qty) : null;
  }

  /** Words for a voice follow-up answer about one variant group («کدوم سایز؟» → «بزرگ»). */
  function groupGrammar(item, groupId) {
    // no cancel words: with a tiny grammar any noise gets forced onto them (measured: «لاته» → «لغو»)
    const words = new Set(['بدون', 'همون', 'اولی', 'دومی', 'سومی']);
    const add = (s) => normalizeFa(s, { keepAlef: true }).replace(/[()]/g, ' ').split(' ').forEach((w) => w && words.add(w));
    (entryOf(item)?.options || []).filter((o) => o.groupId === String(groupId)).forEach((o) => add(o.label));
    NUMBER_WORDS.slice(0, 30).forEach(add);
    return [...words];
  }

  /** Map a follow-up answer to an option index of the group; null when unsure (ask again). */
  function answerGroup(item, groupId, text) {
    const words = N(text).replace(/[()]/g, ' ').split(' ').filter(Boolean);
    const e = entryOf(item);
    const sub = { ...e, options: e.options.filter((o) => o.groupId === String(groupId)), extras: [] };
    const nums = words.map((w, i) => parseNumberAt(words, i)).filter(Boolean).map((n) => String(n.value));
    const r = matchAttrs(sub, [...words, ...nums]);
    if (r.picks[groupId] !== undefined) return r.picks[groupId];
    // «اولی», «دومی» → position
    const ord = words.map((w, i) => parseNumberAt([w.replace(/ی$/, '')], 0)).find((n) => n && n.ordinal);
    if (ord && ord.value >= 1 && ord.value <= sub.options.length) return sub.options[ord.value - 1].idx;
    // colloquial endings: «بزرگه», «کاراملش», «آیسو»
    const bare = words.map((w) => (w.length > 3 ? w.replace(/(ها|ه|ش|و)$/, '') : w));
    if (bare.some((w, i) => w !== words[i])) { const r2 = matchAttrs(sub, bare); if (r2.picks[groupId] !== undefined) return r2.picks[groupId]; }
    // «هیچی», «نمیخواد», «ساده» → the «بدون …» / «ساده» option
    if (words.some((w) => /^(هیچی|هیچ|نمیخواد|نمیخوام|نخواستم|ساده|خالی)$/.test(w))) {
      const none = sub.options.find((o) => o.tokens.includes('بدون') || o.tokens.includes('ساده'));
      if (none) return none.idx;
    }
    // a bare spoken number = position in the list («سه»), unless an option itself carries that number
    if (words.length <= 2) {
      const n = parseNumberAt(words, 0);
      const labelHasNum = n && sub.options.some((o) => o.tokens.includes(String(n.value)));
      if (n && !labelHasNum && n.value >= 1 && n.value <= sub.options.length) return sub.options[n.value - 1].idx;
    }
    return null;
  }

  /**
   * Pick the most plausible transcript among recognizer hypotheses (grammar pass n-best + free pass).
   * Each hypothesis is parsed; the score rewards a known intent, a valid table, well-matched menu items and
   * complete commands, and penalises unknown words and uncertain tables. A small prior keeps the recognizer order.
   * @param {Array<{text:string, prior?:number, source?:string}>} hyps  best-first
   */
  function chooseHypothesis(hyps, ctx = {}) {
    const scored = [];
    hyps.forEach((h, rank) => {
      if (!h?.text || !h.text.trim()) return;
      const r = parse(h.text, ctx);
      const it = r.items;
      let s = 0;
      if (r.intent !== 'unknown') s += 1.2;
      if (r.table && !r.table.invalid) s += r.table.implicit || r.table.weakTableWord ? 0.5 : 1;
      if (r.table?.invalid) s -= 0.8;
      if (r.target && !r.target.missing) s += 0.3;
      if (it.length) s += it.reduce((a, x) => a + (x.score - 0.75), 0) / it.length * 2;
      if (['add_items', 'remove_items'].includes(r.intent) && !it.length) s -= 1;
      s -= 0.6 * r.unknown.length;
      if (it.some((x) => x.ambiguous)) s -= 0.2;
      if (it.some((x) => x.qtyUnusual)) s -= 0.5;
      s += (h.prior ?? (1 - rank * 0.08)) * 0.6;
      scored.push({ text: h.text, source: h.source || 'grammar', score: Number(s.toFixed(3)), parsed: r });
    });
    scored.sort((a, b) => b.score - a.score);
    const best = scored[0] || null;
    if (best) {
      // only offer readings that are plausible AND would change the command (table / intent / items)
      const sig = (r) => JSON.stringify([r.intent, r.table?.number ?? null, r.items.map((i) => [i.menuId, i.qty, i.picks, i.extraIds])]);
      const bestSig = sig(best.parsed); const seen = new Set([bestSig]);
      best.parsed.alternatives = scored.slice(1).filter((x) => {
        const k = sig(x.parsed);
        if (seen.has(k) || x.score < best.score - 0.6 || x.parsed.intent === 'unknown') return false;
        seen.add(k); return true;
      }).slice(0, 2).map((x) => ({ text: x.text, score: x.score, source: x.source }));
      // two different readings almost tie → the card shows them as one-tap fixes, never auto-confirmed
      if (best.parsed.alternatives.some((x) => best.score - x.score < 0.25)) best.parsed.issues.push('close_alternative');
    }
    return best;
  }

  return { parse, chooseHypothesis, grammarWords, answerItem, applyAttrsPublic: (item, words) => applyAttrs(item, words), itemFor, configure, groupGrammar, answerGroup, index, tables: tableIndex, validTableNumbers, resolveTableNumber };
}

export const intentLabel = (id) => INTENTS.find((i) => i.id === id)?.label || (id === 'cancel_order' ? 'لغو سفارش' : 'نامشخص');