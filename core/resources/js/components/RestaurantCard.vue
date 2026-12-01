<template>
  <article class="venue-card" :data-status="isReady ? 'ready' : 'setup'">
    <header class="venue-card__head">
      <div class="venue-card__identity">
        <div v-if="restaurant.logo" class="venue-card__avatar has-logo">
          <img :src="restaurant.logo" :alt="restaurant.title" loading="lazy" />
        </div>
        <div class="venue-card__titles">
          <h2>{{ restaurant.title }}</h2>
          <p class="venue-card__meta">
            <span><i class="bx bx-scan"></i> {{ formatNumber(restaurant.scans_count) }} {{ labels.scans }}</span>
            <span class="dot" aria-hidden="true">·</span>
            <span><i class="bx bx-calendar"></i> {{ restaurant.created_at_human }}</span>
          </p>
        </div>
      </div>

      <span class="status-badge" :class="isReady ? 'is-ready' : 'is-setup'">
        <i :class="isReady ? 'bx bx-check-circle' : 'bx bx-loader-circle'"></i>
        {{ isReady ? (labels.ready || 'آماده') : (labels.setupInProgress || 'در حال راه‌اندازی') }}
      </span>
    </header>

    <nav class="venue-card__actions" aria-label="دسترسی‌های مجموعه">
      <Link
        v-if="access.menu"
        :href="route('venues.menu', restaurant.id)"
        class="action-tile action-tile--menu"
      >
        <i class="bx bx-food-menu"></i>
        <span>{{ labels.menus }}</span>
      </Link>
      <a
        v-if="access.qr"
        :href="route('venues.qrbuilder', restaurant.id)"
        target="_blank"
        rel="noopener"
        class="action-tile action-tile--qr"
      >
        <i class="bx bx-qr"></i>
        <span>{{ labels.qrCode }}</span>
      </a>
      <a
        :href="publicLink"
        target="_blank"
        rel="noopener"
        class="action-tile action-tile--live"
      >
        <i class="bx bx-link-external"></i>
        <span>{{ labels.publicView }}</span>
      </a>
      <Link
        v-if="access.edit"
        :href="route('venues.edit', restaurant.id)"
        class="action-tile action-tile--edit"
      >
        <i class="bx bx-edit-alt"></i>
        <span>{{ labels.edit }}</span>
      </Link>
      <Link
        v-if="access.journeys"
        :href="route('venues.journeys', restaurant.id)"
        class="action-tile action-tile--flow"
      >
        <i class="bx bx-shuffle"></i>
        <span>{{ labels.orderWorkflow }}</span>
      </Link>
      <Link
        v-if="access.seating"
        :href="route('venues.seating', restaurant.id)"
        class="action-tile action-tile--seat"
      >
        <i class="bx bx-grid-alt"></i>
        <span>{{ labels.seating || 'کنترل میز' }}</span>
      </Link>
      <Link
        v-if="canUseWhatsapp"
        :href="route('venues.whatsappOrdering', restaurant.id)"
        class="action-tile action-tile--wa"
      >
        <i class="bx bxl-whatsapp"></i>
        <span>{{ labels.whatsappOrdering }}</span>
      </Link>
      <Link
        v-if="!isReady"
        :href="setupHref"
        class="action-tile action-tile--guide"
      >
        <i class="bx bx-map-alt"></i>
        <span>{{ labels.viewGuide || 'راهنمای راه‌اندازی' }}</span>
      </Link>
      <button
        v-if="access.delete"
        type="button"
        class="action-tile action-tile--danger"
        @click="handleDelete"
      >
        <i class="bx bx-trash"></i>
        <span>{{ labels.delete }}</span>
      </button>
    </nav>

    <section v-if="showNextStep" class="setup-row">
      <div class="setup-row__text">
        <span class="setup-row__kicker">
          گام بعدی · {{ formatNumber(progress.completed) }}/{{ formatNumber(progress.total) }}
          <template v-if="nextStep.minutes"> · حدود {{ formatNumber(nextStep.minutes) }} دقیقه</template>
        </span>
        <strong>{{ nextStep.title }}</strong>
        <p>{{ nextStep.hint || nextStep.description || nextStep.title }}</p>
        <p v-if="nextStep.evidence" class="setup-row__evidence">{{ nextStep.evidence }}</p>
      </div>
      <div class="setup-row__side">
        <div class="setup-row__bar" role="progressbar" :aria-valuenow="progress.percent" aria-valuemin="0" aria-valuemax="100">
          <div :style="{ width: progress.percent + '%' }"></div>
        </div>
        <component
          :is="isExternalStep(nextStep) ? 'a' : Link"
          v-if="nextStep.href && !nextStep.locked"
          :href="nextStep.href"
          class="setup-row__cta"
          :target="isExternalStep(nextStep) ? '_blank' : undefined"
          :rel="isExternalStep(nextStep) ? 'noopener' : undefined"
          @click="onNextStepClick"
        >
          {{ nextStep.cta }}
          <i class="bx bx-left-arrow-alt"></i>
        </component>
        <Link v-else :href="setupHref" class="setup-row__cta">
          راهنمای راه‌اندازی
          <i class="bx bx-left-arrow-alt"></i>
        </Link>
      </div>
    </section>
  </article>
</template>

<script>
import { computed } from 'vue';
import { Link } from '@inertiajs/inertia-vue3';

export default {
  name: 'RestaurantCard',
  components: {
    Link,
  },
  props: {
    restaurant: {
      type: Object,
      required: true,
    },
    labels: {
      type: Object,
      required: true,
    },
    canUseWhatsapp: {
      type: Boolean,
      default: false,
    },
    access: {
      type: Object,
      default: () => ({
        menu: false,
        qr: false,
        edit: false,
        journeys: false,
        seating: false,
        delete: false,
      }),
    },
    route: {
      type: Function,
      required: true,
    },
  },
  emits: ['delete'],
  setup(props, { emit }) {
    const publicLink = computed(() => props.route('publicView', props.restaurant.slug));
    const progress = computed(() => props.restaurant.setup_progress || {});
    const isReady = computed(() => !!progress.value.is_complete);
    const nextStep = computed(() => progress.value.next_step || null);
    const showNextStep = computed(() => !isReady.value && !!nextStep.value?.href);
    const setupHref = computed(() => props.route('venues.setup', props.restaurant.id));

    const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');

    const isExternalHref = (href) => {
      if (!href) return false;
      return String(href).startsWith('http://') || String(href).startsWith('https://');
    };

    const isExternalStep = (step) => {
      if (!step) return false;
      if (step.external) return true;
      return isExternalHref(step.href);
    };

    const onNextStepClick = () => {
      if (nextStep.value?.key === 'public_preview') {
        fetch(props.route('venues.setup.preview', props.restaurant.id), {
          method: 'POST',
          headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            Accept: 'application/json',
          },
        }).catch(() => {});
      }
    };

    const handleDelete = () => {
      emit('delete', props.restaurant.id);
    };

    return {
      publicLink,
      progress,
      isReady,
      nextStep,
      showNextStep,
      setupHref,
      formatNumber,
      isExternalHref,
      isExternalStep,
      onNextStepClick,
      handleDelete,
    };
  },
};
</script>

<style scoped>
.venue-card {
  --vc-ink: var(--text-main, #1d1d1d);
  --vc-muted: var(--text-muted, #585959);
  --vc-border: var(--panel-border, rgba(0, 0, 0, 0.08));
  --vc-panel: var(--panel-bg, #fff);
  --vc-soft: var(--nav-hover, rgba(0, 0, 0, 0.035));
  --vc-brand: var(--brand-500, #e32652);
  display: grid;
  gap: 0.95rem;
  padding: 1.05rem 1.1rem 1.05rem;
  border: 1px solid var(--vc-border);
  border-radius: 16px;
  background: var(--vc-panel);
  box-shadow: 0 10px 28px rgba(15, 23, 42, 0.04);
}

.venue-card__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.85rem;
}

.venue-card__identity {
  display: flex;
  align-items: center;
  gap: 0.8rem;
  min-width: 0;
}

.venue-card__avatar {
  width: 56px;
  height: 56px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 15px;
  background: linear-gradient(145deg, #f4f4f5, #ebebed);
  color: var(--vc-ink);
  font-size: 1.2rem;
  font-weight: 850;
  overflow: hidden;
  border: 1px solid var(--vc-border);
}

.venue-card__avatar.has-logo {
  background: #fff;
  padding: 0;
}

.venue-card__avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.venue-card__titles {
  min-width: 0;
}

.venue-card__titles h2 {
  margin: 0;
  font-size: 1.08rem;
  font-weight: 800;
  color: var(--vc-ink);
  line-height: 1.35;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.venue-card__meta {
  margin: 0.3rem 0 0;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.74rem;
  color: var(--vc-muted);
}

.venue-card__meta i {
  font-size: 0.85rem;
  vertical-align: -1px;
}

.dot {
  opacity: 0.4;
}

.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  flex: 0 0 auto;
  padding: 0.35rem 0.7rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 750;
  white-space: nowrap;
}

.status-badge.is-ready {
  background: rgba(16, 185, 129, 0.12);
  color: #047857;
}

.status-badge.is-setup {
  background: rgba(245, 158, 11, 0.14);
  color: #b45309;
}

.setup-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.85rem 0.95rem;
  border-radius: 12px;
  border: 1px solid rgba(245, 158, 11, 0.22);
  background: linear-gradient(135deg, rgba(245, 158, 11, 0.08), rgba(245, 158, 11, 0.02));
}

.setup-row__text {
  min-width: 0;
  flex: 1;
}

.setup-row__kicker {
  display: block;
  margin-bottom: 0.15rem;
  font-size: 0.68rem;
  font-weight: 750;
  color: #b45309;
}

.setup-row__text strong {
  display: block;
  font-size: 0.9rem;
  color: var(--vc-ink);
}

.setup-row__text p {
  margin: 0.2rem 0 0;
  font-size: 0.76rem;
  line-height: 1.5;
  color: var(--vc-muted);
}

.setup-row__evidence {
  font-weight: 650 !important;
}

.setup-row__side {
  display: grid;
  gap: 0.45rem;
  justify-items: stretch;
  min-width: 140px;
}

.setup-row__bar {
  height: 5px;
  border-radius: 999px;
  background: rgba(245, 158, 11, 0.18);
  overflow: hidden;
}

.setup-row__bar > div {
  height: 100%;
  border-radius: inherit;
  background: #d97706;
  transition: width 0.3s ease;
}

.setup-row__cta {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  min-height: 38px;
  padding: 0.45rem 0.85rem;
  border-radius: 10px;
  background: var(--vc-brand);
  color: #fff;
  text-decoration: none;
  font-size: 0.78rem;
  font-weight: 750;
  white-space: nowrap;
}

.venue-card__actions {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(104px, 1fr));
  gap: 0.55rem;
}

.action-tile {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.35rem;
  min-height: 78px;
  padding: 0.7rem 0.45rem;
  border-radius: 12px;
  border: 1px solid transparent;
  text-decoration: none;
  color: var(--vc-ink);
  font: inherit;
  font-size: 0.74rem;
  font-weight: 700;
  text-align: center;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.action-tile i {
  width: 36px;
  height: 36px;
  display: grid;
  place-items: center;
  border-radius: 11px;
  font-size: 1.2rem;
}

.action-tile span {
  line-height: 1.3;
}

.action-tile:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 22px rgba(15, 23, 42, 0.06);
}

.action-tile--menu {
  background: rgba(14, 165, 233, 0.08);
  border-color: rgba(14, 165, 233, 0.12);
}
.action-tile--menu i { background: rgba(14, 165, 233, 0.14); color: #0284c7; }

.action-tile--qr {
  background: rgba(99, 102, 241, 0.08);
  border-color: rgba(99, 102, 241, 0.12);
}
.action-tile--qr i { background: rgba(99, 102, 241, 0.14); color: #4f46e5; }

.action-tile--live {
  background: rgba(16, 185, 129, 0.08);
  border-color: rgba(16, 185, 129, 0.12);
}
.action-tile--live i { background: rgba(16, 185, 129, 0.14); color: #059669; }

.action-tile--edit {
  background: rgba(100, 116, 139, 0.08);
  border-color: rgba(100, 116, 139, 0.12);
}
.action-tile--edit i { background: rgba(100, 116, 139, 0.14); color: #475569; }

.action-tile--flow {
  background: rgba(168, 85, 247, 0.08);
  border-color: rgba(168, 85, 247, 0.12);
}
.action-tile--flow i { background: rgba(168, 85, 247, 0.14); color: #7c3aed; }

.action-tile--seat {
  background: rgba(234, 88, 12, 0.08);
  border-color: rgba(234, 88, 12, 0.12);
}
.action-tile--seat i { background: rgba(234, 88, 12, 0.14); color: #c2410c; }

.action-tile--wa {
  background: rgba(37, 211, 102, 0.1);
  border-color: rgba(37, 211, 102, 0.16);
}
.action-tile--wa i { background: rgba(37, 211, 102, 0.18); color: #128c7e; }

.action-tile--guide {
  background: rgba(245, 158, 11, 0.1);
  border-color: rgba(245, 158, 11, 0.16);
}
.action-tile--guide i { background: rgba(245, 158, 11, 0.16); color: #b45309; }

.action-tile--danger {
  background: rgba(239, 68, 68, 0.07);
  border-color: rgba(239, 68, 68, 0.12);
}
.action-tile--danger i { background: rgba(239, 68, 68, 0.12); color: #dc2626; }

@media (max-width: 640px) {
  .venue-card__head {
    flex-direction: column;
  }

  .setup-row {
    flex-direction: column;
    align-items: stretch;
  }

  .setup-row__side {
    min-width: 0;
  }

  .venue-card__actions {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
}
</style>
