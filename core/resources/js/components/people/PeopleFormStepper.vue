<template>
  <div class="form-stepper">
    <div class="step-copy">
      <span class="step-count">مرحله {{ faNumber(currentStep + 1) }} از {{ faNumber(steps.length) }}</span>
      <strong>{{ steps[currentStep] }}</strong>
    </div>
    <div class="progress-track" role="progressbar"
      :aria-valuenow="currentStep + 1" :aria-valuemin="1" :aria-valuemax="steps.length">
      <span :style="{ width: `${((currentStep + 1) / steps.length) * 100}%` }"></span>
    </div>
    <slot />
    <div class="step-actions">
      <button v-if="currentStep > 0" type="button" class="step-button secondary" @click="$emit('previous')">
        <i class="bx bx-chevron-right" aria-hidden="true"></i> قبلی
      </button>
      <span v-else></span>
      <button v-if="currentStep < steps.length - 1" type="button" class="step-button primary" @click="next">
        ادامه <i class="bx bx-chevron-left" aria-hidden="true"></i>
      </button>
      <button v-else type="submit" class="step-button primary" :disabled="processing">
        {{ processing ? 'در حال ذخیره…' : submitLabel }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { faNumber } from '../../utils/peopleFormat';

const props = defineProps({
  steps: { type: Array, required: true },
  currentStep: { type: Number, required: true },
  processing: { type: Boolean, default: false },
  submitLabel: { type: String, default: 'ثبت' },
});

const emit = defineEmits(['next', 'previous']);
const next = (event) => {
  const form = event.currentTarget.closest('form');
  if (form && !form.reportValidity()) return;
  emit('next');
};
</script>

<style scoped>
.form-stepper {
  --stepper-primary: var(--gp-primary, var(--primary, var(--brand-500, #E32652)));
  --stepper-primary-hover: var(--gp-primary-dark, var(--primary-dark, #C21847));
  --stepper-soft: var(--gp-soft, var(--nav-hover, #FFF0F3));
  --stepper-soft-hover: var(--gp-soft-2, var(--nav-hover, #FFE3EB));
  --stepper-border: var(--gp-border, var(--panel-border, #F3E2E8));
  --stepper-text: var(--gp-text, var(--text-main, #2B2126));
  --stepper-muted: var(--gp-muted, var(--text-muted, #8A7B82));
  display: flex;
  flex-direction: column;
  gap: 14px;
}
.step-copy { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.step-copy strong { color: var(--stepper-text); font-size: 14px; }
.step-count { padding: 5px 10px; border-radius: 999px; background: var(--stepper-soft); color: var(--stepper-primary-hover); font-size: 12px; font-weight: 700; white-space: nowrap; }
.progress-track { height: 5px; background: var(--stepper-border); border-radius: 999px; overflow: hidden; }
.progress-track span { display: block; height: 100%; background: var(--stepper-primary); border-radius: inherit; transition: width .2s ease; }
.step-actions { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding-top: 6px; }
.step-button { display: inline-flex; align-items: center; justify-content: center; gap: 5px; min-height: 44px; padding: 9px 18px; border: 1px solid transparent; border-radius: 999px; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; transition: background .18s ease, color .18s ease, border-color .18s ease, transform .15s ease; }
.step-button.primary { background: var(--stepper-primary); color: #fff; }
.step-button.primary:hover:not(:disabled) { background: var(--stepper-primary-hover); }
.step-button.secondary { background: var(--stepper-soft); color: var(--stepper-text); border-color: var(--stepper-border); }
.step-button.secondary:hover { background: var(--stepper-soft-hover); }
.step-button:active:not(:disabled) { transform: scale(.98); }
.step-button:disabled { opacity: .6; cursor: wait; }
.step-button:focus-visible { outline: 3px solid var(--stepper-soft-hover); outline-offset: 2px; }
@media (prefers-reduced-motion: reduce) { .progress-track span { transition: none; } }
</style>
