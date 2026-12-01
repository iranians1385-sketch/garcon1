<template>
  <div class="wc-widget" :class="`wc-theme-${theme}`" dir="rtl">
    <button
      type="button"
      class="wc-fab"
      :class="{ 'has-calls': calls.length > 0, 'is-open': sheetOpen }"
      aria-label="فراخوان‌های گارسون"
      @click="toggleSheet"
    >
      <span class="wc-fab-icon">
        <i class="fa-solid fa-bell"></i>
        <span v-if="calls.length" class="wc-fab-badge">{{ calls.length }}</span>
      </span>
      <span class="wc-fab-label">فراخوان‌ها</span>
    </button>

    <Teleport to="body">
      <Transition name="wc-sheet-root">
        <div
          v-if="sheetOpen"
          class="wc-overlay"
          :class="`wc-theme-${theme}`"
          @click.self="closeSheet"
        >
            <aside class="wc-sheet" dir="rtl" role="dialog" aria-labelledby="wc-sheet-title">
              <div class="wc-sheet-handle" aria-hidden="true"></div>

              <header class="wc-sheet-header">
                <div>
                  <h2 id="wc-sheet-title">فراخوان‌های گارسون</h2>
                  <p>{{ calls.length ? `${calls.length} درخواست فعال` : 'درخواست فعالی نیست' }}</p>
                </div>
                <button type="button" class="wc-close-btn" aria-label="بستن" @click="closeSheet">
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </header>

              <div class="wc-sheet-body">
                <div v-if="!calls.length" class="wc-empty">
                  <i class="fa-solid fa-bell-slash"></i>
                  <strong>فعلاً فراخوانی ثبت نشده</strong>
                  <p>وقتی مشتری از منو یا رسید سفارش درخواست بدهد، اینجا نمایش داده می‌شود.</p>
                </div>

                <ul v-else class="wc-call-list">
                  <li
                    v-for="call in calls"
                    :key="call.id"
                    class="wc-call-item"
                    :class="{ 'is-resolving': resolvingId === call.id }"
                  >
                    <div class="wc-call-main">
                      <div class="wc-call-icon">
                        <i class="fa-solid fa-bell"></i>
                      </div>
                      <div class="wc-call-content">
                        <div class="wc-call-top">
                          <strong>میز {{ call.table_label || call.table_no }}</strong>
                          <span class="wc-call-time">{{ formatElapsed(call.created_at) }}</span>
                        </div>
                        <p v-if="call.restaurant_title" class="wc-call-restaurant">{{ call.restaurant_title }}</p>
                        <p v-if="call.note" class="wc-call-note">{{ call.note }}</p>
                      </div>
                    </div>
                    <button
                      type="button"
                      class="wc-resolve-btn"
                      :disabled="resolvingId === call.id"
                      @click="$emit('resolve', call)"
                    >
                      <i class="fa-solid fa-check"></i>
                      {{ resolvingId === call.id ? 'در حال ثبت...' : 'پیگیری شد' }}
                    </button>
                  </li>
                </ul>
              </div>
            </aside>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

export default {
  name: 'WaiterCallsPanel',
  props: {
    calls: {
      type: Array,
      default: () => [],
    },
    resolvingId: {
      type: [Number, String, null],
      default: null,
    },
  },
  emits: ['resolve'],
  setup() {
    const sheetOpen = ref(false);
    const theme = ref('light');
    let savedScrollY = 0;

    const syncTheme = () => {
      const rootTheme = document.documentElement.getAttribute('data-theme');
      const shell = document.querySelector('.app-shell');
      const shellTheme = shell?.getAttribute('data-theme');
      theme.value = (rootTheme || shellTheme) === 'dark' ? 'dark' : 'light';
    };

    const lockScroll = () => {
      savedScrollY = window.scrollY || document.documentElement.scrollTop || 0;
      document.body.style.top = `-${savedScrollY}px`;
      document.body.classList.add('wc-sheet-locked');
    };

    const unlockScroll = () => {
      document.body.classList.remove('wc-sheet-locked');
      document.body.style.top = '';
      window.scrollTo(0, savedScrollY);
    };

    const openSheet = () => {
      sheetOpen.value = true;
    };

    const closeSheet = () => {
      sheetOpen.value = false;
    };

    const toggleSheet = () => {
      sheetOpen.value = !sheetOpen.value;
    };

    watch(sheetOpen, (open) => {
      if (open) {
        lockScroll();
      } else {
        unlockScroll();
      }
    });

    const formatElapsed = (createdAt) => {
      if (!createdAt) return '';
      const diffSec = Math.floor((Date.now() - new Date(createdAt)) / 1000);
      if (diffSec < 60) return 'همین الآن';
      if (diffSec < 3600) return `${Math.floor(diffSec / 60)} دقیقه پیش`;
      return `${Math.floor(diffSec / 3600)} ساعت پیش`;
    };

    const onThemeChange = () => syncTheme();

    onMounted(() => {
      syncTheme();
      window.addEventListener('app-theme-change', onThemeChange);
    });

    onBeforeUnmount(() => {
      window.removeEventListener('app-theme-change', onThemeChange);
      if (sheetOpen.value) {
        unlockScroll();
      }
    });

    return {
      sheetOpen,
      theme,
      openSheet,
      closeSheet,
      toggleSheet,
      formatElapsed,
    };
  },
};
</script>

<style scoped>
.wc-widget {
  --wc-accent: #d97706;
  --wc-accent-strong: #b45309;
  --wc-accent-soft: #fffbeb;
  --wc-surface: #ffffff;
  --wc-surface-muted: #f8fafc;
  --wc-border: #e2e8f0;
  --wc-text: #0f172a;
  --wc-text-muted: #64748b;
  --wc-shadow: 0 14px 36px rgba(15, 23, 42, 0.14);
  --wc-overlay: rgba(15, 23, 42, 0.5);
}

.wc-widget.wc-theme-dark {
  --wc-accent: #fbbf24;
  --wc-accent-strong: #f59e0b;
  --wc-accent-soft: rgba(245, 158, 11, 0.14);
  --wc-surface: #1a1a1e;
  --wc-surface-muted: #22252d;
  --wc-border: #2f3440;
  --wc-text: #e2e8f0;
  --wc-text-muted: #94a3b8;
  --wc-shadow: 0 18px 42px rgba(0, 0, 0, 0.45);
  --wc-overlay: rgba(0, 0, 0, 0.65);
}

.wc-fab {
  position: fixed;
  right: 1.25rem;
  bottom: 1.25rem;
  z-index: 1040;
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.7rem 1rem 0.7rem 0.85rem;
  border: 1px solid var(--wc-accent-strong);
  border-radius: 10px;
  background: linear-gradient(135deg, #f59e0b, var(--wc-accent));
  color: #fff;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  box-shadow: var(--wc-shadow);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.wc-fab:hover {
  transform: translateY(-2px);
}

.wc-fab.has-calls {
  animation: wcPulse 2s ease-in-out infinite;
}

.wc-fab.is-open {
  animation: none;
  opacity: 0.92;
}

@keyframes wcPulse {
  0%, 100% { box-shadow: 0 14px 36px rgba(217, 119, 6, 0.25); }
  50% { box-shadow: 0 14px 36px rgba(217, 119, 6, 0.45), 0 0 0 6px rgba(245, 158, 11, 0.2); }
}

.wc-fab-icon {
  position: relative;
  display: grid;
  place-items: center;
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.2);
}

.wc-fab-badge {
  position: absolute;
  top: -5px;
  left: -5px;
  min-width: 1.15rem;
  height: 1.15rem;
  padding: 0 0.25rem;
  border-radius: 10px;
  background: #dc2626;
  color: #fff;
  font-size: 0.68rem;
  font-weight: 800;
  display: grid;
  place-items: center;
  border: 2px solid #fff;
}

.wc-fab-label {
  white-space: nowrap;
}

@media (max-width: 520px) {
  .wc-fab {
    right: 1rem;
    bottom: 1rem;
    padding: 0.65rem 0.85rem;
  }

  .wc-fab-label {
    font-size: 0.82rem;
  }
}
</style>

<style>
body.wc-sheet-locked {
  overflow: hidden;
  position: fixed;
  width: 100%;
  left: 0;
  right: 0;
}

.wc-overlay {
  --wc-accent: #d97706;
  --wc-accent-strong: #b45309;
  --wc-accent-soft: #fffbeb;
  --wc-surface: #ffffff;
  --wc-surface-muted: #f8fafc;
  --wc-border: #e2e8f0;
  --wc-text: #0f172a;
  --wc-text-muted: #64748b;
  --wc-shadow: 0 14px 36px rgba(15, 23, 42, 0.14);
  --wc-overlay: rgba(15, 23, 42, 0.5);

  position: fixed;
  inset: 0;
  z-index: 1050;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  background: var(--wc-overlay);
  padding: 0;
}

.wc-overlay.wc-theme-dark {
  --wc-accent: #fbbf24;
  --wc-accent-strong: #f59e0b;
  --wc-accent-soft: rgba(245, 158, 11, 0.14);
  --wc-surface: #1a1a1e;
  --wc-surface-muted: #22252d;
  --wc-border: #2f3440;
  --wc-text: #e2e8f0;
  --wc-text-muted: #94a3b8;
  --wc-shadow: 0 18px 42px rgba(0, 0, 0, 0.45);
  --wc-overlay: rgba(0, 0, 0, 0.65);
}

.wc-sheet {
  width: min(100%, 520px);
  max-height: min(82vh, 720px);
  background: var(--wc-surface);
  color: var(--wc-text);
  border-radius: 10px 10px 0 0;
  box-shadow: var(--wc-shadow);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.wc-sheet-handle {
  width: 42px;
  height: 4px;
  border-radius: 10px;
  background: var(--wc-border);
  margin: 0.65rem auto 0.25rem;
  flex-shrink: 0;
}

.wc-sheet-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.65rem 1.1rem 0.85rem;
  border-bottom: 1px solid var(--wc-border);
  text-align: right;
}

.wc-sheet-header h2 {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 700;
  color: var(--wc-text);
}

.wc-sheet-header p {
  margin: 0.3rem 0 0;
  font-size: 0.82rem;
  color: var(--wc-text-muted);
}

.wc-close-btn {
  width: 2.1rem;
  height: 2.1rem;
  border: none;
  border-radius: 50%;
  background: var(--wc-surface-muted);
  color: var(--wc-text-muted);
  cursor: pointer;
  flex-shrink: 0;
}

.wc-sheet-body {
  padding: 0.85rem 1rem 1.25rem;
  overflow: auto;
}

.wc-empty {
  text-align: center;
  padding: 2rem 1rem;
  color: var(--wc-text-muted);
}

.wc-empty i {
  font-size: 2rem;
  margin-bottom: 0.65rem;
  opacity: 0.65;
}

.wc-empty strong {
  display: block;
  color: var(--wc-text);
  margin-bottom: 0.35rem;
}

.wc-empty p {
  margin: 0;
  font-size: 0.84rem;
  line-height: 1.6;
}

.wc-call-list {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.65rem;
}

.wc-call-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.85rem;
  border-radius: 10px;
  border: 1px solid var(--wc-border);
  background: var(--wc-surface-muted);
}

.wc-call-item.is-resolving {
  opacity: 0.7;
}

.wc-call-main {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  min-width: 0;
  flex: 1;
}

.wc-call-icon {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--wc-accent-soft);
  color: var(--wc-accent-strong);
  flex-shrink: 0;
}

.wc-call-content {
  min-width: 0;
  text-align: right;
}

.wc-call-top {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.wc-call-top strong {
  font-size: 0.95rem;
  color: var(--wc-text);
}

.wc-call-time {
  font-size: 0.74rem;
  color: var(--wc-text-muted);
}

.wc-call-restaurant {
  margin: 0.15rem 0 0;
  font-size: 0.74rem;
  color: var(--wc-muted);
}

.wc-call-note {
  margin: 0.25rem 0 0;
  font-size: 0.78rem;
  color: var(--wc-text-muted);
  line-height: 1.5;
}

.wc-resolve-btn {
  border: none;
  border-radius: 10px;
  padding: 0.55rem 0.9rem;
  background: var(--wc-text);
  color: var(--wc-surface);
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  white-space: nowrap;
  flex-shrink: 0;
}

.wc-overlay.wc-theme-dark .wc-resolve-btn {
  background: #e32652;
  color: #fff;
}

.wc-resolve-btn:disabled {
  opacity: 0.65;
  cursor: wait;
}

.wc-sheet-root-enter-active,
.wc-sheet-root-leave-active {
  transition: opacity 0.22s ease;
}

.wc-sheet-root-enter-active .wc-sheet,
.wc-sheet-root-leave-active .wc-sheet {
  transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
}

.wc-sheet-root-enter-from,
.wc-sheet-root-leave-to {
  opacity: 0;
}

.wc-sheet-root-enter-from .wc-sheet,
.wc-sheet-root-leave-to .wc-sheet {
  transform: translateY(100%);
}

@media (max-width: 640px) {
  .wc-call-item {
    flex-direction: column;
    align-items: stretch;
  }

  .wc-resolve-btn {
    justify-content: center;
  }
}
</style>
