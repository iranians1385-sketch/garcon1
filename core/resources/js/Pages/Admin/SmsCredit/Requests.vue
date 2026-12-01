<template>
  <div class="sms-admin-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="sms-admin-header">
      <div>
        <h1>درخواست‌های شارژ پیامکی</h1>
        <p>تأیید یا رد درخواست مالکان مجموعه</p>
      </div>
    </header>

    <SmsCreditAdminNav active="requests" :pending-requests="pendingRequests" />

    <UiCard>
      <div v-if="requests.length" class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>#</th>
              <th>مالک</th>
              <th>پلن</th>
              <th>مبلغ</th>
              <th>تعداد</th>
              <th>وضعیت</th>
              <th>تاریخ</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in requests" :key="row.id">
              <td>{{ row.id }}</td>
              <td>
                {{ row.user_name || '—' }}
                <div v-if="row.user_phone" class="muted" dir="ltr">{{ row.user_phone }}</div>
              </td>
              <td>
                {{ row.package_name }}
                <div v-if="row.user_note" class="user-note"><i class="bx bx-note"></i> {{ row.user_note }}</div>
              </td>
              <td>{{ formatNumber(row.price) }}</td>
              <td>{{ formatNumber(row.sms_count) }}</td>
              <td><span :class="['status', row.status]">{{ statusLabel(row.status) }}</span></td>
              <td>{{ row.created_at }}</td>
              <td class="actions">
                <template v-if="row.status === 'pending'">
                  <button type="button" class="link-btn" :disabled="processingId === row.id" @click="approve(row.id)">تأیید</button>
                  <button type="button" class="link-btn danger" :disabled="processingId === row.id" @click="reject(row.id)">رد</button>
                </template>
                <span v-else class="muted">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="empty">درخواستی ثبت نشده است.</p>
    </UiCard>
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AdminInertiaLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { useFlashToast } from '../../../composables/useFlashToast';
import { useToast } from '../../../composables/useToast';
import SmsCreditAdminNav from '../../../components/sms/SmsCreditAdminNav.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';

defineProps({
  requests: { type: Array, default: () => [] },
  pendingRequests: { type: Number, default: 0 },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);
const processingId = ref(null);

const formatNumber = (v) => Number(v || 0).toLocaleString('fa-IR');
const statusLabel = (status) => ({ pending: 'در انتظار', approved: 'تأیید شده', rejected: 'رد شده' }[status] || status);

const approve = (id) => {
  processingId.value = id;
  Inertia.post(route('admin.sms.requests.approve', id), {}, {
    preserveScroll: true,
    onFinish: () => { processingId.value = null; },
  });
};

const reject = (id) => {
  if (!confirm('این درخواست رد شود؟')) return;
  processingId.value = id;
  Inertia.post(route('admin.sms.requests.reject', id), {}, {
    preserveScroll: true,
    onFinish: () => { processingId.value = null; },
  });
};
</script>

<style scoped>
.sms-admin-page { display: grid; gap: 1rem; max-width: 1080px; }
.sms-admin-header h1 { margin: 0; font-size: 1.35rem; }
.sms-admin-header p { margin: 0.3rem 0 0; color: var(--text-muted,#64748b); font-size: 0.9rem; }
.table-wrap { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
.data-table th, .data-table td { text-align: right; padding: 0.65rem 0.4rem; border-bottom: 1px solid var(--panel-border,#e2e8f0); }
.muted { color: var(--text-muted,#64748b); font-size: 0.8rem; }
.user-note { max-width: 280px; margin-top: 0.3rem; color: #475569; font-size: 0.75rem; line-height: 1.6; white-space: normal; }
.user-note i { color: #0284c7; }
.actions { white-space: nowrap; }
.link-btn { border: 0; background: transparent; color: #0369a1; cursor: pointer; margin-left: 0.5rem; }
.link-btn.danger { color: #b91c1c; }
.status.pending { color: #b45309; }
.status.approved { color: #047857; }
.status.rejected { color: #b91c1c; }
.empty { margin: 0; color: var(--text-muted,#64748b); }
</style>
