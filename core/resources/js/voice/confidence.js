/**
 * How sure are we about a voice command? Drives how heavy the confirmation is.
 *   explicit → payments / destructive actions: always the full card + explicit «تایید»
 *   high     → compact card, short auto-commit countdown (cancellable by «نه / صبر کن / وایسا» or a tap)
 *   medium   → normal card, one «آره» is enough, no repeated prompts
 *   low      → ask only about the uncertain part (reasons[] says what)
 */
export const EXPLICIT_INTENTS = new Set(['pay', 'cancel_order', 'remove_items', 'refund', 'move_table', 'complete', 'set_customer']);
export const AUTO_INTENTS = new Set(['add_items', 'send_prep', 'mark_ready', 'next_step', 'note']);
export const STOP_RE = /(^| )(نه|نخیر|خیر|صبر|صبرکن|وایسا|وایستا|واستا|نکن|نزن|دست نگه دار|اشتباه|عوض|لغو|کنسل)( |$)/;

export function assessConfidence(cmd, plan, opts = {}) {
  const reasons = [];
  if (!cmd || !plan) return { level: 'low', reasons: ['no_plan'] };
  if (plan.danger || EXPLICIT_INTENTS.has(cmd.intent) || plan.kind === 'delete') return { level: 'explicit', reasons: ['explicit_action'] };
  const items = cmd.items || [];
  const issues = new Set(cmd.issues || []);
  if (items.some((i) => i.ambiguous)) reasons.push('ambiguous_item');
  if (items.some((i) => i.complete === false || i.needsChoice?.length)) reasons.push('variant_missing');
  if (items.some((i) => i.qtyUncertain || i.qtyUnusual)) reasons.push('qty_uncertain');
  if (issues.has('table_uncertain') || cmd.table?.invalid || cmd.table?.snapped) reasons.push('table_uncertain');
  if (issues.has('target_not_active') || cmd.target?.missing) reasons.push('target_missing');
  if (cmd.intent === 'add_items' && !cmd.target && !cmd.table && !cmd.orderType) reasons.push('no_destination');
  if (reasons.length) return { level: 'low', reasons };
  const stt = cmd.engine === 'text' || opts.typed ? 1 : (cmd.sttConfidence ?? 1);
  const match = items.length ? Math.min(...items.map((i) => i.score ?? 1)) : 1;
  if (issues.has('unrecognized_words') || cmd.unknown?.length) reasons.push('extra_words');
  if (stt < 0.8) reasons.push('stt_low');
  // unique (non-ambiguous) partial names like «رگولار» → «رگولار 50 عربیکا» score ~0.8 and are fine
  if (match < 0.75) reasons.push('weak_match');
  if ((cmd.alternatives || []).length) reasons.push('alternatives');
  if (opts.noisy) reasons.push('noise');
  // a priced option group the waiter never said was defaulted silently → never "sure"
  if (items.some((i) => (i.groups || []).some((g) => !g.said && g.options?.some((o) => o.delta)))) reasons.push('defaulted_priced');
  if (cmd.targetSource === 'implicit_context') reasons.push('implicit_target');
  if (!AUTO_INTENTS.has(cmd.intent)) reasons.push('not_auto_intent');
  if (reasons.length) return { level: 'medium', reasons };
  return { level: 'high', reasons: [] };
}

const REASON_FA = {
  ambiguous_item: 'کدام محصول؟', variant_missing: 'یک گزینه انتخاب نشده', qty_uncertain: 'تعداد را مطمئن نیستم',
  table_uncertain: 'میز را مطمئن نیستم', target_missing: 'این سفارش فعال نیست', no_destination: 'برای کدام میز یا بیرون‌بر؟',
};
/** short Persian hint about the uncertain part (low confidence) */
export const lowHint = (reasons = []) => reasons.map((r) => REASON_FA[r]).filter(Boolean)[0] || '';