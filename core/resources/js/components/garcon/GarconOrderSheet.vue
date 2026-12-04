<template>
  <Teleport to="body">
    <Transition name="g-sheet-root">
      <div v-if="open && order" class="sheet-overlay" @click.self="$emit('close')">
        <aside class="sheet" role="dialog" aria-modal="true" aria-labelledby="g-order-sheet-title">
          <div class="handle" aria-hidden="true"></div>

          <header class="sheet-head">
            <div>
              <h2 id="g-order-sheet-title">{{ tableLabel }}</h2>
              <p>
                <span v-if="order.status_label" class="status">{{ order.status_label }}</span>
                <span v-if="elapsed" class="elapsed"> · {{ elapsed }}</span>
                <span v-if="!assistMode && (order.price_formatted || order.order_amount_formatted)">
                  · {{ order.price_formatted || order.order_amount_formatted }}
                </span>
              </p>
            </div>
            <button type="button" class="close" aria-label="بستن" @click="$emit('close')">
              <i class="bx bx-x"></i>
            </button>
          </header>

          <div class="sheet-body">
            <GarconOrderFlow
              v-if="steps.length"
              :steps="steps"
              :current-status="order.status"
              :advancing="advancing"
              @advance="onAdvance"
            />

            <section class="block">
              <h3>آیتم‌ها</h3>
              <ul v-if="(order.items || []).length">
                <li v-for="item in order.items" :key="item.id">
                  <span>
                    {{ item.quantity }}× {{ item.menu?.name }}
                    <small v-if="item.variant_title"> · {{ item.variant_title }}</small>
                    <small
                      v-if="(item.extras || []).length"
                      class="extras"
                    > · {{ (item.extras || []).map((extra) => extra.title).filter(Boolean).join('، ') }}</small>
                  </span>
                  <em v-if="!assistMode">{{ item.line_total_formatted }}</em>
                </li>
              </ul>
              <p v-else class="muted">آیتمی ثبت نشده</p>
            </section>

            <section v-if="!assistMode && order.message" class="block note">
              <h3>یادداشت</h3>
              <p>{{ order.message }}</p>
            </section>

            <section v-if="!assistMode && order.payment?.tender_label" class="block">
              <h3>نحوه دریافت</h3>
              <p class="customer">{{ order.payment.tender_label }}</p>
              <button
                v-if="order.payment?.can_edit_tenders"
                type="button"
                class="action tender-edit"
                @click="$emit('edit-tenders', order)"
              >
                اصلاح روش پرداخت
              </button>
            </section>

            <section v-if="!assistMode && (order.customer_name || order.phone_number)" class="block">
              <h3>مشتری</h3>
              <p class="customer">
                {{ order.customer_name || 'مهمان' }}
                <template v-if="order.phone_number"> · {{ order.phone_number }}</template>
              </p>
            </section>

            <section v-if="!assistMode && order.type === 'delivery' && order.address" class="block delivery-block">
              <h3>آدرس تحویل</h3>
              <p class="delivery-address">{{ order.address }}</p>
            </section>

            <div v-if="!assistMode" class="sheet-actions">
              <button type="button" class="action" @click="$emit('edit', order)">
                <i class="bx bx-edit-alt"></i>
                ویرایش
              </button>
              <button type="button" class="action danger" @click="$emit('cancel', order)">
                <i class="bx bx-x"></i>
                لغو سفارش
              </button>
            </div>
          </div>
        </aside>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, watch } from 'vue';
import GarconOrderFlow from './GarconOrderFlow.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  order: { type: Object, default: null },
  steps: { type: Array, default: () => [] },
  advancing: { type: Boolean, default: false },
  elapsed: { type: String, default: '' },
  assistMode: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'advance', 'edit', 'cancel', 'edit-tenders']);

const tableLabel = computed(() => {
  const order = props.order;
  if (!order) return '';
  if (order.table_label) return order.table_label;
  if (order.table_number != null) return `میز ${order.table_number}`;
  if (order.type === 'takeaway') return 'بیرون‌بر';
  if (order.type === 'delivery') return 'ارسال';
  return `#${order.id}`;
});

const onAdvance = (step) => {
  emit('advance', props.order, {
    status: step.step_key,
    label: step.title || step.step_key,
  });
};

let savedY = 0;
const lockScroll = () => {
  savedY = window.scrollY || document.documentElement.scrollTop || 0;
  document.body.style.top = `-${savedY}px`;
  document.body.classList.add('g-sheet-locked');
};
const unlockScroll = () => {
  document.body.classList.remove('g-sheet-locked');
  document.body.style.top = '';
  window.scrollTo(0, savedY);
};

watch(() => props.open, (open) => {
  if (open) lockScroll();
  else unlockScroll();
});

onBeforeUnmount(() => {
  if (props.open) unlockScroll();
});
</script>

<style scoped>
.sheet-overlay {
  position: fixed;
  inset: 0;
  z-index: 1060;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  background: rgba(0, 0, 0, 0.65);
  padding: 0;
}
.sheet {
  width: min(100%, 560px);
  max-height: min(88vh, 760px);
  background: var(--g-bg-elevated, #141417);
  color: #fff;
  border-radius: 10px 10px 0 0;
  border: 1px solid var(--g-border-soft, #24242a);
  border-bottom: 0;
  box-shadow: 0 -18px 48px rgba(0, 0, 0, 0.45);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  font-family: 'BBC Reith Qalam', Vazirmatn, vazir, Tahoma, sans-serif;
}
.handle {
  width: 42px;
  height: 4px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.18);
  margin: 0.65rem auto 0.2rem;
  flex-shrink: 0;
}
.sheet-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.55rem 1.1rem 0.85rem;
  border-bottom: 1px solid var(--g-border-soft, #24242a);
}
.sheet-head h2 {
  margin: 0;
  font-size: 1.1rem;
  color: #fff;
}
.sheet-head p {
  margin: 0.35rem 0 0;
  font-size: 0.82rem;
  color: rgba(255, 255, 255, 0.55);
}
.status {
  color: var(--g-accent, #e32652);
  font-weight: 700;
}
.elapsed {
  color: #e32652;
  font-weight: 700;
}
.close {
  width: 2.1rem;
  height: 2.1rem;
  border: 0;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.06);
  color: #fff;
  cursor: pointer;
  flex-shrink: 0;
  display: grid;
  place-items: center;
  font-size: 1.25rem;
}
.sheet-body {
  padding: 0.85rem 1rem 1.35rem;
  overflow: auto;
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}
.block h3 {
  margin: 0 0 0.45rem;
  font-size: 0.78rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.55);
}
.block ul {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}
.block li {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  font-size: 0.9rem;
  color: #fff;
}
.block li small { color: rgba(255, 255, 255, 0.45); }
.block li em {
  font-style: normal;
  color: rgba(255, 255, 255, 0.7);
  white-space: nowrap;
}
.block.note p {
  margin: 0;
  padding: 0.7rem 0.8rem;
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.14);
  color: #fda4af;
  font-size: 0.86rem;
  line-height: 1.5;
}
.customer {
  margin: 0;
  color: #fff;
  font-size: 0.9rem;
}
.delivery-block {
  border: 1px solid rgba(59, 130, 246, 0.35);
  background: rgba(59, 130, 246, 0.08);
  border-radius: 10px;
  padding: 0.75rem 0.85rem;
}
.delivery-address {
  margin: 0;
  color: #bfdbfe;
  font-size: 0.86rem;
  line-height: 1.55;
}
.muted {
  margin: 0;
  color: rgba(255, 255, 255, 0.4);
  font-size: 0.86rem;
}
.sheet-actions {
  display: flex;
  gap: 0.5rem;
  padding-top: 0.25rem;
}
.action {
  flex: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  border: 1px solid var(--g-border, #2e2e36);
  background: rgba(255, 255, 255, 0.04);
  color: #fff;
  border-radius: 10px;
  padding: 0.65rem 0.75rem;
  font-size: 0.86rem;
  font-weight: 600;
  cursor: pointer;
}
.action.danger {
  color: #fff;
  border-color: rgba(227, 38, 82, 0.45);
  background: rgba(227, 38, 82, 0.16);
}
.action.danger:hover {
  background: rgba(227, 38, 82, 0.28);
}
.action.tender-edit {
  margin-top: 0.55rem;
  width: 100%;
}

.g-sheet-root-enter-active,
.g-sheet-root-leave-active {
  transition: opacity 0.22s ease;
}
.g-sheet-root-enter-active .sheet,
.g-sheet-root-leave-active .sheet {
  transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
}
.g-sheet-root-enter-from,
.g-sheet-root-leave-to { opacity: 0; }
.g-sheet-root-enter-from .sheet,
.g-sheet-root-leave-to .sheet { transform: translateY(100%); }
</style>

<style>
body.g-sheet-locked {
  overflow: hidden;
  position: fixed;
  width: 100%;
  left: 0;
  right: 0;
}
</style>
