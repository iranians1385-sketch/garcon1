<template>
  <article class="cafe-card">
    <div class="cafe-body">
      <div class="cafe-head">
        <img v-if="cafe.logo_url" class="cafe-logo" :src="cafe.logo_url" :alt="cafe.title" />
        <span v-else class="avatar">{{ initialsOf(cafe.title) }}</span>
        <div>
          <h3>{{ cafe.title }}</h3>
          <p v-if="cafe.address" class="cafe-address"><i class="bx bx-map"></i> {{ cafe.address }}</p>
        </div>
        <span class="gp-pill cafe-health" :class="cafe.health.tone">{{ cafe.health.label }}</span>
      </div>
      <p class="cafe-reason">{{ cafe.health.reason }}</p>
      <div class="cafe-meta">
        <span><i class="bx bx-time"></i> آخرین دیدار: {{ faRelative(cafe.last_interaction_at) }}</span>
        <span class="gp-pill" :class="cafe.session_active ? 'healthy' : 'muted'">
          {{ cafe.session_active ? 'فضای کار باز است' : cafe.relationship_label }}
        </span>
      </div>
      <div v-if="visiblePermissions.length" class="cafe-permissions" aria-label="دسترسی‌های این مجموعه">
        <span v-for="permission in visiblePermissions" :key="permission">{{ permissionLabels[permission] || permission }}</span>
        <small v-if="cafe.permissions.length > visiblePermissions.length">+{{ faNumber(cafe.permissions.length - visiblePermissions.length) }}</small>
      </div>
      <div class="cafe-actions">
        <Link :href="showUrl" class="gp-btn ghost">نمایش مجموعه</Link>
        <button type="button" class="gp-btn" @click="$emit('assist', cafe)">
          <i class="bx bx-coffee" aria-hidden="true"></i> {{ cafe.session_active ? 'ادامه کار' : 'شروع کمک' }}
        </button>
      </div>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { faNumber, faRelative, initialsOf } from '../../utils/peopleFormat';

const props = defineProps({ cafe: { type: Object, required: true } });
defineEmits(['assist']);

const page = usePage();
const route = useAppRoute(() => page.props.value);
const showUrl = computed(() => route('people.cafes.show', { restaurant: props.cafe.id }));
const permissionLabels = {
  'assist.cafe.profile.view': 'اطلاعات مجموعه',
  'assist.menu.view': 'مشاهده منو',
  'assist.menu.category.manage': 'دسته‌های منو',
  'assist.menu.item.manage': 'آیتم‌های منو',
  'assist.tables.view': 'مشاهده میزها',
  'assist.tables.manage': 'مدیریت میزها',
  'assist.orders.view': 'مشاهده سفارش',
  'assist.orders.status.update': 'وضعیت سفارش',
  'assist.settings.operational': 'تنظیمات عمومی',
};
const visiblePermissions = computed(() => (props.cafe.permissions || [])
  .filter((permission) => permission !== 'assist.cafe.profile.view')
  .slice(0, 3));
</script>

<style scoped>
.cafe-card {
  background: var(--gp-surface); border: 1px solid var(--gp-border);
  border-radius: var(--gp-radius); overflow: hidden; box-shadow: var(--gp-shadow);
  display: flex; flex-direction: column;
  transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.cafe-card:hover { transform: translateY(-2px); border-color: color-mix(in srgb, var(--gp-primary) 35%, var(--gp-border)); box-shadow: 0 14px 34px rgba(0,0,0,.1); }
.cafe-body { padding: 20px; display: flex; flex-direction: column; gap: 12px; flex: 1; }
.cafe-head { display: flex; gap: 12px; align-items: center; }
.cafe-head h3 { margin: 0; font-size: 17px; }
.cafe-head > div { min-width: 0; }
.cafe-health { margin-inline-start: auto; flex: 0 0 auto; }
.cafe-logo { width: 42px; height: 42px; border-radius: 12px; object-fit: cover; }
.cafe-address { margin: 2px 0 0; color: var(--gp-muted); font-size: 12px; }
.cafe-reason { margin: 0; color: var(--gp-muted); font-size: 13px; line-height: 1.8; }
.cafe-meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 12px; color: var(--gp-muted); }
.cafe-permissions { display: flex; flex-wrap: wrap; gap: 5px; }
.cafe-permissions span, .cafe-permissions small { padding: 4px 8px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-muted); font-size: 11px; }
.cafe-actions { margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap; }
.cafe-actions .gp-btn { padding: 9px 14px; font-size: 13px; }
@media (max-width: 520px) {
  .cafe-body { padding: 16px; }
  .cafe-head { align-items: flex-start; }
  .cafe-health { font-size: 10px; padding: 4px 8px; }
  .cafe-meta { align-items: flex-start; flex-direction: column; }
}
</style>
