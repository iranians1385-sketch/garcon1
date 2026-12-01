<template>
  <nav class="stepper" aria-label="مراحل ساخت مجموعه">
    <ol :style="{ '--step-cols': steps.length }">
      <li
        v-for="(stepItem, index) in steps"
        :key="stepItem.key"
        :class="{
          active: index === current,
          done: index < current,
          clickable: index < current,
        }"
        @click="index < current && $emit('go', index)"
      >
        <span class="dot">
          <i v-if="index < current" class="bx bx-check"></i>
          <template v-else>{{ formatStep(index + 1) }}</template>
        </span>
        <div class="copy">
          <strong>{{ stepItem.title }}</strong>
          <small>{{ stepItem.subtitle }}</small>
        </div>
      </li>
    </ol>
    <div class="progress-track" aria-hidden="true">
      <div class="progress-fill" :style="{ width: progress + '%' }"></div>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  steps: { type: Array, required: true },
  current: { type: Number, default: 0 },
});

defineEmits(['go']);

const progress = computed(() => {
  if (props.steps.length <= 1) return 100;
  return (props.current / (props.steps.length - 1)) * 100;
});

const formatStep = (value) => Number(value).toLocaleString('fa-IR');
</script>

<style scoped>
.stepper {
  display: grid;
  gap: 0.65rem;
  padding: 1rem 1.1rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
}

ol {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  grid-template-columns: repeat(var(--step-cols, 4), minmax(0, 1fr));
  gap: 0.5rem;
}

li {
  display: flex;
  align-items: flex-start;
  gap: 0.55rem;
  min-width: 0;
  opacity: 0.55;
  transition: opacity 0.18s ease;
}

li.active,
li.done {
  opacity: 1;
}

li.clickable {
  cursor: pointer;
}

.dot {
  width: 32px;
  height: 32px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: var(--nav-hover, #f1f5f9);
  color: var(--text-muted, #64748b);
  font-size: 0.72rem;
  font-weight: 900;
  transition: background 0.18s ease, color 0.18s ease;
}

li.active .dot {
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  box-shadow: 0 6px 16px rgba(201, 31, 71, 0.28);
}

li.done .dot {
  background: #dcfce7;
  color: #047857;
}

.app-shell[data-theme='dark'] li.done .dot {
  background: rgba(16, 185, 129, 0.22);
  color: #6ee7b7;
}

.copy {
  display: grid;
  gap: 0.08rem;
  min-width: 0;
}

strong {
  font-size: 0.72rem;
  line-height: 1.45;
}

small {
  color: var(--text-muted, #64748b);
  font-size: 0.58rem;
  line-height: 1.5;
}

.progress-track {
  height: 4px;
  border-radius: 10px;
  background: var(--panel-border, #e2e8f0);
  overflow: hidden;
}

.progress-fill {
  height: 100%;
  border-radius: 10px;
  background: linear-gradient(90deg, #e83d64, #e32652);
  transition: width 0.25s ease;
}

@media (max-width: 760px) {
  ol {
    grid-template-columns: repeat(var(--step-cols, 4), minmax(72px, 1fr));
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    scrollbar-width: none;
    padding-bottom: 0.15rem;
  }

  ol::-webkit-scrollbar {
    display: none;
  }

  li {
    scroll-snap-align: start;
    flex-direction: column;
    align-items: center;
    text-align: center;
  }

  .copy strong {
    font-size: 0.65rem;
  }

  .copy small {
    display: none;
  }
}
</style>
