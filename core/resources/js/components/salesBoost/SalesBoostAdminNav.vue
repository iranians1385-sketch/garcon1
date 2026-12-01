<template>
  <nav class="admin-nav" aria-label="مدیریت افزایش فروش">
    <Link :href="route('admin.sales-boost.requests')" :class="{ active: active === 'requests' }">
      درخواست‌ها
      <span v-if="pendingRequests" class="badge">{{ pendingRequests }}</span>
    </Link>
    <Link :href="route('admin.sales-boost.settings')" :class="{ active: active === 'settings' }">تنظیمات و قیمت‌گذاری</Link>
  </nav>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';

defineProps({
  active: { type: String, required: true },
  pendingRequests: { type: Number, default: 0 },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
</script>

<style scoped>
.admin-nav { display:flex; flex-wrap:wrap; gap:.5rem; }
.admin-nav a { display:inline-flex;align-items:center;gap:.35rem;padding:.5rem .8rem;border:1px solid var(--panel-border,#e2e8f0);border-radius: 10px;background:var(--panel-bg,#fff);color:var(--text-main,#0f172a);font-size:.78rem;text-decoration:none }
.admin-nav a.active { border-color:#e32652;background:rgba(227,38,82,.1);color:#e32652;font-weight:800 }
.badge { min-width:20px;height:20px;display:grid;place-items:center;padding:0 .3rem;border-radius: 10px;background:#f59e0b;color:#fff;font-size:.65rem }
</style>
