<template>
  <div>
    <header class="page-head">
      <h1>Garcon Assist ☕</h1>
      <p>با اعتماد گارسون وارد فضای کافه‌ها شو و مستقیم کمکشون کن — بدون پسورد مالک، بدون تأیید هر باره. همه کارها با اسم خودت ثبت می‌شن.</p>
    </header>

    <div v-if="cafes.length" class="assist-grid">
      <article v-for="cafe in cafes" :key="cafe.id" class="gp-card assist-card">
        <div class="assist-head">
          <img v-if="cafe.logo_url" class="cafe-logo" :src="cafe.logo_url" :alt="cafe.title" />
          <span v-else class="avatar">{{ initialsOf(cafe.title) }}</span>
          <div>
            <h3>{{ cafe.title }}</h3>
            <p v-if="cafe.address">{{ cafe.address }}</p>
          </div>
          <span class="gp-pill" :class="cafe.health.tone">{{ cafe.health.label }}</span>
        </div>
        <p class="assist-reason">{{ cafe.health.reason }}</p>
        <div class="permissions">
          <span v-for="permission in cafe.permissions" :key="permission" class="gp-pill muted">
            {{ permissionLabels[permission] || permission }}
          </span>
        </div>
        <p class="access-note">
          <i class="bx bx-shield-quarter"></i>
          دسترسی مالی، تراکنش و تنظیمات امنیتی همیشه بیرون از Assist می‌مونن.
        </p>
        <div class="assist-actions">
          <button type="button" class="gp-btn" @click="startAssist(cafe.id)">
            {{ cafe.session_active ? 'ادامه کمک به این کافه' : 'کمک به این کافه ☕' }}
          </button>
          <Link :href="route('people.cafes.show', { restaurant: cafe.id })" class="gp-btn ghost">قصه کافه</Link>
        </div>
      </article>
    </div>
    <div v-else class="gp-card gp-empty">
      <div class="gp-empty-icon">🛡️</div>
      <h3>هنوز دسترسی Assist نداری</h3>
      <p>وقتی مدیریت گارسون کافه‌ای رو بهت بسپره، اینجا می‌تونی با یه کلیک وارد فضای کمکش بشی.</p>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';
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
    const startAssist = (restaurantId) => Inertia.post(route('people.assist.start', { restaurant: restaurantId }));
    return {
      route,
      cafes: computed(() => props.value.cafes || []),
      permissionLabels: computed(() => props.value.permissionLabels || {}),
      startAssist, initialsOf,
    };
  },
};
</script>

<style scoped>
.page-head { margin-bottom: 20px; }
.page-head h1 { margin: 0 0 6px; font-size: 27px; }
.page-head p { margin: 0; color: var(--gp-muted); line-height: 1.9; max-width: 720px; }
.assist-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 16px; }
.assist-card { display: flex; flex-direction: column; gap: 12px; }
.assist-head { display: flex; gap: 12px; align-items: center; }
.assist-head h3 { margin: 0; }
.assist-head p { margin: 2px 0 0; color: var(--gp-muted); font-size: 12px; }
.assist-head .gp-pill { margin-inline-start: auto; }
.cafe-logo { width: 44px; height: 44px; border-radius: 12px; object-fit: cover; }
.assist-reason { margin: 0; color: #5C4A52; font-size: 13px; line-height: 1.85; }
.permissions { display: flex; flex-wrap: wrap; gap: 6px; }
.access-note { margin: 0; font-size: 12px; color: var(--gp-muted); display: flex; gap: 6px; align-items: center; }
.assist-actions { margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap; }
</style>
