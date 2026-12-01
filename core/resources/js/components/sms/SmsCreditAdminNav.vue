<template>
  <nav class="sms-admin-nav" aria-label="مدیریت اعتبار پیامکی">
    <Link
      :href="route('admin.sms.packages')"
      :class="{ active: isActive('packages') }"
    >
      پکیج‌ها
    </Link>
    <Link
      :href="route('admin.sms.requests')"
      :class="{ active: isActive('requests') }"
    >
      درخواست‌های شارژ
      <span v-if="pendingRequests" class="sms-admin-nav-badge">{{ pendingRequests }}</span>
    </Link>
    <Link
      :href="route('admin.sms.settings')"
      :class="{ active: isActive('settings') }"
    >
      تنظیمات
    </Link>
  </nav>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { computed } from 'vue';
import { useAppRoute } from '../../composables/useAppRoute';

const props = defineProps({
  active: { type: String, default: 'packages' },
  pendingRequests: { type: Number, default: 0 },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);

const current = computed(() => props.active || page.props.value?.adminSmsActive || 'packages');
const isActive = (key) => current.value === key;
</script>

<style scoped>
.sms-admin-nav {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.sms-admin-nav a {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.45rem 0.8rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  color: var(--text-main, #0f172a);
  text-decoration: none;
  font-size: 0.88rem;
}

.sms-admin-nav a.active {
  background: rgba(227, 38, 82, 0.12);
  border-color: rgba(227, 38, 82, 0.35);
}

.sms-admin-nav-badge {
  min-width: 1.25rem;
  height: 1.25rem;
  padding: 0 0.35rem;
  border-radius: 10px;
  background: #f59e0b;
  color: #fff;
  font-size: 0.72rem;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}
</style>
