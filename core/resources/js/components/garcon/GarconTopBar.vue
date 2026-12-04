<template>
  <header class="g-topbar">
    <div class="g-brand">
      <ProfileHub
        :theme="theme"
        :show-dashboard="showDashboard"
        @set-theme="$emit('set-theme', $event)"
        @logout="$emit('logout')"
      />
      <div class="titles">
        <strong>{{ restaurantName }}</strong>
        <small>{{ userName }}</small>
      </div>
    </div>

    <div class="g-topbar-actions">
      <button v-if="showNewOrder" type="button" class="new-order-btn" title="سفارش جدید" @click="$emit('new-order')">
        <i class="bx bx-plus"></i>
        <span>سفارش جدید</span>
      </button>

      <div class="g-toggles" role="group" aria-label="تنظیمات اعلان">
        <button
          type="button"
          class="icon-btn toggle"
          :class="{ on: notificationsEnabled }"
          :title="notificationsEnabled ? 'غیرفعال کردن اطلاع‌رسانی' : 'فعال کردن اطلاع‌رسانی'"
          @click="$emit('toggle-notifications')"
        >
          <i :class="['bx', notificationsEnabled ? 'bx-bell' : 'bx-bell-off']"></i>
        </button>
        <button
          type="button"
          class="icon-btn toggle"
          :class="{ on: soundEnabled }"
          :title="soundEnabled ? 'خاموش کردن صدا' : 'روشن کردن صدا'"
          @click="$emit('toggle-sound')"
        >
          <i :class="['bx', soundEnabled ? 'bx-volume-full' : 'bx-volume-mute']"></i>
        </button>
        <button
          type="button"
          class="icon-btn toggle"
          :class="{ on: keepAwakeEnabled }"
          :title="keepAwakeEnabled ? 'غیرفعال کردن روشن نگه داشتن صفحه' : 'روشن نگه داشتن صفحه (جلوگیری از قفل شدن)'"
          @click="$emit('toggle-keep-awake')"
        >
          <i :class="['bx', keepAwakeEnabled ? 'bx-sun' : 'bx-moon']"></i>
        </button>
      </div>
    </div>
  </header>
</template>

<script setup>
import ProfileHub from '../shared/ProfileHub.vue';

defineProps({
  restaurantName: { type: String, default: '' },
  userName: { type: String, default: '' },
  theme: { type: String, default: 'light' },
  showDashboard: { type: Boolean, default: false },
  showNewOrder: { type: Boolean, default: true },
  notificationsEnabled: { type: Boolean, default: true },
  soundEnabled: { type: Boolean, default: true },
  keepAwakeEnabled: { type: Boolean, default: false },
});

defineEmits([
  'logout',
  'set-theme',
  'toggle-notifications',
  'toggle-sound',
  'toggle-keep-awake',
  'new-order',
]);
</script>

<style scoped>
.g-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.65rem 1.1rem;
  background: var(--g-bg-elevated);
  border-bottom: 1px solid var(--g-border-soft);
  position: relative;
  z-index: 50;
}
.g-brand {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  min-width: 0;
}
.titles {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
  min-width: 0;
}
.titles strong {
  font-size: 0.9rem;
  color: var(--g-text);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 220px;
}
.titles small {
  color: var(--g-muted);
  font-size: 0.72rem;
}
.g-topbar-actions {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  flex-shrink: 0;
}
.new-order-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  height: 36px;
  padding: 0 0.75rem;
  border: 0;
  border-radius: 10px;
  background: var(--g-accent);
  color: #fff;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  flex-shrink: 0;
  transition: filter 0.15s, transform 0.15s;
}
.new-order-btn i {
  font-size: 1.05rem;
  line-height: 1;
}
.new-order-btn:hover {
  filter: brightness(1.08);
}
.new-order-btn:active {
  transform: scale(0.97);
}
@media (max-width: 520px) {
  .new-order-btn span {
    display: none;
  }
  .new-order-btn {
    width: 36px;
    padding: 0;
    justify-content: center;
  }
}
.g-toggles {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  padding: 0.2rem;
  border-radius: 10px;
  background: var(--g-surface-hover);
  border: 1px solid var(--g-border-soft);
}
.icon-btn {
  width: 36px;
  height: 36px;
  border: 1px solid var(--g-border);
  background: var(--g-card);
  border-radius: 10px;
  color: var(--g-muted);
  cursor: pointer;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  transition: color 0.15s, background 0.15s, border-color 0.15s;
}
.icon-btn.toggle {
  width: 34px;
  height: 34px;
  border-color: transparent;
  background: transparent;
}
.icon-btn:hover {
  color: var(--g-text);
  border-color: rgba(227, 38, 82, 0.4);
  background: var(--g-accent-soft);
}
.icon-btn.toggle.on {
  color: var(--g-text);
  background: var(--g-accent-soft);
  border-color: rgba(227, 38, 82, 0.35);
}
</style>
