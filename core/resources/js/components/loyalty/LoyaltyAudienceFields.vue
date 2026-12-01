<template>
  <div class="loyalty-field" :class="{ 'loyalty-field--full': audience === 'tier' || audience === 'selected' }">
    <label>مخاطب</label>
    <UiSelect :model-value="audience" @update:modelValue="onAudienceChange">
      <option value="all">همه مشتریان</option>
      <option v-if="customers.length" value="selected">انتخاب افراد</option>
      <option value="tier">بر اساس سطح</option>
      <option value="recent">خرید اخیر</option>
      <option value="inactive">غیرفعال</option>
    </UiSelect>
  </div>

  <div v-if="audience === 'selected'" class="loyalty-field loyalty-field--full">
    <label>انتخاب مشتریان</label>
    <UiMultiSelect
      v-if="customers.length"
      :model-value="selectedCustomerIds"
      :options="customerOptions"
      placeholder="جستجو و انتخاب مشتری..."
      search-placeholder="نام یا موبایل..."
      empty-text="مشتری‌ای یافت نشد"
      @update:modelValue="onCustomersChange"
    />
    <p v-else class="loyalty-hint">هنوز عضوی در باشگاه ثبت نشده است.</p>
    <p v-if="selectedCustomerIds.length" class="loyalty-hint">
      {{ selectedCustomerIds.length.toLocaleString('fa-IR') }} نفر انتخاب شده‌اند
    </p>
  </div>

  <div v-if="audience === 'tier'" class="loyalty-field loyalty-field--full">
    <label>سطح‌های هدف</label>
    <UiMultiSelect
      v-if="tiers.length"
      :model-value="selectedTierIds"
      :options="tierOptions"
      placeholder="انتخاب سطح..."
      search-placeholder="جستجوی سطح..."
      empty-text="سطحی یافت نشد"
      @update:modelValue="onTiersChange"
    />
    <p v-else class="loyalty-hint">
      هنوز سطحی تعریف نشده است.
      <a v-if="settingsHref" :href="settingsHref" class="loyalty-link">رفتن به تنظیمات</a>
    </p>
  </div>

  <div v-if="audience === 'recent' || audience === 'inactive'" class="loyalty-field">
    <label>{{ audience === 'recent' ? 'خرید در چند روز اخیر' : 'بدون خرید در چند روز اخیر' }}</label>
    <UiInput
      :model-value="days"
      type="number"
      min="1"
      max="365"
      dir="ltr"
      @update:modelValue="onDaysChange"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import UiInput from '../ui/UiInput.vue';
import UiMultiSelect from '../ui/UiMultiSelect.vue';
import UiSelect from '../ui/UiSelect.vue';

const props = defineProps({
  audience: { type: String, default: 'all' },
  audienceRules: { type: Object, default: () => ({}) },
  tiers: { type: Array, default: () => [] },
  customers: { type: Array, default: () => [] },
  settingsHref: { type: String, default: '' },
});

const emit = defineEmits(['update:audience', 'update:audienceRules']);

const selectedTierIds = computed(() =>
  (props.audienceRules?.tier_ids || []).map((id) => Number(id)).filter((id) => !Number.isNaN(id)),
);

const selectedCustomerIds = computed(() =>
  (props.audienceRules?.customer_ids || []).map((id) => Number(id)).filter((id) => !Number.isNaN(id)),
);

const tierOptions = computed(() =>
  props.tiers.map((tier) => ({
    value: Number(tier.id),
    label: tier.name,
  })),
);

const customerOptions = computed(() =>
  props.customers.map((customer) => ({
    value: Number(customer.id),
    label: customer.label || `${customer.name || 'بدون نام'} — ${customer.phone}`,
  })),
);

const days = computed(() => Number(props.audienceRules?.days ?? 30) || 30);

const onAudienceChange = (value) => {
  const next = String(value || 'all');
  emit('update:audience', next);

  if (next === 'tier') {
    emit('update:audienceRules', {
      tier_ids: selectedTierIds.value.length
        ? selectedTierIds.value
        : (props.tiers.length === 1 ? [Number(props.tiers[0].id)] : []),
    });
    return;
  }

  if (next === 'selected') {
    emit('update:audienceRules', {
      customer_ids: selectedCustomerIds.value,
    });
    return;
  }

  if (next === 'recent' || next === 'inactive') {
    emit('update:audienceRules', { days: days.value || 30 });
    return;
  }

  emit('update:audienceRules', {});
};

const onTiersChange = (values) => {
  const tierIds = (Array.isArray(values) ? values : [])
    .map((id) => Number(id))
    .filter((id) => !Number.isNaN(id) && id > 0);
  emit('update:audienceRules', { tier_ids: tierIds });
};

const onCustomersChange = (values) => {
  const customerIds = (Array.isArray(values) ? values : [])
    .map((id) => Number(id))
    .filter((id) => !Number.isNaN(id) && id > 0);
  emit('update:audienceRules', { customer_ids: customerIds });
};

const onDaysChange = (value) => {
  const next = Math.min(365, Math.max(1, Number(value) || 30));
  emit('update:audienceRules', { days: next });
};
</script>
