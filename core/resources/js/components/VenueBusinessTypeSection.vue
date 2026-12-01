<template>
  <article class="business-type-card">
    <header class="card-head">
      <h2>نوع مجموعه</h2>
      <p v-if="!isClassified" class="banner banner--warn">
        <i class="bx bx-info-circle"></i>
        برای فعال‌سازی مدیریت منوی جدید، نوع مجموعه را انتخاب کنید.
      </p>
    </header>

    <div class="field">
      <label>نوع کسب‌وکار</label>
      <UiSelect
        :model-value="modelValue"
        @update:model-value="onTypeChange"
      >
        <option value="">{{ isClassified ? '—' : 'انتخاب کنید…' }}</option>
        <option
          v-for="type in businessTypes"
          :key="type.value"
          :value="type.value"
        >
          {{ type.label }}
        </option>
      </UiSelect>
      <p v-if="selectedDescription" class="field-help">{{ selectedDescription }}</p>
    </div>

    <div v-if="showV2Toggle && modelValue" class="field field--toggle">
      <label class="toggle-row">
        <UiToggle :model-value="menuV2Enabled" @update:model-value="$emit('update:menuV2', $event)" />
        <span>استفاده از مدیریت منوی جدید</span>
      </label>
      <p class="field-help">پس از انتخاب نوع مجموعه می‌توانید رابط جدید منو را فعال کنید.</p>
    </div>

    <p v-if="typeChangeWarning" class="banner banner--danger">
      {{ typeChangeWarning }}
    </p>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import UiSelect from './ui/UiSelect.vue';
import UiToggle from './ui/UiToggle.vue';

const props = defineProps({
  modelValue: { type: String, default: '' },
  businessTypes: { type: Array, default: () => [] },
  isClassified: { type: Boolean, default: false },
  menuV2Enabled: { type: Boolean, default: false },
  showV2Toggle: { type: Boolean, default: true },
  previousType: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'update:menuV2']);

const selectedDescription = computed(() => {
  const match = props.businessTypes.find((t) => t.value === props.modelValue);
  return match?.description || '';
});

const typeChangeWarning = computed(() => {
  if (props.previousType === 'food_court' && props.modelValue && props.modelValue !== 'food_court') {
    return 'تغییر از فودکورت به کافه/رستوران باعث می‌شود سفارش‌های چند پیشخوانی در یک فاکتور ثبت شوند.';
  }
  return '';
});

const onTypeChange = (value) => {
  emit('update:modelValue', value);
};
</script>

<style scoped>
.business-type-card {
  border: 1px solid var(--panel-border, #d7e0eb);
  background: var(--panel-bg, #fff);
  border-radius: 10px;
  padding: 1rem;
  display: grid;
  gap: .85rem;
}
.card-head h2 { margin: 0; font-size: 1.05rem; color: var(--text-main, #0f172a); }
.field { display: grid; gap: .35rem; }
.field label { font-weight: 700; font-size: .9rem; color: var(--text-main, #0f172a); }
.field-help { margin: 0; font-size: .82rem; line-height: 1.55; color: #64748b; }
.toggle-row { display: flex; align-items: center; gap: .6rem; cursor: pointer; }
.banner {
  margin: 0;
  padding: .65rem .75rem;
  border-radius: 10px;
  font-size: .84rem;
  line-height: 1.55;
  display: flex;
  align-items: flex-start;
  gap: .4rem;
}
.banner--warn { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
.banner--danger { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
</style>
