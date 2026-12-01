/**
 * Strict flow guards for the voice assistant (round 13).
 *
 * One order goes through one linear flow:
 *   items → disambiguation → required variants → (add-ons visible) → order type / table → customer (typed) → confirm → commit
 * Only one step is pending at a time. Every transition bumps a generation id; async results (STT, TTS waits,
 * mic restarts, timers) captured under an older generation are ignored.
 */
export function createStepGate() {
  let gen = 0;
  return {
    bump() { gen += 1; return gen; },
    get current() { return gen; },
    isStale(g) { return g !== gen; },
  };
}

/** every item matched uniquely, every required variant group answered */
export function itemsReady(cmd) {
  const items = cmd?.items || [];
  if (cmd?.intent === 'add_items' && !items.length) return false;
  return items.every((it) => it.complete !== false && !it.ambiguous && !(it.needsChoice?.length) && !(it.ambiguousGroups?.length));
}

/** destination known for a new order (table, takeaway/delivery) or an existing target */
export function destinationReady(cmd) {
  if (!cmd || cmd.intent !== 'add_items') return true;
  if (cmd.target && !cmd.target.missing) return true;
  if (cmd.orderType === 'delivery') return String(cmd.address || '').trim().length >= 3;
  if (cmd.orderType) return true;
  // named seating without a number («سوشال», «مبل») is a valid table: it has an id
  return Boolean(cmd.table && !cmd.table.invalid && (cmd.table.number != null || cmd.table.table?.id != null || cmd.table.id != null));
}

/**
 * The single place that decides whether «تایید» may execute.
 * @returns {{ok:boolean, reason?:string}}
 */
export function canCommit({ state, dialogAsk, dialogPending, cmd, plan, followUp, busy }) {
  if (busy) return { ok: false, reason: 'busy' };
  if (state !== 'confirm') return { ok: false, reason: 'not_confirm_state' };
  if (dialogAsk || dialogPending) return { ok: false, reason: 'question_pending' };
  if (followUp) return { ok: false, reason: 'variant_pending' };
  if (!plan?.run || !cmd) return { ok: false, reason: 'no_plan' };
  if (!itemsReady(cmd)) return { ok: false, reason: 'items_incomplete' };
  if (!destinationReady(cmd)) return { ok: false, reason: 'no_destination' };
  return { ok: true };
}