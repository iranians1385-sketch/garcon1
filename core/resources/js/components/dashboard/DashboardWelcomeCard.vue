<template>
  <section class="dw">
    <div class="dw__glow" aria-hidden="true" />

    <div class="dw__body">
      <div class="dw__greet">
        <h1 class="dw__title">
          {{ timeGreeting }}،
          <span>{{ userName }}</span>
        </h1>
        <p class="dw__meta">
          <template v-if="roleLabel">{{ roleLabel }}</template>
          <template v-if="roleLabel && todayLabel">
            <span class="dw__sep" aria-hidden="true">·</span>
          </template>
          <template v-if="todayLabel">{{ todayLabel }}</template>
        </p>
      </div>

      <Link
        v-if="showSmsWidget"
        :href="smsRechargeUrl"
        class="dw__sms"
        :class="{
          'is-low': smsCredit.low,
          'is-empty': smsCredit.depleted,
        }"
      >
        <span class="dw__sms-icon" aria-hidden="true">
          <i class="bx bx-message-rounded-dots"></i>
        </span>
        <span class="dw__sms-copy">
          <span class="dw__sms-label">اعتبار پیامکی</span>
          <strong>{{ formatSmsBalance(smsCredit.balance) }}</strong>
        </span>
        <span class="dw__sms-badge">{{ smsStatusLabel }}</span>
        <i class="bx bx-chevron-left dw__sms-arrow" aria-hidden="true"></i>
      </Link>
    </div>
  </section>
</template>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { formatSmsBalance, useDashboardGreeting } from '../../composables/useDashboardGreeting';

const page = usePage();
const routeFn = useAppRoute(() => page.props.value);
const { timeGreeting, todayLabel } = useDashboardGreeting();

const user = computed(() => page.props.value?.auth?.user || null);
const assistMode = computed(() => page.props.value?.assistMode === true);
const assistContext = computed(() => page.props.value?.assistContext || {});
const userName = computed(() => (
  assistMode.value
    ? assistContext.value.ownerName
    : user.value?.name
)?.trim() || 'کاربر');
const roleLabel = computed(() => assistMode.value ? 'پنل مجموعه · دسترسی همراهی محدود' : user.value?.role_label || '');
const smsCredit = computed(() => page.props.value?.smsCredit || null);
const showSmsWidget = computed(() => !assistMode.value && Boolean(smsCredit.value?.canManage));
const smsRechargeUrl = computed(() => smsCredit.value?.rechargeUrl || routeFn('sms-credit.index'));

const smsStatusLabel = computed(() => {
  if (!smsCredit.value) return '';
  if (smsCredit.value.depleted) return 'نیاز به شارژ';
  if (smsCredit.value.low) return 'موجودی کم';
  return 'آماده';
});
</script>

<style scoped>
.dw {
  --dw-ink: var(--text-main, #1d1d1d);
  --dw-muted: var(--text-muted, #585959);
  --dw-panel: var(--panel-bg, #fefefe);
  --dw-border: var(--panel-border, #dfdfdf);
  --dw-accent: #e32652;
  --dw-accent-deep: #e83d64;
  position: relative;
  overflow: hidden;
  isolation: isolate;
  border-radius: 10px;
  padding: 0.95rem 1.1rem;
  border: 1px solid var(--dw-border);
  background:
    radial-gradient(ellipse 70% 120% at 100% 0%, rgba(227, 38, 82, 0.1), transparent 55%),
    var(--dw-panel);
  box-shadow: 0 10px 28px rgba(15, 23, 42, 0.05);
}

.dw__glow {
  position: absolute;
  width: 140px;
  height: 140px;
  top: -70px;
  inset-inline-end: -30px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(227, 38, 82, 0.18), transparent 70%);
  filter: blur(24px);
  pointer-events: none;
  z-index: 0;
}

.dw__body {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.85rem;
}

.dw__greet {
  min-width: 0;
  flex: 1;
}

.dw__title {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
  line-height: 1.35;
  color: var(--dw-muted);
}

.dw__title span {
  font-weight: 850;
  color: var(--dw-ink);
  background: linear-gradient(120deg, var(--dw-ink) 20%, var(--dw-accent) 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.dw__meta {
  margin: 0.2rem 0 0;
  font-size: 0.78rem;
  color: var(--dw-muted);
  line-height: 1.4;
}

.dw__sep {
  margin-inline: 0.25rem;
  opacity: 0.55;
}

.dw__sms {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-shrink: 0;
  max-width: 100%;
  padding: 0.45rem 0.65rem 0.45rem 0.5rem;
  border-radius: 10px;
  text-decoration: none;
  color: inherit;
  background: rgba(255, 255, 255, 0.78);
  border: 1px solid rgba(227, 38, 82, 0.16);
  box-shadow: 0 6px 16px rgba(227, 38, 82, 0.08);
  transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
}

.dw__sms:hover {
  transform: translateY(-1px);
  border-color: rgba(227, 38, 82, 0.28);
  box-shadow: 0 10px 22px rgba(227, 38, 82, 0.12);
}

.dw__sms-icon {
  display: grid;
  place-items: center;
  width: 2rem;
  height: 2rem;
  border-radius: 10px;
  background: linear-gradient(145deg, #e32652, #e32652);
  color: #fff;
  font-size: 1.05rem;
  flex-shrink: 0;
}

.dw__sms-copy {
  display: grid;
  gap: 0.05rem;
  min-width: 0;
}

.dw__sms-label {
  font-size: 0.62rem;
  color: var(--dw-muted);
  white-space: nowrap;
}

.dw__sms-copy strong {
  font-size: 0.95rem;
  font-weight: 850;
  line-height: 1.15;
  color: var(--dw-ink);
  font-variant-numeric: tabular-nums;
}

.dw__sms-badge {
  margin-inline-start: 0.15rem;
  padding: 0.18rem 0.45rem;
  border-radius: 10px;
  font-size: 0.62rem;
  font-weight: 700;
  white-space: nowrap;
  color: #047857;
  background: rgba(16, 185, 129, 0.12);
  border: 1px solid rgba(16, 185, 129, 0.18);
}

.dw__sms-arrow {
  color: var(--dw-muted);
  font-size: 1.05rem;
  opacity: 0.7;
}

.dw__sms.is-low {
  border-color: rgba(245, 158, 11, 0.28);
  background: rgba(255, 251, 235, 0.9);
}

.dw__sms.is-low .dw__sms-icon {
  background: linear-gradient(145deg, #fbbf24, #d97706);
}

.dw__sms.is-low .dw__sms-badge {
  color: #b45309;
  background: rgba(245, 158, 11, 0.14);
  border-color: rgba(245, 158, 11, 0.22);
}

.dw__sms.is-empty {
  border-color: rgba(239, 68, 68, 0.26);
  background: rgba(254, 242, 242, 0.92);
}

.dw__sms.is-empty .dw__sms-icon {
  background: linear-gradient(145deg, #f87171, #dc2626);
}

.dw__sms.is-empty .dw__sms-badge {
  color: #b91c1c;
  background: rgba(239, 68, 68, 0.12);
  border-color: rgba(239, 68, 68, 0.2);
}

@media (max-width: 640px) {
  .dw {
    padding: 0.85rem 0.9rem;
    border-radius: 10px;
  }

  .dw__body {
    flex-direction: column;
    align-items: stretch;
    gap: 0.7rem;
  }

  .dw__title {
    font-size: 1rem;
  }

  .dw__meta {
    font-size: 0.74rem;
  }

  .dw__sms {
    width: 100%;
    justify-content: flex-start;
    padding: 0.55rem 0.65rem;
  }

  .dw__sms-copy {
    flex: 1;
  }

  .dw__sms-arrow {
    margin-inline-start: auto;
  }
}

@media (min-width: 641px) and (max-width: 820px) {
  .dw__sms-badge {
    display: none;
  }
}

.app-shell[data-theme='dark'] .dw {
  background:
    radial-gradient(ellipse 70% 120% at 100% 0%, rgba(227, 38, 82, 0.14), transparent 55%),
    var(--dw-panel);
  box-shadow: 0 10px 28px rgba(0, 0, 0, 0.22);
}

.app-shell[data-theme='dark'] .dw__title span {
  background: linear-gradient(120deg, #f4f4f4 15%, #e32652 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.app-shell[data-theme='dark'] .dw__sms {
  background: rgba(255, 255, 255, 0.04);
  border-color: rgba(227, 38, 82, 0.22);
}

.app-shell[data-theme='dark'] .dw__sms.is-low {
  background: rgba(245, 158, 11, 0.1);
  border-color: rgba(251, 191, 36, 0.22);
}

.app-shell[data-theme='dark'] .dw__sms.is-empty {
  background: rgba(239, 68, 68, 0.1);
  border-color: rgba(248, 113, 113, 0.22);
}

.app-shell[data-theme='dark'] .dw__sms-copy strong {
  color: #f4f4f4;
}

.app-shell[data-theme='dark'] .dw__sms-badge {
  color: #6ee7b7;
  background: rgba(16, 185, 129, 0.14);
  border-color: rgba(110, 231, 183, 0.2);
}
</style>
