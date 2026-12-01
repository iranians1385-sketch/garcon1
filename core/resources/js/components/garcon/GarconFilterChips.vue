<template>
  <div class="g-chips-wrap">
    <div class="g-chips" role="tablist">
      <button
        v-for="chip in chips"
        :key="chip.id"
        type="button"
        class="g-chip"
        role="tab"
        :aria-selected="modelValue === chip.id"
        :class="{ active: modelValue === chip.id, alert: chip.id === 'delayed' }"
        @click="$emit('update:modelValue', chip.id)"
      >
        {{ chip.label }}
        <span v-if="chip.count != null">{{ chip.count }}</span>
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: 'all' },
  chips: { type: Array, default: () => [] },
});

defineEmits(['update:modelValue']);
</script>

<style scoped>
.g-chips-wrap {
  margin: 0 -0.15rem 0.85rem;
  padding-bottom: 0.75rem;
  border-bottom: 1px solid var(--g-border-soft);
}
.g-chips {
  display: flex;
  flex-wrap: nowrap;
  gap: 0.4rem;
  overflow-x: auto;
  overflow-y: hidden;
  -webkit-overflow-scrolling: touch;
  touch-action: pan-x pan-y;
  scrollbar-width: thin;
  scrollbar-color: rgba(255, 255, 255, 0.18) transparent;
  padding: 0.1rem 0.15rem 0.35rem;
  scroll-snap-type: x proximity;
}
.g-chips::-webkit-scrollbar {
  height: 4px;
}
.g-chips::-webkit-scrollbar-track {
  background: transparent;
}
.g-chips::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.18);
  border-radius: 10px;
}
.g-chips::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.28);
}
.g-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  flex: 0 0 auto;
  border: 1px solid transparent;
  background: var(--g-surface-hover);
  color: var(--g-muted);
  border-radius: 10px;
  padding: 0.4rem 0.75rem;
  font-size: 0.82rem;
  font-weight: 500;
  cursor: pointer;
  white-space: nowrap;
  scroll-snap-align: start;
}
.g-chip span {
  color: var(--g-subtle);
  font-size: 0.72rem;
}
.g-chip:hover {
  color: var(--g-text);
  background: var(--g-card-hover);
}
.g-chip.active {
  background: var(--g-accent);
  color: #fff;
  border-color: transparent;
}
.g-chip.active span { color: rgba(255, 255, 255, 0.8); }
.g-chip.alert:not(.active) {
  color: #e32652;
  background: rgba(227, 38, 82, 0.12);
  border-color: rgba(227, 38, 82, 0.55);
}
.g-chip.alert:not(.active) span {
  color: #e32652;
}
.g-chip.alert.active {
  background: #e32652;
  border-color: #e32652;
  color: #fff;
}
</style>
