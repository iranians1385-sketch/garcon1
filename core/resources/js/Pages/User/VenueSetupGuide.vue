<template>
  <div class="setup-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="setup-top">
      <Link :href="route('venues.index')" class="back-link">
        <i class="bx bx-right-arrow-alt"></i>
        مجموعه‌ها
      </Link>
      <div class="setup-top__venue">
        <div v-if="restaurant.logo" class="setup-top__avatar has-logo">
          <img :src="restaurant.logo" alt="" />
        </div>
        <div>
          <h1>{{ labels.title }}</h1>
          <p>{{ restaurant.title }}</p>
        </div>
      </div>
    </header>

    <section class="progress-strip">
      <div class="progress-strip__meta">
        <strong>{{ progress.is_complete ? labels.completeTitle : labels.progressTitle }}</strong>
        <span>{{ formatNumber(progress.percent) }}٪ · {{ formatNumber(progress.completed) }}/{{ formatNumber(progress.total) }} گام اصلی</span>
      </div>
      <div class="progress-strip__bar" role="progressbar" :aria-valuenow="progress.percent" aria-valuemin="0" aria-valuemax="100">
        <div :style="{ width: progress.percent + '%' }"></div>
      </div>
      <div v-if="progress.phases?.length" class="progress-strip__phases">
        <span
          v-for="phase in progress.phases"
          :key="phase.key"
          class="phase-chip"
          :class="{ done: phase.done >= phase.total }"
        >
          {{ phase.title }}
          <b>{{ formatNumber(phase.done) }}/{{ formatNumber(phase.total) }}</b>
        </span>
      </div>
    </section>

    <section v-if="progress.is_complete" class="complete-card">
      <div class="complete-card__icon"><i class="bx bx-party"></i></div>
      <h2>{{ labels.completeTitle }}</h2>
      <p>{{ labels.completeSubtitle }}</p>
      <div class="complete-card__actions">
        <a :href="restaurant.public_url || route('publicView', restaurant.slug)" target="_blank" rel="noopener" class="btn primary">
          <i class="bx bx-link-external"></i>
          {{ labels.openPublic }}
        </a>
        <Link :href="route('venues.index')" class="btn ghost">
          {{ labels.goToPanel }}
        </Link>
      </div>
    </section>

    <section v-else-if="currentStep" class="focus-card">
      <div class="focus-card__kicker">
        <span>{{ labels.currentStep }}</span>
        <span v-if="currentStep.minutes" class="focus-card__time">
          <i class="bx bx-time-five"></i>
          حدود {{ formatNumber(currentStep.minutes) }} {{ labels.minutes }}
        </span>
      </div>
      <div class="focus-card__head">
        <div class="focus-card__icon">
          <i :class="currentStep.icon"></i>
        </div>
        <div>
          <h2>{{ currentStep.title }}</h2>
          <p>{{ currentStep.description }}</p>
        </div>
      </div>
      <p v-if="currentStep.hint" class="focus-card__hint">
        <i class="bx bx-bulb"></i>
        {{ currentStep.hint }}
      </p>
      <p v-if="currentStep.evidence" class="focus-card__evidence">{{ currentStep.evidence }}</p>
      <p v-if="currentStep.blocked_reason" class="focus-card__blocked">
        <i class="bx bx-lock-alt"></i>
        {{ currentStep.blocked_reason }}
      </p>
      <div class="focus-card__actions">
        <component
          :is="isExternal(currentStep) ? 'a' : Link"
          v-if="currentStep.href && !currentStep.locked"
          :href="currentStep.href"
          class="btn primary"
          :target="isExternal(currentStep) ? '_blank' : undefined"
          :rel="isExternal(currentStep) ? 'noopener' : undefined"
          @click="onStepClick(currentStep)"
        >
          <i :class="currentStep.icon"></i>
          {{ currentStep.cta }}
        </component>
        <Link :href="route('venues.index')" class="btn ghost">
          {{ labels.backToList }}
        </Link>
      </div>
    </section>

    <section class="steps-panel">
      <h3>{{ labels.allSteps }}</h3>
      <ol class="steps-timeline">
        <li
          v-for="(setupStep, index) in progress.steps"
          :key="setupStep.key"
          class="timeline-item"
          :data-status="setupStep.status || (setupStep.done ? 'done' : 'upcoming')"
        >
          <span class="timeline-item__marker">
            <i v-if="setupStep.done" class="bx bx-check"></i>
            <i v-else-if="setupStep.locked" class="bx bx-lock-alt"></i>
            <template v-else>{{ formatNumber(index + 1) }}</template>
          </span>
          <div class="timeline-item__body">
            <div class="timeline-item__title">
              <strong>{{ setupStep.title }}</strong>
              <span v-if="setupStep.optional" class="tag">{{ labels.optional }}</span>
              <span v-if="setupStep.status === 'current'" class="tag current">فعلی</span>
              <span v-if="setupStep.done" class="tag done">{{ labels.done }}</span>
            </div>
            <p>{{ setupStep.description }}</p>
            <p v-if="setupStep.evidence" class="timeline-item__evidence">{{ setupStep.evidence }}</p>
            <p v-if="setupStep.blocked_reason" class="timeline-item__blocked">{{ setupStep.blocked_reason }}</p>
            <component
              :is="isExternal(setupStep) ? 'a' : Link"
              v-if="!setupStep.done && setupStep.href && !setupStep.locked"
              :href="setupStep.href"
              class="timeline-item__cta"
              :target="isExternal(setupStep) ? '_blank' : undefined"
              :rel="isExternal(setupStep) ? 'noopener' : undefined"
              @click="onStepClick(setupStep)"
            >
              {{ setupStep.cta }}
              <i class="bx bx-left-arrow-alt"></i>
            </component>
          </div>
        </li>
      </ol>
    </section>
  </div>
</template>

<script>
import AppLayout from '../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { useFlashToast } from '../../composables/useFlashToast';
import { useToast } from '../../composables/useToast';
import UiToastStack from '../../components/ui/UiToastStack.vue';

const props = defineProps({
  restaurant: { type: Object, required: true },
  progress: { type: Object, required: true },
  labels: { type: Object, default: () => ({}) },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);

const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');

const currentStep = computed(() => {
  if (props.progress?.next_step) return props.progress.next_step;
  return (props.progress?.steps || []).find((step) => step.status === 'current') || null;
});

const isExternal = (step) => {
  if (step?.external) return true;
  const href = step?.href;
  if (!href) return false;
  return String(href).startsWith('http://') || String(href).startsWith('https://');
};

const onStepClick = (setupStep) => {
  if (setupStep.key === 'public_preview') {
    fetch(route('venues.setup.preview', props.restaurant.id), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        Accept: 'application/json',
      },
    }).catch(() => {});
  }
};
</script>

<style scoped>
.setup-page {
  --sg-ink: var(--text-main, #1d1d1d);
  --sg-muted: var(--text-muted, #585959);
  --sg-border: var(--panel-border, rgba(0, 0, 0, 0.08));
  --sg-panel: var(--panel-bg, #fff);
  --sg-soft: var(--nav-hover, rgba(0, 0, 0, 0.04));
  --sg-brand: var(--brand-500, #e32652);
  display: grid;
  gap: 1rem;
  max-width: 720px;
  margin: 0 auto;
  padding-bottom: 2rem;
}

.setup-top {
  display: grid;
  gap: 0.75rem;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  width: fit-content;
  color: var(--sg-muted);
  text-decoration: none;
  font-size: 0.8rem;
  font-weight: 700;
}

.setup-top__venue {
  display: flex;
  align-items: center;
  gap: 0.8rem;
}

.setup-top__avatar {
  width: 52px;
  height: 52px;
  display: grid;
  place-items: center;
  border-radius: 14px;
  background: var(--sg-soft);
  border: 1px solid var(--sg-border);
  font-weight: 850;
  overflow: hidden;
}

.setup-top__avatar.has-logo {
  padding: 0;
  background: #fff;
}

.setup-top__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.setup-top__venue h1 {
  margin: 0;
  font-size: 1.2rem;
  color: var(--sg-ink);
}

.setup-top__venue p {
  margin: 0.15rem 0 0;
  font-size: 0.82rem;
  color: var(--sg-muted);
}

.progress-strip {
  padding: 0.95rem 1rem;
  border: 1px solid var(--sg-border);
  border-radius: 14px;
  background: var(--sg-panel);
  display: grid;
  gap: 0.65rem;
}

.progress-strip__meta {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
  align-items: baseline;
}

.progress-strip__meta strong {
  font-size: 0.92rem;
  color: var(--sg-ink);
}

.progress-strip__meta span {
  font-size: 0.74rem;
  color: var(--sg-muted);
}

.progress-strip__bar {
  height: 6px;
  border-radius: 999px;
  background: var(--sg-soft);
  overflow: hidden;
}

.progress-strip__bar > div {
  height: 100%;
  border-radius: inherit;
  background: var(--sg-ink);
  opacity: 0.7;
  transition: width 0.35s ease;
}

.progress-strip__phases {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.phase-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
  background: var(--sg-soft);
  color: var(--sg-muted);
  font-size: 0.7rem;
  font-weight: 700;
}

.phase-chip.done {
  background: rgba(16, 185, 129, 0.12);
  color: #047857;
}

.phase-chip b {
  font-weight: 850;
}

.focus-card,
.complete-card {
  padding: 1.15rem 1.15rem 1.2rem;
  border: 1px solid var(--sg-border);
  border-radius: 16px;
  background: var(--sg-panel);
}

.focus-card {
  border-color: rgba(245, 158, 11, 0.28);
  background:
    linear-gradient(180deg, rgba(245, 158, 11, 0.08), transparent 55%),
    var(--sg-panel);
}

.focus-card__kicker {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.75rem;
  font-size: 0.72rem;
  font-weight: 800;
  color: #b45309;
}

.focus-card__time {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  color: var(--sg-muted);
  font-weight: 700;
}

.focus-card__head {
  display: flex;
  gap: 0.8rem;
  align-items: flex-start;
}

.focus-card__icon {
  width: 44px;
  height: 44px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 12px;
  background: rgba(245, 158, 11, 0.16);
  color: #b45309;
  font-size: 1.25rem;
}

.focus-card__head h2,
.complete-card h2 {
  margin: 0;
  font-size: 1.05rem;
  color: var(--sg-ink);
}

.focus-card__head p,
.complete-card p {
  margin: 0.3rem 0 0;
  font-size: 0.84rem;
  line-height: 1.6;
  color: var(--sg-muted);
}

.focus-card__hint,
.focus-card__blocked,
.focus-card__evidence {
  margin: 0.75rem 0 0;
  font-size: 0.78rem;
  line-height: 1.55;
}

.focus-card__hint {
  display: flex;
  gap: 0.35rem;
  color: var(--sg-ink);
}

.focus-card__evidence {
  color: var(--sg-muted);
}

.focus-card__blocked {
  color: #b45309;
}

.focus-card__actions,
.complete-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-top: 1rem;
}

.complete-card {
  text-align: center;
}

.complete-card__icon {
  width: 56px;
  height: 56px;
  margin: 0 auto 0.75rem;
  display: grid;
  place-items: center;
  border-radius: 16px;
  background: rgba(16, 185, 129, 0.12);
  color: #047857;
  font-size: 1.6rem;
}

.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  min-height: 44px;
  padding: 0.55rem 1rem;
  border-radius: 11px;
  text-decoration: none;
  font-size: 0.84rem;
  font-weight: 750;
}

.btn.primary {
  background: var(--sg-brand);
  color: #fff;
}

.btn.ghost {
  border: 1px solid var(--sg-border);
  color: var(--sg-ink);
  background: transparent;
}

.steps-panel h3 {
  margin: 0 0 0.65rem;
  font-size: 0.9rem;
  color: var(--sg-ink);
}

.steps-timeline {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.55rem;
}

.timeline-item {
  display: flex;
  gap: 0.75rem;
  padding: 0.9rem 0.95rem;
  border: 1px solid var(--sg-border);
  border-radius: 12px;
  background: var(--sg-panel);
}

.timeline-item[data-status='current'] {
  border-color: rgba(245, 158, 11, 0.35);
  background: rgba(245, 158, 11, 0.05);
}

.timeline-item[data-status='done'] {
  opacity: 0.82;
}

.timeline-item[data-status='locked'] {
  opacity: 0.72;
}

.timeline-item__marker {
  width: 30px;
  height: 30px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 9px;
  background: var(--sg-soft);
  color: var(--sg-muted);
  font-size: 0.78rem;
  font-weight: 850;
}

.timeline-item[data-status='done'] .timeline-item__marker {
  background: rgba(16, 185, 129, 0.14);
  color: #047857;
}

.timeline-item[data-status='current'] .timeline-item__marker {
  background: #b45309;
  color: #fff;
}

.timeline-item__body {
  min-width: 0;
  flex: 1;
}

.timeline-item__title {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem;
}

.timeline-item__title strong {
  font-size: 0.88rem;
  color: var(--sg-ink);
}

.tag {
  font-size: 0.62rem;
  font-weight: 750;
  padding: 0.1rem 0.4rem;
  border-radius: 999px;
  background: var(--sg-soft);
  color: var(--sg-muted);
}

.tag.current {
  background: rgba(245, 158, 11, 0.16);
  color: #b45309;
}

.tag.done {
  background: rgba(16, 185, 129, 0.14);
  color: #047857;
}

.timeline-item__body > p {
  margin: 0.25rem 0 0;
  font-size: 0.76rem;
  line-height: 1.55;
  color: var(--sg-muted);
}

.timeline-item__evidence {
  font-weight: 650;
}

.timeline-item__blocked {
  color: #b45309 !important;
}

.timeline-item__cta {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  margin-top: 0.55rem;
  font-size: 0.76rem;
  font-weight: 750;
  color: var(--sg-brand);
  text-decoration: none;
}

@media (max-width: 640px) {
  .focus-card__actions,
  .complete-card__actions {
    flex-direction: column;
  }

  .btn {
    width: 100%;
  }
}
</style>
