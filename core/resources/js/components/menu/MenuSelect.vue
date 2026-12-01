<template>
  <div
    ref="root"
    class="mm-menu-select"
    :class="{ 'is-open': open, 'is-invalid': invalid }"
  >
    <button
      :id="id"
      ref="trigger"
      type="button"
      class="mm-menu-select__trigger"
      :aria-expanded="open ? 'true' : 'false'"
      aria-haspopup="listbox"
      @click="toggle"
      @keydown.esc.prevent="close"
    >
      <span class="mm-menu-select__value" :class="{ 'is-placeholder': !selected }">
        {{ selected?.label || placeholder }}
      </span>
      <ChevronDown class="mm-menu-select__chevron" :size="16" aria-hidden="true" />
    </button>

    <Teleport to="body">
      <div
        v-if="open"
        ref="panel"
        class="mm-menu-select__panel"
        role="listbox"
        :style="panelStyle"
      >
        <p class="mm-menu-select__cap">انتخاب میز</p>
        <button
          v-for="opt in options"
          :key="String(opt.value)"
          type="button"
          class="mm-menu-select__option"
          role="option"
          :class="{
            'is-selected': String(opt.value) === String(modelValue),
            'is-disabled': opt.disabled,
          }"
          :disabled="opt.disabled"
          :aria-selected="String(opt.value) === String(modelValue) ? 'true' : 'false'"
          @click="choose(opt)"
        >
          <span class="mm-menu-select__mark" aria-hidden="true" />
          <span class="mm-menu-select__copy">{{ opt.label }}</span>
        </button>
        <p v-if="!options.length" class="mm-menu-select__empty">گزینه‌ای نیست</p>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { ChevronDown } from '@lucide/vue';

const props = defineProps({
  modelValue: { type: [String, Number], default: '' },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: 'انتخاب کنید' },
  invalid: { type: Boolean, default: false },
  id: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'change']);

const open = ref(false);
const root = ref(null);
const trigger = ref(null);
const panel = ref(null);
const panelStyle = ref({});

const selected = computed(() => props.options.find(
  (opt) => String(opt.value) === String(props.modelValue),
) || null);

const place = () => {
  const el = trigger.value;
  if (!el || !open.value) return;
  const rect = el.getBoundingClientRect();
  const spaceBelow = window.innerHeight - rect.bottom;
  const openUp = spaceBelow < 220 && rect.top > spaceBelow;
  panelStyle.value = {
    position: 'fixed',
    right: '50%',
    left: 'auto',
    width: 'min(433px, calc(100vw - 1.5rem))',
    transform: 'translateX(50%)',
    margin: '0',
    zIndex: 280,
    ...(openUp
      ? { bottom: `${Math.round(window.innerHeight - rect.top + 8)}px`, top: 'auto' }
      : { top: `${Math.round(rect.bottom + 8)}px`, bottom: 'auto' }),
  };
};

const close = () => {
  open.value = false;
};

const toggle = () => {
  if (open.value) {
    close();
    return;
  }
  open.value = true;
  nextTick(place);
};

const choose = (opt) => {
  if (!opt || opt.disabled) return;
  emit('update:modelValue', opt.value);
  emit('change', opt.value);
  close();
};

const onPointerDown = (event) => {
  if (!open.value) return;
  if (root.value?.contains(event.target)) return;
  if (event.target?.closest?.('.mm-menu-select__panel')) return;
  close();
};

const onScroll = (event) => {
  if (!open.value) return;
  if (event.target?.closest?.('.mm-menu-select__panel')) return;
  place();
};

const onKey = (event) => {
  if (event.key === 'Escape') close();
};

onMounted(() => {
  document.addEventListener('pointerdown', onPointerDown);
  document.addEventListener('keydown', onKey);
  window.addEventListener('resize', place);
  window.addEventListener('scroll', onScroll, true);
});

onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', onPointerDown);
  document.removeEventListener('keydown', onKey);
  window.removeEventListener('resize', place);
  window.removeEventListener('scroll', onScroll, true);
});
</script>
