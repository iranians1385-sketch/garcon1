<template>
  <nav class="access-tabs" aria-label="مدیریت دسترسی">
    <Link
      v-for="tab in tabs"
      :key="tab.id"
      :href="tab.href"
      class="access-tab"
      :class="{ active: activeTab === tab.id }"
    >
      <i :class="tab.icon"></i>
      <span>{{ tab.label }}</span>
      <span v-if="tab.count != null" class="tab-count">{{ tab.count }}</span>
    </Link>
  </nav>
</template>

<script>
import { Link } from '@inertiajs/inertia-vue3';

export default {
  name: 'AccessManagementTabs',
  components: { Link },
  props: {
    activeTab: {
      type: String,
      required: true,
      validator: (value) => ['staff', 'roles'].includes(value),
    },
    staffCount: {
      type: Number,
      default: null,
    },
    rolesCount: {
      type: Number,
      default: null,
    },
    staffHref: {
      type: String,
      required: true,
    },
    rolesHref: {
      type: String,
      required: true,
    },
    assistMode: {
      type: Boolean,
      default: false,
    },
  },
  computed: {
    tabs() {
      const tabs = [
        {
          id: 'staff',
          label: 'کارکنان',
          icon: 'bx bx-group',
          href: this.staffHref,
          count: this.staffCount,
        },
        {
          id: 'roles',
          label: 'نقش‌ها',
          icon: 'bx bx-shield-quarter',
          href: this.rolesHref,
          count: this.rolesCount,
        },
      ];

      return this.assistMode ? tabs.filter((tab) => tab.id === 'staff') : tabs;
    },
  },
};
</script>

<style scoped>
.access-tabs {
  display: flex;
  gap: 0.35rem;
  padding: 0.3rem;
  background: var(--btn-soft-bg, #f1f5f9);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  margin-bottom: 1rem;
}

.access-tab {
  flex: 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.62rem 0.85rem;
  border-radius: 10px;
  text-decoration: none;
  color: var(--text-muted, #64748b);
  font-weight: 700;
  font-size: 0.88rem;
  transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}

.access-tab i {
  font-size: 1.05rem;
}

.access-tab:hover {
  color: var(--text-main, #0f172a);
}

.access-tab.active {
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  box-shadow: none;
}

.tab-count {
  min-width: 1.35rem;
  height: 1.35rem;
  padding: 0 0.35rem;
  border-radius: 10px;
  background: var(--brand-soft, rgba(227, 38, 82, 0.1));
  color: var(--brand-600, #e83d64);
  font-size: 0.72rem;
  display: inline-grid;
  place-items: center;
}

.access-tab.active .tab-count {
  background: var(--brand-soft, rgba(227, 38, 82, 0.14));
}

@media (max-width: 480px) {
  .access-tab span:not(.tab-count) {
    font-size: 0.82rem;
  }
}
</style>
