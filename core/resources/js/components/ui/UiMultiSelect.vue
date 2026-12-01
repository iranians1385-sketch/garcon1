<template>
  <div
    ref="root"
    class="ui-multi-select"
    :class="{ open: isOpen, invalid, disabled }"
  >
    <button
      type="button"
      class="ui-multi-select__control"
      :disabled="disabled"
      :aria-expanded="isOpen"
      aria-haspopup="listbox"
      @click="toggleOpen"
    >
      <div class="ui-multi-select__value">
        <template v-if="selectedOptions.length">
          <span
            v-for="option in visibleSelectedOptions"
            :key="option.value"
            class="ui-multi-select__chip"
          >
            <span class="ui-multi-select__chip-label">{{ option.label }}</span>
            <span
              role="button"
              tabindex="-1"
              class="ui-multi-select__chip-remove"
              :aria-label="`حذف ${option.label}`"
              @click.stop="remove(option.value)"
            >
              <i class="bx bx-x"></i>
            </span>
          </span>
          <span v-if="hiddenSelectedCount" class="ui-multi-select__more">
            +{{ hiddenSelectedCount }}
          </span>
        </template>
        <span v-else class="ui-multi-select__placeholder">{{ placeholder }}</span>
      </div>

      <div class="ui-multi-select__meta">
        <span v-if="selectedOptions.length" class="ui-multi-select__count">
          {{ selectedOptions.length }}
        </span>
        <i class="bx bx-chevron-down ui-multi-select__chevron"></i>
      </div>
    </button>

    <div v-if="isOpen" class="ui-multi-select__dropdown">
      <div class="ui-multi-select__search-wrap">
        <i class="bx bx-search ui-multi-select__search-icon"></i>
        <input
          ref="searchInput"
          v-model="query"
          type="text"
          class="ui-multi-select__search"
          :placeholder="searchPlaceholder"
          @click.stop
          @keydown.esc="close"
        />
        <button
          v-if="query"
          type="button"
          class="ui-multi-select__search-clear"
          aria-label="پاک کردن جستجو"
          @click.stop="query = ''"
        >
          <i class="bx bx-x"></i>
        </button>
      </div>

      <div v-if="resolvedOptions.length" class="ui-multi-select__toolbar">
        <button
          type="button"
          class="ui-multi-select__toolbar-btn"
          :disabled="!filteredOptions.length"
          @click.stop="selectAllFiltered"
        >
          انتخاب همه
        </button>
        <button
          type="button"
          class="ui-multi-select__toolbar-btn"
          :disabled="!selectedOptions.length"
          @click.stop="clearAll"
        >
          پاک کردن
        </button>
      </div>

      <ul
        class="ui-multi-select__list"
        role="listbox"
        aria-multiselectable="true"
      >
        <li
          v-for="option in filteredOptions"
          :key="option.value"
          role="option"
          class="ui-multi-select__option"
          :class="{ selected: isSelected(option.value) }"
          :aria-selected="isSelected(option.value)"
          @click.stop="toggle(option.value)"
        >
          <span class="ui-multi-select__check" aria-hidden="true">
            <i v-if="isSelected(option.value)" class="bx bx-check"></i>
          </span>
          <span class="ui-multi-select__option-label">{{ option.label }}</span>
        </li>

        <li v-if="!filteredOptions.length" class="ui-multi-select__empty">
          {{ emptyText }}
        </li>
      </ul>
    </div>
  </div>
</template>

<script>
const MAX_VISIBLE_CHIPS = 3;

export default {
  name: 'UiMultiSelect',
  inheritAttrs: false,
  emits: ['update:modelValue'],
  props: {
    modelValue: {
      type: Array,
      default: () => [],
    },
    options: {
      type: Array,
      default: () => [],
    },
    invalid: {
      type: Boolean,
      default: false,
    },
    disabled: {
      type: Boolean,
      default: false,
    },
    placeholder: {
      type: String,
      default: 'انتخاب کنید...',
    },
    searchPlaceholder: {
      type: String,
      default: 'جستجو...',
    },
    emptyText: {
      type: String,
      default: 'موردی یافت نشد',
    },
  },
  data() {
    return {
      isOpen: false,
      query: '',
    };
  },
  computed: {
    resolvedOptions() {
      if (this.options.length) {
        return this.options.map((option) => ({
          value: this.normalizeValue(option.value),
          label: String(option.label ?? option.value),
        }));
      }

      return this.parseSlotOptions();
    },
    selectedValues() {
      return (this.modelValue || []).map((value) => this.normalizeValue(value));
    },
    selectedOptions() {
      const lookup = new Map(this.resolvedOptions.map((option) => [option.value, option]));
      return this.selectedValues
        .map((value) => lookup.get(value))
        .filter(Boolean);
    },
    visibleSelectedOptions() {
      return this.selectedOptions.slice(0, MAX_VISIBLE_CHIPS);
    },
    hiddenSelectedCount() {
      return Math.max(0, this.selectedOptions.length - MAX_VISIBLE_CHIPS);
    },
    filteredOptions() {
      const term = this.query.trim().toLowerCase();
      if (!term) {
        return this.resolvedOptions;
      }

      return this.resolvedOptions.filter((option) =>
        option.label.toLowerCase().includes(term)
      );
    },
  },
  mounted() {
    document.addEventListener('click', this.onDocumentClick);
    document.addEventListener('keydown', this.onDocumentKeydown);
  },
  beforeUnmount() {
    document.removeEventListener('click', this.onDocumentClick);
    document.removeEventListener('keydown', this.onDocumentKeydown);
  },
  methods: {
    normalizeValue(value) {
      const numeric = Number(value);
      return Number.isNaN(numeric) ? value : numeric;
    },
    parseSlotOptions() {
      const slotNodes = this.$slots.default?.() || [];
      const options = [];

      const walk = (nodes) => {
        nodes.forEach((node) => {
          if (!node) {
            return;
          }

          if (node.type === 'option' || node.type === 'Option') {
            const value = node.props?.value;
            const label = node.children?.default?.()?.[0]?.children || String(value ?? '');
            options.push({
              value: this.normalizeValue(value),
              label: String(label),
            });
            return;
          }

          if (Array.isArray(node.children)) {
            walk(node.children);
          }
        });
      };

      walk(slotNodes);
      return options;
    },
    isSelected(value) {
      return this.selectedValues.includes(this.normalizeValue(value));
    },
    emitValues(values) {
      this.$emit('update:modelValue', values);
    },
    toggle(value) {
      const normalized = this.normalizeValue(value);
      const next = this.isSelected(normalized)
        ? this.selectedValues.filter((item) => item !== normalized)
        : [...this.selectedValues, normalized];
      this.emitValues(next);
    },
    remove(value) {
      const normalized = this.normalizeValue(value);
      this.emitValues(this.selectedValues.filter((item) => item !== normalized));
    },
    selectAllFiltered() {
      const merged = new Set([...this.selectedValues, ...this.filteredOptions.map((option) => option.value)]);
      this.emitValues([...merged]);
    },
    clearAll() {
      this.emitValues([]);
    },
    open() {
      if (this.disabled) {
        return;
      }
      this.isOpen = true;
      this.$nextTick(() => this.$refs.searchInput?.focus());
    },
    close() {
      this.isOpen = false;
      this.query = '';
    },
    toggleOpen() {
      if (this.isOpen) {
        this.close();
        return;
      }
      this.open();
    },
    onDocumentClick(event) {
      if (!this.isOpen || !this.$refs.root) {
        return;
      }
      if (!this.$refs.root.contains(event.target)) {
        this.close();
      }
    },
    onDocumentKeydown(event) {
      if (event.key === 'Escape' && this.isOpen) {
        this.close();
      }
    },
  },
};
</script>

<style scoped>
.ui-multi-select {
  --ms-bg: var(--input-bg, var(--btn-bg, #fff));
  --ms-border: var(--panel-border, #cbd5e1);
  --ms-border-hover: var(--btn-border, #94a3b8);
  --ms-text: var(--text-main, #0f172a);
  --ms-muted: var(--text-muted, #94a3b8);
  --ms-dropdown-bg: var(--dropdown-bg, var(--panel-bg, #fff));
  --ms-dropdown-head: var(--dropdown-head, var(--btn-soft-bg, #f8fafc));
  --ms-hover: var(--nav-hover, #f8fafc);
  --ms-chip-bg: var(--brand-soft, rgba(227, 38, 82, 0.12));
  --ms-chip-text: var(--brand-700, #ef5a7c);
  --ms-chip-remove: var(--brand-600, #e83d64);
  --ms-selected-bg: color-mix(in srgb, var(--brand-soft, rgba(227, 38, 82, 0.12)) 72%, var(--ms-bg));
  --ms-count-bg: var(--btn-soft-bg, #e2e8f0);
  --ms-count-text: var(--text-muted, #64748b);
  --ms-shadow: var(--shadow-strong, 0 16px 40px rgba(15, 23, 42, 0.12));
  --ms-focus-border: var(--brand-500, #e32652);
  --ms-focus-ring: var(--ring-soft, rgba(227, 38, 82, 0.15));
  --ms-accent: var(--brand-600, #e83d64);
  --ms-check-bg: var(--ms-bg);
  --ms-check-border: var(--btn-border, var(--panel-border, #cbd5e1));
  --ms-divider: color-mix(in srgb, var(--panel-border, #e2e8f0) 72%, transparent);

  position: relative;
  width: 100%;
}

.ui-multi-select__control {
  width: 100%;
  min-height: 46px;
  border: 1px solid var(--ms-border);
  border-radius: 10px;
  background: var(--ms-bg);
  color: var(--ms-text);
  padding: 0.45rem 0.55rem 0.45rem 0.7rem;
  font: inherit;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  cursor: pointer;
  text-align: right;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.ui-multi-select__control:hover:not(:disabled) {
  border-color: var(--ms-border-hover);
}

.ui-multi-select.open .ui-multi-select__control,
.ui-multi-select__control:focus-visible {
  outline: none;
  border-color: var(--ms-focus-border);
  box-shadow: 0 0 0 3px var(--ms-focus-ring);
}

.ui-multi-select.invalid .ui-multi-select__control {
  border-color: #ef4444;
}

.ui-multi-select.invalid.open .ui-multi-select__control,
.ui-multi-select.invalid .ui-multi-select__control:focus-visible {
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.12);
}

.ui-multi-select.disabled .ui-multi-select__control {
  opacity: 0.7;
  cursor: not-allowed;
}

.ui-multi-select__value {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem;
}

.ui-multi-select__placeholder {
  color: var(--ms-muted);
  font-size: 0.92rem;
}

.ui-multi-select__chip {
  display: inline-flex;
  align-items: center;
  gap: 0.2rem;
  max-width: 100%;
  padding: 0.18rem 0.35rem 0.18rem 0.5rem;
  border-radius: 10px;
  background: var(--ms-chip-bg);
  color: var(--ms-chip-text);
  font-size: 0.8rem;
  font-weight: 700;
  line-height: 1.2;
}

.ui-multi-select__chip-label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 180px;
}

.ui-multi-select__chip-remove {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  color: var(--ms-chip-remove);
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease;
}

.ui-multi-select__chip-remove:hover {
  background: color-mix(in srgb, var(--ms-chip-remove) 16%, transparent);
  color: var(--ms-chip-text);
}

.ui-multi-select__chip-remove i {
  font-size: 1rem;
  line-height: 1;
}

.ui-multi-select__more {
  display: inline-flex;
  align-items: center;
  padding: 0.18rem 0.55rem;
  border-radius: 10px;
  background: var(--ms-count-bg);
  color: var(--ms-count-text);
  font-size: 0.78rem;
  font-weight: 700;
}

.ui-multi-select__meta {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  flex-shrink: 0;
}

.ui-multi-select__count {
  min-width: 22px;
  height: 22px;
  padding: 0 0.35rem;
  border-radius: 10px;
  background: var(--ms-count-bg);
  color: var(--ms-count-text);
  font-size: 0.74rem;
  font-weight: 800;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.ui-multi-select__chevron {
  font-size: 1.2rem;
  color: var(--ms-muted);
  transition: transform 0.2s ease;
}

.ui-multi-select.open .ui-multi-select__chevron {
  transform: rotate(180deg);
}

.ui-multi-select__dropdown {
  position: absolute;
  top: calc(100% + 6px);
  right: 0;
  left: 0;
  z-index: 40;
  border: 1px solid var(--ms-border);
  border-radius: 10px;
  background: var(--ms-dropdown-bg);
  box-shadow: var(--ms-shadow);
  overflow: hidden;
}

.ui-multi-select__search-wrap {
  position: relative;
  padding: 0.65rem 0.75rem 0.45rem;
  border-bottom: 1px solid var(--ms-divider);
  background: var(--ms-dropdown-head);
}

.ui-multi-select__search-icon {
  position: absolute;
  top: 50%;
  right: 1.15rem;
  transform: translateY(-50%);
  color: var(--ms-muted);
  font-size: 1rem;
  pointer-events: none;
}

.ui-multi-select__search {
  width: 100%;
  border: 1px solid var(--ms-border);
  border-radius: 10px;
  background: var(--ms-bg);
  color: var(--ms-text);
  padding: 0.55rem 2.2rem 0.55rem 2rem;
  font: inherit;
  font-size: 0.88rem;
}

.ui-multi-select__search:focus {
  outline: none;
  border-color: var(--ms-focus-border);
  box-shadow: 0 0 0 3px var(--ms-focus-ring);
}

.ui-multi-select__search-clear {
  position: absolute;
  top: 50%;
  left: 1.15rem;
  transform: translateY(-50%);
  border: 0;
  background: transparent;
  color: var(--ms-muted);
  width: 24px;
  height: 24px;
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.ui-multi-select__search-clear:hover {
  background: var(--ms-hover);
  color: var(--ms-text);
}

.ui-multi-select__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.35rem 0.75rem 0.55rem;
}

.ui-multi-select__toolbar-btn {
  border: 0;
  background: transparent;
  color: var(--ms-accent);
  font: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  padding: 0.2rem 0.1rem;
}

.ui-multi-select__toolbar-btn:disabled {
  color: var(--ms-muted);
  cursor: not-allowed;
}

.ui-multi-select__list {
  list-style: none;
  margin: 0;
  padding: 0.25rem;
  max-height: 240px;
  overflow-y: auto;
}

.ui-multi-select__option {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.55rem 0.65rem;
  border-radius: 10px;
  cursor: pointer;
  color: var(--ms-text);
  transition: background 0.12s ease;
}

.ui-multi-select__option:hover {
  background: var(--ms-hover);
}

.ui-multi-select__option.selected {
  background: var(--ms-selected-bg);
}

.ui-multi-select__check {
  width: 18px;
  height: 18px;
  border: 1.5px solid var(--ms-check-border);
  border-radius: 10px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: var(--ms-check-bg);
  transition: border-color 0.12s ease, background 0.12s ease;
}

.ui-multi-select__option.selected .ui-multi-select__check {
  border-color: var(--ms-accent);
  background: var(--ms-accent);
  color: #fff;
}

.ui-multi-select__check i {
  font-size: 0.95rem;
  line-height: 1;
}

.ui-multi-select__option-label {
  flex: 1;
  min-width: 0;
  font-size: 0.9rem;
  font-weight: 600;
}

.ui-multi-select__empty {
  padding: 1rem 0.75rem;
  text-align: center;
  color: var(--ms-muted);
  font-size: 0.86rem;
}
</style>
