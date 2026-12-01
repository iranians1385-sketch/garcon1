<template>
  <div class="dap" dir="rtl">
    <label class="dap__label">{{ label }}</label>

    <button
      v-if="!hasBaseAddress"
      type="button"
      class="dap__pick-btn"
      @click="mapOpen = true"
    >
      <span class="dap__pick-icon" aria-hidden="true">
        <MapPin :size="22" />
      </span>
      <span class="dap__pick-copy">
        <strong>انتخاب آدرس روی نقشه</strong>
        <small>محل تحویل را روی نقشه مشخص کنید</small>
      </span>
      <ChevronLeft :size="18" class="dap__pick-arrow" aria-hidden="true" />
    </button>

    <article v-else class="dap__card">
      <div class="dap__card-icon" aria-hidden="true">
        <MapPin :size="20" />
      </div>
      <div class="dap__card-body">
        <p class="dap__card-label">آدرس تحویل</p>
        <p class="dap__card-address">{{ baseAddress }}</p>
      </div>
      <button type="button" class="dap__card-edit" @click="mapOpen = true">
        ویرایش
      </button>
    </article>

    <label v-if="hasBaseAddress" class="dap__details-label" for="dap-details">
      جزئیات تکمیلی <span class="dap__optional">(پلاک، واحد، توضیحات)</span>
    </label>
    <textarea
      v-if="hasBaseAddress"
      id="dap-details"
      v-model="details"
      class="dap__textarea"
      rows="2"
      placeholder="مثلاً پلاک ۱۲، واحد ۳، زنگ ۵"
      @input="emitCombined"
    />

    <p v-if="error" class="dap__error">{{ error }}</p>

    <DeliveryMapSheet
      :open="mapOpen"
      :lat="latValue"
      :lng="lngValue"
      :address="baseAddress"
      @close="mapOpen = false"
      @confirm="onMapConfirm"
    />
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { ChevronLeft, MapPin } from '@lucide/vue';
import DeliveryMapSheet from './DeliveryMapSheet.vue';

const props = defineProps({
  modelValue: { type: String, default: '' },
  lat: { type: Number, default: null },
  lng: { type: Number, default: null },
  label: { type: String, default: 'آدرس تحویل' },
});

const emit = defineEmits(['update:modelValue', 'update:lat', 'update:lng']);

const mapOpen = ref(false);
const baseAddress = ref('');
const details = ref('');
const latValue = ref(props.lat);
const lngValue = ref(props.lng);
const error = ref('');

const hasBaseAddress = ref(Boolean(String(props.modelValue || '').trim()));

function splitStoredAddress(value) {
  const raw = String(value || '').trim();
  if (!raw) {
    return { base: '', extra: '' };
  }
  const parts = raw.split('\n').map((row) => row.trim()).filter(Boolean);
  if (parts.length <= 1) {
    return { base: parts[0] || '', extra: '' };
  }
  return {
    base: parts[0],
    extra: parts.slice(1).join('، '),
  };
}

function buildCombined(base, extra) {
  const main = String(base || '').trim();
  const more = String(extra || '').trim();
  if (!main) return '';
  if (!more) return main;
  return `${main}\n${more}`;
}

function emitCombined() {
  emit('update:modelValue', buildCombined(baseAddress.value, details.value));
}

function onMapConfirm(payload) {
  baseAddress.value = payload.address;
  latValue.value = payload.lat;
  lngValue.value = payload.lng;
  hasBaseAddress.value = true;
  error.value = '';
  emit('update:lat', payload.lat);
  emit('update:lng', payload.lng);
  emitCombined();
}

watch(
  () => [props.modelValue, props.lat, props.lng],
  ([value, lat, lng]) => {
    const split = splitStoredAddress(value);
    if (split.base) {
      baseAddress.value = split.base;
      details.value = split.extra;
      hasBaseAddress.value = true;
    }
    latValue.value = lat;
    lngValue.value = lng;
  },
  { immediate: true },
);
</script>

<style scoped>
.dap {
  display: grid;
  gap: 0.7rem;
}

.dap__label {
  font-size: 0.82rem;
  font-weight: 700;
  color: var(--mm-text-muted, rgba(255, 255, 255, 0.72));
}

.dap__pick-btn {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  border: 1px dashed rgba(212, 184, 122, 0.45);
  background: rgba(212, 184, 122, 0.08);
  color: inherit;
  border-radius: 14px;
  padding: 0.85rem 0.9rem;
  cursor: pointer;
  text-align: right;
  transition: background 0.15s ease, border-color 0.15s ease;
}

.dap__pick-btn:hover {
  background: rgba(212, 184, 122, 0.14);
  border-color: rgba(212, 184, 122, 0.65);
}

.dap__pick-icon {
  flex-shrink: 0;
  width: 2.6rem;
  height: 2.6rem;
  display: grid;
  place-items: center;
  border-radius: 12px;
  background: rgba(212, 184, 122, 0.16);
  color: var(--mm-accent, #d4b87a);
}

.dap__pick-copy {
  flex: 1;
  min-width: 0;
  display: grid;
  gap: 0.15rem;
}

.dap__pick-copy strong {
  font-size: 0.88rem;
  font-weight: 800;
}

.dap__pick-copy small {
  font-size: 0.74rem;
  color: rgba(255, 255, 255, 0.55);
}

.dap__pick-arrow {
  flex-shrink: 0;
  color: rgba(255, 255, 255, 0.45);
}

.dap__card {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  border: 1px solid rgba(59, 130, 246, 0.35);
  background: rgba(59, 130, 246, 0.08);
  border-radius: 14px;
  padding: 0.8rem 0.85rem;
}

.dap__card-icon {
  flex-shrink: 0;
  width: 2.2rem;
  height: 2.2rem;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: rgba(59, 130, 246, 0.16);
  color: #93c5fd;
}

.dap__card-body {
  flex: 1;
  min-width: 0;
}

.dap__card-label {
  margin: 0 0 0.2rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: rgba(147, 197, 253, 0.85);
}

.dap__card-address {
  margin: 0;
  font-size: 0.84rem;
  line-height: 1.55;
  color: #fff;
}

.dap__card-edit {
  flex-shrink: 0;
  border: 0;
  background: transparent;
  color: #93c5fd;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  padding: 0.2rem 0;
}

.dap__details-label {
  font-size: 0.78rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.62);
}

.dap__optional {
  font-weight: 500;
  color: rgba(255, 255, 255, 0.42);
}

.dap__textarea {
  width: 100%;
  border: 1px solid var(--mm-border, rgba(255, 255, 255, 0.14));
  background: var(--mm-input-bg, rgba(255, 255, 255, 0.04));
  color: inherit;
  border-radius: 10px;
  padding: 0.65rem 0.75rem;
  font: inherit;
  resize: vertical;
  min-height: 3.5rem;
}

.dap__error {
  margin: 0;
  font-size: 0.78rem;
  color: #f87171;
}
</style>
