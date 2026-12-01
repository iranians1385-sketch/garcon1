<template>
  <section v-if="visible && coach" class="setup-coach" :data-tone="coach.tone || 'action'" role="status">
    <div class="setup-coach__progress" aria-hidden="true">
      <div class="setup-coach__fill" :style="{ width: `${Number(coach.percent || 0)}%` }"></div>
    </div>

    <div class="setup-coach__body">
      <div class="setup-coach__icon">
        <i :class="iconClass"></i>
      </div>
      <div class="setup-coach__copy">
        <strong>{{ coach.title }}</strong>
        <p>{{ coach.description }}</p>
        <span v-if="coach.evidence" class="setup-coach__evidence">{{ coach.evidence }}</span>
      </div>
      <div class="setup-coach__actions">
        <component
          :is="ctaIsExternal ? 'a' : (coach.cta_href ? Link : 'button')"
          v-if="coach.cta"
          :href="coach.cta_href || undefined"
          type="button"
          class="setup-coach__cta"
          :target="ctaIsExternal ? '_blank' : undefined"
          :rel="ctaIsExternal ? 'noopener' : undefined"
          @click="onPrimaryClick"
        >
          {{ coach.cta }}
          <i class="bx bx-left-arrow-alt"></i>
        </component>
        <Link v-if="coach.secondary_href" :href="coach.secondary_href" class="setup-coach__secondary">
          {{ coach.secondary_label || 'راهنمای کامل' }}
        </Link>
      </div>
      <button type="button" class="setup-coach__close" aria-label="بستن" @click="dismiss">
        <i class="bx bx-x"></i>
      </button>
    </div>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/inertia-vue3';

const props = defineProps({
  coach: { type: Object, default: null },
  /** @deprecated legacy props kept for gradual migration */
  title: { type: String, default: '' },
  description: { type: String, default: '' },
  icon: { type: String, default: 'bx bx-rocket' },
  setupHref: { type: String, default: '' },
  storageKey: { type: String, default: '' },
});

const emit = defineEmits(['primary']);

const dismissed = ref(false);

const coach = computed(() => {
  if (props.coach) return props.coach;
  if (!props.title) return null;
  return {
    tone: 'action',
    title: props.title,
    description: props.description,
    cta: null,
    cta_href: null,
    secondary_label: 'راهنمای کامل',
    secondary_href: props.setupHref,
    percent: 0,
  };
});

const visible = computed(() => {
  if (dismissed.value || !coach.value) return false;
  if (!props.storageKey) return true;
  try {
    return sessionStorage.getItem(props.storageKey) !== '1';
  } catch {
    return true;
  }
});

const iconClass = computed(() => {
  if (coach.value?.tone === 'success') return 'bx bx-check-circle';
  if (coach.value?.tone === 'info') return 'bx bx-info-circle';
  return props.icon || 'bx bx-rocket';
});

const ctaIsExternal = computed(() => {
  const href = coach.value?.cta_href;
  if (!href) return false;
  return String(href).startsWith('http://') || String(href).startsWith('https://');
});

const dismiss = () => {
  dismissed.value = true;
  if (props.storageKey) {
    try {
      sessionStorage.setItem(props.storageKey, '1');
    } catch {
      // ignore
    }
  }
};

const onPrimaryClick = (event) => {
  if (!coach.value?.cta_href) {
    event.preventDefault();
    emit('primary');
  }
};
</script>

<style scoped>
.setup-coach {
  --sc-ink: var(--text-main, #1d1d1d);
  --sc-muted: var(--text-muted, #585959);
  --sc-border: var(--panel-border, rgba(0, 0, 0, 0.08));
  --sc-panel: var(--panel-bg, #fff);
  --sc-brand: var(--brand-500, #e32652);
  margin-bottom: 1rem;
  border: 1px solid var(--sc-border);
  border-radius: 12px;
  background: var(--sc-panel);
  overflow: hidden;
}

.setup-coach[data-tone='action'] {
  border-color: rgba(245, 158, 11, 0.28);
  background: linear-gradient(180deg, rgba(245, 158, 11, 0.06), transparent 70%), var(--sc-panel);
}

.setup-coach[data-tone='success'] {
  border-color: rgba(16, 185, 129, 0.28);
  background: linear-gradient(180deg, rgba(16, 185, 129, 0.06), transparent 70%), var(--sc-panel);
}

.setup-coach__progress {
  height: 3px;
  background: rgba(0, 0, 0, 0.05);
}

.setup-coach__fill {
  height: 100%;
  background: var(--sc-brand);
  transition: width 0.3s ease;
}

.setup-coach[data-tone='action'] .setup-coach__fill {
  background: #d97706;
}

.setup-coach[data-tone='success'] .setup-coach__fill {
  background: #059669;
}

.setup-coach__body {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 0.85rem 0.95rem;
}

.setup-coach__icon {
  width: 36px;
  height: 36px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: rgba(0, 0, 0, 0.04);
  color: var(--sc-muted);
  font-size: 1.15rem;
}

.setup-coach[data-tone='action'] .setup-coach__icon {
  background: rgba(245, 158, 11, 0.14);
  color: #b45309;
}

.setup-coach[data-tone='success'] .setup-coach__icon {
  background: rgba(16, 185, 129, 0.14);
  color: #047857;
}

.setup-coach__copy {
  flex: 1;
  min-width: 0;
}

.setup-coach__copy strong {
  display: block;
  font-size: 0.88rem;
  color: var(--sc-ink);
}

.setup-coach__copy p {
  margin: 0.2rem 0 0;
  font-size: 0.78rem;
  line-height: 1.55;
  color: var(--sc-muted);
}

.setup-coach__evidence {
  display: inline-block;
  margin-top: 0.35rem;
  font-size: 0.68rem;
  font-weight: 700;
  color: var(--sc-muted);
  padding: 0.15rem 0.45rem;
  border-radius: 999px;
  background: rgba(0, 0, 0, 0.04);
}

.setup-coach__actions {
  display: grid;
  gap: 0.35rem;
  justify-items: stretch;
  flex: 0 0 auto;
  align-self: center;
}

.setup-coach__cta {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  min-height: 36px;
  padding: 0.4rem 0.8rem;
  border: 0;
  border-radius: 9px;
  background: var(--sc-brand);
  color: #fff;
  text-decoration: none;
  font: inherit;
  font-size: 0.74rem;
  font-weight: 750;
  cursor: pointer;
  white-space: nowrap;
}

.setup-coach__secondary {
  text-align: center;
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--sc-muted);
  text-decoration: none;
}

.setup-coach__close {
  width: 28px;
  height: 28px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--sc-muted);
  cursor: pointer;
  font-size: 1.1rem;
}

@media (max-width: 720px) {
  .setup-coach__body {
    flex-wrap: wrap;
  }

  .setup-coach__actions {
    width: 100%;
  }
}
</style>
