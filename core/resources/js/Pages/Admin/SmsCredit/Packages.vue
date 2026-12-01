<template>
  <div class="sms-admin-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="sms-admin-header">
      <div>
        <h1>پکیج‌های اعتبار پیامکی</h1>
        <p>قیمت و تعداد پیامک پلن‌های ماهانه و سالانه</p>
      </div>
      <UiButton type="button" @click="openCreate">افزودن پکیج</UiButton>
    </header>

    <SmsCreditAdminNav active="packages" :pending-requests="pendingRequests" />

    <UiCard>
      <div v-if="packages.length" class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>نام</th>
              <th>دوره</th>
              <th>قیمت</th>
              <th>پیامک</th>
              <th>وضعیت</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="pack in packages" :key="pack.id">
              <td>
                {{ pack.name }}
                <div v-if="pack.badge" class="muted">{{ pack.badge }}</div>
              </td>
              <td>{{ pack.interval === 'annual' ? 'سالانه' : 'ماهانه' }}</td>
              <td>{{ formatNumber(pack.price) }}</td>
              <td>{{ formatNumber(pack.sms_count) }}</td>
              <td>{{ pack.status ? 'فعال' : 'غیرفعال' }}</td>
              <td class="actions">
                <button type="button" class="link-btn" @click="openEdit(pack)">ویرایش</button>
                <button type="button" class="link-btn danger" @click="destroy(pack.id)">حذف</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="empty">پکیجی ثبت نشده است.</p>
    </UiCard>

    <UiModalOverlay v-model="modalOpen" layout="center">
      <UiCard class="modal-card">
        <h2>{{ editingId ? 'ویرایش پکیج' : 'پکیج جدید' }}</h2>
        <form class="modal-form" @submit.prevent="save">
          <label>نام<input v-model="form.name" class="field" required></label>
          <label>دوره
            <select v-model="form.interval" class="field">
              <option value="monthly">ماهانه</option>
              <option value="annual">سالانه</option>
            </select>
          </label>
          <label>قیمت (تومان)<input v-model.number="form.price" type="number" min="0" class="field" required></label>
          <label>تعداد پیامک<input v-model.number="form.sms_count" type="number" min="1" class="field" required></label>
          <label>نشان<input v-model="form.badge" class="field" placeholder="۲ ماه مهمان ما باشید"></label>
          <label>توضیح<textarea v-model="form.description" class="field" rows="2"></textarea></label>
          <label class="checkbox-row"><input v-model="form.status" type="checkbox"> فعال</label>
          <div class="modal-actions">
            <UiButton type="button" ghost @click="closeModal">انصراف</UiButton>
            <UiButton type="submit" :disabled="saving">{{ saving ? 'در حال ذخیره...' : 'ذخیره' }}</UiButton>
          </div>
        </form>
      </UiCard>
    </UiModalOverlay>
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AdminInertiaLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { reactive, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../../composables/useFlashToast';
import { useToast } from '../../../composables/useToast';
import SmsCreditAdminNav from '../../../components/sms/SmsCreditAdminNav.vue';
import UiButton from '../../../components/ui/UiButton.vue';
import UiCard from '../../../components/ui/UiCard.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';
import UiModalOverlay from '../../../components/ui/UiModalOverlay.vue';

const props = defineProps({
  packages: { type: Array, default: () => [] },
  pendingRequests: { type: Number, default: 0 },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);

const modalOpen = ref(false);
const saving = ref(false);
const editingId = ref(null);
const form = reactive(emptyForm());

function emptyForm() {
  return {
    name: '',
    interval: 'monthly',
    price: 0,
    sms_count: 4000,
    badge: '',
    description: '',
    status: true,
  };
}

const formatNumber = (v) => Number(v || 0).toLocaleString('fa-IR');

const openCreate = () => {
  editingId.value = null;
  Object.assign(form, emptyForm());
  modalOpen.value = true;
};

const openEdit = (pack) => {
  editingId.value = pack.id;
  Object.assign(form, {
    name: pack.name,
    interval: pack.interval,
    price: pack.price,
    sms_count: pack.sms_count,
    badge: pack.badge || '',
    description: pack.description || '',
    status: !!pack.status,
  });
  modalOpen.value = true;
};

const closeModal = () => { modalOpen.value = false; };

const save = () => {
  if (saving.value) return;
  saving.value = true;
  const payload = { ...form };
  const opts = {
    preserveScroll: true,
    onSuccess: () => { closeModal(); },
    onError: (errors) => showToast('error', firstFormError(errors) || 'ذخیره ناموفق بود.'),
    onFinish: () => { saving.value = false; },
  };
  if (editingId.value) {
    Inertia.put(route('admin.sms.packages.update', editingId.value), payload, opts);
  } else {
    Inertia.post(route('admin.sms.packages.store'), payload, opts);
  }
};

const destroy = (id) => {
  if (!confirm('این پکیج حذف شود؟')) return;
  Inertia.delete(route('admin.sms.packages.destroy', id), {
    preserveScroll: true,
    onError: () => showToast('error', 'حذف ناموفق بود.'),
  });
};
</script>

<style scoped>
.sms-admin-page { display: grid; gap: 1rem; max-width: 980px; }
.sms-admin-header { display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; }
.sms-admin-header h1 { margin: 0; font-size: 1.35rem; }
.sms-admin-header p { margin: 0.3rem 0 0; color: var(--text-muted,#64748b); font-size: 0.9rem; }
.table-wrap { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.92rem; }
.data-table th, .data-table td { text-align: right; padding: 0.65rem 0.4rem; border-bottom: 1px solid var(--panel-border,#e2e8f0); }
.muted { color: var(--text-muted,#64748b); font-size: 0.8rem; }
.actions { white-space: nowrap; }
.link-btn { border: 0; background: transparent; color: #0369a1; cursor: pointer; margin-left: 0.5rem; }
.link-btn.danger { color: #b91c1c; }
.empty { margin: 0; color: var(--text-muted,#64748b); }
.modal-card { width: min(480px, 100%); }
.modal-form { display: grid; gap: 0.65rem; margin-top: 0.75rem; }
.modal-form label { display: grid; gap: 0.25rem; font-size: 0.88rem; }
.field { width: 100%; border: 1px solid var(--panel-border,#e2e8f0); border-radius: 10px; padding: 0.55rem 0.7rem; font: inherit; background: var(--panel-bg,#fff); }
.checkbox-row { display: flex !important; align-items: center; gap: 0.45rem; }
.modal-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-top: 0.35rem; }
</style>
