/**
 * Turns a parsed voice command into a concrete, previewable plan and executes it through the
 * EXISTING staff endpoints (create / update / status). No new business logic lives here:
 * pricing, payments, service fees, journeys and permissions stay server-side.
 *
 * Adding a command: give the intent a `plan` builder below returning
 *   { kind, title, lines[], orderId?, run: async () => result, undo?: async () => void, speak }
 */
import axios from 'axios';
import { getJourneyStepsForOrder, buildOrderStatusUrl } from '../composables/useOrderJourney';
import { faDigits, normalizeFa } from './text.js';
import { linePayload } from './variants.js';
import { itemsReady, destinationReady } from './flow.js';

const PAYMENT_STEPS = ['awaiting_payment', 'unpaid'];
const PAY_LABELS = { cash: 'نقدی', card_transfer: 'کارت به کارت', pos: 'دستگاه پوز', open_account: 'حساب باز' };
const money = (v) => faDigits(Math.round(Number(v) || 0).toLocaleString('en-US'));
const ajax = { timeout: 15000, headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' } };

export class PlanError extends Error {
  constructor(message, code = 'plan') { super(message); this.code = code; }
}

export const ORDER_TYPE_LABEL = { takeaway: 'بیرون‌بر', delivery: 'ارسالی' };
const tableName = (order, cmd) => order?.table_label || (order?.table_number ? `میز ${faDigits(order.table_number)}` : '')
  || (ORDER_TYPE_LABEL[order?.type] ? `${ORDER_TYPE_LABEL[order.type]}${order.customer_name ? ` ${order.customer_name}` : ''} #${faDigits(order.id)}` : cmd?.table?.label || '');
const orderTitle = (order, cmd) => {
  const t = tableName(order, cmd);
  return t ? `${t} · سفارش #${faDigits(order.id)}` : `سفارش #${faDigits(order.id)}`;
};
export const itemSummary = (it) => {
  // only what differs from the defaults / what was said, to keep the card readable
  const said = (it.groups || []).filter((g) => g.said || (g.selected !== null && !g.options[g.selected]?.isDefault))
    .map((g) => g.options[g.selected]?.label).filter(Boolean);
  const extras = it.extrasLabel ? [it.extrasLabel] : [];
  return [...said, ...extras].join('، ');
};
const itemLine = (it) => {
  // an unresolved family match («کروسان») is shown as a question, never as the first candidate
  if (it.ambiguous && (it.candidates || []).length > 1) return `${faDigits(it.qty)} × ${it.heard || it.name}؟ (${faDigits(it.candidates.length)} گزینه — انتخاب کنید)`;
  const v = itemSummary(it); return `${faDigits(it.qty)} × ${it.name}${v ? ` (${v})` : ''}`;
};
const sameExtras = (a = [], b = []) => [...a].map(Number).sort().join(',') === [...b].map(Number).sort().join(',');
/** panel line for a voice item: menu_id, quantity, extras, variants, variant_text, unit_price */
export const itemPayload = (it) => linePayload(it.menuId, it.qty, {
  extras: it.extraIds || [], variantId: it.variantId || null, variantText: it.variantLabel || '', unitPrice: it.unitPrice ?? Number(it.price || 0),
});
function assertComplete(cmd) {
  // last line of defence: never write an order whose items / variants / destination are not settled
  if (!itemsReady(cmd)) {
    const amb = (cmd.items || []).find((it) => it.ambiguous);
    if (amb) throw new PlanError('محصول دقیق مشخص نیست؛ اول انتخاب کنید.', 'needs_choice');
  }
  if (!destinationReady(cmd)) throw new PlanError('مقصد سفارش (میز / بیرون‌بر / آدرس ارسال) کامل نیست.', 'no_target');
  const bad = (cmd.items || []).find((it) => it.complete === false || it.needsChoice?.length || it.ambiguousGroups?.length);
  if (bad) throw new PlanError(`برای «${bad.name}» یک انتخاب لازم مانده است.`, 'needs_choice');
  if (cmd.table?.invalid) throw new PlanError(`میز ${faDigits(cmd.table.number)} در این شعبه نیست؛ میز را انتخاب کنید.`, 'bad_table');
}
const sameLines = (items, want) => {
  const norm = (arr) => arr.map((l) => `${l.id}:${l.quantity}`).sort().join('|');
  return norm(items.map((i) => ({ id: i.id, quantity: i.quantity }))) === norm(want);
};

function minutesAgo(iso) {
  const t = Date.parse(iso || '');
  if (!t) return '';
  const m = Math.max(0, Math.round((Date.now() - t) / 60000));
  return m < 1 ? 'همین الان' : `${faDigits(m)} دقیقه پیش`;
}

function steps(order, ctx) { return getJourneyStepsForOrder(order, ctx.order_journeys || {}); }

function pickStep(order, ctx, wanted) {
  const list = steps(order, ctx);
  const cur = list.findIndex((s) => s.step_key === order.status);
  const after = list.slice(cur + 1);
  const pick = wanted(after, list);
  return { list, cur, step: pick || null };
}

function assertNoPayment(order, target) {
  if (PAYMENT_STEPS.includes(order.status)) {
    throw new PlanError('این سفارش منتظر پرداخت است؛ ثبت پرداخت را از کارت سفارش انجام دهید.', 'payment');
  }
  if (target && PAYMENT_STEPS.includes(target.step_key)) {
    throw new PlanError('مرحله بعد «پرداخت» است و باید از کارت سفارش با روش پرداخت ثبت شود.', 'payment');
  }
}

function requireOrder(cmd) {
  if (!cmd.target) {
    if (cmd.table) throw new PlanError(`برای ${cmd.table.label} سفارش فعالی پیدا نشد.`, 'no_order');
    if (cmd.orderType) throw new PlanError(cmd.listOrders?.length ? `چند سفارش ${ORDER_TYPE_LABEL[cmd.orderType]} باز است؛ شماره یا اسم مشتری را بگویید.` : `سفارش ${ORDER_TYPE_LABEL[cmd.orderType]} بازی پیدا نشد.`, 'no_order');
    throw new PlanError('بگویید کدام میز یا سفارش؛ مثلاً «میز چهار».', 'no_target');
  }
  if (cmd.target.missing) throw new PlanError(`سفارش #${faDigits(cmd.target.id)} بین سفارش‌های فعال نیست.`, 'not_active');
  return cmd.target;
}

function requireCan(ctx, perm) {
  if (!ctx.can?.[perm]) throw new PlanError('دسترسی این کار را ندارید.', 'forbidden');
}

function orderPayload(order) {
  return {
    type: order.type,
    customer_name: order.customer_name || null,
    phone_number: order.phone_number || null,
    table_number: order.type === 'on-table' ? (order.table_number || null) : null,
    address: order.address || null,
    message: order.message || null,
  };
}

async function postJson(url, data) {
  try {
    const res = await axios.post(url, data, ajax);
    if (res.data && res.data.success === false) throw new PlanError(res.data.message || 'انجام نشد', 'server');
    return res.data;
  } catch (e) {
    if (e instanceof PlanError) throw e;
    const msg = e?.response?.data?.message;
    if (e?.response?.status === 403) throw new PlanError(msg || 'دسترسی این کار را ندارید.', 'forbidden');
    if (e?.response?.status === 419) throw new PlanError('نشست منقضی شده؛ صفحه را تازه کنید.', 'csrf');
    if (!e?.response) throw new PlanError('اتصال به سرور برقرار نشد؛ دوباره امتحان کنید.', 'network');
    throw new PlanError(msg || 'انجام نشد', 'server');
  }
}

/** did the order end up with our additions on top of `before`? */
function applied(cur, before, added) {
  const qtyOf = (id) => Number(cur.items.find((i) => Number(i.id) === Number(id))?.quantity || 0);
  for (const a of added) {
    if (a.merged) { const b0 = before.find((x) => x.id === a.merged); if (qtyOf(a.merged) < Number(b0.quantity) + a.qty) return false; continue; }
    const fresh = cur.items.filter((i) => !before.some((b0) => Number(b0.id) === Number(i.id)));
    if (!fresh.some((i) => Number(i.menu_id ?? i.menu?.id) === Number(a.menu) && Number(i.quantity) === Number(a.qty))) return false;
  }
  return true;
}

/* ------------------------------------------------------------------ planners */

const planners = {
  add_items(cmd, ctx) {
    if (!cmd.items.length) throw new PlanError('آیتمی از منو تشخیص داده نشد.', 'no_items');
    const items = cmd.items;
    const lines = items.map(itemLine);
    if (cmd.target && !cmd.target.missing) {
      requireCan(ctx, 'edit');
      const order = cmd.target;
      return {
        kind: 'update', orderId: order.id, title: orderTitle(order, cmd), verb: 'افزودن', lines,
        speak: `${lines.join('، ')} به ${tableName(order, cmd) || 'سفارش'} اضافه شد`,
        async run(fresh, opts = {}) {
          assertComplete(cmd);
          const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
          if (!o) throw new PlanError('سفارش در این فاصله بسته یا حذف شد.', 'not_active');
          const concurrent = order.items && !sameLines(o.items, order.items.map((i) => ({ id: i.id, quantity: i.quantity })));
          const before = o.items.map((i) => ({ id: i.id, quantity: i.quantity }));
          const next = o.items.map((i) => ({ id: i.id, quantity: i.quantity, _menu: i.menu_id ?? i.menu?.id, _variant: i.variant_title || '', _extras: (i.extras || []).map((e) => e.id ?? e) }));
          const added = [];
          for (const it of items) {
            const p = itemPayload(it);
            // same line = same product, same variant text and same add-ons (QuickOrderModal.findMatchingItem)
            const same = next.find((l) => l.id && Number(l._menu) === Number(p.menu_id) && String(l._variant || '') === String(p.variant_text || '') && sameExtras(l._extras, p.extras));
            if (same) { same.quantity = Math.min(99, same.quantity + p.quantity); added.push({ merged: same.id, qty: p.quantity }); }
            else { next.push(p); added.push({ menu: p.menu_id, qty: p.quantity, variant: p.variant_text || '' }); }
          }
          const body = { ...orderPayload(o), items: next.map(({ _menu, _variant, _extras, ...rest }) => rest) };
          const url = fresh.urls.update.replace('__ID__', o.id);
          let data;
          try {
            data = await postJson(url, body);
          } catch (e) {
            // response lost after the server may have applied it: check before allowing a retry (no double add)
            if (e.code === 'network' && opts.reconcile) {
              const now = await opts.reconcile().catch(() => null);
              const cur = now?.orders?.find((x) => Number(x.id) === Number(o.id));
              if (cur && applied(cur, before, added)) data = { message: 'ثبت شده بود (پس از قطع اتصال تأیید شد)' };
              else throw e;
            } else throw e;
          }
          const written = async () => (await opts.reconcile?.())?.orders?.find((x) => Number(x.id) === Number(o.id));
          return {
            message: data?.message,
            concurrent,
            undo: async () => {
              // never overwrite another waiter's later edit
              const cur = await written();
              if (cur && !applied(cur, before, added)) throw new PlanError('سفارش بعد از این تغییر دوباره ویرایش شده؛ برگشت خودکار انجام نشد.', 'stale');
              const keep = cur ? cur.items.map((i) => ({ id: i.id, quantity: i.quantity })) : before;
              const target = keep
                .map((l) => { const b0 = before.find((x) => x.id === l.id); return b0 ? { ...l, quantity: b0.quantity } : null; })
                .filter(Boolean);
              return postJson(url, { ...orderPayload(o), items: target.length ? target : before });
            },
          };
        },
      };
    }
    if (!cmd.table && !cmd.orderType) throw new PlanError('بگویید برای کدام میز؛ مثلاً «برای میز چهار» یا «بیرون‌بر».', 'no_target');
    requireCan(ctx, 'create');
    const T = cmd.orderType || 'on-table';
    if (T === 'delivery' && !String(cmd.address || '').trim()) throw new PlanError('آدرس تحویل را بگویید یا بنویسید.', 'no_address');
    const where = T === 'on-table' ? cmd.table.label : ORDER_TYPE_LABEL[T];
    const typeLines = T === 'delivery' ? [`آدرس: ${cmd.address}`] : [];
    return {
      kind: 'create', title: `${where} · سفارش جدید`, verb: 'سفارش جدید', orderType: T,
      lines: cmd.customer ? [...lines, ...typeLines, `مشتری: ${cmd.customer.name || ''} ${cmd.customer.phone ? faDigits(cmd.customer.phone) : ''}${cmd.customer.loyalty ? ' (باشگاه)' : ''}`.trim()] : [...lines, ...typeLines],
      speak: `سفارش جدید ${T === 'on-table' ? `برای ${where}` : where} ثبت شد`,
      async run(fresh, opts = {}) {
        assertComplete(cmd);
        // another waiter may have opened an order on this table meanwhile → do not create a duplicate
        const existing = T === 'on-table' && fresh.orders.find((o) => o.type === 'on-table' && Number(o.table_number) === Number(cmd.table.number)
          && !(ctx.orders || []).some((x) => Number(x.id) === Number(o.id)));
        if (existing) throw new PlanError(`در این فاصله سفارش #${faDigits(existing.id)} برای ${where} باز شد؛ دوباره بگویید تا به همان اضافه شود.`, 'stale');
        const startedIds = new Set(fresh.orders.map((o) => Number(o.id)));
        const lines = items.map(itemPayload);
        let data;
        try {
          data = await postJson(fresh.urls.create, {
            type: T,
            table_id: T === 'on-table' ? (cmd.table.table?.id || null) : null,
            table_number: T === 'on-table' ? (cmd.table.number || null) : null,
            address: T === 'delivery' ? cmd.address : null,
            payment_mode: 'on_table',
            customer_name: cmd.customer?.name || null,
            phone_number: cmd.customer?.phone || null,
            items: lines,
          });
        } catch (e) {
          if (e.code === 'network' && opts.reconcile) {
            const now = await opts.reconcile().catch(() => null);
            const made = now?.orders?.find((o) => !startedIds.has(Number(o.id)) && o.type === T
              && (T !== 'on-table' || Number(o.table_number) === Number(cmd.table.number))
              && lines.every((l) => (o.items || []).some((i) => Number(i.menu_id ?? i.menu?.id) === Number(l.menu_id) && Number(i.quantity) === Number(l.quantity))));
            if (made) data = { order: { id: made.id }, message: 'ثبت شده بود (پس از قطع اتصال تأیید شد)' };
            else throw e;
          } else throw e;
        }
        const newId = data?.order?.id || data?.order_id || data?.id;
        // loyalty club: find by phone or quick-create, link the order (best effort, never fails the order)
        let customerNote = '';
        if (newId && cmd.customer?.phone && fresh.urls?.customer_attach) {
          try {
            const r = await postJson(fresh.urls.customer_attach, { order_id: newId });
            if (r?.customer) customerNote = r.customer.created ? ' · عضو جدید باشگاه' : ' · باشگاه مشتریان';
          } catch { /* ignore */ }
        }
        return {
          message: data?.message ? `${data.message}${customerNote}` : (customerNote ? customerNote.slice(3) : data?.message),
          orderId: newId,
          undo: newId && fresh.can?.delete ? async () => {
            const now = await opts.reconcile?.().catch(() => null);
            const cur = now?.orders?.find((o) => Number(o.id) === Number(newId));
            if (cur && (cur.items || []).length !== lines.length) throw new PlanError('سفارش بعد از ثبت ویرایش شده؛ برگشت خودکار انجام نشد.', 'stale');
            return postJson(fresh.urls.delete.replace('__ID__', newId), {});
          } : null,
        };
      },
    };
  },

  remove_items(cmd, ctx) {
    requireCan(ctx, 'edit');
    const order = requireOrder(cmd);
    if (!cmd.items.length) throw new PlanError('آیتمی برای حذف تشخیص داده نشد.', 'no_items');
    const lines = cmd.items.map((it) => `− ${itemLine(it)}`);
    return {
      kind: 'update', orderId: order.id, title: orderTitle(order, cmd), verb: 'حذف', lines, danger: true,
      speak: `${cmd.items.map(itemLine).join('، ')} حذف شد`,
      async run(fresh) {
        const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
        if (!o) throw new PlanError('سفارش در این فاصله بسته یا حذف شد.', 'not_active');
        const before = o.items.map((i) => ({ id: i.id, quantity: i.quantity }));
        const next = o.items.map((i) => ({ id: i.id, quantity: i.quantity, menu: i.menu_id }));
        for (const it of cmd.items) {
          let left = it.qty;
          for (let k = next.length - 1; k >= 0 && left > 0; k--) {
            if (Number(next[k].menu) !== Number(it.menuId)) continue;
            const take = Math.min(left, next[k].quantity);
            next[k].quantity -= take; left -= take;
          }
          if (left === it.qty) throw new PlanError(`«${it.name}» در این سفارش نیست.`, 'not_in_order');
        }
        const kept = next.filter((l) => l.quantity > 0).map(({ id, quantity }) => ({ id, quantity }));
        if (!kept.length) throw new PlanError('همه آیتم‌ها حذف می‌شوند؛ لغو سفارش را از کارت سفارش انجام دهید.', 'empty');
        const data = await postJson(fresh.urls.update.replace('__ID__', o.id), { ...orderPayload(o), items: kept });
        return { message: data?.message, undo: async () => postJson(fresh.urls.update.replace('__ID__', o.id), { ...orderPayload(o), items: before }) };
      },
    };
  },

  send_prep(cmd, ctx) {
    return statusPlan(cmd, ctx, 'ارسال برای آماده‌سازی', (after) => after.find((s) => s.step_key === 'preparing')
      || after.find((s) => /آماده ?سازی|آشپز|تهیه/.test(normalizeFa(`${s.title} ${s.customer_text || ''}`)) && !PAYMENT_STEPS.includes(s.step_key))
      || after.find((s) => s.step_key === 'confirmed'), 'قبلاً برای آماده‌سازی ارسال شده است.');
  },
  next_step(cmd, ctx) { return statusPlan(cmd, ctx, 'مرحله بعد', (after) => after[0], 'این سفارش در آخرین مرحله است.'); },
  mark_ready(cmd, ctx) { return statusPlan(cmd, ctx, 'آماده شد', (after) => after.find((s) => s.step_key === 'ready'), 'مسیر این سفارش مرحله «آماده» ندارد یا گذشته است.'); },
  complete(cmd, ctx) {
    return statusPlan(cmd, ctx, 'تکمیل سفارش', (after) => {
      if (after.some((s) => PAYMENT_STEPS.includes(s.step_key))) throw new PlanError('قبل از تکمیل، پرداخت باید از کارت سفارش ثبت شود.', 'payment');
      return after.find((s) => s.step_key === 'completed') || after[after.length - 1];
    }, 'این سفارش تکمیل شده است.');
  },

  status(cmd) {
    if (cmd.allTables) {
      const L = cmd.listOrders || [];
      const lines = L.length ? L.slice(0, 12).map((o) => {
        const table = o.table_label || (o.table_number ? `میز ${faDigits(o.table_number)}` : `میز ${faDigits(o.table_id || '?')}`);
        const items = (o.items || []).map((i) => `${faDigits(i.quantity)} ${i.name}`);
        return `• ${table}: ${o.status_label || o.status}${items.length ? ` — ${items.join('، ')}` : ''}${o.created_at ? ` · ${minutesAgo(o.created_at)}` : ''}`;
      }) : ['سفارش بازی روی میزها وجود ندارد.'];
      if (L.length > 12) lines.push(`و ${faDigits(L.length - 12)} سفارش دیگر`);
      const speak = L.length
        ? `${faDigits(L.length)} سفارش باز روی میزها: ${L.slice(0, 12).map((o) => `${o.table_label || `میز ${faDigits(o.table_number || o.table_id || '?')}`}، ${o.status_label || o.status}`).join('؛ ')}`
        : 'سفارش بازی روی میزها وجود ندارد';
      return {
        kind: 'read', readOnly: true, title: 'وضعیت میزهای باز', verb: 'وضعیت',
        lines, meta: L.length ? `${faDigits(L.length)} سفارش باز` : '', speak,
      };
    }
    if (!cmd.target && cmd.listOrders) {
      const L = cmd.listOrders; const lbl = ORDER_TYPE_LABEL[cmd.orderType] || '';
      const lines = L.length ? L.slice(0, 12).map((o) => `• #${faDigits(o.id)}${o.customer_name ? ` ${o.customer_name}` : ''} — ${o.status_label || o.status}${o.created_at ? ` · ${minutesAgo(o.created_at)}` : ''}`) : [`سفارش ${lbl} بازی نیست.`];
      return { kind: 'read', readOnly: true, title: `سفارش‌های ${lbl} باز`, verb: 'وضعیت', lines, meta: L.length ? `${faDigits(L.length)} سفارش` : '', speak: L.length ? `${faDigits(L.length)} سفارش ${lbl} باز است` : `سفارش ${lbl} بازی نیست` };
    }
    if (cmd.table?.invalid) throw new PlanError(`میز ${faDigits(cmd.table.number)} در این شعبه نیست؛ میز را انتخاب کنید.`, 'bad_table');
    const order = requireOrder(cmd);
    const items = (order.items || []).map((i) => `${faDigits(i.quantity)} ${i.name}`);
    const text = `${tableName(order, cmd) || `سفارش ${faDigits(order.id)}`}: ${order.status_label}. ${items.length ? items.join('، ') : 'بدون آیتم'}. ${minutesAgo(order.created_at)}`;
    return { kind: 'read', readOnly: true, orderId: order.id, title: orderTitle(order, cmd), verb: 'وضعیت', lines: [order.status_label, ...items.map((x) => `• ${x}`)], meta: minutesAgo(order.created_at), speak: text };
  },

  /** «پرداخت شد»: leave awaiting_payment with tenders, exactly like OrderCounterPaymentModal → updateOrderStatus. */
  pay(cmd, ctx) {
    requireCan(ctx, 'status');
    const order = requireOrder(cmd);
    if (!PAYMENT_STEPS.includes(order.status)) throw new PlanError('این سفارش منتظر پرداخت نیست.', 'noop');
    const list = steps(order, ctx);
    const cur = list.findIndex((st) => st.step_key === order.status);
    const after = list.slice(cur + 1).filter((st) => !PAYMENT_STEPS.includes(st.step_key));
    const wanted = cmd.afterPayIntent === 'send_prep' ? after.find((st) => st.step_key === 'preparing') : null;
    const step = wanted || after[0];
    if (!step) throw new PlanError('مرحله بعد از پرداخت در مسیر سفارش تعریف نشده است.', 'journey');
    if (order.stored_price != null && Math.round(Number(order.stored_price)) !== Math.round(Number(order.price))) {
      // the stored order total (what the server validates payments against) differs from the item total shown in the panel
      throw new PlanError(`مبلغ ثبت‌شده سفارش (${money(order.stored_price)}) با جمع اقلام (${money(order.price)}) فرق دارد؛ پرداخت را از پنل بررسی کنید.`, 'amount_mismatch');
    }
    const total = Number(order.collectible ?? order.price ?? 0);
    const tenders = (cmd.tenders || []).map((t) => ({ method: t.method, amount: Math.round(Number(t.amount)) }));
    const sum = tenders.reduce((a, t) => a + t.amount, 0);
    if (total > 0 && (!tenders.length || sum !== total)) throw new PlanError(`جمع پرداخت (${money(sum)}) با مبلغ سفارش (${money(total)}) برابر نیست.`, 'amount');
    const label = (m) => PAY_LABELS[m] || m;
    const lines = [...tenders.map((t) => `${label(t.method)}: ${money(t.amount)} تومان`), `${order.status_label}  ←  ${step.title}`];
    if (cmd.openAccount) lines.push(`حساب باز: ${cmd.openAccount.customer_name || ''} ${faDigits(cmd.openAccount.phone || '')}`.trim());
    const prev = order.status;
    return {
      kind: 'pay', orderId: order.id, title: orderTitle(order, cmd), verb: 'ثبت پرداخت', lines, danger: false,
      speak: `پرداخت ${tableName(order, cmd) || 'سفارش'} ثبت شد`,
      async run(fresh) {
        const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
        if (!o) throw new PlanError('سفارش در این فاصله بسته شد.', 'not_active');
        if (o.status !== prev) throw new PlanError(`وضعیت سفارش در این فاصله به «${o.status_label}» تغییر کرد.`, 'stale');
        if (Number(o.collectible ?? o.price) !== total) throw new PlanError('مبلغ سفارش در این فاصله تغییر کرد؛ دوباره بگویید.', 'stale');
        const body = { tenders: total > 0 ? tenders : [] };
        if (cmd.openAccount) body.open_account = cmd.openAccount;
        const data = await postJson(buildOrderStatusUrl(o, step.step_key) || fresh.urls.status.replace('__ID__', o.id).replace('__STATUS__', step.step_key), body);
        return { message: data?.message, undo: null }; // payments are corrected from the order card (tender editor), not undone by voice
      },
    };
  },

  set_customer(cmd, ctx) {
    requireCan(ctx, 'edit');
    const order = requireOrder(cmd);
    const c = cmd.customer;
    if (!c || (!c.name && !c.phone)) throw new PlanError('اسم یا شماره مشتری مشخص نشد.', 'no_customer');
    return {
      kind: 'update', orderId: order.id, title: orderTitle(order, cmd), verb: 'مشتری',
      lines: [`${c.name || 'بی‌نام'} ${c.phone ? faDigits(c.phone) : ''}`.trim(), c.loyalty ? 'عضو باشگاه مشتریان' : 'مشتری جدید (با ثبت سفارش در باشگاه ثبت می‌شود)'],
      speak: 'مشتری ثبت شد',
      async run(fresh) {
        const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
        if (!o) throw new PlanError('سفارش در این فاصله بسته شد.', 'not_active');
        const before = { customer_name: o.customer_name, phone_number: o.phone_number };
        const url = fresh.urls.update.replace('__ID__', o.id);
        const keep = o.items.map((i) => ({ id: i.id, quantity: i.quantity }));
        const data = await postJson(url, { ...orderPayload(o), customer_name: c.name || o.customer_name || null, phone_number: c.phone || o.phone_number || null, items: keep });
        return { message: data?.message, undo: async () => postJson(url, { ...orderPayload(o), ...before, items: keep }) };
      },
    };
  },

  note(cmd, ctx) {
    requireCan(ctx, 'edit');
    const order = requireOrder(cmd);
    const note = String(cmd.slots?.note || '').trim();
    if (!note) throw new PlanError('متن یادداشت مشخص نشد.', 'no_note');
    const merged = order.message ? `${order.message} | ${note}` : note;
    return {
      kind: 'update', orderId: order.id, title: orderTitle(order, cmd), verb: 'یادداشت', lines: [`«${note}»`], speak: 'یادداشت ثبت شد',
      async run(fresh) {
        const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
        if (!o) throw new PlanError('سفارش در این فاصله بسته شد.', 'not_active');
        const url = fresh.urls.update.replace('__ID__', o.id);
        const keep = o.items.map((i) => ({ id: i.id, quantity: i.quantity }));
        const data = await postJson(url, { ...orderPayload(o), message: (o.message ? `${o.message} | ${note}` : note).slice(0, 1000), items: keep });
        return { message: data?.message, undo: async () => postJson(url, { ...orderPayload(o), message: o.message || null, items: keep }) };
      },
      _merged: merged,
    };
  },

  move_table(cmd, ctx) {
    requireCan(ctx, 'edit');
    const order = requireOrder(cmd);
    const to = cmd.slots?.toTable;
    if (!to || to.invalid || !to.number) throw new PlanError('میز مقصد مشخص نشد.', 'bad_table');
    if (order.type !== 'on-table') throw new PlanError('فقط سفارش‌های سر میز جابجا می‌شوند.', 'unsupported');
    if (Number(to.number) === Number(order.table_number)) throw new PlanError('سفارش همین الان روی همین میز است.', 'noop');
    const busy = (ctx.orders || []).find((o) => o.id !== order.id && o.type === 'on-table' && Number(o.table_number) === Number(to.number));
    return {
      kind: 'update', orderId: order.id, title: orderTitle(order, cmd), verb: 'انتقال میز',
      lines: [`${tableName(order, cmd)}  ←  ${to.label}`, ...(busy ? [`⚠ ${to.label} سفارش باز #${faDigits(busy.id)} دارد (ادغام نمی‌شود)`] : [])],
      speak: `سفارش به ${to.label} منتقل شد`,
      async run(fresh) {
        const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
        if (!o) throw new PlanError('سفارش در این فاصله بسته شد.', 'not_active');
        const url = fresh.urls.update.replace('__ID__', o.id);
        const keep = o.items.map((i) => ({ id: i.id, quantity: i.quantity }));
        const data = await postJson(url, { ...orderPayload(o), table_number: Number(to.number), items: keep });
        return { message: data?.message, undo: async () => postJson(url, { ...orderPayload(o), items: keep }) };
      },
    };
  },

  /** Cancel = the panel's delete action (sets status «cancelled»). Always a red, explicit confirmation. */
  cancel_order(cmd, ctx) {
    requireCan(ctx, 'delete');
    const order = requireOrder(cmd);
    return {
      kind: 'cancel', orderId: order.id, title: orderTitle(order, cmd), verb: 'لغو سفارش', danger: true,
      lines: [`لغو کامل سفارش #${faDigits(order.id)} (${(order.items || []).length} ردیف)`, 'این کار با صدا برگشت ندارد.'],
      speak: 'سفارش لغو شد',
      async run(fresh) {
        const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
        if (!o) throw new PlanError('سفارش در این فاصله بسته شد.', 'not_active');
        const data = await postJson(fresh.urls.delete.replace('__ID__', o.id), {});
        return { message: data?.message, undo: null };
      },
    };
  },

  resolve_call(cmd, ctx) {
    const calls = ctx.waiter_calls || [];
    const n = cmd.table?.number;
    const call = n ? calls.find((c) => Number(c.table_no) === Number(n)) : null;
    if (!n || !call) {
      const text = calls.length ? `درخواست‌های گارسون: ${calls.map((c) => `میز ${faDigits(c.table_no)}`).join('، ')}` : 'درخواست گارسونِ بازی نیست.';
      return { kind: 'read', readOnly: true, title: 'درخواست گارسون', verb: 'درخواست‌ها', lines: calls.map((c) => `• میز ${faDigits(c.table_no)}`), speak: text };
    }
    return {
      kind: 'update', title: `میز ${faDigits(n)}`, verb: 'رسیدگی شد', lines: ['درخواست گارسون این میز بسته می‌شود'], speak: `درخواست میز ${faDigits(n)} بسته شد`,
      async run(fresh) {
        const data = await postJson(fresh.urls.resolve_call.replace('__ID__', call.id), {});
        return { message: data?.message, undo: null };
      },
    };
  },
};

function statusPlan(cmd, ctx, verb, chooser, doneMessage) {
  requireCan(ctx, 'status');
  if (cmd.table?.invalid) throw new PlanError(`میز ${faDigits(cmd.table.number)} در این شعبه نیست؛ میز را انتخاب کنید.`, 'bad_table');
  const order = requireOrder(cmd);
  const { list, step } = pickStep(order, ctx, chooser);
  if (!list.length) throw new PlanError('مسیر سفارش برای این نوع سفارش تعریف نشده است.', 'journey');
  if (!step) throw new PlanError(doneMessage, 'noop');
  assertNoPayment(order, step);
  const prev = order.status;
  return {
    kind: 'status', orderId: order.id, title: orderTitle(order, cmd), verb, lines: [`${order.status_label}  ←  ${step.title}`],
    speak: `${tableName(order, cmd) || 'سفارش'}: ${step.title}`,
    async run(fresh) {
      const o = fresh.orders.find((x) => Number(x.id) === Number(order.id));
      if (!o) throw new PlanError('سفارش در این فاصله بسته شد.', 'not_active');
      if (o.status !== prev) throw new PlanError(`وضعیت سفارش در این فاصله به «${o.status_label}» تغییر کرد.`, 'stale');
      const data = await postJson(buildOrderStatusUrl(o, step.step_key) || fresh.urls.status.replace('__ID__', o.id).replace('__STATUS__', step.step_key), {});
      return { message: data?.message, undo: async () => postJson(buildOrderStatusUrl(o, prev), {}) };
    },
  };
}

/** Build a plan or throw PlanError with a friendly Persian message. */
export function buildPlan(cmd, ctx) {
  if (cmd.table?.invalid && cmd.intent === 'add_items') throw new PlanError(`میز ${faDigits(cmd.table.number)} در این شعبه نیست؛ میز را انتخاب کنید.`, 'bad_table');
  if (cmd.intent === 'unknown') throw new PlanError('دستور را متوجه نشدم. مثلاً بگویید «میز چهار دو تا لاته».', 'unknown');
  const planner = planners[cmd.intent];
  if (!planner) throw new PlanError('این دستور هنوز پشتیبانی نمی‌شود.', 'unsupported');
  const plan = planner(cmd, ctx);
  if (cmd.intent === 'add_items' && cmd.thenSend) {
    plan.thenSend = true;
    plan.lines = [...plan.lines, '↳ و ارسال برای آماده‌سازی'];
  }
  return plan;
}

export async function fetchContext(url) {
  const res = await axios.get(url, ajax);
  if (!res.data?.success) throw new PlanError('دریافت اطلاعات سفارش‌ها ممکن نشد.', 'context');
  return res.data;
}

export function logOutcome(ctx, payload) {
  if (!ctx?.urls?.log) return;
  axios.post(ctx.urls.log, payload, ajax).catch(() => {});
}

export { planners as _planners };