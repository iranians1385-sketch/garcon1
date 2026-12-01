<template>
  <article class="settings-section">
    <!-- Header -->
    <div class="settings-header">
      <i class="bx bx-cog"></i>
      <h2>تنظیمات رستوران</h2>
    </div>

    <!-- Service Settings -->
    <div class="settings-group">
      <h3>تنظیمات خدمات</h3>

      <!-- Call to Waiter -->
      <div class="settings-item">
        <div class="settings-item-content">
          <label>اجازه فراخوان پیشخدمت</label>
          <p class="field-hint">مشتریان می‌توانند برای کمک پیشخدمت را فراخوان دهند</p>
          <p v-if="form.errors.allow_call_waiter" class="field-error">{{ form.errors.allow_call_waiter }}</p>
        </div>
        <UiToggle v-model="form.allow_call_waiter" />
      </div>

      <!-- Seating control -->
      <div class="settings-item">
        <div class="settings-item-content">
          <label>سرویس کنترل میز</label>
          <p class="field-hint">تعریف میزها، وضعیت اشغال و QR اختصاصی هر میز</p>
          <p v-if="form.errors.allow_seating_control" class="field-error">{{ form.errors.allow_seating_control }}</p>
        </div>
        <UiToggle v-model="form.allow_seating_control" />
      </div>

      <!-- Ordering Options -->
      <div class="settings-subsection">
        <h4>گزینه‌های سفارش</h4>

        <div class="settings-item">
          <div class="settings-item-content">
            <label>اجازه سفارش روی میز</label>
            <p class="field-hint">مشتریان می‌توانند از روی میز سفارش دهند</p>
            <p v-if="form.errors.restaurant_on_table_order" class="field-error">{{ form.errors.restaurant_on_table_order }}</p>
          </div>
          <UiToggle v-model="form.restaurant_on_table_order" />
        </div>

        <div class="settings-item">
          <div class="settings-item-content">
            <label>اجازه سفارش به بیرون</label>
            <p class="field-hint">مشتریان می‌توانند غذا را بیرون ببرند</p>
            <p v-if="form.errors.restaurant_takeaway_order" class="field-error">{{ form.errors.restaurant_takeaway_order }}</p>
          </div>
          <UiToggle v-model="form.restaurant_takeaway_order" />
        </div>
      </div>
    </div>

    <!-- Notifications & Payments -->
    <div class="settings-group">
      <h3>اطلاع‌رسانی و پرداخت</h3>

      <div class="settings-item">
        <div class="settings-item-content">
          <label>ارسال اعلان سفارش جدید</label>
          <p class="field-hint">دریافت اطلاع‌رسانی برای سفارش‌های جدید</p>
          <p v-if="form.errors.restaurant_send_order_notification" class="field-error">{{ form.errors.restaurant_send_order_notification }}</p>
        </div>
        <UiToggle v-model="form.restaurant_send_order_notification" />
      </div>

      <div class="settings-item">
        <div class="settings-item-content">
          <label>اجازه پرداخت آنلاین</label>
          <p class="field-hint">فعال‌سازی درگاه پرداخت آنلاین</p>
          <p v-if="form.errors.restaurant_online_payment" class="field-error">{{ form.errors.restaurant_online_payment }}</p>
        </div>
        <UiToggle v-model="form.restaurant_online_payment" />
      </div>
    </div>
  </article>
</template>

<script>
import UiInput from './ui/UiInput.vue';
import UiToggle from './ui/UiToggle.vue';

export default {
  name: 'RestaurantSettingsSection',
  components: { UiInput, UiToggle },
  props: {
    form: {
      type: Object,
      required: true,
    },
  },
  setup() {
    return {};
  },
};
</script>

<style scoped>
.settings-section {
  border: 1px solid var(--panel-border, #d7e0eb);
  background: var(--panel-bg, #fff);
  border-radius: 10px;
  padding: 1.5rem;
  display: grid;
  gap: 1.5rem;
}

/* Header */
.settings-header {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding-bottom: 1rem;
  border-bottom: 2px solid var(--panel-border, #e2e8f0);
}

.settings-header i {
  font-size: 1.5rem;
  color: #e32652;
}

.settings-header h2 {
  margin: 0;
  color: var(--text-main, #0f172a);
  font-size: 1.1rem;
  font-weight: 700;
}

/* Group Styling */
.settings-group {
  display: grid;
  gap: 1rem;
}

.settings-group > h3 {
  margin: 0.5rem 0 0;
  color: var(--text-main, #0f172a);
  font-size: 0.95rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  opacity: 0.7;
}

/* Grid Layout for Multiple Fields */
.settings-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

/* Field Styling */
.field {
  display: grid;
  gap: 0.35rem;
}

.field label {
  color: var(--text-main, #0f172a);
  font-weight: 700;
  font-size: 0.9rem;
}

.field-hint {
  margin: 0;
  font-size: 0.8rem;
  color: #64748b;
  font-weight: 500;
}

.field-error {
  margin: 0.25rem 0 0;
  font-size: 0.8rem;
  color: #ef4444;
  font-weight: 600;
}

/* Settings Item (Toggle Row) */
.settings-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.9rem;
  background: #f8fafc;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  gap: 1rem;
}

.settings-item-content {
  display: grid;
  gap: 0.2rem;
  flex: 1;
}

.settings-item label {
  color: var(--text-main, #0f172a);
  font-weight: 700;
  font-size: 0.9rem;
}

.settings-item .field-hint {
  opacity: 0.75;
}

/* Subsection */
.settings-subsection {
  border-left: 3px solid #e32652;
  padding-left: 1rem;
  margin-top: 0.5rem;
  display: grid;
  gap: 0.75rem;
}

.settings-subsection > h4 {
  margin: 0;
  color: var(--text-main, #0f172a);
  font-size: 0.9rem;
  font-weight: 700;
}

/* Delivery Charge Field */
.delivery-charge-field {
  background: #fef3c7;
  border-color: #fcd34d;
}

.delivery-charge-input {
  min-width: 100px;
}

/* Dark Mode Support */
.app-shell[data-theme='dark'] .settings-section {
  background: #1e293b;
  border-color: #334155;
}

.app-shell[data-theme='dark'] .settings-header {
  border-color: #475569;
}

.app-shell[data-theme='dark'] .settings-header h2,
.app-shell[data-theme='dark'] .settings-group > h3,
.app-shell[data-theme='dark'] .field label,
.app-shell[data-theme='dark'] .settings-item label,
.app-shell[data-theme='dark'] .settings-subsection > h4 {
  color: #e5ecf6;
}

.app-shell[data-theme='dark'] .settings-item {
  background: #0f172a;
  border-color: #334155;
}

.app-shell[data-theme='dark'] .delivery-charge-field {
  background: #78350f;
  border-color: #b45309;
}

/* Responsive */
@media (max-width: 768px) {
  .settings-section {
    padding: 1rem;
    gap: 1rem;
  }

  .settings-grid {
    grid-template-columns: 1fr;
  }

  .settings-item {
    flex-direction: column;
    align-items: flex-start;
  }

  .delivery-charge-input {
    width: 100%;
  }
}
</style>
