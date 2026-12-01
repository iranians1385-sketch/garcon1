<template>
  <section class="mm-search">
    <label class="mm-search__bar" :class="{ 'is-on': focused || Boolean(search) }">
      <span class="mm-search__label">
        <i class="bx bx-search" aria-hidden="true"></i>
        جستجو
      </span>

      <div class="mm-search__row">
        <input
          ref="inputRef"
          v-model.trim="search"
          type="search"
          class="mm-search__input"
          placeholder="نام آیتم یا دسته…"
          autocomplete="off"
          enterkeyhint="search"
          @focus="focused = true"
          @blur="focused = false"
          @keydown.escape.prevent="onEscape"
        />

        <button
          v-if="search"
          type="button"
          class="mm-search__clear"
          aria-label="پاک کردن"
          @mousedown.prevent
          @click="clearSearch"
        >
          <i class="bx bx-x"></i>
        </button>
      </div>
    </label>

    <div class="mm-search__seg" role="tablist" aria-label="فیلتر منو">
      <button
        v-for="chip in chips"
        :key="chip.id"
        type="button"
        class="mm-search__tab"
        role="tab"
        :aria-selected="activeFilter === chip.id"
        :class="{ 'is-active': activeFilter === chip.id }"
        @click="$emit('update:activeFilter', chip.id)"
      >
        <span>{{ chip.label }}</span>
        <b v-if="chip.count !== null && chip.count !== undefined">{{ chip.count }}</b>
      </button>
    </div>

    <p v-if="isFiltering" class="mm-search__note">
      <i class="bx bx-info-circle"></i>
      برای جابجایی، جستجو و فیلتر را پاک کنید
    </p>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
  modelValue: { type: String, default: '' },
  activeFilter: { type: String, default: 'all' },
  chips: { type: Array, default: () => [] },
  isFiltering: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue', 'update:activeFilter']);

const inputRef = ref(null);
const focused = ref(false);

const search = computed({
  get: () => props.modelValue,
  set: (v) => emit('update:modelValue', v),
});

const clearSearch = () => {
  search.value = '';
  inputRef.value?.focus();
};

const onEscape = () => {
  if (search.value) clearSearch();
  else inputRef.value?.blur();
};
</script>

<style scoped>
.mm-search {
  --b: var(--brand-500, #e32652);
  --b2: var(--brand-600, #e83d64);
  --soft: var(--brand-soft, rgba(227, 38, 82, 0.12));
  /* Elevated glass surface — follows panel tokens in both themes */
  --bar-bg: color-mix(in srgb, var(--panel-bg, #ffffff) 82%, var(--dropdown-bg, var(--input-bg, #ffffff)) 18%);
  --bar-border: var(--panel-border, rgba(0, 0, 0, 0.08));
  --seg-bg: var(--btn-bg, rgba(0, 0, 0, 0.04));
  --seg-border: var(--panel-border, rgba(0, 0, 0, 0.06));
  --tab-fg: var(--text-muted, #585959);
  --tab-hover-bg: var(--nav-hover, rgba(0, 0, 0, 0.04));
  --badge-bg: var(--btn-soft-bg, rgba(0, 0, 0, 0.05));
  display: grid;
  gap: 0.65rem;
  min-width: 0;
}

.mm-search__bar {
  display: grid;
  gap: 0.3rem;
  margin: 0;
  margin-bottom: 0;
  padding: 0.55rem 0.75rem 0.6rem;
  border-radius: 12px;
  background: var(--bar-bg);
  border: 1px solid var(--bar-border);
  backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  -webkit-backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  color: var(--text-main, #0f172a);
  font-weight: inherit;
  font-size: inherit;
  cursor: text;
  transition: border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
}

.mm-search__bar.is-on {
  border-color: var(--b);
  box-shadow: 0 0 0 3px var(--soft);
}

.mm-search__label {
  display: inline-flex;
  align-items: center;
  gap: 0.28rem;
  width: fit-content;
  margin: 0;
  padding: 0;
  color: var(--b) !important;
  font-size: 0.68rem !important;
  font-weight: 800 !important;
  letter-spacing: 0.01em;
  line-height: 1;
  user-select: none;
}

.mm-search__label i {
  font-size: 0.82rem;
  color: inherit;
}

.mm-search__row {
  display: flex;
  align-items: center;
  gap: 0.4rem;
  min-width: 0;
}

.mm-search__input {
  display: block !important;
  flex: 1 1 auto !important;
  width: 100% !important;
  max-width: 100% !important;
  min-width: 0 !important;
  height: auto !important;
  margin: 0 !important;
  padding: 0.15rem 0 !important;
  border: 0 !important;
  border-radius: 0 !important;
  background: transparent !important;
  box-shadow: none !important;
  outline: none !important;
  appearance: none !important;
  -webkit-appearance: none !important;
  font: inherit !important;
  font-size: 0.9rem !important;
  font-weight: 600 !important;
  line-height: 1.4 !important;
  color: var(--text-main, #0f172a) !important;
  text-align: right !important;
  direction: rtl;
}

.mm-search__input::placeholder {
  color: var(--text-muted, #9aa6b8) !important;
  font-weight: 500 !important;
  opacity: 1 !important;
}

.mm-search__input::-webkit-search-decoration,
.mm-search__input::-webkit-search-cancel-button,
.mm-search__input::-webkit-search-results-button,
.mm-search__input::-webkit-search-results-decoration {
  -webkit-appearance: none;
  display: none;
}

.mm-search__clear {
  flex: 0 0 auto;
  width: 26px;
  height: 26px;
  border: 0;
  border-radius: 8px;
  background: var(--soft);
  color: var(--b);
  display: grid;
  place-items: center;
  font-size: 1rem;
  cursor: pointer;
}

.mm-search__clear:hover {
  background: var(--b);
  color: #fff;
}

.mm-search__seg {
  display: flex;
  flex-wrap: nowrap;
  align-items: center;
  gap: 0.3rem;
  padding: 0.3rem;
  border-radius: 12px;
  background: var(--seg-bg);
  border: 1px solid var(--seg-border);
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior-x: contain;
  scrollbar-width: thin;
  scrollbar-color: color-mix(in srgb, var(--b) 45%, transparent) transparent;
}

.mm-search__seg::-webkit-scrollbar {
  height: 3px;
}

.mm-search__seg::-webkit-scrollbar-track {
  background: transparent;
}

.mm-search__seg::-webkit-scrollbar-thumb {
  background: color-mix(in srgb, var(--b) 45%, transparent);
  border-radius: 999px;
}

.mm-search__tab {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  flex: 0 0 auto;
  min-height: 36px;
  padding: 0.4rem 0.8rem;
  border: 0;
  border-radius: 9px;
  background: transparent;
  color: var(--tab-fg);
  font: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  white-space: nowrap;
  cursor: pointer;
  transition: background 0.18s ease, color 0.18s ease, box-shadow 0.18s ease;
}

.mm-search__tab b {
  font-size: 0.66rem;
  font-weight: 800;
  min-width: 1.1rem;
  padding: 0.04rem 0.3rem;
  border-radius: 999px;
  background: var(--badge-bg);
  color: var(--b);
  font-variant-numeric: tabular-nums;
}

.mm-search__tab:hover {
  background: var(--tab-hover-bg);
  color: var(--text-main, #1d1d1d);
}

.mm-search__tab.is-active {
  background: linear-gradient(135deg, var(--b2), var(--b));
  color: #fff;
  box-shadow: 0 5px 12px rgba(227, 38, 82, 0.24);
}

.mm-search__tab.is-active b {
  background: rgba(255, 255, 255, 0.22);
  color: #fff;
}

.mm-search__note {
  margin: 0;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  width: fit-content;
  padding: 0.35rem 0.65rem;
  border-radius: 8px;
  background: var(--soft);
  color: var(--b);
  font-size: 0.74rem;
  font-weight: 650;
}
</style>
