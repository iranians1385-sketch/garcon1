<template>
  <div class="order-journey-timeline">
    <div class="timeline-track">
      <div
        v-for="(step, index) in journey.steps"
        :key="step.step_key"
        class="timeline-item"
        :class="{
          'is-completed': isStepCompleted(index),
          'is-current': isCurrentStep(index),
          'is-upcoming': isUpcomingStep(index),
          'is-clickable': clickable && !isCurrentStep(index),
          'is-loading': loadingStepKey === step.step_key,
        }"
        :aria-disabled="!clickable || isCurrentStep(index) || loadingStepKey"
        role="button"
        tabindex="0"
        @click="handleStepClick(step, index)"
        @keydown.enter.prevent="handleStepClick(step, index)"
        @keydown.space.prevent="handleStepClick(step, index)"
      >
        <div class="timeline-node">
          <span v-if="loadingStepKey === step.step_key" class="mini-spinner"></span>
          <i v-else-if="isStepCompleted(index)" class="bx bx-check"></i>
          <span v-else-if="isCurrentStep(index)" class="pulse"></span>
          <span v-else></span>
        </div>

        <div class="timeline-content">
          <div class="step-info">
            <strong class="step-label">{{ step.title }}</strong>
            <p v-if="isCurrentStep(index) && step.customer_text" class="step-text">{{ step.customer_text }}</p>
          </div>

          <div v-if="step.notify_on_enter" :class="['notification-badge', notificationStatus(index)]" :title="notificationStatusTitle(index)">
            <i class="bx bx-mobile-alt"></i>
            <span>{{ notificationStatusLabel(index) }}</span>
          </div>
        </div>

        <div v-if="index < journey.steps.length - 1" class="timeline-connector"></div>
      </div>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';

export default {
  name: 'OrderJourneyTimeline',
  props: {
    journey: {
      type: Object,
      required: true,
      validator: (obj) => obj.steps && Array.isArray(obj.steps),
    },
    currentStatus: {
      type: String,
      required: true,
    },
    notificationsSent: {
      type: Array,
      default: () => [],
    },
    clickable: {
      type: Boolean,
      default: false,
    },
    loadingStepKey: {
      type: String,
      default: '',
    },
  },
  emits: ['step-click'],
  setup(props, { emit }) {
    const currentStepIndex = computed(() => {
      return (props.journey.steps || []).findIndex((step) => step.step_key === props.currentStatus);
    });

    const isStepCompleted = (index) => {
      return index < currentStepIndex.value;
    };

    const isCurrentStep = (index) => {
      return index === currentStepIndex.value;
    };

    const isUpcomingStep = (index) => {
      return index > currentStepIndex.value;
    };

    const notificationStatus = (index) => {
      const step = props.journey.steps[index];
      if (!step?.notify_on_enter) return '';
      if (props.notificationsSent.includes(step.step_key)) return 'sent';
      if (isStepCompleted(index)) return 'sent';
      if (isCurrentStep(index)) return 'active';
      return 'upcoming';
    };

    const notificationStatusLabel = (index) => {
      const status = notificationStatus(index);
      if (status === 'sent') return 'پیامک فعال / ارسال شده';
      if (status === 'active') return 'پیامک در این مرحله';
      return 'پیامک آتی';
    };

    const notificationStatusTitle = (index) => {
      const status = notificationStatus(index);
      if (status === 'sent') return 'برای این مرحله ارسال پیامک فعال است';
      if (status === 'active') return 'با تغییر به این مرحله می‌توان پیامک ارسال کرد';
      return 'پیامک برای مراحل بعدی';
    };

    const handleStepClick = (step, index) => {
      if (!props.clickable || props.loadingStepKey || isCurrentStep(index)) {
        return;
      }
      emit('step-click', step);
    };

    return {
      currentStepIndex,
      isStepCompleted,
      isCurrentStep,
      isUpcomingStep,
      notificationStatus,
      notificationStatusLabel,
      notificationStatusTitle,
      handleStepClick,
    };
  },
};
</script>

<style scoped>
.order-journey-timeline {
  width: 100%;
}

.timeline-track {
  display: grid;
  gap: 0;
}

.timeline-item {
  display: grid;
  grid-template-columns: 40px 1fr auto;
  gap: 1rem;
  align-items: flex-start;
  padding: 0.8rem 0;
  position: relative;
  border: 0;
  border-radius: 10px;
  background: transparent;
  text-align: right;
  width: 100%;
}

.timeline-item.is-clickable {
  cursor: pointer;
}

.timeline-item.is-clickable:hover {
  background: var(--btn-soft-bg, #f8fafc);
}

.timeline-item.is-clickable:focus-visible {
  outline: 2px solid var(--brand-500, #e32652);
  outline-offset: 2px;
}

.timeline-item.is-loading {
  cursor: wait;
  opacity: 0.78;
}

.timeline-node {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: var(--panel-bg, #f8fafc);
  border: 2px solid var(--panel-border, #e2e8f0);
  color: var(--text-muted, #64748b);
  font-weight: 700;
  font-size: 1.1rem;
  flex-shrink: 0;
  position: relative;
  z-index: 2;
}

.timeline-item.is-completed .timeline-node {
  background: rgba(34, 197, 94, 0.1);
  border-color: #22c55e;
  color: #22c55e;
}

.timeline-item.is-current .timeline-node {
  background: rgba(227, 38, 82, 0.1);
  border-color: #e32652;
  color: #e32652;
  box-shadow: 0 0 0 6px rgba(227, 38, 82, 0.08);
}

.timeline-item.is-upcoming .timeline-node {
  background: var(--panel-bg, #f8fafc);
  border-color: var(--panel-border, #cbd5e1);
  color: var(--text-muted, #94a3b8);
}

.pulse {
  display: inline-block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #e32652;
  animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}

.mini-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(227, 38, 82, 0.25);
  border-top-color: #e32652;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.5;
  }
}

.timeline-content {
  display: grid;
  gap: 0.5rem;
  padding-top: 0.2rem;
  min-width: 0;
}

.step-info {
  display: grid;
  gap: 0.25rem;
}

.step-label {
  display: block;
  font-size: 0.95rem;
  color: var(--text-main, #0f172a);
  line-height: 1.3;
}

.timeline-item.is-upcoming .step-label {
  color: var(--text-muted, #94a3b8);
}

.step-text {
  margin: 0;
  font-size: 0.85rem;
  color: var(--text-muted, #64748b);
  line-height: 1.4;
  font-style: italic;
}

.notification-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.65rem;
  border-radius: 10px;
  font-size: 0.75rem;
  white-space: nowrap;
  font-weight: 600;
}

.notification-badge i {
  font-size: 0.9rem;
}

.notification-badge.sent {
  background: rgba(34, 197, 94, 0.12);
  color: #16a34a;
}

.notification-badge.pending,
.notification-badge.active {
  background: rgba(244, 114, 182, 0.12);
  color: #db2777;
}

.notification-badge.upcoming {
  background: rgba(148, 163, 184, 0.08);
  color: #64748b;
}

.timeline-connector {
  position: absolute;
  right: 19px;
  top: 52px;
  width: 2px;
  height: calc(100% + 0.8rem);
  background: linear-gradient(
    to bottom,
    var(--panel-border, #e2e8f0) 0%,
    var(--panel-border, #e2e8f0) 60%,
    transparent 100%
  );
  z-index: 1;
}

.timeline-item.is-completed .timeline-connector {
  background: linear-gradient(
    to bottom,
    rgba(34, 197, 94, 0.3) 0%,
    rgba(34, 197, 94, 0.3) 60%,
    transparent 100%
  );
}

.timeline-item.is-current .timeline-connector {
  background: linear-gradient(
    to bottom,
    rgba(227, 38, 82, 0.3) 0%,
    rgba(227, 38, 82, 0.3) 60%,
    transparent 100%
  );
}

.timeline-item:last-child .timeline-connector {
  display: none;
}

.app-shell[data-theme='dark'] .timeline-node {
  background: var(--panel-bg, #1a1a1e);
  border-color: var(--panel-border, #2c2f37);
  color: var(--text-muted, #94a3b8);
}

.app-shell[data-theme='dark'] .timeline-item.is-completed .timeline-node {
  background: rgba(74, 222, 128, 0.12);
  border-color: #4ade80;
  color: #4ade80;
}

.app-shell[data-theme='dark'] .timeline-item.is-current .timeline-node {
  background: rgba(227, 38, 82, 0.12);
  border-color: #e32652;
  color: #e32652;
  box-shadow: 0 0 0 6px rgba(227, 38, 82, 0.1);
}

.app-shell[data-theme='dark'] .pulse {
  background: #e32652;
}

.app-shell[data-theme='dark'] .notification-badge.sent {
  background: rgba(74, 222, 128, 0.12);
  color: #4ade80;
}

.app-shell[data-theme='dark'] .notification-badge.active,
.app-shell[data-theme='dark'] .notification-badge.pending {
  background: rgba(244, 114, 182, 0.15);
  color: #f472b6;
}
</style>
