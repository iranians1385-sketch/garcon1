<template>
  <article class="card" :data-tone="tone" :data-order-type="order.type || ''">
    <button type="button" class="main" @click="$emit('open', order)">
      <div class="left">
        <div class="meta">
          <strong class="table">{{ tableLabel }}</strong>
          <span v-if="order.is_delayed || order.is_urgent" class="late">تأخیر</span>
        </div>
        <div class="sub">{{ itemPreview }}</div>
        <div v-if="order.status_label" class="status">{{ order.status_label }}</div>
      </div>

      <div v-if="!assistMode" class="amount" aria-label="مبلغ سفارش">
        <strong>{{ order.price_formatted || order.order_amount_formatted || '—' }}</strong>
        <small v-if="elapsed">{{ elapsed }}</small>
      </div>
    </button>

    <div class="actions" @click.stop>
      <div class="row mid">
        <button v-if="!assistMode" type="button" class="action" @click="$emit('edit', order)">
          <i class="bx bx-edit-alt"></i>
          <span>ویرایش</span>
        </button>
        <button v-if="!assistMode" type="button" class="action danger" @click="$emit('cancel', order)">
          <i class="bx bx-x"></i>
          <span>لغو</span>
        </button>
      </div>
      <button type="button" class="action manage" @click="$emit('open', order)">
        <i class="bx bx-slider-alt"></i>
        <span>کنترل سفارش</span>
      </button>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  order: { type: Object, required: true },
  elapsed: { type: String, default: '' },
  assistMode: { type: Boolean, default: false },
});

defineEmits(['open', 'edit', 'cancel']);

const tableLabel = computed(() => {
  if (props.order.table_label) return props.order.table_label;
  if (props.order.table_number != null) return `میز ${props.order.table_number}`;
  if (props.order.type === 'takeaway') return 'بیرون‌بر';
  if (props.order.type === 'delivery') return 'ارسال';
  return `#${props.order.id}`;
});

const itemPreview = computed(() => {
  const names = (props.order.items || []).map((i) => i.menu?.name).filter(Boolean).slice(0, 3);
  const count = (props.order.items || []).reduce((s, i) => s + (i.quantity || 0), 0);
  return `${count} آیتم · ${names.join(' · ') || '—'}`;
});

const tone = computed(() => {
  if (props.order.type === 'delivery') return 'delivery';
  if (props.order.is_delayed || props.order.is_urgent) return 'late';
  if (props.order.status === 'ready') return 'ready';
  if (String(props.order.status || '').includes('payment')) return 'pay';
  return 'prep';
});
</script>

<style scoped>
.card {
  background: var(--g-card);
  border-radius: 10px;
  padding: 1rem 1.05rem 0.95rem;
  transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
}
.card:hover {
  background: var(--g-card-hover);
  border-color: var(--g-border);
}
.card[data-tone='late'] { border-color: rgba(227, 38, 82, 0.45); }
.card[data-tone='ready'] { border-color: rgba(34, 197, 94, 0.35); }
.card[data-tone='pay'] { border-color: rgba(251, 191, 36, 0.35); }
.card[data-tone='delivery'],
.card[data-order-type='delivery'] {
  border-color: rgba(59, 130, 246, 0.55);
  background: rgba(59, 130, 246, 0.08);
  box-shadow: inset 0 0 0 1px rgba(59, 130, 246, 0.12);
}
.card[data-order-type='delivery'] .table {
  color: #93c5fd;
}

.mid{
  margin:0 auto;
}

.main {
  width: 100%;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  border: 0;
  background: transparent;
  padding: 0;
  text-align: right;
  cursor: pointer;
  color: inherit;
}
.left {
  flex: 1;
  min-width: 0;
}
.meta {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-wrap: wrap;
}
.table {
  font-size: 1.08rem;
  font-weight: 700;
  color: var(--g-text);
  letter-spacing: -0.02em;
  line-height: 1.25;
}
.late {
  color: #e32652;
  background: rgba(227, 38, 82, 0.14);
  border: 1px solid rgba(227, 38, 82, 0.55);
  border-radius: 10px;
  font-size: 0.68rem;
  font-weight: 700;
  padding: 0.12rem 0.5rem;
  line-height: 1.2;
}
.sub {
  margin-top: 0.35rem;
  color: var(--g-muted);
  font-size: 0.84rem;
  line-height: 1.45;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.status {
  margin-top: 0.35rem;
  color: var(--g-accent);
  font-size: 0.78rem;
  font-weight: 700;
}

.amount {
  flex-shrink: 0;
  min-width: 6.5rem;
  text-align: left;
  direction: ltr;
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 0.2rem;
}
.amount strong {
  color: var(--g-text);
  font-size: 1.05rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  line-height: 1.2;
  white-space: nowrap;
  text-align: right;
  direction: rtl;
}
.amount small {
  color: #e32652;
  font-size: 0.74rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  text-align: right;
  direction: rtl;
}

.actions {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  margin-top: 0.85rem;
}
.row {
  display: flex;
  flex-wrap: nowrap;
  gap: 0.45rem;
  width: 100%;
}
.row .action {
  flex: 1 1 0;
  min-width: 0;
  width: auto;
}
.action {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  border: 1px solid var(--g-border);
  background: var(--g-surface-hover);
  color: var(--g-text);
  border-radius: 10px;
  padding: 0.5rem 0.65rem;
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}
.action i { font-size: 1rem; }
.action:hover {
  background: var(--g-card-hover);
}
.action.danger {
  color: #e32652;
  border-color: rgba(227, 38, 82, 0.55);
  background: transparent;
}
.action.danger:hover {
  background: rgba(227, 38, 82, 0.1);
}
.action.manage {
  width: 100%;
  flex: none;
  color: var(--g-text);
  border-color: rgba(227, 38, 82, 0.45);
  background: rgba(227, 38, 82, 0.16);
  padding: 0.65rem 0.75rem;
  font-size: 0.86rem;
}
.action.manage:hover {
  background: rgba(227, 38, 82, 0.28);
}

@media (max-width: 640px) {
  .card { padding: 0.9rem; }
  .amount strong { font-size: 0.95rem; }
}
</style>
