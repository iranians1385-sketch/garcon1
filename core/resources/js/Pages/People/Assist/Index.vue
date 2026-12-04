<template>
  <div>
    <header class="page-head">
      <div>
        <h1>Garcon Assist</h1>
        <p>برای شروع همراهی، یک مجموعه را انتخاب کن.</p>
      </div>
      <div class="assist-search" role="search">
        <i class="bx bx-search" aria-hidden="true"></i>
        <input
          v-model="search"
          type="search"
          inputmode="search"
          aria-label="جست‌وجوی مجموعه"
          placeholder="نام مجموعه، مالک یا وضعیت..."
        />
        <button v-if="search" type="button" aria-label="پاک کردن جست‌وجو" @click="clearSearch">
          <i class="bx bx-x"></i>
        </button>
        <kbd v-else>/</kbd>
      </div>
    </header>

    <div class="assist-toolbar">
      <div class="assist-filters" role="tablist" aria-label="فیلتر مجموعه‌ها">
        <button v-for="filter in filters" :key="filter.key" type="button"
          class="gp-chip" :class="{ selected: activeFilter === filter.key }"
          role="tab" :aria-selected="activeFilter === filter.key" @click="activeFilter = filter.key">
          {{ filter.label }}
          <span class="filter-count">{{ filterCount(filter.key) }}</span>
        </button>
      </div>
      <span class="result-count" aria-live="polite">{{ filteredCafes.length }} مجموعه</span>
    </div>

    <div v-if="filteredCafes.length" class="assist-grid">
      <article v-for="cafe in filteredCafes" :key="cafe.id" class="gp-card assist-card">
        <div class="assist-head">
          <img v-if="cafe.logo_url" class="cafe-logo" :src="cafe.logo_url" :alt="cafe.title" />
          <span v-else class="avatar">{{ initialsOf(cafe.title) }}</span>
          <div class="assist-title">
            <h3>{{ cafe.title }}</h3>
            <p v-if="cafe.address"><i class="bx bx-map"></i>{{ cafe.address }}</p>
          </div>
          <span class="gp-pill health-pill" :class="[cafe.health.tone, { live: cafe.session_active }]">
            <span v-if="cafe.session_active" class="live-dot"></span>
            {{ cafe.session_active ? 'همراهی فعال' : cafe.health.label }}
          </span>
        </div>
        <div class="assist-card-body">
          <p class="owner-line">
            <i class="bx bx-user" aria-hidden="true"></i>
            <span>{{ cafe.owner_name || 'مالک ثبت نشده' }}</span>
            <b>مالک مجموعه</b>
            <span v-if="cafe.last_interaction_at" class="last-interaction">{{ relativeTime(cafe.last_interaction_at) }}</span>
          </p>
          <p class="assist-reason">{{ cafe.health.reason }}</p>
          <div class="permissions">
            <span v-for="permission in cafe.permissions.slice(0, 4)" :key="permission" class="gp-pill muted">
              {{ permissionLabels[permission] || permission }}
            </span>
            <span v-if="cafe.permissions.length > 4" class="gp-pill muted">+{{ cafe.permissions.length - 4 }}</span>
          </div>
        </div>
        <div class="assist-actions">
          <button type="button" class="gp-btn" :disabled="!cafe.can_assist" @click="startAssist(cafe.id)">
            <i :class="cafe.can_assist ? 'bx bx-coffee' : 'bx bx-lock-alt'" aria-hidden="true"></i>
            {{ !cafe.can_assist ? 'دسترسی لغو شده' : cafe.session_active ? 'ادامه همراهی' : 'شروع همراهی' }}
          </button>
          <Link :href="route('people.cafes.show', { restaurant: cafe.id })" class="gp-btn ghost">نمایش مجموعه</Link>
        </div>
      </article>
    </div>
    <div v-else class="gp-card gp-empty">
      <div class="gp-empty-icon"><i class="bx bx-shield"></i></div>
      <h3>{{ search ? 'نتیجه‌ای پیدا نشد' : 'مجموعه‌ای برای همراهی پیدا نشد' }}</h3>
      <p>{{ search ? 'عبارت یا فیلتر جست‌وجو را تغییر بده.' : 'فقط مجموعه‌هایی که مالک ثبت‌شده دارند اینجا نمایش داده می‌شوند.' }}</p>
      <button v-if="search || activeFilter !== 'all'" type="button" class="gp-btn plain" @click="resetFilters">پاک کردن فیلترها</button>
    </div>
  </div>
</template>

<script>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleAssistIndex',
  layout: PeopleLayout,
  components: { Link },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);
    const search = ref('');
    const activeFilter = ref('all');
    const now = ref(Date.now());
    let clockTimer = null;
    const filters = [
      { key: 'all', label: 'همه مجموعه‌ها' },
      { key: 'active', label: 'همراهی فعال' },
      { key: 'attention', label: 'نیازمند توجه' },
      { key: 'available', label: 'در دسترس' },
    ];

    const normalizeSearch = (value) => String(value || '')
      .toLowerCase()
      .replace(/[يى]/g, 'ی')
      .replace(/[كک]/g, 'ک')
      .replace(/[أإآء]/g, 'ا')
      .replace(/[\u064B-\u065F]/g, '')
      .replace(/\s+/g, ' ')
      .trim();

    const filterCount = (key) => {
      const all = props.value.cafes || [];
      if (key === 'active') return all.filter((cafe) => cafe.session_active).length;
      if (key === 'attention') return all.filter((cafe) => cafe.health?.tone === 'attention').length;
      if (key === 'available') return all.filter((cafe) => cafe.can_assist).length;
      return all.length;
    };

    const cafes = computed(() => props.value.cafes || []);
    const filteredCafes = computed(() => {
      const term = normalizeSearch(search.value);
      const matches = cafes.value.filter((cafe) => {
        if (activeFilter.value === 'active' && !cafe.session_active) return false;
        if (activeFilter.value === 'attention' && cafe.health?.tone !== 'attention') return false;
        if (activeFilter.value === 'available' && !cafe.can_assist) return false;
        if (!term) return true;

        const permissionText = (cafe.permissions || [])
          .map((permission) => props.value.permissionLabels?.[permission] || permission)
          .join(' ');
        const haystack = normalizeSearch([
          cafe.title,
          cafe.address,
          cafe.owner_name,
          cafe.health?.label,
          cafe.health?.reason,
          permissionText,
        ].filter(Boolean).join(' '));
        return haystack.includes(term);
      });

      if (!term) return matches;
      return [...matches].sort((a, b) => {
        const getScore = (cafe) => {
          const title = normalizeSearch(cafe.title);
          const owner = normalizeSearch(cafe.owner_name);
          if (title === term) return 0;
          if (title.startsWith(term)) return 1;
          if (owner === term) return 2;
          if (title.includes(term)) return 3;
          return 4;
        };
        return getScore(a) - getScore(b);
      });
    });

    const relativeTime = (isoDate) => {
      if (!isoDate) return '';
      const elapsed = Math.max(0, Math.floor((now.value - new Date(isoDate).getTime()) / 1000));
      if (elapsed < 60) return 'الان';
      if (elapsed < 3600) return `${Math.floor(elapsed / 60)} دقیقه پیش`;
      if (elapsed < 86400) return `${Math.floor(elapsed / 3600)} ساعت پیش`;
      const days = Math.floor(elapsed / 86400);
      return days === 1 ? 'دیروز' : `${days} روز پیش`;
    };

    const clearSearch = () => { search.value = ''; };
    const resetFilters = () => { search.value = ''; activeFilter.value = 'all'; };
    const searchShortcut = (event) => {
      if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
      const tag = event.target?.tagName?.toLower?.();
      if (tag === 'input' || tag === 'textarea') return;
      event.preventDefault();
      document.querySelector('.assist-search input')?.focus();
    };

    const startAssist = (restaurantId) => Inertia.post(route('people.assist.start', { restaurant: restaurantId }));
    onMounted(() => {
      clockTimer = window.setInterval(() => { now.value = Date.now(); }, 60000);
      window.addEventListener('keydown', searchShortcut);
    });
    onBeforeUnmount(() => {
      window.clearInterval(clockTimer);
      window.removeEventListener('keydown', searchShortcut);
    });
    return {
      route,
      cafes,
      filteredCafes,
      search,
      activeFilter,
      filters,
      filterCount,
      relativeTime,
      clearSearch,
      resetFilters,
      permissionLabels: computed(() => props.value.permissionLabels || {}),
      startAssist, initialsOf,
    };
  },
};
</script>

<style scoped>
.page-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
.page-head h1 { margin: 0 0 6px; font-size: 27px; }
.page-head p { margin: 0; color: var(--gp-muted); line-height: 1.9; max-width: 720px; }
.assist-search {
  position: relative;
  display: flex;
  align-items: center;
  width: min(380px, 100%);
  min-width: min(320px, 100%);
  height: 46px;
  border: 1px solid var(--gp-border);
  border-radius: 12px;
  background: var(--gp-surface);
  box-shadow: 0 6px 18px rgba(227, 38, 82, .05);
}
.assist-search > i { position: absolute; inset-inline-start: 14px; color: var(--gp-muted); font-size: 19px; }
.assist-search input {
  width: 100%;
  height: 100%;
  border: 0;
  outline: 0;
  padding-inline: 44px 38px;
  background: transparent;
  color: var(--gp-text);
  font: inherit;
  font-size: 13px;
}
.assist-search input::placeholder { color: var(--gp-muted); }
.assist-search:focus-within { border-color: var(--gp-primary); box-shadow: 0 0 0 3px var(--gp-soft-2); }
.assist-search button, .assist-search kbd {
  position: absolute;
  inset-inline-start: 10px;
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  border: 0;
  border-radius: 12px;
  background: var(--gp-soft);
  color: var(--gp-muted);
  font: inherit;
  line-height: 1;
}
.assist-search button { cursor: pointer; }
.assist-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
.assist-filters { display: flex; flex-wrap: wrap; gap: 7px; }
.assist-filters .gp-chip { padding: 7px 11px; }
.filter-count { min-width: 20px; height: 20px; display: inline-grid; place-items: center; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary-dark); font-size: 11px; }
.gp-chip.selected .filter-count { background: rgba(255,255,255,.18); color: #fff; }
.result-count { flex: 0 0 auto; color: var(--gp-muted); font-size: 12px; }
.assist-grid {
  display: grid;
  grid-template-columns: 1fr;
  gap: 12px;
}
.assist-card { display: grid; grid-template-columns: minmax(260px, .8fr) minmax(280px, 1.2fr) auto; align-items: center; gap: 16px; padding: 16px 18px; }
.assist-head { display: flex; gap: 12px; align-items: center; min-width: 0; }
.assist-title { min-width: 0; flex: 1; }
.assist-head h3 { margin: 0; }
.assist-head h3 { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.assist-head p { display: flex; align-items: center; gap: 3px; margin: 3px 0 0; color: var(--gp-muted); font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.assist-head .health-pill { margin-inline-start: 2px; flex: 0 0 auto; }
.live-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; box-shadow: 0 0 0 3px color-mix(in srgb, currentColor 16%, transparent); }
.cafe-logo { width: 48px; height: 48px; border-radius: 12px; object-fit: cover; flex: 0 0 auto; }
.assist-card-body { min-width: 0; }
.assist-reason { margin: 5px 0 0; color: var(--gp-muted); font-size: 12px; line-height: 1.65; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.permissions { display: flex; flex-wrap: wrap; gap: 6px; }
.permissions .gp-pill { padding: 4px 8px; font-size: 11px; }
.owner-line { margin: 0; color: var(--gp-text); font-size: 12px; display: flex; align-items: center; gap: 6px; }
.owner-line b { color: var(--gp-muted); font-size: 11px; font-weight: 600; }
.last-interaction { margin-inline-start: auto; color: var(--gp-muted); font-size: 11px; white-space: nowrap; }
.assist-actions { display: flex; gap: 7px; justify-content: flex-end; flex-wrap: nowrap; }
.assist-actions .gp-btn { white-space: nowrap; padding: 9px 13px; font-size: 12px; }
.gp-empty .gp-btn { margin: 12px auto 0; }
@media (max-width: 980px) {
  .assist-card { grid-template-columns: minmax(220px, 1fr) minmax(220px, 1fr); }
  .assist-actions { grid-column: 1 / -1; justify-content: flex-end; border-top: 1px solid var(--gp-border); padding-top: 12px; }
}
@media (max-width: 720px) {
  .page-head { align-items: stretch; flex-direction: column; }
  .assist-search { width: 100%; min-width: 0; }
  .assist-toolbar { align-items: flex-start; }
  .assist-filters { flex-wrap: nowrap; max-width: calc(100% - 64px); overflow-x: auto; padding-bottom: 3px; }
  .assist-filters .gp-chip { flex: 0 0 auto; }
  .assist-card { grid-template-columns: 1fr; gap: 10px; padding: 14px; }
  .assist-card-body { border-top: 1px solid var(--gp-border); padding-top: 10px; }
  .assist-actions { grid-column: auto; }
  .assist-actions .gp-btn { flex: 1; justify-content: center; }
  .assist-reason { white-space: normal; }
  .last-interaction { display: none; }
  .result-count { margin-top: 8px; }
}
</style>
