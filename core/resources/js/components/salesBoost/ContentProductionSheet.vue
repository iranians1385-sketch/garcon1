<template>
  <Teleport to="body">
    <transition name="sheet-fade">
      <div v-if="modelValue" class="panel-modal-overlay panel-modal-overlay--sheet sheet-overlay" :data-theme="theme" @click.self="close">
        <section class="content-sheet" role="dialog" aria-modal="true" aria-label="درخواست تولید محتوا">
          <header>
            <div><span>تولید محتوا</span><h2>بگویید چه محتوایی می‌خواهید</h2></div>
            <button type="button" aria-label="بستن" @click="close"><i class="bx bx-x"></i></button>
          </header>

          <form class="sheet-body" @submit.prevent="submit">
            <div class="fields">
              <label>
                <span>مجموعه</span>
                <select v-model.number="form.post_id" class="field" required>
                  <option disabled :value="null">انتخاب مجموعه</option>
                  <option v-for="restaurant in restaurants" :key="restaurant.id" :value="restaurant.id">{{ restaurant.title }}</option>
                </select>
                <small v-if="errors.post_id" class="error">{{ errors.post_id }}</small>
              </label>
              <label>
                <span>نوع محتوا</span>
                <select v-model="form.goal" class="field" required>
                  <option value="">انتخاب کنید</option>
                  <option v-for="option in contentTypes" :key="option" :value="option">{{ option }}</option>
                </select>
                <small v-if="errors.goal" class="error">{{ errors.goal }}</small>
              </label>
            </div>

            <label class="notes">
              <span>توضیحات</span>
              <textarea
                v-model="form.notes"
                class="field textarea"
                rows="4"
                maxlength="1000"
                placeholder="چه محتوایی می‌خواهید؟ مثلاً عکس منوی جدید، پست تخفیف آخر هفته..."
                required
              ></textarea>
              <span class="field-meta">
                <small v-if="errors.notes" class="error">{{ errors.notes }}</small>
                <small>{{ formatNumber(form.notes.length) }} / ۱۰۰۰</small>
              </span>
            </label>

            <div class="timeline">
              <article><span><i class="bx bx-check"></i></span><div><strong>ثبت درخواست</strong><small>درخواست شما همین حالا برای تیم رشد ارسال می‌شود.</small></div></article>
              <article><span>۲</span><div><strong>تماس کارشناس</strong><small>برای هماهنگی ایده، زمان و جزئیات با شما تماس می‌گیریم.</small></div></article>
              <article><span>۳</span><div><strong>تولید و تحویل</strong><small>محتوا را تولید می‌کنیم و آماده انتشار به شما تحویل می‌دهیم.</small></div></article>
            </div>

            <footer>
              <div><i class="bx bx-check-shield"></i><span><strong>بدون پرداخت آنلاین</strong><small>هزینه و جزئیات در تماس کارشناس نهایی می‌شود.</small></span></div>
              <button type="submit" :disabled="processing || !canSubmit">
                {{ processing ? 'در حال ثبت...' : 'ثبت درخواست' }}
                <i v-if="!processing" class="bx bx-left-arrow-alt"></i>
              </button>
            </footer>
          </form>
        </section>
      </div>
    </transition>
  </Teleport>
</template>

<script setup>
import { computed, reactive, toRef, watch } from 'vue';
import { useAppTheme } from '../../composables/useAppTheme';
import { useScrollLock } from '../../composables/useScrollLock';

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  restaurants: { type: Array, default: () => [] },
  processing: { type: Boolean, default: false },
  errors: { type: Object, default: () => ({}) },
});
const emit = defineEmits(['update:modelValue', 'submit']);

const openRef = toRef(props, 'modelValue');
useScrollLock(openRef);
const { theme } = useAppTheme(openRef);

const contentTypes = [
  'پست اینستاگرام',
  'استوری',
  'عکس منو و غذا',
  'ویدیو کوتاه',
  'بسته کامل محتوا',
  'سایر',
];

const form = reactive({ post_id: null, goal: '', notes: '' });
const canSubmit = computed(() => Boolean(form.post_id && form.goal && form.notes.trim()));
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');

const close = () => {
  if (!props.processing) emit('update:modelValue', false);
};
const submit = () => {
  if (!canSubmit.value || props.processing) return;
  emit('submit', { post_id: form.post_id, goal: form.goal, notes: form.notes.trim() });
};

watch(() => props.modelValue, (open) => {
  if (!open) return;
  form.post_id = props.restaurants.length === 1 ? props.restaurants[0].id : null;
  form.goal = '';
  form.notes = '';
});
</script>

<style scoped>
.content-sheet {
  width: min(720px, 100%);
  max-height: calc(100vh - 2rem);
  overflow: auto;
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  box-shadow: var(--pmo-surface-shadow, 0 30px 80px rgba(15, 23, 42, 0.3));
}

header {
  position: sticky;
  top: 0;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1rem 1.2rem;
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
}

header > div {
  display: grid;
  gap: 0.1rem;
}

header span {
  color: #7c3aed;
  font-size: 0.65rem;
  font-weight: 800;
}

h2 {
  margin: 0;
  font-size: 1.1rem;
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
  padding: 1.2rem;
}

.fields {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.8rem;
}

label {
  display: grid;
  gap: 0.35rem;
}

label > span {
  font-size: 0.72rem;
  font-weight: 800;
  color: var(--text-main, #0f172a);
}

.field {
  width: 100%;
  box-sizing: border-box;
  padding: 0.65rem 0.7rem;
  border: 1px solid var(--btn-border, #cbd5e1);
  border-radius: 10px;
  background: var(--input-bg, var(--panel-bg, #fff));
  color: var(--text-main, #0f172a);
  font: inherit;
  font-size: 0.75rem;
  outline: none;
  color-scheme: inherit;
}

.field option {
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
}

.field:focus {
  border-color: #a78bfa;
  box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.12);
}

.textarea {
  resize: vertical;
  line-height: 1.9;
}

.field-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.field-meta > small:last-child {
  margin-inline-start: auto;
  color: var(--text-muted, #94a3b8);
  font-size: 0.6rem;
}

.error {
  color: #b91c1c;
  font-size: 0.65rem;
}

.timeline {
  display: grid;
  gap: 0;
}

.timeline article {
  position: relative;
  display: flex;
  gap: 0.7rem;
  padding-bottom: 1rem;
}

.timeline article:not(:last-child)::before {
  content: '';
  position: absolute;
  right: 15px;
  top: 31px;
  bottom: 0;
  width: 1px;
  background: #ddd6fe;
}

.timeline article > span {
  position: relative;
  z-index: 1;
  width: 31px;
  height: 31px;
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  border-radius: 10px;
  background: #ede9fe;
  color: #6d28d9;
  font-size: 0.7rem;
  font-weight: 900;
}

.timeline article:first-child > span {
  background: #dcfce7;
  color: #047857;
}

.timeline article div {
  display: grid;
  gap: 0.12rem;
}

.timeline strong {
  font-size: 0.75rem;
  color: var(--text-main, #0f172a);
}

.timeline small {
  color: var(--text-muted, #64748b);
  font-size: 0.64rem;
  line-height: 1.6;
}

footer {
  position: sticky;
  bottom: 0;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 1rem 0 0;
  border-top: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
}

footer > div {
  display: flex;
  align-items: center;
  gap: 0.55rem;
}

footer > div > i {
  font-size: 1.4rem;
  color: #7c3aed;
}

footer span {
  display: grid;
}

footer strong {
  font-size: 0.7rem;
  color: var(--text-main, #0f172a);
}

footer small {
  color: var(--text-muted, #64748b);
  font-size: 0.58rem;
  line-height: 1.5;
}

footer button {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  padding: 0.7rem 1.1rem;
  border: 0;
  border-radius: 10px;
  background: #6d28d9;
  color: #fff;
  font: inherit;
  font-size: 0.74rem;
  font-weight: 800;
  cursor: pointer;
}

footer button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.sheet-fade-enter-active,
.sheet-fade-leave-active {
  transition: 0.2s;
}

.sheet-fade-enter-from,
.sheet-fade-leave-to {
  opacity: 0;
}

.sheet-fade-enter-active .content-sheet,
.sheet-fade-leave-active .content-sheet {
  transition: transform 0.2s;
}

.sheet-fade-enter-from .content-sheet,
.sheet-fade-leave-to .content-sheet {
  transform: translateY(30px);
}

.sheet-overlay[data-theme='dark'] header span {
  color: #c4b5fd;
}

.sheet-overlay[data-theme='dark'] .field:focus {
  border-color: #a78bfa;
  box-shadow: 0 0 0 3px rgba(167, 139, 250, 0.18);
}

.sheet-overlay[data-theme='dark'] .timeline article:not(:last-child)::before {
  background: rgba(167, 139, 250, 0.35);
}

.sheet-overlay[data-theme='dark'] .timeline article > span {
  background: rgba(139, 92, 246, 0.22);
  color: #c4b5fd;
}

.sheet-overlay[data-theme='dark'] .timeline article:first-child > span {
  background: rgba(16, 185, 129, 0.2);
  color: #6ee7b7;
}

.sheet-overlay[data-theme='dark'] footer > div > i {
  color: #c4b5fd;
}

.sheet-overlay[data-theme='dark'] .error {
  color: #f87171;
}

@media (max-width: 600px) {
  .content-sheet {
    max-height: 100vh;
    border-radius: 10px 10px 0 0;
  }

  footer {
    flex-direction: column;
  }

  footer button {
    width: 100%;
  }
}
</style>
