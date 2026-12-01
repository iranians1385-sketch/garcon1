<template>
  <div class="app-shell" dir="rtl" :data-theme="theme">
    <header class="app-header">
      <div class="brand">
        <img v-if="!logoFailed" class="brand-logo" :src="brandLogoUrl" alt="Garcon" @error="logoFailed = true" />
        <div v-else class="brand-logo-fallback">G</div>
        <div class="brand-text">
          <strong>پنل نماینده فروش</strong>
          <small>گارسون</small>
        </div>
      </div>

      <div class="header-left">
        <div ref="profileMenuRef" class="profile-menu">
          <button type="button" class="profile-btn" @click="isProfileOpen = !isProfileOpen">
            <span class="profile-avatar">{{ userInitials }}</span>
            <span class="profile-meta">
              <strong class="profile-name">{{ userName }}</strong>
            </span>
            <i class="bx bx-chevron-down profile-chevron"></i>
          </button>
          <div v-if="isProfileOpen" class="profile-dropdown">
            <a :href="route('logout')" @click.prevent="logout"><i class="bx bx-log-out"></i><span>خروج از حساب</span></a>
          </div>
        </div>
        <button type="button" class="theme-toggle" :aria-label="theme === 'dark' ? 'لایت مود' : 'دارک مود'" @click="toggleTheme">
          <i :class="theme === 'dark' ? 'bx bx-sun' : 'bx bx-moon'"></i>
        </button>
      </div>
    </header>

    <nav class="top-nav">
      <Link :href="route('sales-rep.dashboard')" :class="{ active: isNavActive('dashboard') }">
        <i class="bx bx-home-alt"></i><span>داشبورد</span>
      </Link>
      <Link :href="route('sales-rep.earnings')" :class="{ active: isNavActive('earnings') }">
        <i class="bx bx-line-chart"></i><span>درآمدها</span>
      </Link>
      <Link :href="route('sales-rep.withdrawals')" :class="{ active: isNavActive('withdrawals') }">
        <i class="bx bx-wallet"></i><span>برداشت</span>
      </Link>
    </nav>

    <main class="app-main">
      <slot />
    </main>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../composables/useAppRoute';

const page = usePage();
const theme = ref('light');
const isProfileOpen = ref(false);
const profileMenuRef = ref(null);
const logoFailed = ref(false);

const sharedProps = computed(() => {
  const props = page?.props;
  if (props && typeof props === 'object' && 'value' in props) return props.value || {};
  return props || {};
});

const route = useAppRoute(() => sharedProps.value);
const userName = computed(() => sharedProps.value?.auth?.user?.name || 'نماینده');
const userInitials = computed(() => {
  const parts = String(userName.value).trim().split(/\s+/).filter(Boolean);
  if (!parts.length) return 'ن';
  return parts.slice(0, 2).map((p) => p[0]).join('');
});
const brandLogoUrl = computed(() => sharedProps.value?.settings?.site_logo_url || '');

const isNavActive = (section) => {
  const path = window.location.pathname;
  if (section === 'dashboard') return path.includes('/sales-rep/dashboard');
  if (section === 'earnings') return path.includes('/sales-rep/earnings');
  if (section === 'withdrawals') return path.includes('/sales-rep/withdrawals');
  return false;
};

const toggleTheme = () => {
  theme.value = theme.value === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', theme.value);
  localStorage.setItem('app-theme', theme.value);
};

const logout = () => {
  const logoutUrl = route('logout');
  const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = logoutUrl === '#' ? '/logout' : logoutUrl;
  const tokenInput = document.createElement('input');
  tokenInput.type = 'hidden';
  tokenInput.name = '_token';
  tokenInput.value = csrfToken || '';
  form.appendChild(tokenInput);
  document.body.appendChild(form);
  form.submit();
};

const handleDocumentClick = (event) => {
  if (!isProfileOpen.value) return;
  if (profileMenuRef.value && !profileMenuRef.value.contains(event.target)) {
    isProfileOpen.value = false;
  }
};

onMounted(() => {
  const savedTheme = localStorage.getItem('app-theme');
  theme.value = savedTheme || 'light';
  document.documentElement.setAttribute('data-theme', theme.value);
  document.addEventListener('click', handleDocumentClick);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick);
});
</script>

<script>
export default { name: 'SalesRepLayout' };
</script>

<style scoped>
.app-shell {
  --bg-main: #FEFEFE;
  --panel-bg: #00000008;
  --panel-border: rgba(255, 255, 255, 0.48);
  --text-main: #1D1D1D;
  --text-muted: #585959;
  --nav-link: #303030;
  --nav-hover: #00000008;
  --btn-bg: hsl(0 0% 100% / 0.4);
  --btn-border: rgba(255, 255, 255, 0.38);
  --dropdown-bg: #ffffffd9;
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-700: #ef5a7c;
  --ring-soft: rgba(227, 38, 82, 0.2);
  --glass-filter: blur(18px) saturate(1.28);
  --glass-inset: none;
  --shadow-strong: none;
  min-height: 100vh;
  padding: 0.65rem 0.85rem 1rem;
  background:
    radial-gradient(ellipse 90% 55% at 8% -8%, rgba(227, 38, 82, 0.1), transparent 52%),
    var(--bg-main);
  color: var(--text-main);
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
}
.app-shell[data-theme='dark'] {
  --bg-main: #0C0C0C;
  --panel-bg: #ffffff08;
  --panel-border: rgba(255, 255, 255, 0.12);
  --text-main: #EFEFEF;
  --text-muted: #B3B3B3;
  --nav-link: #EAEAEA;
  --nav-hover: #ffffff08;
  --btn-bg: #ffffff08;
  --btn-border: rgba(255, 255, 255, 0.14);
  --dropdown-bg: hsl(0 0% 6% / 0.72);
  --brand-500: #e32652;
  --brand-600: #e83d64;
  --brand-700: #ef5a7c;
  --ring-soft: rgba(227, 38, 82, 0.3);
  --glass-inset: none;
}
.app-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.55rem 0.75rem;
  background: var(--panel-bg);
  border-radius: 10px;
  border: 1px solid var(--panel-border);
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
  box-shadow: none;
}
.brand { display: flex; align-items: center; gap: 0.7rem; }
.brand-logo { width: 38px; height: 38px; object-fit: contain; border-radius: 10px; }
.brand-logo-fallback {
  width: 38px; height: 38px; display: grid; place-items: center; border-radius: 10px;
  color: #fff; font-size: 0.76rem; font-weight: 700;
  background: linear-gradient(135deg, var(--brand-700), var(--brand-500));
}
.brand-text { display: flex; flex-direction: column; line-height: 1.1; }
.brand-text small { font-size: 0.72rem; color: var(--text-muted); }
.top-nav {
  display: flex;
  justify-content: center;
  gap: 0.3rem;
  flex-wrap: wrap;
  background: var(--panel-bg);
  border: 1px solid var(--panel-border);
  border-radius: 10px;
  padding: 0.3rem 0.4rem;
  backdrop-filter: var(--glass-filter);
  -webkit-backdrop-filter: var(--glass-filter);
  box-shadow: none;
}
.top-nav a {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  border-radius: 10px;
  padding: 0.38rem 0.65rem;
  text-decoration: none;
  color: var(--nav-link);
  font-size: 0.84rem;
  font-weight: 600;
}
.top-nav a.active {
  background: linear-gradient(135deg, var(--brand-700), var(--brand-500));
  color: #fff; box-shadow: none;
}
.header-left { display: flex; align-items: center; gap: 0.55rem; }
.profile-menu { position: relative; }
.profile-btn {
  display: inline-flex; align-items: center; gap: 0.45rem; border: 1px solid var(--btn-border);
  background: var(--btn-bg); border-radius: 10px; padding: 0.35rem 0.65rem; cursor: pointer; color: var(--text-main);
}
.profile-avatar {
  width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center;
  background: linear-gradient(135deg, var(--brand-700), var(--brand-500)); color: #fff; font-size: 0.72rem;
}
.profile-dropdown {
  position: absolute; left: 0; top: calc(100% + 0.4rem); min-width: 180px;
  background: var(--dropdown-bg); border: 1px solid var(--panel-border); border-radius: 10px;
  box-shadow: none; padding: 0.35rem; z-index: 50;
}
.profile-dropdown a {
  display: flex; align-items: center; gap: 0.45rem; padding: 0.55rem 0.65rem;
  text-decoration: none; color: var(--text-main); border-radius: 10px; font-size: 0.86rem;
}
.theme-toggle {
  border: 1px solid var(--btn-border); background: var(--btn-bg); color: var(--text-main);
  border-radius: 10px; width: 42px; height: 42px; display: grid; place-items: center; cursor: pointer;
}
.app-main { margin-top: 0.15rem; }
</style>
