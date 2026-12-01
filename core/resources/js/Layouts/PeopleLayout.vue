<template>
  <div class="people-shell" dir="rtl" lang="fa">
    <aside class="people-sidebar">
      <div class="brand">
        <div class="brand-mark">G</div>
        <div>
          <strong>Garcon People</strong>
          <small>فضای همراهان جامعه</small>
        </div>
      </div>

      <nav class="side-nav" aria-label="ناوبری اصلی">
        <Link v-for="item in navItems" :key="item.key" :href="item.href" :class="{ active: isActive(item.key) }">
          <i :class="item.icon"></i><span>{{ item.label }}</span>
        </Link>
      </nav>

      <div class="side-user">
        <span class="avatar">{{ userInitials }}</span>
        <div>
          <strong>{{ userName }}</strong>
          <small>همراه جامعه گارسون</small>
        </div>
        <button type="button" class="logout-btn" title="خروج" @click="logout"><i class="bx bx-log-out"></i></button>
      </div>
    </aside>

    <div class="people-main-wrap">
      <header class="people-header">
        <div class="brand compact">
          <div class="brand-mark">G</div>
          <strong>Garcon People</strong>
        </div>
        <div class="header-user">
          <span class="avatar">{{ userInitials }}</span>
          <strong>{{ userName }}</strong>
          <button type="button" class="logout-btn" title="خروج" @click="logout"><i class="bx bx-log-out"></i></button>
        </div>
      </header>

      <main class="people-main">
        <slot />
      </main>
    </div>

    <nav class="bottom-nav" aria-label="ناوبری موبایل">
      <Link v-for="item in navItems" :key="item.key" :href="item.href" :class="{ active: isActive(item.key) }">
        <i :class="item.icon"></i><span>{{ item.label }}</span>
      </Link>
    </nav>

    <Transition name="toast">
      <div v-if="toast" class="people-toast" :class="toast.type" role="status">{{ toast.message }}</div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import { useAppRoute } from '../composables/useAppRoute';
import { initialsOf } from '../utils/peopleFormat';

const page = usePage();
const sharedProps = computed(() => page.props.value || {});
const route = useAppRoute(() => sharedProps.value);

const userName = computed(() => sharedProps.value?.auth?.user?.name || 'رفیق');
const userInitials = computed(() => initialsOf(userName.value));

const navItems = computed(() => [
  { key: 'home', label: 'خانه', icon: 'bx bx-home-heart', href: route('people.home') },
  { key: 'cafes', label: 'کافه‌های ما', icon: 'bx bx-coffee', href: route('people.cafes.index') },
  { key: 'journal', label: 'دفتر قهوه', icon: 'bx bx-book-heart', href: route('people.journal.index') },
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

const logout = () => Inertia.post(route('logout'));

const toast = ref(null);
let toastTimer = null;
watch(
  () => sharedProps.value?.flash,
  (flash) => {
    const message = flash?.success || flash?.error;
    if (!message) return;
    toast.value = { message, type: flash?.error ? 'error' : 'success' };
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.value = null; }, 4500);
  },
  { immediate: true, deep: true }
);
onBeforeUnmount(() => clearTimeout(toastTimer));
</script>

<style>
.people-shell {
  --gp-primary: #E32652;
  --gp-primary-dark: #C21847;
  --gp-soft: #FFF0F3;
  --gp-soft-2: #FFE3EB;
  --gp-bg: #FFFBFC;
  --gp-surface: #FFFFFF;
  --gp-text: #2B2126;
  --gp-muted: #8A7B82;
  --gp-border: #F3E2E8;
  --gp-green: #2E9E6B;
  --gp-amber: #D98A16;
  --gp-radius: 20px;
  --gp-shadow: 0 10px 30px rgba(227, 38, 82, 0.08);
  display: flex;
  min-height: 100vh;
  background: var(--gp-bg);
  color: var(--gp-text);
  font-family: inherit;
}
.people-sidebar {
  width: 264px;
  flex: 0 0 264px;
  display: flex;
  flex-direction: column;
  gap: 24px;
  padding: 24px 18px;
  background: var(--gp-surface);
  border-inline-end: 1px solid var(--gp-border);
  position: sticky;
  top: 0;
  height: 100vh;
}
.brand { display: flex; align-items: center; gap: 12px; }
.brand-mark {
  width: 44px; height: 44px; border-radius: 14px;
  display: grid; place-items: center;
  background: var(--gp-primary); color: #fff;
  font-size: 22px; font-weight: 800;
  box-shadow: var(--gp-shadow);
}
.brand strong { display: block; font-size: 17px; }
.brand small { color: var(--gp-muted); font-size: 12px; }
.side-nav { display: flex; flex-direction: column; gap: 6px; }
.side-nav a {
  display: flex; align-items: center; gap: 12px;
  padding: 12px 14px; border-radius: 14px;
  color: var(--gp-text); text-decoration: none; font-weight: 600;
  transition: background .2s ease, color .2s ease, transform .2s ease;
}
.side-nav a i { font-size: 20px; color: var(--gp-muted); }
.side-nav a:hover { background: var(--gp-soft); }
.side-nav a.active { background: var(--gp-soft); color: var(--gp-primary-dark); }
.side-nav a.active i { color: var(--gp-primary); }
.side-user {
  margin-top: auto; display: flex; align-items: center; gap: 10px;
  padding: 12px; border-radius: 16px; background: var(--gp-soft);
}
.side-user strong { display: block; font-size: 14px; }
.side-user small { color: var(--gp-muted); font-size: 11px; }
.avatar {
  width: 38px; height: 38px; border-radius: 50%;
  display: grid; place-items: center; flex: 0 0 38px;
  background: var(--gp-soft-2); color: var(--gp-primary-dark); font-weight: 800;
}
.logout-btn {
  margin-inline-start: auto; border: 0; background: transparent;
  color: var(--gp-muted); font-size: 19px; cursor: pointer; padding: 6px;
}
.logout-btn:hover { color: var(--gp-primary); }
.people-main-wrap { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.people-header {
  display: none; align-items: center; justify-content: space-between;
  padding: 14px 18px; background: var(--gp-surface);
  border-bottom: 1px solid var(--gp-border);
  position: sticky; top: 0; z-index: 20;
}
.header-user { display: flex; align-items: center; gap: 8px; }
.people-main { width: 100%; max-width: 1120px; margin: 0 auto; padding: 28px 24px 110px; }
.bottom-nav {
  display: none; position: fixed; bottom: 0; inset-inline: 0; z-index: 30;
  background: rgba(255,255,255,.96); backdrop-filter: blur(10px);
  border-top: 1px solid var(--gp-border);
  padding: 8px 6px calc(8px + env(safe-area-inset-bottom));
}
.bottom-nav a {
  flex: 1; display: flex; flex-direction: column; align-items: center; gap: 2px;
  color: var(--gp-muted); text-decoration: none; font-size: 11px; font-weight: 600;
  padding: 6px 2px; border-radius: 12px;
}
.bottom-nav a i { font-size: 21px; }
.bottom-nav a.active { color: var(--gp-primary); background: var(--gp-soft); }
.people-toast {
  position: fixed; bottom: 96px; inset-inline-start: 50%; transform: translateX(50%);
  background: var(--gp-text); color: #fff; padding: 12px 20px; border-radius: 999px;
  box-shadow: 0 14px 34px rgba(0,0,0,.2); z-index: 60; font-weight: 600; max-width: 90vw; text-align: center;
}
.people-toast.error { background: #B3261E; }
.toast-enter-active, .toast-leave-active { transition: all .3s ease; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateX(50%) translateY(10px); }

/* Shared People building blocks */
.gp-card {
  background: var(--gp-surface); border: 1px solid var(--gp-border);
  border-radius: var(--gp-radius); padding: 20px; box-shadow: var(--gp-shadow);
}
.gp-btn {
  display: inline-flex; align-items: center; gap: 8px;
  border: 0; cursor: pointer; text-decoration: none;
  background: var(--gp-primary); color: #fff; font-weight: 700;
  padding: 11px 18px; border-radius: 999px; font-size: 14px;
  transition: background .2s ease, transform .15s ease;
}
.gp-btn:hover { background: var(--gp-primary-dark); }
.gp-btn:active { transform: scale(.98); }
.gp-btn:disabled { opacity: .55; cursor: not-allowed; }
.gp-btn.ghost { background: var(--gp-soft); color: var(--gp-primary-dark); }
.gp-btn.ghost:hover { background: var(--gp-soft-2); }
.gp-btn.plain { background: transparent; color: var(--gp-muted); border: 1px solid var(--gp-border); }
.gp-input, .gp-select, .gp-textarea {
  width: 100%; border: 1px solid var(--gp-border); border-radius: 14px;
  padding: 11px 14px; font-size: 14px; background: #fff; color: var(--gp-text);
  outline: none; transition: border-color .2s ease, box-shadow .2s ease;
}
.gp-input:focus, .gp-select:focus, .gp-textarea:focus {
  border-color: var(--gp-primary); box-shadow: 0 0 0 3px var(--gp-soft-2);
}
.gp-label { display: block; font-size: 13px; font-weight: 700; margin-bottom: 6px; }
.gp-error { color: #B3261E; font-size: 12px; margin-top: 4px; }
.gp-chip {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 14px; border-radius: 999px; border: 1px solid var(--gp-border);
  background: #fff; cursor: pointer; font-size: 13px; font-weight: 600;
  transition: all .15s ease;
}
.gp-chip.selected { background: var(--gp-primary); border-color: var(--gp-primary); color: #fff; }
.gp-pill {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 4px 11px; border-radius: 999px; font-size: 12px; font-weight: 700;
  background: var(--gp-soft); color: var(--gp-primary-dark);
}
.gp-pill.healthy, .gp-pill.growing { background: #E7F6EE; color: var(--gp-green); }
.gp-pill.attention { background: #FFF3E0; color: var(--gp-amber); }
.gp-pill.muted { background: #F1ECEE; color: var(--gp-muted); }
.gp-empty { text-align: center; padding: 36px 20px; color: var(--gp-muted); }
.gp-empty .gp-empty-icon { font-size: 40px; margin-bottom: 10px; }
.gp-section-title { font-size: 19px; font-weight: 800; margin: 0 0 4px; }
.gp-section-sub { color: var(--gp-muted); font-size: 13px; margin: 0 0 16px; }

@media (max-width: 860px) {
  .people-sidebar { display: none; }
  .people-header { display: flex; }
  .bottom-nav { display: flex; }
  .people-main { padding: 20px 16px 110px; }
  .people-toast { bottom: 92px; }
}
</style>
