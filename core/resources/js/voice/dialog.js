/**
 * Multi-turn dialog manager (slot filling) for the voice assistant.
 *
 *   const dm = createDialog({ nlu, getCtx, lookupCustomers });
 *   let r = await dm.handle('سفارش لاته میز چهار');      // → { reply, ask?, ready?, cmd }
 *   r = await dm.handle('بزرگ');                          // answers the pending question
 *
 * Every intent declares its slots in INTENT_SCHEMAS (docs/VOICE-ASSISTANT.md lists them all).
 * A slot has: required(cmd, ctx) → bool, filled(cmd) → bool, ask(cmd, ctx) → {prompt, chips[], kind},
 * and accept(cmd, text, parsed, ctx) → true when the answer filled it. The manager asks for the first
 * unfilled required slot, accepts answers or corrections («نه میز پنج»), and returns `ready` when the
 * command is complete; the UI then shows the confirmation card and the executor runs it through the
 * panel's own endpoints. Nothing is ever executed without an explicit «تایید».
 *
 * Adding an action: add an INTENTS entry in nlu.js (phrases), a schema here, and a planner in executor.js.
 */
import { faDigits, normalizeFa, parseAmountIn, parseDigitString, normalizeMobile, parseNumberAt, parseDigitSequenceAt, COUNT_SUFFIXES, NUMBER_WORDS, spokenNumber } from './text.js';
import { PAYMENT_METHODS, detectPaymentMethods, isStandaloneConfirmation } from './nlu.js';

const N = (s) => normalizeFa(s);
const money = (v) => faDigits(Math.round(Number(v) || 0).toLocaleString('en-US'));
const CANCEL_RE = /^(لغو|بیخیال|ولش کن|کنسل|هیچی|منصرف شدم)( |$)/;
const SKIP_RE = /(^| )(بدون مشتری|مشتری نداره|نمیخواد|نمی خواد|نمیخوام|نمی خوام|رد کن|ردش کن|رد|بعدا|لازم نیست|ندارد|نداره|نداریم|بی مشتری|نه|نخیر|خیر|بیخیال|بی خیال|ولش|ولش کن|هیچی|بدون|مهم نیست|نپرس)( |$)/;
const EXTRAS_SKIP_RE = /^(نه|نخیر|خیر|هیچی|هیچکدام|هیچ کدام|نمیخوام|نمی خوام|بدون افزودنی|افزودنی نمیخوام|افزودنی نمی خوام)$/;
const SKIPPABLE_SLOTS = new Set(['customer', 'customer_pick']);
const PAYMENT_STEPS = ['awaiting_payment', 'unpaid'];
/** conversation focus: after «میز چهار» the next «یه‌دونه رگولار» belongs to that table without re-asking */
const FOCUS_TTL_MS = 20 * 60 * 1000;
/** «همون / مثل قبل» answers a payment-method question with the method used last */
const SAME_RE = /^(همون|همین|همونی|همونطور|همونطوری|مثل قبل|مثل قبلی)( |$)/;
/** a different complete command in the middle of a question restarts the dialog */
const RESTART_INTENTS = new Set(['pay', 'status', 'move_table', 'cancel_order', 'send_prep', 'mark_ready', 'complete', 'next_step', 'set_customer', 'note', 'remove_items']);
/** «یه‌دونه / دو تا» with no item name — only reachable while a table is already in focus */
const isQuantityFragment = (norm) => {
  const toks = norm.split(' ').filter(Boolean);
  if (!toks.length || toks.length > 3) return false;
  return toks.every((w) => COUNT_SUFFIXES.includes(w) || ['تا', 'عدد', 'دونه', 'دوندا'].includes(w) || NUMBER_WORDS.includes(w));
};

const tokensOf = (text) => N(text).split(' ').filter(Boolean);
const VOICE_EDIT_WORDS = new Set(['این', 'اون', 'همین', 'همون', 'رو', 'را', 'کن', 'کنه', 'بشه', 'باشه', 'بده', 'عوض', 'تغییر', 'بکن', 'بکنه', 'به', 'برای', 'واسه', 'میز', 'میزه', 'شماره', 'میخوام', 'میخواستم', 'از', 'با', 'هم', 'لطفا', 'سفارش', 'یه', 'یک', 'سایز', 'دما', 'نوشیدنی']);

/** Apply spoken variant/add-on changes to the currently previewed order line, without replacing its plan. */
export function applyVoiceVariantEdit(cmd, text, nlu, allowedWords = []) {
  if (cmd?.intent !== 'add_items' || !text || !nlu?.applyAttrsPublic || !cmd.items?.length) return { changed: false };
  const phrase = tokensOf(text);
  const allowed = new Set([...VOICE_EDIT_WORDS, ...allowedWords]);
  const snapshot = (item) => ({
    picks: { ...item.picks },
    extraIds: [...item.extraIds],
    ambiguousGroups: [...(item.ambiguousGroups || [])],
    removedExtraIds: [...(item.removedExtraIds || [])],
    saidAttrs: item.saidAttrs,
  });
  const restore = (item, state) => {
    nlu.configure(item, { picks: state.picks, extras: state.extraIds, ambiguous: state.ambiguousGroups });
    item.removedExtraIds = state.removedExtraIds;
    item.saidAttrs = state.saidAttrs;
  };
  const candidates = [];
  cmd.items.forEach((item, itemIndex) => {
    const before = snapshot(item);
    const remainder = nlu.applyAttrsPublic(item, phrase);
    const after = snapshot(item);
    const changed = JSON.stringify(before.picks) !== JSON.stringify(after.picks)
      || JSON.stringify(before.extraIds) !== JSON.stringify(after.extraIds)
      || JSON.stringify(before.ambiguousGroups) !== JSON.stringify(after.ambiguousGroups);
    const namedTokens = tokensOf(item.name);
    const safeRemainder = remainder.every((word) => allowed.has(word) || namedTokens.includes(word));
    restore(item, before);
    if (changed && safeRemainder) candidates.push({ itemIndex, before, after, remainder, namedTokens });
  });

  if (!candidates.length) return { changed: false };
  let candidate = candidates.length === 1 ? candidates[0] : null;
  if (!candidate) {
    const explicitlyNamed = candidates.filter((x) => x.remainder.some((w) => x.namedTokens.includes(w)));
    if (explicitlyNamed.length === 1) candidate = explicitlyNamed[0];
    else return { changed: false, ambiguous: true };
  }
  restore(cmd.items[candidate.itemIndex], candidate.after);
  return { changed: true, itemIndex: candidate.itemIndex };
}

/** Apply one clearly understood correction to the current draft, retaining every untouched field. */
export function applyActiveDraftCorrection(cmd, text, nlu, ctx) {
  if (cmd?.intent !== 'add_items' || !text || !cmd.items?.length || !nlu?.parse) return { changed: false };
  const parsed = nlu.parse(text, { orders: ctx?.orders || [] });
  if (parsed.table?.invalid) return { changed: false, invalidTable: parsed.table };

  const tableWords = [];
  if (parsed.table?.number) tableWords.push(String(parsed.table.number), ...spokenNumber(parsed.table.number).split(' '));
  const correctionWords = ['نه', 'نخیر', 'خیر', 'اشتباه', 'اصلاح', 'عوض', 'تغییر', 'ببر'];
  const norm = N(text);
  const correctionPrefix = /^(نه|نخیر|اشتباه|اصلاح)( |$)/.test(norm);
  const variant = applyVoiceVariantEdit(cmd, text, nlu, [...tableWords, ...correctionWords]);
  let replacement = null;
  let replacementVariant = { changed: false };
  if (correctionPrefix && parsed.items.length && !variant.changed) {
    replacement = parsed.items.map((item, idx) => ({
      ...item,
      qty: item.qtyGiven ? item.qty : (cmd.items[idx]?.qty || item.qty),
    }));
    replacementVariant = applyVoiceVariantEdit({ ...cmd, items: replacement }, text, nlu, [...tableWords, ...correctionWords]);
  }

  const tableOnlyWords = new Set([
    ...VOICE_EDIT_WORDS, ...correctionWords, ...tableWords,
    ...tokensOf(parsed.table?.table?.name || ''),
  ]);
  const tableOnly = parsed.table && tokensOf(text).every((word) =>
    tableOnlyWords.has(word) || NUMBER_WORDS.includes(word) || /^\d+$/.test(word));
  const validReplacement = replacement && (!parsed.unknown?.length || replacementVariant.changed);
  if (parsed.table && !variant.changed && !replacementVariant.changed && !tableOnly && !validReplacement) {
    return { changed: false };
  }

  if (replacement && validReplacement) cmd.items = replacement;
  let changed = variant.changed;
  if (replacement && validReplacement) changed = true;
  if (parsed.table && (variant.changed || replacementVariant.changed || tableOnly || validReplacement)
    && (Number(cmd.table?.number) !== Number(parsed.table.number) || !cmd.table)) {
    setTable(cmd, parsed.table, ctx);
    changed = true;
  }

  if (!correctionPrefix && parsed.items.length && parsed.intent === 'add_items' && /(^| )(هم|اضافه)( |$)/.test(norm)) {
    cmd.items = [...cmd.items, ...parsed.items];
    changed = true;
  } else if (!parsed.items.length && !parsed.table && !variant.changed && cmd.items.length === 1) {
    const words = tokensOf(text).filter((w) => !['نه', 'نخیر', 'اشتباه', 'اصلاح'].includes(w));
    const qty = parseNumberAt(words, 0);
    const qtyTail = new Set(['تا', 'عدد', 'دونه', 'کن', 'کنه', 'بده', 'این', 'رو', 'را']);
    if (qty && words.slice(qty.length).every((w) => qtyTail.has(w)) && qty.value >= 1 && qty.value <= 99) {
      cmd.items[0].qty = qty.value;
      cmd.items[0].qtyGiven = true;
      changed = true;
    }
  }
  return { changed, parsed, ambiguous: variant.ambiguous };
}

/* ------------------------------------------------------------------ slots */

const slotTable = {
  required: (cmd) => !cmd.target && !cmd.table?.number && !cmd.orderType,
  filled: (cmd) => Boolean(cmd.target || cmd.orderType || (cmd.table && !cmd.table.invalid)),
  ask: (cmd, ctx) => ({
    kind: 'table',
    prompt: cmd.table?.invalid ? `میز ${faDigits(cmd.table.number)} در این شعبه نیست؛ کدام میز؟` : 'برای کدام میز؟',
    chips: cmd.intent === 'add_items' && !cmd.table?.invalid ? [...tableChips(ctx, cmd), ...ORDER_TYPE_CHIPS] : tableChips(ctx, cmd),
  }),
  accept(cmd, text, parsed, ctx, nlu, ask) {
    if (ask?.value?.orderType || parsed.orderType) { cmd.orderType = ask?.value?.orderType || parsed.orderType; cmd.table = null; return true; }
    let t = parsed.table;
    if (!t) { const n = parseNumberAt(tokensOf(text), 0); if (n) t = nlu.resolveTableNumber(n.value, ctx.orders || []); }
    if (!t || t.invalid) return false;
    setTable(cmd, t, ctx);
    return true;
  },
};

/** «کروسان» with several croissants → «کدوم کروسان؟» (chips + voice: «شکلاتی», «اولی», «دو») */
const slotItem = {
  required: (cmd) => (cmd.items || []).some((i) => i.ambiguous && i.candidates?.length > 1),
  filled: (cmd) => !(cmd.items || []).some((i) => i.ambiguous && i.candidates?.length > 1),
  ask(cmd, ctx) {
    const idx = cmd.items.findIndex((i) => i.ambiguous && i.candidates?.length > 1);
    const it = cmd.items[idx];
    const word = String(it.heard || it.name).trim();
    // «کدوم کروسان؟» — a candidate already ordered at the focused table is the most likely answer:
    // it moves to the front of the chips and the prompt names it, but the question is still asked (never guessed).
    let hinted = null;
    try {
      const inOrder = new Set((ctx?.orders || []).flatMap((o) => (o.items || []).map((li) => Number(li.menu_id))));
      if (inOrder.size && it.candidates?.length > 1) {
        it.candidates.sort((a, b) => (inOrder.has(Number(b.menuId)) ? 1 : 0) - (inOrder.has(Number(a.menuId)) ? 1 : 0));
        if (inOrder.has(Number(it.candidates[0].menuId))) hinted = it.candidates[0].name;
      }
    } catch { /* ranking is only a hint */ }
    return {
      kind: 'item', itemIndex: idx,
      prompt: hinted ? `کدوم ${word}؟ (شاید «${hinted}»؟)` : `کدوم ${word}؟`,
      chips: it.candidates.map((c, k) => ({ label: c.name, value: k, price: c.price || null, image: c.image || null, sub: c.sub || '' })),
    };
  },
  accept(cmd, text, parsed, ctx, nlu, ask) {
    const it = cmd.items[ask.itemIndex];
    if (!it) return false;
    const k = typeof ask.value === 'number' ? ask.value : nlu.answerItem(it, text);
    const c = k === null || k === undefined ? null : it.candidates[k];
    if (!c) return false;
    const fresh = nlu.itemFor(c.menuId, it.qty);
    if (!fresh) return false;
    Object.assign(fresh, { qtyGiven: it.qtyGiven, heard: it.heard, ambiguous: false, candidates: it.candidates, chosenBy: typeof ask.value === 'number' ? 'tap' : 'voice' });
    cmd.items[ask.itemIndex] = fresh;
    cmd.issues = (cmd.issues || []).filter((x) => x !== 'ambiguous_item' || cmd.items.some((i) => i.ambiguous));
    return true;
  },
};

/** «یه‌دونه» / «میخوام» with no item name → ask which item (chips from the open orders and the menu) */
const slotItemsNeeded = {
  required: (cmd) => cmd.intent === 'add_items' && !(cmd.items || []).length,
  filled: (cmd) => (cmd.items || []).length > 0,
  ask: (cmd, ctx) => ({ kind: 'items', prompt: 'کدوم آیتم؟ بگویید یا لمس کنید.', chips: itemChips(ctx) }),
  accept(cmd, text, parsed, ctx, nlu, ask) {
    if (ask?.value != null) { const fresh = nlu.itemFor(ask.value, 1); if (!fresh) return false; cmd.items = [fresh]; return true; }
    const items = (parsed?.items || []).length
      ? parsed.items
      : (nlu.parse(String(text || ''), { orders: ctx.orders || [] }).items || []);
    if (!items.length) return false;
    cmd.items = items;
    return true;
  },
};
function itemChips(ctx) {
  const names = new Map((ctx?.menu || []).map((m) => [Number(m.id), m.name]));
  const out = []; const seen = new Set();
  const push = (id) => { const k = Number(id); if (!k || seen.has(k) || !names.has(k)) return; seen.add(k); out.push({ label: names.get(k), value: k }); };
  (ctx?.orders || []).forEach((o) => (o.items || []).forEach((li) => push(li.menu_id)));
  (ctx?.menu || []).slice(0, Math.max(0, 12 - out.length)).forEach((m) => push(m.id));
  return out.slice(0, 12);
}

const slotChoices = {
  required: (cmd) => (cmd.items || []).some((i) => i.complete === false),
  filled: (cmd) => !(cmd.items || []).some((i) => i.complete === false),
  ask(cmd) {
    const idx = cmd.items.findIndex((i) => i.complete === false);
    const it = cmd.items[idx]; const g = it.groups.find((x) => x.missing);
    return { kind: 'choice', itemIndex: idx, groupId: g.id, prompt: `کدوم ${g.title}؟${cmd.items.length > 1 ? ` (${it.name})` : ''}`, chips: g.options.filter((o) => o.enabled).map((o) => ({ label: o.label + (o.delta ? ` +${money(o.delta)}` : ''), title: o.label, delta: o.delta || 0, value: o.idx })) };
  },
  accept(cmd, text, parsed, ctx, nlu, ask) {
    const it = cmd.items[ask.itemIndex];
    const opt = typeof ask.value === 'number' ? ask.value : nlu.answerGroup(it, ask.groupId, text);
    if (opt === null || opt === undefined) return false;
    nlu.configure(it, { picks: { ...it.picks, [ask.groupId]: opt } });
    // «بزرگ با سیروپ کارامل» answers this group and the next ones in one go
    if (typeof ask.value !== 'number' && text && nlu.applyAttrsPublic) {
      try { nlu.applyAttrsPublic(it, N(text).split(' ').filter(Boolean)); nlu.configure(it, { picks: { ...it.picks, [ask.groupId]: opt } }); } catch { /* keep the single answer */ }
    }
    return true;
  },
};

const slotExtras = {
  required: (cmd) => (cmd.items || []).some((it) => !it.extrasAsked && (it.extrasView || []).some((sec) => sec.items.some((extra) => !extra.selected))),
  filled: (cmd) => !(cmd.items || []).some((it) => !it.extrasAsked && (it.extrasView || []).some((sec) => sec.items.some((extra) => !extra.selected))),
  ask(cmd) {
    const idx = cmd.items.findIndex((it) => !it.extrasAsked && (it.extrasView || []).some((sec) => sec.items.some((extra) => !extra.selected)));
    const it = cmd.items[idx];
    const chips = (it.extrasView || []).flatMap((sec) => sec.items
      .filter((extra) => !extra.selected)
      .map((extra) => ({ label: `${extra.title}${extra.price ? ` +${money(extra.price)}` : ''}`, title: extra.title, price: extra.price || 0, value: `extra:${extra.id}` })));
    chips.push({ label: 'بدون افزودنی', value: 'skip' }, { label: 'تمام', value: 'done' });
    return { kind: 'extras', itemIndex: idx, prompt: `افزودنی دیگری برای ${it.name}؟ می‌توانید چند مورد بگویید یا «نه» بگویید.`, chips };
  },
  accept(cmd, text, parsed, ctx, nlu, ask) {
    const it = cmd.items[ask.itemIndex];
    if (!it) return false;
    if (ask.value === 'done' || ask.value === 'skip' || EXTRAS_SKIP_RE.test(N(text))) {
      it.extrasAsked = true;
      return true;
    }
    if (typeof ask.value === 'string' && ask.value.startsWith('extra:')) {
      const id = Number(ask.value.slice(6));
      const selected = it.extraIds.includes(id);
      nlu.configure(it, { extras: selected ? it.extraIds.filter((x) => x !== id) : [...it.extraIds, id] });
      return true;
    }
    if (!text || !nlu.applyAttrsPublic) return false;
    const before = [...it.extraIds];
    const picks = { ...it.picks };
    nlu.applyAttrsPublic(it, N(text).split(' ').filter(Boolean));
    if (!it.extraIds.some((id) => !before.includes(id))) {
      nlu.configure(it, { picks, extras: before });
      return false;
    }
    it.extrasAsked = true;
    return true;
  },
};

const slotCustomer = {
  // asked once for new orders when the venue wants customer info (setting), skippable
  required: (cmd, ctx) => (ctx.askCustomer || Boolean(cmd.orderType)) && !cmd.target && !cmd.customerAsked,
  filled: (cmd) => Boolean(cmd.customer || cmd.customerSkipped),
  ask: () => ({ kind: 'customer', prompt: 'برای باشگاه مشتریان، شماره همراه را وارد کنید؛ نام هم اختیاری است. ثبت اطلاعات اختیاری است.', chips: [{ label: 'رد کن', value: 'skip' }] }),
  async accept(cmd, text, parsed, ctx, nlu, ask, hooks) {
    cmd.customerAsked = true;
    if (ask.value === 'skip' || SKIP_RE.test(N(text))) { cmd.customerSkipped = true; return true; }
    if (ask.value && typeof ask.value === 'object') { cmd.customer = ask.value; return true; }
    return resolveCustomer(cmd, text, parsed, hooks);
  },
};

/** delivery orders need an address (createOrder: required_if:type,delivery) */
const slotAddress = {
  required: (cmd) => cmd.orderType === 'delivery' && !cmd.target,
  filled: (cmd) => Boolean(String(cmd.address || '').trim().length >= 3),
  ask: (cmd) => ({ kind: 'text', prompt: 'آدرس تحویل؟', chips: cmd.customer?.address ? [{ label: cmd.customer.address, value: cmd.customer.address }] : [] }),
  accept(cmd, text, parsed, ctx, nlu, ask) {
    const v = String(typeof ask.value === 'string' ? ask.value : text || '').replace(/\s+/g, ' ').trim();
    if (v.length < 3) return false;
    cmd.address = v.slice(0, 500); return true;
  },
};
const ORDER_TYPE_CHIPS = [{ label: 'بیرون‌بر', value: { orderType: 'takeaway' }, icon: 'takeaway' }, { label: 'ارسالی (پیک)', value: { orderType: 'delivery' }, icon: 'delivery' }];

const slotCustomerPick = {
  required: (cmd) => Boolean(cmd.customerCandidates?.length),
  filled: () => false,
  ask: (cmd) => ({
    kind: 'customer_pick',
    prompt: cmd.customerCandidates.length === 1
      ? `مشتری باشگاه: ${cmd.customerCandidates[0].name || 'بی‌نام'} (${faDigits(cmd.customerCandidates[0].phone || '')})؛ همین است؟`
      : 'کدام مشتری؟',
    chips: [...cmd.customerCandidates.map((c) => ({ label: `${c.name || 'بی‌نام'} ${faDigits(c.phone || '')}`, value: c, title: c.name || 'بی‌نام', sub: faDigits(c.phone || '') + (c.points != null ? ` · ${faDigits(c.points)} امتیاز` : ''), icon: 'user' })), { label: 'مشتری جدید', value: 'new', icon: 'plus' }],
  }),
  accept(cmd, text, parsed, ctx, nlu, ask) {
    const c = cmd.customerCandidates;
    let pick = ask.value && typeof ask.value === 'object' ? ask.value : null;
    if (!pick && parsed.slots?.yes && c.length === 1) pick = c[0];
    if (!pick) { const ord = parseNumberAt(tokensOf(text).map((w) => w.replace(/ی$/, '')), 0); if (ord?.ordinal && c[ord.value - 1]) pick = c[ord.value - 1]; }
    if (pick) { cmd.customer = { name: pick.name || '', phone: pick.phone || '', loyalty: true, id: pick.id ?? null }; cmd.customerCandidates = null; return true; }
    if (ask.value === 'new' || parsed.slots?.no) { cmd.customer = cmd.customerDraft || null; cmd.customerCandidates = null; if (!cmd.customer) cmd.customerSkipped = true; return true; }
    return false;
  },
};

const slotPayMethod = {
  required: () => true,
  filled: (cmd) => Boolean(cmd.tenders?.length),
  ask: (cmd, ctx) => ({
    kind: 'method',
    prompt: cmd.splitMode
      ? `پرداخت ترکیبی ${money(cmd.target?.collectible)} تومان: مبلغ هر روش را بگویید؛ مثلاً «صد هزار نقد، بقیه کارت». یا یک روش را لمس کنید.`
      : `${cmd.payUnclear ? `«${cmd.payUnclear}» را مطمئن نیستم. ` : ''}مبلغ ${money(cmd.target?.collectible)} تومان؛ چطور پرداخت شد؟${ctx?.lastMethod ? ' («مثل قبل» هم جواب می‌دهد)' : ''}`,
    chips: methodChips(ctx),
  }),
  accept(cmd, text, parsed, ctx, nlu, ask) {
    // «مثل قبل / همون» → the method used last (still shown on the card; never silent)
    if (ask.value == null && ctx?.lastMethod && SAME_RE.test(N(text || ''))) {
      cmd.splitMode = false;
      cmd.tenders = [{ method: ctx.lastMethod, amount: Number(cmd.target?.collectible || 0) }];
      return true;
    }
    if (ask.value === 'split') { cmd.splitMode = true; return false; }
    if (ask.value) cmd.splitMode = false; // an explicit tap = that method for the whole amount
    const methods = ask.value ? [{ key: ask.value }] : (parsed.slots?.methods || detectPaymentMethods(tokensOf(text)));
    return buildTenders(cmd, methods, tokensOf(text));
  },
};

const slotOpenAccount = {
  required: (cmd) => (cmd.tenders || []).some((t) => t.method === 'open_account'),
  filled: (cmd) => Boolean(cmd.openAccount?.customer_name || cmd.openAccount?.phone),
  ask: (cmd) => ({ kind: 'open_account', prompt: 'حساب باز به نام چه کسی؟ (اسم یا شماره)', chips: cmd.target?.customer_name && !/بدون اطلاعات/.test(cmd.target.customer_name) ? [{ label: cmd.target.customer_name, value: 'order' }] : [] }),
  async accept(cmd, text, parsed, ctx, nlu, ask, hooks) {
    if (ask.value === 'order') { cmd.openAccount = { customer_name: cmd.target.customer_name || '', phone: cmd.target.phone_number || '' }; return true; }
    const tmp = {};
    const ok = await resolveCustomer(tmp, text, parsed, hooks);
    const c = tmp.customer || tmp.customerCandidates?.[0];
    if (!ok && !c) return false;
    cmd.openAccount = { customer_name: c?.name || '', phone: c?.phone || '' };
    return Boolean(cmd.openAccount.customer_name || cmd.openAccount.phone);
  },
};

/** the method used last in this session goes first, labelled «همون قبلی» */
function methodChips(ctx) {
  const chips = PAYMENT_METHODS.map((m) => ({ label: m.label, value: m.key, icon: m.key }));
  const last = ctx?.lastMethod;
  if (last) {
    const i = chips.findIndex((c) => c.value === last);
    if (i >= 0) { const [c] = chips.splice(i, 1); c.label = `${c.label} (همون قبلی)`; chips.unshift(c); }
  }
  chips.push({ label: 'ترکیبی', value: 'split', icon: 'split' });
  return chips;
}

const slotNote = {
  required: () => true,
  filled: (cmd) => Boolean(cmd.slots?.note),
  ask: () => ({ kind: 'text', prompt: 'چه یادداشتی بنویسم؟', chips: [] }),
  accept(cmd, text) { const t = String(text || '').trim(); if (!t) return false; cmd.slots = { ...cmd.slots, note: t }; return true; },
};

const slotToTable = {
  required: () => true,
  filled: (cmd) => Boolean(cmd.slots?.toTable && !cmd.slots.toTable.invalid),
  ask: (cmd, ctx) => ({ kind: 'table', prompt: 'به کدام میز منتقل شود؟', chips: tableChips(ctx, cmd) }),
  accept(cmd, text, parsed, ctx, nlu) {
    let t = parsed.table;
    if (!t) { const n = parseNumberAt(tokensOf(text), 0); if (n) t = nlu.resolveTableNumber(n.value, ctx.orders || []); }
    if (!t || t.invalid) return false;
    cmd.slots = { ...cmd.slots, toTable: t };
    return true;
  },
};

const slotOrder = {
  // an existing order is needed (status, pay, note, move, customer on existing)
  required: () => true,
  filled: (cmd) => Boolean(cmd.target && !cmd.target.missing),
  ask: (cmd, ctx) => ({
    kind: 'table',
    prompt: cmd.target?.missing
      ? `سفارش شماره ${faDigits(cmd.target.id)} بین سفارش‌های فعال نیست؛ شماره سفارش را اصلاح کنید یا میز را انتخاب کنید.`
      : cmd.table ? `برای ${cmd.table.label} سفارش فعالی پیدا نشد؛ شماره سفارش را بگویید یا میز را انتخاب کنید.` : 'شماره سفارش را بگویید یا میز را انتخاب کنید؛ مثلاً «۵۰۶» یا «میز چهار».',
    chips: activeTableChips(ctx, cmd),
  }),
  accept(cmd, text, parsed, ctx, nlu, ask) {
    if (ask?.value?.order) {
      setTable(cmd, { order: ask.value.order }, ctx);
      return true;
    }
    if (parsed.orderId) {
      const order = ctx.orders?.find((o) => Number(o.id) === Number(parsed.orderId));
      if (!order) return false;
      setTable(cmd, { order }, ctx);
      return true;
    }
    let t = parsed.table;
    if (!t) {
      const tokens = tokensOf(text);
      const start = tokens[0] === 'شماره' ? 1 : 0;
      const n = parseDigitSequenceAt(tokens, start) || parseNumberAt(tokens, start);
      if (n) {
        const order = ctx.orders?.find((o) => Number(o.id) === Number(n.value));
        if (order) {
          setTable(cmd, { order }, ctx);
          return true;
        }
        t = nlu.resolveTableNumber(n.value, ctx.orders || []);
      }
    }
    if (!t) return false;
    setTable(cmd, t, ctx);
    return Boolean(cmd.target);
  },
};

/** Intent → ordered slot list. */
export const INTENT_SCHEMAS = {
  add_items: { slots: [['items_needed', slotItemsNeeded], ['table', slotTable], ['item', slotItem], ['choices', slotChoices], ['extras', slotExtras], ['customer', slotCustomer], ['customer_pick', slotCustomerPick], ['address', slotAddress]] },
  pay: { slots: [['order', slotOrder], ['method', slotPayMethod], ['open_account', slotOpenAccount]] },
  set_customer: { slots: [['order', slotOrder], ['customer', { ...slotCustomer, required: (cmd) => !cmd.customerCandidates?.length }], ['customer_pick', slotCustomerPick]] },
  note: { slots: [['order', slotOrder], ['note', slotNote]] },
  move_table: { slots: [['order', slotOrder], ['to_table', slotToTable]] },
  send_prep: { slots: [['order', slotOrder]] },
  mark_ready: { slots: [['order', slotOrder]] },
  complete: { slots: [['order', slotOrder]] },
  next_step: { slots: [['order', slotOrder]] },
  status: { slots: [['order', slotOrder]] },
  remove_items: { slots: [['order', slotOrder], ['item', slotItem]] },
  cancel_order: { slots: [['order', slotOrder]] },
  resolve_call: { slots: [] },
};

/* ------------------------------------------------------------------ helpers */

function tableChips(ctx, cmd) {
  const list = (ctx.tables || []).map((t) => ({ label: t.label || `میز ${faDigits(t.number)}`, value: t }));
  const sug = cmd?.table?.suggestions || [];
  return list.sort((a, b) => (sug.includes(Number(b.value.number)) - sug.includes(Number(a.value.number)))).slice(0, 20);
}
function activeTableChips(ctx, cmd) {
  const TL = { takeaway: 'بیرون‌بر', delivery: 'ارسالی' };
  const want = cmd?.orderType;
  return (ctx.orders || []).filter((o) => (want ? o.type === want : true)).slice(0, 16)
    .map((o) => (o.type === 'on-table'
      ? { label: `${o.table_label || `میز ${faDigits(o.table_number)}`} · #${faDigits(o.id)}`, value: { order: o } }
      : { label: `${TL[o.type] || o.type} #${faDigits(o.id)}`, title: `${TL[o.type] || o.type} #${faDigits(o.id)}`, sub: o.customer_name || o.status_label || '', value: { order: o }, icon: o.type }));
}
function setTable(cmd, t, ctx) {
  if (t.order) { cmd.target = t.order; cmd.table = t.order.type === 'on-table' ? { number: t.order.table_number, label: t.order.table_label || `میز ${t.order.table_number}`, table: null } : null; if (t.order.type !== 'on-table') cmd.orderType = t.order.type; return; }
  const table = t.table && t.label ? t : { number: Number(t.number ?? t.legacy_number ?? 0) || null, label: t.label || `میز ${t.number}`, table: t.id ? t : null };
  cmd.table = table;
  const on = (ctx.orders || []).filter((o) => o.type === 'on-table' && ((table.table && Number(o.table_id) === Number(table.table.id)) || (table.number && Number(o.table_number) === Number(table.number))));
  cmd.target = on.sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)))[0] || null;
  cmd.issues = (cmd.issues || []).filter((x) => !['no_target', 'table_invalid', 'table_uncertain'].includes(x));
}

async function resolveCustomer(cmd, text, parsed, hooks) {
  const toks = tokensOf(text);
  const phone = parsed.slots?.phone || normalizeMobile(parseDigitString(toks));
  const name = parsed.slots?.name || (!phone && !/\d/.test(text) ? String(text).replace(/^(اسمش|به اسم|اسم|آقای|خانم)\s*/, '').trim() : '');
  const q = phone || name;
  if (!q) return false;
  cmd.customerDraft = { name: phone ? '' : name, phone: phone || '' };
  const found = hooks?.lookupCustomers ? await hooks.lookupCustomers(q).catch(() => []) : [];
  if (found.length) { cmd.customerCandidates = found.slice(0, 4); return true; }
  cmd.customer = { ...cmd.customerDraft, loyalty: false };
  return true;
}

const PAY_VOCAB = new Set(['نصف', 'نصفش', 'بقیه', 'بقیش', 'باقیش', 'مابقی', 'ترکیبی', 'هزار', 'میلیون', 'تومن', 'تومان', 'تومنش', 'به', 'و', 'با', 'هم', 'رو', 'را', 'پرداخت', 'شد', 'کرد', 'حساب', 'داد', 'دادن', 'کردن', 'تا']);
PAYMENT_METHODS.forEach((m) => [m.label, ...m.words].forEach((w) => N(w).split(' ').forEach((x) => PAY_VOCAB.add(x))));
/** Words of a payment sentence the parser could not place, minus payment vocabulary and numbers. */
function payResidue(unknown) {
  const toks = tokensOf(unknown.join(' '));
  const left = [];
  for (let i = 0; i < toks.length; i++) {
    if (PAY_VOCAB.has(toks[i])) continue;
    const n = parseNumberAt(toks, i);
    if (n) { i += n.length - 1; continue; }
    left.push(toks[i]);
  }
  return left.join(' ');
}

/** Fill tenders from spoken methods/amounts. Single method → whole amount; split → amounts. */
function buildTenders(cmd, methods, toks) {
  const total = Number(cmd.target?.collectible || 0);
  if (!methods.length) return false;
  const said = toks.join(' ');
  // never turn a half-heard split into a full single payment («نصفش نقد نصفش کرد» → ask, not 100% cash)
  const splitWords = /(نصف|بقیه|بقیش|باقیش|ترکیبی|قسمتی|مابقی)/.test(said);
  if (methods.length === 1 && splitWords) { cmd.splitMode = true; return false; }
  if (methods.length === 1 && !cmd.splitMode) {
    cmd.tenders = [{ method: methods[0].key, amount: total }];
    return true;
  }
  // «صد هزار نقد بقیه کارت», «نصفش نقد نصفش کارت»
  const norm = toks.join(' ');
  if (/نصف/.test(norm) && methods.length === 2) {
    const a = Math.round(total / 2);
    cmd.tenders = [{ method: methods[0].key, amount: a }, { method: methods[1].key, amount: total - a }];
    return true;
  }
  // skip small numbers (table numbers, «دو تا»): a spoken amount is at least 1000 toman
  let amt = null;
  for (let from = 0; from < toks.length;) { const a = parseAmountIn(toks, from); if (!a) break; if (a.value >= 1000) { amt = a; break; } from = a.start + a.length; }
  if (amt && methods.length >= 2 && amt.value < total) {
    // the amount belongs to the method spoken right after (or before) it
    const firstIsAmount = methods[0];
    cmd.tenders = [{ method: firstIsAmount.key, amount: amt.value }, { method: methods[1].key, amount: total - amt.value }];
    return true;
  }
  cmd.splitMode = true;
  return false;
}

/* ------------------------------------------------------------------ manager */

export function createDialog({ nlu, getCtx, lookupCustomers, settings = {} }) {
  let state = null; // { cmd, ask: {slot, ...} }
  const hooks = { lookupCustomers };
  /** the table/order the waiter is working on right now («میز چهار» → «یه‌دونه رگولار» keeps it) */
  let focus = null; // { orderId, tableNumber, tableLabel, at }
  /** the payment method used last this session («مثل قبل») */
  let lastMethod = null;

  const liveFocus = () => (focus && Date.now() - focus.at < FOCUS_TTL_MS ? focus : null);

  /** a command that mentions no table/order inherits the focus; the card still shows it for confirmation */
  function applyFocus(cmd, ctx) {
    const f = liveFocus();
    if (!f || cmd.target || cmd.table || cmd.orderId || cmd.orderType) return;
    const orders = ctx.orders || [];
    const o = f.orderId != null ? orders.find((x) => Number(x.id) === Number(f.orderId)) : null;
    if (o) {
      cmd.target = o; cmd.focusApplied = 'order';
      if (o.type === 'on-table') cmd.table = { number: o.table_number, label: o.table_label || `میز ${o.table_number}`, table: null };
      cmd.issues = (cmd.issues || []).filter((x) => !['no_target', 'table_invalid'].includes(x));
      return;
    }
    if (f.tableNumber != null) {
      cmd.table = { number: f.tableNumber, label: f.tableLabel || `میز ${f.tableNumber}`, table: null };
      cmd.target = orders.filter((x) => x.type === 'on-table' && Number(x.table_number) === Number(f.tableNumber))
        .sort((a, b) => String(b.created_at).localeCompare(String(a.created_at)))[0] || null;
      cmd.focusApplied = 'table';
      cmd.issues = (cmd.issues || []).filter((x) => !['no_target', 'table_invalid', 'table_uncertain'].includes(x));
    }
  }

  function rememberFocus(cmd) {
    if (!cmd || cmd.intent === 'unknown' || cmd.intent === 'resolve_call') return;
    const o = cmd.target && !cmd.target.missing ? cmd.target : null;
    if (o && o.type === 'on-table') focus = { orderId: o.id, tableNumber: Number(o.table_number), tableLabel: o.table_label || `میز ${o.table_number}`, at: Date.now() };
    else if (cmd.table && cmd.table.number != null && !cmd.table.invalid) focus = { orderId: o?.id ?? null, tableNumber: Number(cmd.table.number), tableLabel: cmd.table.label || `میز ${cmd.table.number}`, at: Date.now() };
    else if (o) focus = { orderId: o.id, tableNumber: null, tableLabel: null, at: Date.now() };
  }

  function schemaOf(cmd) { return INTENT_SCHEMAS[cmd.intent] || { slots: [] }; }

  function nextAsk(cmd, ctx) {
    for (const [name, slot] of schemaOf(cmd).slots) {
      if (slot.required(cmd, ctx) && !slot.filled(cmd, ctx)) return { slot: name, ...slot.ask(cmd, ctx) };
    }
    return null;
  }

  async function prefill(cmd, ctx) {
    // slots given in the first sentence («پرداخت شد میز چهار با کارت», «مشتری میز ۴ شماره ۰۹۱۲…»)
    if (cmd.intent === 'pay' && cmd.target) {
      cmd.target = { ...cmd.target, collectible: cmd.target.collectible ?? cmd.target.price };
      // half-understood payment sentence → ask, never record a guess
      const unclear = payResidue(cmd.unknown || []);
      if (unclear) cmd.payUnclear = unclear;
      else if (cmd.slots?.methods?.length) buildTenders(cmd, cmd.slots.methods, tokensOf(cmd.text));
    }
    if ((cmd.intent === 'set_customer' || cmd.intent === 'add_items') && (cmd.slots?.phone || cmd.slots?.name)) {
      cmd.customerAsked = true;
      await resolveCustomer(cmd, cmd.text, cmd, hooks);
    }
  }

  function result(cmd, ctx, extra = {}) {
    rememberFocus(cmd);
    if (cmd.intent === 'pay' && cmd.tenders?.length === 1 && cmd.tenders[0].method && cmd.tenders[0].method !== 'open_account') lastMethod = cmd.tenders[0].method;
    const ask = nextAsk(cmd, ctx);
    state = ask ? { cmd, ask } : { cmd, ask: null };
    if (ask) return { cmd, ask, reply: ask.prompt, ...extra };
    return { cmd, ready: true, ...extra };
  }

  /** New utterance or answer. `choice` = a tapped chip value. */
  async function handle(text, { meta = {}, choice, parsed: preParsed } = {}) {
    const ctx = { ...getCtx(), askCustomer: settings.askCustomer, lastMethod };
    const norm = N(text || '');
    // «نه / بیخیال / رد کن» to the OPTIONAL customer question skips it – it must not cancel the order
    const skipping = state?.ask && SKIPPABLE_SLOTS.has(state.ask.slot) && !choice && SKIP_RE.test(norm) && !/\d/.test(norm)
      && !/(^| )(لغو|کنسل)( |$)/.test(norm);
    if (choice == null && !skipping && CANCEL_RE.test(norm)) { state = null; return { cancelled: true, reply: 'باشه، لغو شد.' }; }
    if (skipping) {
      const { cmd } = state;
      cmd.customerAsked = true; cmd.customerSkipped = true; cmd.customerCandidates = null;
      if (state.ask.slot === 'customer_pick') cmd.customer = cmd.customerDraft?.phone ? { ...cmd.customerDraft, loyalty: false } : null;
      return result(cmd, ctx, { skipped: true });
    }

    if (state?.ask) {
      const { cmd, ask } = state;
      const parsed = text ? nlu.parse(text, { orders: ctx.orders, currentOrderId: meta.currentOrderId }) : { slots: {} };
      // a full new command in the middle of a question starts over (unless it is a correction,
      // a recovered fragment that is really an answer, or a slot that owns the floor: «میز چهار» answers «کدام میز؟»)
      const isCorrection = /^(نه|نخیر|اشتباه)( |$)/.test(norm) && !(ask.slot === 'extras' && EXTRAS_SKIP_RE.test(norm));
      const answerHolds = ['table', 'to_table', 'customer', 'customer_pick', 'open_account', 'method', 'items_needed', 'extras'].includes(ask.slot);
      const newCommand = parsed.items?.length
        || (RESTART_INTENTS.has(parsed.intent) && !parsed.intentRecovered && (parsed.orderId || parsed.table) && !answerHolds);
      if (choice == null && text && !isCorrection && parsed.intent !== 'unknown' && parsed.intent !== cmd.intent && newCommand) return start(parsed, ctx);
      if (isCorrection) return correct(cmd, parsed, ctx);
      const slot = schemaOf(cmd).slots.find(([n]) => n === ask.slot)?.[1];
      const ok = slot ? await slot.accept(cmd, text, parsed, ctx, nlu, { ...ask, value: choice }, hooks) : false;
      if (!ok) {
        const again = nextAsk(cmd, ctx) || ask;
        state = { cmd, ask: again };
        return { cmd, ask: again, reply: cmd.splitMode && ask.slot === 'method' ? 'مبلغ هر روش را بگویید؛ مثلاً «صد هزار نقد، بقیه کارت».' : `متوجه نشدم. ${again.prompt}`, retry: true };
      }
      return result(cmd, ctx);
    }
    // the UI passes its n-best-rescored parse so hypothesis choice and «askPriced» stay in one place
    const parsed = preParsed || nlu.parse(text, { orders: ctx.orders, currentOrderId: meta.currentOrderId, sttConfidence: meta.sttConfidence });
    if (state?.cmd && /^(نه|نخیر|اشتباه)( |$)/.test(norm)) return correct(state.cmd, parsed, ctx);
    return start(parsed, ctx);
  }

  async function start(parsed, ctx) {
    const cmd = parsed;
    if (cmd.orderType && !cmd.target && cmd.orderCustomer?.name && !cmd.customer && cmd.intent === 'add_items') {
      cmd.customer = { name: [cmd.orderCustomer.title, cmd.orderCustomer.name].filter(Boolean).join(' '), phone: '', loyalty: false, id: null };
    }
    // «یه‌دونه» / «دو تا» while a table is in focus = an add_items waiting for its item name
    if (cmd.intent === 'unknown' && liveFocus() && !(cmd.items || []).length && isQuantityFragment(N(cmd.text || ''))) {
      cmd.intent = 'add_items'; cmd.mutating = true;
      cmd.issues = (cmd.issues || []).filter((x) => x !== 'unknown_intent');
    }
    if (cmd.intent !== 'unknown' && cmd.intent !== 'resolve_call') applyFocus(cmd, ctx);
    if (cmd.target && cmd.intent === 'pay') cmd.target = { ...cmd.target };
    await prefill(cmd, ctx);
    if (cmd.intent === 'unknown') {
      // a stray «تایید» while nothing waits is not an error — say so and stay ready
      if (isStandaloneConfirmation(cmd.text || '')) {
        state = null;
        return { soft: true, reply: 'هنوز چیزی برای تایید نیست؛ دستور بگویید — مثلاً «میز چهار دو تا لاته» یا «میز پنج پرداخت شد».' };
      }
      state = null; return { cmd, unknown: true, reply: 'متوجه نشدم. مثلاً بگویید «میز چهار دو تا لاته» یا «میز پنج پرداخت شد».' };
    }
    // status flows that hit the payment step become a payment dialog («آماده‌سازی» on an unpaid order)
    if (['send_prep', 'next_step', 'complete'].includes(cmd.intent) && cmd.target && PAYMENT_STEPS.includes(cmd.target.status)) {
      cmd.afterPayIntent = cmd.intent; cmd.intent = 'pay';
      cmd.target = { ...cmd.target, collectible: cmd.target.collectible ?? cmd.target.price };
      return result(cmd, ctx, { note: 'این سفارش هنوز پرداخت نشده؛ اول پرداخت ثبت شود.' });
    }
    return result(cmd, ctx);
  }

  /** «نه میز پنج», «نه سه تا», «نه بزرگ», «نه نقدی» → patch the current command, keep the rest. */
  function correct(cmd, parsed, ctx) {
    let changed = false;
    if (parsed.table && !parsed.table.invalid) { setTable(cmd, parsed.table, ctx); changed = true; }
    if (parsed.items.length) {
      cmd.items = parsed.items; changed = true;
    } else {
      const toks = tokensOf(parsed.text).filter((w) => !['نه', 'نخیر', 'اشتباه'].includes(w));
      const n = parseNumberAt(toks, 0);
      if (n && !parsed.table && cmd.items?.length === 1) { cmd.items[0].qty = Math.min(99, n.value); changed = true; }
      // option words for the (single / last) item
      const it = cmd.items?.[cmd.items.length - 1];
      if (it && !changed) { const before = JSON.stringify(it.picks); nlu.configure(it, {}); const left = nlu.applyAttrsPublic?.(it, toks); if (JSON.stringify(it.picks) !== before || (left && left.length < toks.length)) changed = true; }
    }
    if (parsed.slots?.methods?.length && cmd.intent === 'pay') { cmd.tenders = null; buildTenders(cmd, parsed.slots.methods, tokensOf(parsed.text)); changed = true; }
    if (parsed.slots?.phone || parsed.slots?.name) { cmd.customer = null; cmd.customerCandidates = null; changed = true; }
    if (!changed) { state = { cmd, ask: state?.ask || null }; return { cmd, ask: state.ask, reply: 'چه چیزی را عوض کنم؟ مثلاً «نه، میز پنج» یا «نه، سه تا».', retry: true }; }
    return result(cmd, ctx, { corrected: true });
  }

  return {
    handle,
    get state() { return state; },
    get pending() { return state?.ask || null; },
    reset() { state = null; },
    /** UI edits (chips on the card) update the same command */
    setCommand(cmd) { state = { cmd, ask: null }; },
    /** After card edits: what is still missing (customer, …)? */
    resume(cmd) { return result(cmd, { ...getCtx(), askCustomer: settings.askCustomer, lastMethod }); },
  };
}
