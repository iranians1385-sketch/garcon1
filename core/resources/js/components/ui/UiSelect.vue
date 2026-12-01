<template>
  <div
    ref="root"
    class="ui-select"
    :class="[rootClass, { open: isOpen, invalid, disabled: isDisabled }]"
  >
    <select
      v-if="nativeRequired"
      class="ui-select__native"
      tabindex="-1"
      aria-hidden="true"
      :value="modelValue"
      :required="nativeRequired"
      :name="nativeName"
    >
      <slot />
    </select>

    <button
      ref="control"
      type="button"
      class="ui-select__control"
      :disabled="isDisabled"
      :aria-expanded="isOpen"
      aria-haspopup="listbox"
      :aria-invalid="invalid || undefined"
      @click="toggleOpen"
      @keydown="onControlKeydown"
    >
      <span
        class="ui-select__value"
        :class="{ 'is-placeholder': !selectedOption }"
      >
        {{ displayLabel }}
      </span>
      <i class="bx bx-chevron-down ui-select__chevron" aria-hidden="true"></i>
    </button>

    <Teleport to="body">
      <Transition name="ui-select-drop">
        <ul
          v-if="isOpen"
          ref="dropdown"
          class="ui-select__dropdown ui-select__dropdown--teleported"
          :style="dropdownStyle"
          role="listbox"
          :aria-activedescendant="activeOptionId"
          @keydown="onListKeydown"
        >
          <li
            v-for="(option, index) in resolvedOptions"
            :id="optionId(index)"
            :key="option.value"
            role="option"
            class="ui-select__option"
            :class="{
              selected: isSelected(option.value),
              active: activeIndex === index,
              disabled: option.disabled,
            }"
            :aria-selected="isSelected(option.value)"
            :aria-disabled="option.disabled || undefined"
            @click.stop="selectOption(option)"
            @mouseenter="activeIndex = index"
          >
            <span class="ui-select__check" aria-hidden="true">
              <i v-if="isSelected(option.value)" class="bx bx-check"></i>
            </span>
            <span class="ui-select__option-label">{{ option.label }}</span>
          </li>
        </ul>
      </Transition>
    </Teleport>
  </div>
</template>

<script>
import { Fragment } from 'vue';

export default {
  name: 'UiSelect',
  inheritAttrs: false,
  emits: ['update:modelValue', 'change'],
  props: {
    modelValue: {
      type: [String, Number],
      default: '',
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
      default: '',
    },
  },
  data() {
    return {
      isOpen: false,
      activeIndex: -1,
      dropdownStyle: {},
      instanceId: `ui-select-${Math.random().toString(36).slice(2, 9)}`,
    };
  },
  computed: {
    rootClass() {
      return this.$attrs.class;
    },
    nativeRequired() {
      return this.$attrs.required === '' || this.$attrs.required === true;
    },
    nativeName() {
      return this.$attrs.name || undefined;
    },
    isDisabled() {
      return this.disabled || this.$attrs.disabled === '' || this.$attrs.disabled === true;
    },
    resolvedOptions() {
      if (this.options.length) {
        return this.options.map((option) => ({
          value: this.normalizeValue(option.value),
          label: String(option.label ?? option.value ?? ''),
          disabled: Boolean(option.disabled),
        }));
      }

      return this.parseSlotOptions();
    },
    selectedOption() {
      const normalized = this.normalizeValue(this.modelValue);
      return this.resolvedOptions.find((option) => option.value === normalized) || null;
    },
    displayLabel() {
      if (this.selectedOption) {
        return this.selectedOption.label;
      }

      const placeholderOption = this.resolvedOptions.find(
        (option) => option.value === '' || option.value === null || option.value === undefined
      );
      if (placeholderOption) {
        return placeholderOption.label;
      }

      return this.placeholder || 'انتخاب کنید...';
    },
    activeOptionId() {
      if (this.activeIndex < 0) {
        return undefined;
      }
      return this.optionId(this.activeIndex);
    },
  },
  watch: {
    isOpen(open) {
      if (open) {
        const selectedIndex = this.resolvedOptions.findIndex((option) =>
          this.isSelected(option.value)
        );
        this.activeIndex = selectedIndex >= 0 ? selectedIndex : 0;
        this.$nextTick(() => {
          this.updateDropdownPosition();
          window.addEventListener('scroll', this.updateDropdownPosition, true);
          window.addEventListener('resize', this.updateDropdownPosition, { passive: true });
        });
        return;
      }
      this.activeIndex = -1;
      this.dropdownStyle = {};
      window.removeEventListener('scroll', this.updateDropdownPosition, true);
      window.removeEventListener('resize', this.updateDropdownPosition);
    },
  },
  mounted() {
    document.addEventListener('click', this.onDocumentClick);
    document.addEventListener('keydown', this.onDocumentKeydown);
  },
  beforeUnmount() {
    document.removeEventListener('click', this.onDocumentClick);
    document.removeEventListener('keydown', this.onDocumentKeydown);
    window.removeEventListener('scroll', this.updateDropdownPosition, true);
    window.removeEventListener('resize', this.updateDropdownPosition);
  },
  methods: {
    updateDropdownPosition() {
      const control = this.$refs.control;
      const root = this.$refs.root;
      if (!control || !root || !this.isOpen) {
        return;
      }

      const rect = control.getBoundingClientRect();
      const gap = 6;
      const preferredHeight = 260;
      const viewportHeight = window.innerHeight;
      const spaceBelow = viewportHeight - rect.bottom - gap;
      const spaceAbove = rect.top - gap;
      const openUpward = spaceBelow < 160 && spaceAbove > spaceBelow;
      const maxHeight = Math.max(120, Math.min(preferredHeight, openUpward ? spaceAbove : spaceBelow));

      const rootStyles = getComputedStyle(root);
      const themeVars = {};
      [
        '--sel-border',
        '--sel-dropdown-bg',
        '--sel-text',
        '--sel-muted',
        '--sel-hover',
        '--sel-selected-bg',
        '--sel-active-bg',
        '--sel-shadow',
        '--sel-accent',
        '--sel-check-border',
        '--sel-bg',
      ].forEach((name) => {
        const value = rootStyles.getPropertyValue(name).trim();
        if (value) {
          themeVars[name] = value;
        }
      });

      this.dropdownStyle = {
        ...themeVars,
        left: `${rect.left}px`,
        width: `${rect.width}px`,
        maxHeight: `${maxHeight}px`,
        ...(openUpward
          ? { bottom: `${viewportHeight - rect.top + gap}px`, top: 'auto' }
          : { top: `${rect.bottom + gap}px`, bottom: 'auto' }),
      };
    },
    optionId(index) {
      return `${this.instanceId}-option-${index}`;
    },
    normalizeValue(value) {
      if (value === '' || value === null || value === undefined) {
        return '';
      }
      const numeric = Number(value);
      return Number.isNaN(numeric) ? value : numeric;
    },
    extractVNodeText(nodes) {
      if (nodes == null || nodes === false) {
        return '';
      }
      if (typeof nodes === 'string' || typeof nodes === 'number') {
        return String(nodes);
      }
      if (Array.isArray(nodes)) {
        return nodes.map((node) => this.extractVNodeText(node)).join('');
      }

      const node = nodes;

      if (node.type === Fragment) {
        return this.extractVNodeText(node.children);
      }

      if (typeof node.type === 'symbol') {
        if (node.children != null && typeof node.children !== 'object') {
          return String(node.children);
        }
        if (Array.isArray(node.children)) {
          return this.extractVNodeText(node.children);
        }
      }

      if (typeof node.children === 'string' || typeof node.children === 'number') {
        return String(node.children);
      }

      if (Array.isArray(node.children)) {
        return this.extractVNodeText(node.children);
      }

      if (node.children && typeof node.children.default === 'function') {
        return this.extractVNodeText(node.children.default());
      }

      return '';
    },
    parseSlotOptions() {
      const slotNodes = this.$slots.default?.() || [];
      const options = [];

      const walk = (nodes) => {
        nodes.forEach((node) => {
          if (!node) {
            return;
          }

          if (node.type === Fragment) {
            walk(node.children);
            return;
          }

          if (node.type === 'option' || node.type === 'Option') {
            const value = node.props?.value;
            const label = this.extractVNodeText(node) || String(value ?? '');
            options.push({
              value: this.normalizeValue(value),
              label: String(label),
              disabled: node.props?.disabled === '' || node.props?.disabled === true,
            });
            return;
          }

          if (Array.isArray(node.children)) {
            walk(node.children);
            return;
          }

          if (node.children && typeof node.children.default === 'function') {
            walk(node.children.default());
          }
        });
      };

      walk(slotNodes);
      return options;
    },
    isSelected(value) {
      return this.normalizeValue(value) === this.normalizeValue(this.modelValue);
    },
    emitValue(value) {
      const normalized = this.normalizeValue(value);
      if (normalized === this.normalizeValue(this.modelValue)) {
        return;
      }
      this.$emit('update:modelValue', normalized);
      this.$emit('change', normalized);
    },
    selectOption(option) {
      if (option.disabled) {
        return;
      }
      this.emitValue(option.value);
      this.close();
    },
    open() {
      if (this.isDisabled) {
        return;
      }
      this.isOpen = true;
    },
    close() {
      this.isOpen = false;
    },
    toggleOpen() {
      if (this.isOpen) {
        this.close();
        return;
      }
      this.open();
    },
    moveActive(step) {
      const options = this.resolvedOptions;
      if (!options.length) {
        return;
      }

      let next = this.activeIndex;
      for (let i = 0; i < options.length; i += 1) {
        next = (next + step + options.length) % options.length;
        if (!options[next].disabled) {
          this.activeIndex = next;
          break;
        }
      }
    },
    onControlKeydown(event) {
      if (this.isDisabled) {
        return;
      }

      if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        if (!this.isOpen) {
          this.open();
        }
      }
    },
    onListKeydown(event) {
      if (event.key === 'ArrowDown') {
        event.preventDefault();
        this.moveActive(1);
        return;
      }
      if (event.key === 'ArrowUp') {
        event.preventDefault();
        this.moveActive(-1);
        return;
      }
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        const option = this.resolvedOptions[this.activeIndex];
        if (option) {
          this.selectOption(option);
        }
        return;
      }
      if (event.key === 'Escape') {
        event.preventDefault();
        this.close();
      }
    },
    onDocumentClick(event) {
      if (!this.isOpen) {
        return;
      }
      const root = this.$refs.root;
      const dropdown = this.$refs.dropdown;
      if (root?.contains(event.target) || dropdown?.contains(event.target)) {
        return;
      }
      this.close();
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
.ui-select.open {
  z-index: 200;
}

.ui-select {
  --sel-bg: var(--input-bg, var(--btn-bg, #fff));
  --sel-border: var(--panel-border, #cbd5e1);
  --sel-border-hover: var(--btn-border, #94a3b8);
  --sel-text: var(--text-main, #0f172a);
  --sel-muted: var(--text-muted, #94a3b8);
  --sel-dropdown-bg: var(--dropdown-bg, var(--panel-bg, #fff));
  --sel-hover: var(--nav-hover, #f8fafc);
  --sel-selected-bg: color-mix(in srgb, var(--brand-soft, rgba(227, 38, 82, 0.12)) 72%, var(--sel-bg));
  --sel-active-bg: color-mix(in srgb, var(--sel-hover) 88%, var(--brand-soft, rgba(227, 38, 82, 0.12)) 12%);
  --sel-shadow: var(--shadow-strong, 0 16px 40px rgba(15, 23, 42, 0.12));
  --sel-focus-border: var(--brand-500, #e32652);
  --sel-focus-ring: var(--ring-soft, rgba(227, 38, 82, 0.15));
  --sel-accent: var(--brand-600, #e83d64);
  --sel-check-border: var(--btn-border, var(--panel-border, #cbd5e1));
  --sel-divider: color-mix(in srgb, var(--panel-border, #e2e8f0) 72%, transparent);

  position: relative;
  width: 100%;
}

.ui-select__native {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
  clip: rect(0, 0, 0, 0);
}

.ui-select__control {
  width: 100%;
  min-height: 46px;
  border: 1px solid var(--sel-border);
  border-radius: 10px;
  background: var(--sel-bg);
  color: var(--sel-text);
  padding: 0.6rem 0.75rem;
  font: inherit;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  cursor: pointer;
  text-align: right;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
}

.ui-select__control:hover:not(:disabled) {
  border-color: var(--sel-border-hover);
}

.ui-select.open .ui-select__control,
.ui-select__control:focus-visible {
  outline: none;
  border-color: var(--sel-focus-border);
  box-shadow: 0 0 0 3px var(--sel-focus-ring);
}

.ui-select.invalid .ui-select__control {
  border-color: #ef4444;
}

.ui-select.invalid.open .ui-select__control,
.ui-select.invalid .ui-select__control:focus-visible {
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.12);
}

.ui-select.disabled .ui-select__control {
  opacity: 0.7;
  cursor: not-allowed;
}

.ui-select__value {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 0.92rem;
  font-weight: 600;
}

.ui-select__value.is-placeholder {
  color: var(--sel-muted);
  font-weight: 500;
}

.ui-select__chevron {
  font-size: 1.2rem;
  color: var(--sel-muted);
  flex-shrink: 0;
  transition: transform 0.2s ease, color 0.15s ease;
}

.ui-select.open .ui-select__chevron {
  transform: rotate(180deg);
  color: var(--sel-accent);
}

.ui-select__dropdown {
  list-style: none;
  margin: 0;
  padding: 0.35rem;
  overflow-y: auto;
  border: 1px solid var(--sel-border, var(--panel-border, #cbd5e1));
  border-radius: 10px;
  background: var(--sel-dropdown-bg, var(--dropdown-bg, #fff));
  box-shadow: var(--sel-shadow, 0 16px 40px rgba(15, 23, 42, 0.12));
  backdrop-filter: blur(10px);
  color: var(--sel-text, var(--text-main, #0f172a));
}

.ui-select__dropdown--teleported {
  position: fixed;
  /* Above panel-modal-overlay (1200) and UiConfirmModal (1300); below admin-progress. */
  z-index: 1600;
}

.ui-select__dropdown::-webkit-scrollbar {
  width: 6px;
}

.ui-select__dropdown::-webkit-scrollbar-thumb {
  border-radius: 10px;
  background: color-mix(in srgb, var(--sel-muted) 45%, transparent);
}

.ui-select__option {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.58rem 0.65rem;
  cursor: pointer;
  color: var(--sel-text, var(--text-main, #0f172a));
  transition: background 0.12s ease, color 0.12s ease;
}

.ui-select__option:hover,
.ui-select__option.active {
  background: var(--sel-active-bg, #f8fafc);
}

.ui-select__option.selected {
  background: var(--sel-selected-bg, rgba(227, 38, 82, 0.12));
}

.ui-select__option.disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.ui-select__check {
  width: 18px;
  height: 18px;
  border: 1.5px solid var(--sel-check-border, #cbd5e1);
  border-radius: 50%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  background: var(--sel-bg, #fff);
  transition: border-color 0.12s ease, background 0.12s ease, color 0.12s ease;
}

.ui-select__option.selected .ui-select__check {
  border-color: var(--sel-accent, #e32652);
  background: var(--sel-accent, #e32652);
  color: #fff;
}

.ui-select__check i {
  font-size: 0.95rem;
  line-height: 1;
}

.ui-select__option-label {
  flex: 1;
  min-width: 0;
  font-size: 0.9rem;
  font-weight: 600;
}

.ui-select-drop-enter-active,
.ui-select-drop-leave-active {
  transition: opacity 0.16s ease, transform 0.16s ease;
  transform-origin: top center;
}

.ui-select-drop-enter-from,
.ui-select-drop-leave-to {
  opacity: 0;
  transform: translateY(-6px) scale(0.98);
}
</style>
