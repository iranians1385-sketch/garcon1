<template>
  <Teleport to="body">
    <transition name="sheet-fade">
      <div v-if="modelValue" class="panel-modal-overlay panel-modal-overlay--sheet sheet-overlay" :data-theme="theme" @click.self="close">
        <section class="price-sheet" role="dialog" aria-modal="true" aria-label="پیش‌فاکتور کمپین">
          <div class="sheet-handle" aria-hidden="true"></div>
          <header>
            <div>
              <span>پیش‌فاکتور</span>
              <h2>برآورد هزینه کمپین</h2>
            </div>
            <button type="button" aria-label="بستن" @click="close"><i class="bx bx-x"></i></button>
          </header>

          <div class="sheet-body">
            <PriceSummary
              :pricing="pricing"
              :filters="filters"
              :audience-count="audienceCount"
              :include-link="includeLink"
            />

            <div class="summary-rows">
              <div v-if="restaurantName">
                <span>مجموعه</span>
                <strong>{{ restaurantName }}</strong>
              </div>
              <div v-if="goal">
                <span>هدف</span>
                <strong>{{ goal }}</strong>
              </div>
              <div>
                <span>نوع ارسال</span>
                <strong>{{ targeted ? 'هدفمند' : 'سراسری' }}</strong>
              </div>
              <div v-if="activeFilterCount">
                <span>فیلترهای فعال</span>
                <strong>{{ formatNumber(activeFilterCount) }} مورد</strong>
              </div>
            </div>

            <div class="notice">
              <i class="bx bx-phone-call"></i>
              <span>پس از ثبت، کارشناس برای هماهنگی نهایی با شما تماس می‌گیرد. پرداخت آنلاین در این مرحله انجام نمی‌شود.</span>
            </div>
          </div>
        </section>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { toRef } from 'vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';
import PriceSummary from './PriceSummary.vue';

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  pricing: { type: Object, required: true },
  filters: { type: Object, required: true },
  audienceCount: { type: Number, required: true },
  restaurantName: { type: String, default: '' },
  goal: { type: String, default: '' },
  targeted: { type: Boolean, default: false },
  activeFilterCount: { type: Number, default: 0 },
  includeLink: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const openRef = toRef(props, 'modelValue');
useScrollLock(openRef);
const { theme } = useAppTheme(openRef);

const close = () => emit('update:modelValue', false);
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
</script>

<style scoped>
.price-sheet {
  width: min(520px, 100%);
  max-height: 92vh;
  overflow: auto;
  border-radius: 10px 10px 0 0;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  box-shadow: var(--pmo-surface-shadow, 0 -20px 60px rgba(15, 23, 42, 0.22));
}

.sheet-handle {
  width: 42px;
  height: 4px;
  margin: 0.65rem auto 0;
  border-radius: 10px;
  background: var(--btn-border, #cbd5e1);
}

header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.85rem 1.2rem 1rem;
}

header > div {
  display: grid;
  gap: 0.1rem;
}

header span {
  color: #e83d64;
  font-size: 0.65rem;
  font-weight: 800;
}

h2 {
  margin: 0;
  font-size: 1.05rem;
  color: var(--text-main, #0f172a);
}

header button {
  width: 34px;
  height: 34px;
  border: 0;
  border-radius: 10px;
  background: var(--nav-hover, #f1f5f9);
  color: var(--text-muted, #475569);
  font-size: 1.25rem;
  cursor: pointer;
}

.sheet-body {
  display: grid;
  gap: 1rem;
  padding: 0 1.2rem 1.4rem;
}

.summary-rows {
  display: grid;
  gap: 0.55rem;
  padding: 0.85rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--btn-soft-bg, #f8fafc);
}

.summary-rows > div {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  font-size: 0.74rem;
}

.summary-rows span {
  color: var(--text-muted, #64748b);
}

.summary-rows strong {
  text-align: left;
  font-size: 0.74rem;
  color: var(--text-main, #0f172a);
}

.notice {
  display: flex;
  gap: 0.5rem;
  padding: 0.75rem;
  border-radius: 10px;
  background: #eff6ff;
  color: #e32652;
  font-size: 0.68rem;
  line-height: 1.75;
}

.sheet-overlay[data-theme='dark'] .notice {
  background: rgba(227, 38, 82, 0.14);
  color: #f2a3b5;
}

.notice i {
  flex: 0 0 auto;
  margin-top: 0.15rem;
  font-size: 1rem;
}

.sheet-fade-enter-active,
.sheet-fade-leave-active {
  transition: 0.22s ease;
}

.sheet-fade-enter-from,
.sheet-fade-leave-to {
  opacity: 0;
}

.sheet-fade-enter-active .price-sheet,
.sheet-fade-leave-active .price-sheet {
  transition: transform 0.22s ease;
}

.sheet-fade-enter-from .price-sheet,
.sheet-fade-leave-to .price-sheet {
  transform: translateY(100%);
}

@media (min-width: 640px) {
  .price-sheet {
    border-radius: 10px;
  }

  .sheet-handle {
    display: none;
  }
}
</style>
