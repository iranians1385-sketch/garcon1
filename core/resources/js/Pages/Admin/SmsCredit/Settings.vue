<template>
  <div class="sms-admin-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="sms-admin-header">
      <div>
        <h1>تنظیمات اعتبار پیامکی</h1>
        <p>OTP رایگان، آستانه هشدار، طول سگمنت و شماره تأمین‌کننده</p>
      </div>
    </header>

    <SmsCreditAdminNav active="settings" :pending-requests="pendingRequests" />

    <UiCard>
      <form class="settings-form" @submit.prevent="submit">
        <label class="checkbox-row">
          <input v-model="form.sms_otp_free" type="checkbox">
          کد تأیید (OTP) رایگان باشد
        </label>

        <div class="grid-2">
          <label>آستانه هشدار
            <input v-model.number="form.sms_low_balance_threshold" type="number" min="1" class="field" required>
          </label>
          <label>کاراکتر در هر پیامک
            <input v-model.number="form.sms_chars_per_unit" type="number" min="1" class="field" required>
          </label>
        </div>

        <label>شماره تأمین‌کننده
          <input v-model="form.sms_provider_notify_phone" class="field" dir="ltr" required>
        </label>

        <label>قالب پیام درخواست شارژ
          <textarea v-model="form.sms_charge_request_message" class="field" rows="4"></textarea>
          <small class="hint">متغیرها: {name} {phone} {package} {count} {price}</small>
        </label>

        <label>قالب پیام هشدار موجودی کم
          <textarea v-model="form.sms_low_balance_message" class="field" rows="3"></textarea>
          <small class="hint">متغیرها: {balance} {name}</small>
        </label>

        <UiButton type="submit" :disabled="form.processing">{{ form.processing ? 'در حال ذخیره...' : 'ذخیره تنظیمات' }}</UiButton>
      </form>
    </UiCard>
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AdminInertiaLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { useFlashToast } from '../../../composables/useFlashToast';
import { useToast } from '../../../composables/useToast';
import SmsCreditAdminNav from '../../../components/sms/SmsCreditAdminNav.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';

const props = defineProps({
  settings: { type: Object, default: () => ({}) },
  pendingRequests: { type: Number, default: 0 },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);

const form = useForm({
  sms_otp_free: !!props.settings.sms_otp_free,
  sms_low_balance_threshold: props.settings.sms_low_balance_threshold ?? 400,
  sms_chars_per_unit: props.settings.sms_chars_per_unit ?? 64,
  sms_provider_notify_phone: props.settings.sms_provider_notify_phone ?? '',
  sms_charge_request_message: props.settings.sms_charge_request_message ?? '',
  sms_low_balance_message: props.settings.sms_low_balance_message ?? '',
});

const submit = () => {
  form.put(route('admin.sms.settings.update'), { preserveScroll: true });
};
</script>

<style scoped>
.sms-admin-page { display: grid; gap: 1rem; max-width: 720px; }
.sms-admin-header h1 { margin: 0; font-size: 1.35rem; }
.sms-admin-header p { margin: 0.3rem 0 0; color: var(--text-muted,#64748b); font-size: 0.9rem; }
.settings-form { display: grid; gap: 0.85rem; }
.grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; }
.settings-form label { display: grid; gap: 0.3rem; font-size: 0.9rem; }
.field { width: 100%; border: 1px solid var(--panel-border,#e2e8f0); border-radius: 10px; padding: 0.55rem 0.7rem; font: inherit; background: var(--panel-bg,#fff); }
.checkbox-row { display: flex !important; align-items: center; gap: 0.45rem; }
.hint { color: var(--text-muted,#64748b); font-size: 0.8rem; }
</style>
