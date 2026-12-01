<template>
  <div class="admin-inertia-shell" dir="rtl">
    <header class="admin-inertia-topbar">
      <a :href="dashboardUrl" class="admin-inertia-back">
        <i class="bx bx-chevron-right"></i>
        <span>بازگشت به پنل مدیریت</span>
      </a>
      <strong class="admin-inertia-title">پنل مدیریت</strong>
    </header>
    <main class="admin-inertia-main">
      <slot />
    </main>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';

const page = usePage();

const sharedProps = computed(() => {
  const props = page?.props;
  if (props && typeof props === 'object' && 'value' in props) {
    return props.value || {};
  }
  return props || {};
});

const dashboardUrl = computed(() => sharedProps.value?.adminPanel?.dashboardUrl || '/admin/dashboard');
</script>

<style scoped>
.admin-inertia-shell {
  min-height: 100vh;
  background: #f5f6fa;
  color: #1f2937;
}

.admin-inertia-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.85rem 1.25rem;
  background: #fff;
  border-bottom: 1px solid #e5e7eb;
  position: sticky;
  top: 0;
  z-index: 20;
}

.admin-inertia-back {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  color: #4b5563;
  text-decoration: none;
  font-size: 0.92rem;
}

.admin-inertia-back:hover {
  color: #111827;
}

.admin-inertia-title {
  font-size: 0.95rem;
  color: #374151;
}

.admin-inertia-main {
  max-width: 1200px;
  margin: 0 auto;
  padding: 1.25rem;
}
</style>
