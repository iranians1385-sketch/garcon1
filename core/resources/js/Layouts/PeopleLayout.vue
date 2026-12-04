<template>
  <div class="people-shell" :data-theme="theme" dir="rtl" lang="fa">
    <header class="people-header">
      <Link class="people-brand" :href="route('people.home')" aria-label="گارسون">
        <img v-if="brandLogoUrl && !logoLoadFailed" :src="brandLogoUrl" alt="گارسون" @error="logoLoadFailed = true" />
      </Link>

      <div ref="profileMenuRef" class="profile-hub">
        <button
          type="button"
          class="profile-trigger"
          :aria-expanded="isProfileOpen"
          aria-haspopup="true"
          aria-controls="people-profile-menu"
          aria-label="منوی حساب کاربری"
          @click.stop="isProfileOpen = !isProfileOpen"
          @keydown.esc="isProfileOpen = false"
        >
          <span class="profile-trigger-avatar" aria-hidden="true">{{ userInitials }}</span>
          <span class="profile-name">{{ userName }}</span>
          <i class="bx bx-chevron-down" aria-hidden="true"></i>
        </button>

        <Transition name="profile-drop">
          <div v-if="isProfileOpen" id="people-profile-menu" class="profile-menu" @click.stop @keydown.esc="isProfileOpen = false">
            <div class="profile-identity">
              <span class="profile-identity-avatar" aria-hidden="true">{{ userInitials }}</span>
              <div><strong>{{ userName }}</strong><small>همراه جامعه گارسون</small></div>
            </div>
            <div class="theme-row">
              <span>تم نمایش</span>
              <div class="theme-segment" role="group" aria-label="انتخاب تم">
                <button
                  type="button"
                  class="theme-segment-btn"
                  :class="{ active: theme === 'light' }"
                  aria-label="روشن"
                  @click="setTheme('light')"
                ><i class="bx bx-sun"></i></button>
                <button
                  type="button"
                  class="theme-segment-btn"
                  :class="{ active: theme === 'dark' }"
                  aria-label="تاریک"
                  @click="setTheme('dark')"
                ><i class="bx bx-moon"></i></button>
              </div>
            </div>
            <button type="button" class="profile-logout" @click="logout">
              <i class="bx bx-log-out"></i><span>خروج از حساب</span>
            </button>
          </div>
        </Transition>
      </div>
    </header>

    <nav class="people-top-nav" aria-label="ناوبری اصلی">
      <div class="people-top-nav-track">
        <Link
          v-for="item in navItems"
          :key="item.key"
          :href="item.href"
          :class="{ active: isActive(item.key) }"
          :aria-current="isActive(item.key) ? 'page' : undefined"
        >
          <i :class="item.icon"></i><span>{{ item.label }}</span>
        </Link>
      </div>
    </nav>

    <main class="people-main">
      <slot />
    </main>

    <Transition name="toast">
      <div
        v-if="toast"
        class="people-toast"
        :class="`people-toast--${toast.type}`"
        :style="{ '--toast-duration': `${toast.duration}ms` }"
        :role="toast.type === 'error' ? 'alert' : 'status'"
        :aria-live="toast.type === 'error' ? 'assertive' : 'polite'"
      >
        <span class="people-toast-icon" aria-hidden="true">
          <i :class="toast.type === 'error' ? 'bx bx-error-circle' : 'bx bx-check-circle'"></i>
        </span>
        <span class="people-toast-copy">
          <strong>{{ toast.type === 'error' ? 'انجام نشد' : 'انجام شد' }}</strong>
          <span>{{ toast.message }}</span>
        </span>
        <button type="button" class="people-toast-close" aria-label="بستن اعلان" @click="dismissToast">
          <i class="bx bx-x" aria-hidden="true"></i>
        </button>
        <span class="people-toast-progress" aria-hidden="true"></span>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../composables/useAppRoute';
import { usePanelTheme } from '../composables/usePanelTheme';
import { initialsOf } from '../utils/peopleFormat';

const page = usePage();
const sharedProps = computed(() => page.props.value || {});
const route = useAppRoute(() => sharedProps.value);
const { theme: panelTheme, initTheme, setTheme: setPanelTheme } = usePanelTheme();
const theme = ref('dark');
const isProfileOpen = ref(false);
const profileMenuRef = ref(null);

const userName = computed(() => sharedProps.value?.auth?.user?.name || 'رفیق');
const userInitials = computed(() => initialsOf(userName.value));
const assetUrl = (path) => {
  if (/^(https?:)?\/\//i.test(path)) return path;
  const fallbackBase = typeof window === 'undefined' ? '' : window.location.origin;
  const base = globalThis.siteurl || sharedProps.value?.ziggy?.url || fallbackBase;
  if (!base) return `/${String(path).replace(/^\/+/, '')}`;
  return new URL(String(path).replace(/^\/+/, ''), `${String(base).replace(/\/+$/, '')}/`).toString();
};

const brandLogoUrl = computed(() => {
  const settings = sharedProps.value?.settings || {};
  if (settings.site_admin_logo_url) return settings.site_admin_logo_url;

  const logo = settings.site_admin_logo;
  if (!logo) return '';
  if (/^(https?:)?\/\//i.test(logo)) return logo;

  const logoPath = String(logo).replace(/^\/+/, '');
  return assetUrl(logoPath.startsWith('storage/') ? logoPath : `storage/logo/${logoPath}`);
});
const logoLoadFailed = ref(false);
watch(brandLogoUrl, () => { logoLoadFailed.value = false; });

const navItems = computed(() => [
  { key: 'home', label: 'خانه', icon: 'bx bx-home-heart', href: route('people.home') },
  { key: 'cafes', label: 'مجموعه‌ها', icon: 'bx bx-coffee', href: route('people.cafes.index') },
  { key: 'journal', label: 'دفتر همراهی', icon: 'bx bx-book-heart', href: route('people.journal.index') },
  { key: 'community', label: 'جامعه', icon: 'bx bx-group', href: route('people.community.index') },
  { key: 'journey', label: 'سفر من', icon: 'bx bx-medal', href: route('people.journey.index') },
  { key: 'assist', label: 'Assist', icon: 'bx bx-help-circle', href: route('people.assist.index') },
]);

const isActive = (key) => {
  const path = window.location.pathname;
  if (key === 'home') return /\/people\/?$/.test(path);
  if (key === 'cafes') return path.includes('/people/cafes');
  if (key === 'journal') return path.includes('/people/journal');
  if (key === 'community') return path.includes('/people/community');
  if (key === 'journey') return path.includes('/people/journey');
  if (key === 'assist') return path.includes('/people/assist');
  return false;
};

const setTheme = (nextTheme) => {
  theme.value = nextTheme;
  setPanelTheme(nextTheme);
};

const logout = () => {
  isProfileOpen.value = false;
  window.dispatchEvent(new CustomEvent('garcon:realtime-stop'));

  const logoutUrl = route('logout');
  const isInvalidUrl = !logoutUrl || logoutUrl === '#' || String(logoutUrl).endsWith('#');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = isInvalidUrl ? '/logout' : logoutUrl;

  const tokenInput = document.createElement('input');
  tokenInput.type = 'hidden';
  tokenInput.name = '_token';
  tokenInput.value = csrfToken || '';
  form.appendChild(tokenInput);

  document.body.appendChild(form);
  form.submit();
};

const toast = ref(null);
let toastTimer = null;
const closeProfileOnOutside = (event) => {
  if (!profileMenuRef.value?.contains(event.target)) isProfileOpen.value = false;
};
const syncTheme = (event) => {
  theme.value = event.detail?.theme === 'dark' ? 'dark' : 'light';
};
const dismissToast = () => {
  clearTimeout(toastTimer);
  toast.value = null;
};

onMounted(() => {
  initTheme('dark');
  theme.value = panelTheme.value;
  document.addEventListener('click', closeProfileOnOutside);
  window.addEventListener('app-theme-change', syncTheme);
});
watch(
  () => sharedProps.value?.flash,
  (flash) => {
    const type = flash?.error ? 'error' : 'success';
    const message = type === 'error' ? flash.error : flash?.success;
    if (!message) return;
    const duration = 4500;
    toast.value = {
      message,
      type,
      duration,
    };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.value = null; }, duration);
  },
  { immediate: true, deep: true }
);
onBeforeUnmount(() => {
  clearTimeout(toastTimer);
  document.removeEventListener('click', closeProfileOnOutside);
  window.removeEventListener('app-theme-change', syncTheme);
});
</script>

<style>
.people-shell {
  --gp-primary: #E32652;
  --gp-primary-dark: #C21847;
  --gp-soft: #FFF0F3;
  --gp-soft-2: #FFE3EB;
  --gp-bg: #F7F8FA;
  --gp-surface: #FFFFFF;
  --gp-text: #2B2126;
  --gp-muted: #8A7B82;
  --gp-border: #F3E2E8;
  --gp-green: #2E9E6B;
  --gp-amber: #D98A16;
  --gp-radius: 12px;
  --gp-shadow: 0 10px 30px rgba(227, 38, 82, 0.08);
  display: flex;
  flex-direction: column;
  min-height: 100vh;
  background: var(--gp-bg);
  color: var(--gp-text);
  font-family: inherit;
  transition: background-color .2s ease, color .2s ease;
}
.people-shell h1, .people-shell h2, .people-shell h3,
.people-shell h4, .people-shell h5, .people-shell h6 {
  color: var(--gp-text);
}
.people-shell[data-theme='dark'] {
  --gp-primary-dark: #F15C7B;
  --gp-soft: rgba(227, 38, 82, .14);
  --gp-soft-2: rgba(227, 38, 82, .22);
  --gp-bg: #0C0C0C;
  --gp-surface: #151515;
  --gp-text: #EFEFEF;
  --gp-muted: #B3B3B3;
  --gp-border: rgba(255, 255, 255, .12);
  --gp-green: #58D6A0;
  --gp-amber: #E8B35D;
  --gp-shadow: 0 12px 30px rgba(0, 0, 0, .24);
  color-scheme: dark;
}
.people-header {
  direction: ltr;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  min-height: 68px;
  padding: 10px max(18px, calc((100vw - 1320px) / 2));
  background: color-mix(in srgb, var(--gp-surface) 92%, transparent);
  border-bottom: 1px solid var(--gp-border);
  position: sticky;
  top: 0;
  z-index: 40;
  backdrop-filter: blur(18px);
}
.people-brand {
  direction: ltr;
  display: flex;
  align-items: center;
  min-width: 0;
  text-decoration: none;
}
.people-brand img { display: block; width: auto; max-width: 150px; height: 42px; object-fit: contain; }
.profile-hub { direction: rtl; position: relative; }
.profile-trigger {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  min-height: 44px;
  border: 0;
  padding: 4px 6px;
  background: transparent;
  color: var(--gp-text);
  cursor: pointer;
  font: inherit;
}
.profile-trigger:hover { color: var(--gp-primary-dark); }
.profile-trigger > i { color: var(--gp-muted); font-size: 18px; }
.profile-trigger-avatar, .profile-identity-avatar {
  display: grid;
  place-items: center;
  flex: 0 0 36px;
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: var(--gp-soft);
  color: var(--gp-primary-dark);
  font-size: 12px;
  font-weight: 800;
}
.profile-name { max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; font-weight: 700; }
.people-shell .adm-avatar { display: none !important; }
.profile-menu {
  box-sizing: border-box;
  position: absolute;
  top: calc(100% + 10px);
  inset-inline-end: 0;
  z-index: 70;
  width: min(320px, calc(100vw - 24px));
  max-height: min(480px, calc(100vh - 88px));
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 12px;
  background: var(--gp-surface);
  border: 1px solid var(--gp-border);
  border-radius: 12px;
  box-shadow: var(--gp-shadow);
}
.profile-identity { display: flex; align-items: center; gap: 10px; min-width: 0; padding: 6px 4px 13px; }
.profile-identity > div { min-width: 0; }
.profile-identity strong, .profile-identity small { display: block; }
.profile-identity strong { overflow: hidden; font-size: 14px; text-overflow: ellipsis; white-space: nowrap; }
.profile-identity small { color: var(--gp-muted); font-size: 12px; margin-top: 3px; }
.profile-drop-enter-active, .profile-drop-leave-active { transition: opacity .16s ease, transform .16s ease; }
.profile-drop-enter-from, .profile-drop-leave-to { opacity: 0; transform: translateY(-6px) scale(.98); }
.theme-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 11px 4px; border-block: 1px solid var(--gp-border); font-size: 13px; font-weight: 700; }
.theme-segment { display: inline-flex; gap: 3px; padding: 3px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-bg); }
.theme-segment-btn { width: 34px; height: 32px; border: 0; border-radius: 12px; background: transparent; color: var(--gp-muted); cursor: pointer; font-size: 17px; }
.theme-segment-btn.active { background: var(--gp-primary); color: #fff; }
.profile-logout { display: flex; align-items: center; gap: 9px; width: 100%; padding: 11px 5px 4px; border: 0; background: transparent; color: var(--gp-muted); font: inherit; text-align: right; cursor: pointer; }
.profile-logout:hover { color: var(--gp-primary-dark); }
.profile-logout i { font-size: 18px; }
.people-top-nav {
  position: sticky;
  top: 68px;
  z-index: 35;
  width: 100%;
  margin: 0 auto;
  padding-inline: max(18px, calc((100vw - 1440px) / 2));
  overflow: hidden;
  background: color-mix(in srgb, var(--gp-surface) 92%, transparent);
  border-bottom: 1px solid var(--gp-border);
  backdrop-filter: blur(12px);
}
.people-top-nav-track {
  display: flex;
  align-items: center;
  justify-content: safe center;
  gap: 5px;
  width: 100%;
  padding: 3px 6px;
  overflow-x: auto;
  overscroll-behavior-x: contain;
  scroll-behavior: smooth;
  scroll-snap-type: x proximity;
  -webkit-overflow-scrolling: touch;
  scrollbar-width: thin;
  scrollbar-color: var(--gp-soft-2) transparent;
}
.people-top-nav-track::-webkit-scrollbar { height: 3px; }
.people-top-nav-track::-webkit-scrollbar-thumb { background: var(--gp-soft-2); border-radius: 12px; }
.people-top-nav a {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  flex: 0 0 auto;
  padding: 9px 14px;
  border-radius: 12px;
  border-bottom: 2px solid transparent;
  color: var(--gp-muted);
  text-decoration: none;
  font-size: 13px;
  font-weight: 700;
  white-space: nowrap;
  scroll-snap-align: center;
  transition: color .18s ease, background .18s ease;
}
.people-top-nav a i { font-size: 18px; }
.people-top-nav a:hover { color: var(--gp-text); }
.people-top-nav a.active { color: var(--gp-primary-dark); border-bottom-color: var(--gp-primary); }
.people-brand:focus-visible, .people-top-nav a:focus-visible,
.profile-trigger:focus-visible, .profile-logout:focus-visible,
.theme-segment-btn:focus-visible, .gp-btn:focus-visible {
  outline: 3px solid rgba(227, 38, 82, .28);
  outline-offset: 2px;
}
.people-main {
  box-sizing: border-box; width: 100%; max-width: 1440px; margin: 0 auto;
  padding: 28px clamp(24px, 3.2vw, 42px) calc(52px + env(safe-area-inset-bottom, 0px));
}
.people-toast {
  position: fixed;
  top: max(16px, env(safe-area-inset-top, 0px));
  inset-inline-start: 50%;
  transform: translateX(50%);
  box-sizing: border-box;
  display: flex;
  align-items: center;
  gap: 12px;
  width: min(460px, calc(100vw - 28px));
  padding: 14px 16px;
  overflow: hidden;
  color: var(--gp-text);
  background: color-mix(in srgb, var(--gp-surface) 94%, transparent);
  border: 1px solid var(--gp-border);
  border-radius: 12px;
  box-shadow: 0 16px 42px rgba(0, 0, 0, .2);
  backdrop-filter: blur(18px);
  z-index: 1000;
  text-align: right;
}
.people-toast--success { border-color: color-mix(in srgb, var(--gp-green) 38%, var(--gp-border)); }
.people-toast--error { border-color: color-mix(in srgb, #EF4444 38%, var(--gp-border)); }
.people-toast-icon {
  display: grid;
  place-items: center;
  flex: 0 0 38px;
  width: 38px;
  height: 38px;
  border-radius: 12px;
  background: color-mix(in srgb, var(--gp-green) 14%, transparent);
  color: var(--gp-green);
  font-size: 21px;
}
.people-toast--error .people-toast-icon {
  background: rgba(239, 68, 68, .12);
  color: #EF4444;
}
.people-toast-copy { display: grid; gap: 3px; flex: 1; min-width: 0; }
.people-toast-copy strong { font-size: 13px; font-weight: 800; }
.people-toast-copy > span { color: var(--gp-muted); font-size: 12px; line-height: 1.65; }
.people-toast-close {
  display: grid;
  place-items: center;
  flex: 0 0 30px;
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: 12px;
  background: transparent;
  color: var(--gp-muted);
  cursor: pointer;
  font-size: 18px;
}
.people-toast-close:hover { background: var(--gp-soft); color: var(--gp-text); }
.people-toast-progress {
  position: absolute;
  inset-inline: 0;
  bottom: 0;
  height: 3px;
  background: var(--gp-green);
  transform-origin: right;
  animation: people-toast-progress var(--toast-duration) linear forwards;
}
.people-toast--error .people-toast-progress { background: #EF4444; }
@keyframes people-toast-progress { to { transform: scaleX(0); } }
.toast-enter-active, .toast-leave-active { transition: opacity .22s ease, transform .22s ease; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateX(50%) translateY(-10px) scale(.98); }

.gp-card {
  background: var(--gp-surface); border: 1px solid var(--gp-border);
  border-radius: var(--gp-radius); padding: 20px; box-shadow: var(--gp-shadow);
}
.gp-btn {
  display: inline-flex; align-items: center; gap: 8px;
  border: 0; cursor: pointer; text-decoration: none;
  background: var(--gp-primary); color: #fff; font-weight: 700;
  padding: 11px 18px; border-radius: 12px; font-size: 14px;
  transition: background .2s ease, transform .15s ease;
}
.gp-btn:hover { background: var(--gp-primary-dark); }
.gp-btn:active { transform: scale(.98); }
.gp-btn:disabled { opacity: .55; cursor: not-allowed; }
.gp-btn.ghost { background: var(--gp-soft); color: var(--gp-primary-dark); }
.gp-btn.ghost:hover { background: var(--gp-soft-2); }
.gp-btn.plain { background: transparent; color: var(--gp-muted); border: 1px solid var(--gp-border); }
.gp-input, .gp-select, .gp-textarea {
  width: 100%; border: 1px solid var(--gp-border); border-radius: 12px;
  padding: 11px 14px; font-size: 14px; background: var(--gp-surface); color: var(--gp-text);
  outline: none; transition: border-color .2s ease, box-shadow .2s ease;
}
.gp-input:focus, .gp-select:focus, .gp-textarea:focus {
  border-color: var(--gp-primary); box-shadow: 0 0 0 3px var(--gp-soft-2);
}
.gp-label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
.gp-error { color: #B3261E; font-size: 12px; margin-top: 4px; }
.gp-chip {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 14px; border-radius: 12px; border: 1px solid var(--gp-border);
  background: var(--gp-surface); color: var(--gp-text); cursor: pointer; font-size: 13px; font-weight: 600;
  transition: all .15s ease;
}
.gp-chip.selected { background: var(--gp-primary); border-color: var(--gp-primary); color: #fff; }
.gp-pill {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 4px 11px; border-radius: 12px; font-size: 12px; font-weight: 700;
  background: var(--gp-soft); color: var(--gp-primary-dark);
}
.gp-pill.healthy, .gp-pill.growing { background: color-mix(in srgb, var(--gp-green) 15%, transparent); color: var(--gp-green); }
.gp-pill.attention { background: color-mix(in srgb, var(--gp-amber) 15%, transparent); color: var(--gp-amber); }
.gp-pill.muted { background: var(--gp-soft); color: var(--gp-muted); }
.gp-empty { text-align: center; padding: 36px 20px; color: var(--gp-muted); }
.gp-empty .gp-empty-icon { font-size: 40px; margin-bottom: 10px; }
.gp-section-title { font-size: 19px; font-weight: 800; margin: 0 0 4px; }
.gp-section-sub { color: var(--gp-muted); font-size: 13px; margin: 0 0 16px; }
.people-shell[data-theme='dark'] .people-toast { background: #242424; color: var(--gp-text); }
.people-shell[data-theme='dark'] .hero {
  background: linear-gradient(135deg, #26151c, #171316);
}
.people-shell[data-theme='dark'] .hero-level,
.people-shell[data-theme='dark'] .tabs,
.people-shell[data-theme='dark'] .heart-btn,
.people-shell[data-theme='dark'] .toggle,
.people-shell[data-theme='dark'] .cafe-health {
  background-color: var(--gp-surface);
  color: var(--gp-text);
}
.people-shell[data-theme='dark'] .badge.earned {
  background: linear-gradient(135deg, #26151c, #171316);
}
.people-shell[data-theme='dark'] .win { background: rgba(88, 214, 160, .1); }
.people-shell[data-theme='dark'] .win p,
.people-shell[data-theme='dark'] .hero-sub,
.people-shell[data-theme='dark'] .journey-hero p,
.people-shell[data-theme='dark'] .health-reason,
.people-shell[data-theme='dark'] .description,
.people-shell[data-theme='dark'] .contacts p,
.people-shell[data-theme='dark'] .timeline-body .learned,
.people-shell[data-theme='dark'] .assist-reason,
.people-shell[data-theme='dark'] .order-main p,
.people-shell[data-theme='dark'] .cafe-reason {
  color: var(--gp-muted);
}
.people-shell[data-theme='dark'] .cafe-permissions span,
.people-shell[data-theme='dark'] .cafe-permissions small,
.people-shell[data-theme='dark'] .grant-permissions span,
.people-shell[data-theme='dark'] .grant-permissions small {
  background: var(--gp-soft);
  color: var(--gp-muted);
}
.people-shell[data-theme='dark'] .gp-error { color: #FF8585; }
.people-shell[data-theme='dark'] .tabs button { color: var(--gp-muted); }
.people-shell[data-theme='dark'] .tabs button.active { color: #fff; }
.people-shell[data-theme='dark'] .heart-btn.active { color: var(--gp-primary-dark); }
.people-shell[data-theme='dark'] .people-top-nav a.active { color: var(--gp-primary-dark); }
.people-shell[data-theme='dark'] .toggle:has(input:checked) { color: var(--gp-primary-dark); }
.people-shell[data-theme='dark'] .cafe-cover-fallback { background: #1b1719; }
@media (max-width: 860px) {
  .people-header { min-height: 62px; padding-inline: 14px; }
  .people-top-nav { top: 62px; padding-inline: 8px; }
  .people-top-nav-track { justify-content: flex-start; }
  .people-main {
    padding-block: 20px calc(32px + env(safe-area-inset-bottom, 0px));
    padding-left: max(20px, env(safe-area-inset-left, 0px));
    padding-right: max(20px, env(safe-area-inset-right, 0px));
  }
}
@media (max-width: 520px) {
  .people-brand { gap: 8px; }
  .people-brand .brand-mark { width: 38px; height: 38px; flex-basis: 38px; }
  .people-brand small { display: none; }
  .profile-name { display: none; }
  .profile-trigger { gap: 4px; padding-inline: 2px; }
  .profile-trigger-avatar, .profile-identity-avatar { flex-basis: 34px; width: 34px; height: 34px; }
  .profile-menu {
    width: min(320px, calc(100vw - 24px));
    max-height: calc(100vh - 86px);
    max-height: calc(100dvh - 86px - env(safe-area-inset-top, 0px));
  }
  .people-top-nav a { padding-inline: 11px; }
  .people-main {
    padding-block: 16px calc(28px + env(safe-area-inset-bottom, 0px));
    padding-left: max(18px, env(safe-area-inset-left, 0px));
    padding-right: max(18px, env(safe-area-inset-right, 0px));
  }
}
@media (prefers-reduced-motion: reduce) {
  .people-shell *, .people-shell *::before, .people-shell *::after {
    scroll-behavior: auto !important;
    transition-duration: .01ms !important;
  }
}
</style>
