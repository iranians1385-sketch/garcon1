<template>
  <div class="flow" @click.stop>
    <div class="rail">
      <div class="fill" :style="{ width: fillPercent }"></div>
      <div class="nodes">
        <button
          v-for="(step, index) in normalized"
          :key="step.step_key"
          type="button"
          class="node"
          :class="nodeClass(index)"
          :disabled="index !== nextIndex || advancing"
          :title="step.title"
          @click="advanceIfNext(index, step)"
        >
          <span class="orb">
            <i v-if="index < currentIndex" class="bx bx-check"></i>
            <span v-else-if="index === currentIndex" class="pulse"></span>
            <i v-else-if="index === nextIndex" class="bx bx-chevron-left"></i>
            <span v-else class="num">{{ index + 1 }}</span>
          </span>
          <span class="label">{{ shortTitle(step.title) }}</span>
        </button>
      </div>
    </div>

    <button
      v-if="nextStep"
      type="button"
      class="advance"
      :disabled="advancing"
      @click="$emit('advance', nextStep)"
    >
      <span class="meta">
        <small>ادامهٔ مسیر</small>
        <strong>{{ nextStep.title }}</strong>
      </span>
      <span class="go">
        <i class="bx bx-left-arrow-alt"></i>
      </span>
    </button>

    <div v-else class="done-pill">
      <i class="bx bx-check-circle"></i>
      تکمیل شد
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  steps: { type: Array, default: () => [] },
  currentStatus: { type: String, default: '' },
  advancing: { type: Boolean, default: false },
});

const emit = defineEmits(['advance']);

const normalized = computed(() => (props.steps || []).filter((s) => s?.step_key));

const currentIndex = computed(() => {
  const idx = normalized.value.findIndex((s) => s.step_key === props.currentStatus);
  return idx;
});

const nextIndex = computed(() => {
  if (!normalized.value.length) return -1;
  if (currentIndex.value < 0) return 0;
  if (currentIndex.value >= normalized.value.length - 1) return -1;
  return currentIndex.value + 1;
});

const nextStep = computed(() => {
  if (nextIndex.value < 0) return null;
  return normalized.value[nextIndex.value] || null;
});

const fillPercent = computed(() => {
  const total = normalized.value.length;
  if (!total) return '0%';
  if (currentIndex.value < 0) return '0%';
  const pct = (currentIndex.value / Math.max(total - 1, 1)) * 100;
  return `${Math.min(100, Math.max(0, pct))}%`;
});

const shortTitle = (title) => {
  const t = String(title || '');
  return t.length > 9 ? `${t.slice(0, 8)}…` : t;
};

const nodeClass = (index) => ({
  done: index < currentIndex.value,
  current: index === currentIndex.value,
  next: index === nextIndex.value,
  future: nextIndex.value >= 0 ? index > nextIndex.value : index > currentIndex.value,
});

const advanceIfNext = (index, step) => {
  if (index === nextIndex.value) emit('advance', step);
};
</script>

<style scoped>
.flow {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: 0.85rem;
  margin-top: 0;
  padding: 0.85rem 0.9rem;
  border-radius: 10px;
  background: rgba(0, 0, 0, 0.22);
  border: 1px solid var(--g-border-soft);
}

.rail {
  position: relative;
  width: 100%;
  min-width: 0;
  padding: 0.1rem 0.1rem 0;
}
.rail::before {
  content: '';
  position: absolute;
  top: 13px;
  right: 16px;
  left: 16px;
  height: 2px;
  border-radius: 10px;
  background: var(--g-border);
}
.fill {
  position: absolute;
  top: 13px;
  right: 16px;
  height: 2px;
  border-radius: 10px;
  background: linear-gradient(270deg, #22c55e 0%, #e32652 100%);
  transition: width 0.35s cubic-bezier(0.22, 1, 0.36, 1);
  max-width: calc(100% - 32px);
}

.nodes {
  position: relative;
  display: flex;
  justify-content: space-between;
  gap: 0.35rem;
  scrollbar-width: none;
}
.nodes::-webkit-scrollbar { display: none; }

.node {
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  gap: 0.35rem;
  border: 0;
  background: transparent;
  color: rgba(255, 255, 255, 0.4);
  padding: 0;
  min-width: 50px;
  cursor: default;
}
.node.next { cursor: pointer; color: #fff; }
.node.current { color: #fff; }
.node.done { color: rgba(255, 255, 255, 0.65); }

.orb {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  border: 1.5px solid var(--g-border);
  background: var(--g-bg-elevated);
  display: grid;
  place-items: center;
  font-size: 0.9rem;
  position: relative;
  z-index: 1;
  transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease, border-color 0.18s ease;
}
.num {
  font-size: 0.68rem;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}
.pulse {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: var(--g-accent);
  box-shadow: 0 0 0 0 rgba(227, 38, 82, 0.45);
  animation: g-pulse 1.6s ease-out infinite;
}
.node.done .orb {
  background: rgba(34, 197, 94, 0.16);
  border-color: rgba(34, 197, 94, 0.5);
  color: var(--g-green);
}
.node.current .orb {
  background: var(--g-accent-soft);
  border-color: var(--g-accent);
  box-shadow: 0 0 0 4px rgba(227, 38, 82, 0.12);
}
.node.next .orb {
  border-color: rgba(227, 38, 82, 0.65);
  color: var(--g-accent);
  background: rgba(227, 38, 82, 0.1);
}
.node.next:hover .orb {
  transform: scale(1.08);
  background: var(--g-accent);
  border-color: var(--g-accent);
  color: #fff;
  box-shadow: 0 0 0 5px var(--g-accent-soft);
}
.label {
  font-size: 0.66rem;
  font-weight: 600;
  max-width: 54px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.advance {
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.55rem;
  border: 0;
  background: linear-gradient(135deg, #e32652 0%, #b81d42 100%);
  color: #fff;
  border-radius: 10px;
  padding: 0.7rem 0.7rem 0.7rem 0.95rem;
  cursor: pointer;
  box-shadow: 0 10px 24px rgba(227, 38, 82, 0.28);
  transition: transform 0.15s ease, filter 0.15s ease;
}
.advance:hover:not(:disabled) {
  transform: translateY(-1px);
  filter: brightness(1.05);
}
.advance:disabled { opacity: 0.55; cursor: wait; }
.meta {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.25;
  text-align: right;
  min-width: 0;
}
.meta small {
  font-size: 0.68rem;
  opacity: 0.8;
  font-weight: 600;
}
.meta strong {
  font-size: 0.95rem;
  font-weight: 700;
  max-width: none;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.go {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.16);
  display: grid;
  place-items: center;
  font-size: 1.2rem;
  flex-shrink: 0;
}

.done-pill {
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  color: var(--g-green);
  background: var(--g-green-soft);
  border-radius: 10px;
  padding: 0.7rem 0.85rem;
  font-size: 0.86rem;
  font-weight: 700;
}

@keyframes g-pulse {
  0% { box-shadow: 0 0 0 0 rgba(227, 38, 82, 0.45); }
  70% { box-shadow: 0 0 0 8px rgba(227, 38, 82, 0); }
  100% { box-shadow: 0 0 0 0 rgba(227, 38, 82, 0); }
}
</style>
