<template>
  <div class="settings-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header><div><span>پیکربندی سرویس</span><h1>قیمت‌گذاری افزایش فروش</h1><p>همه محدودیت‌ها و ضرایب فرم مالک از این صفحه خوانده می‌شوند.</p></div><label class="switch-row"><input v-model="form.enabled" type="checkbox"><span class="switch"></span><strong>{{ form.enabled ? 'سرویس فعال' : 'سرویس غیرفعال' }}</strong></label></header>
    <SalesBoostAdminNav active="settings" :pending-requests="pendingRequests" />

    <form class="settings-form" @submit.prevent="submit">
      <section class="settings-card accent">
        <div class="card-title"><i class="bx bx-wallet"></i><div><h2>نرخ پایه و پایگاه مخاطبان</h2><p>مبنای همه محاسبات کمپین</p></div></div>
        <div class="field-grid">
          <NumberField v-model="form.base_rate" label="نرخ پایه هر پیامک" suffix="تومان" :error="form.errors.base_rate" />
          <NumberField v-model="form.global_pool_size" label="مخاطبان باشگاه سراسری" suffix="نفر" :error="form.errors.global_pool_size" />
        </div>
      </section>

      <section class="settings-card">
        <div class="card-title"><i class="bx bx-broadcast"></i><div><h2>ارسال سراسری</h2><p>وقتی هیچ فیلتری انتخاب نشده است</p></div></div>
        <div class="field-grid">
          <NumberField v-model="form.broadcast_min" label="کف مخاطب" suffix="نفر" :error="form.errors.broadcast_min" />
          <NumberField v-model="form.broadcast_max" label="سقف مخاطب" suffix="خالی = نامحدود" nullable :error="form.errors.broadcast_max" />
        </div>
      </section>

      <section class="settings-card">
        <div class="card-title"><i class="bx bx-target-lock"></i><div><h2>ارسال هدفمند</h2><p>با انتخاب حداقل یک فیلتر</p></div></div>
        <div class="field-grid">
          <NumberField v-model="form.targeted_min" label="کف مخاطب" suffix="نفر" :error="form.errors.targeted_min" />
          <NumberField v-model="form.targeted_max" label="سقف مخاطب" suffix="نفر" :error="form.errors.targeted_max" />
        </div>
      </section>

      <section class="settings-card full">
        <div class="card-title"><i class="bx bx-slider-alt"></i><div><h2>افزایش نرخ فیلترها</h2><p>مبلغ هر فیلتر به نرخ پایه هر مخاطب اضافه می‌شود</p></div></div>
        <div class="filter-grid">
          <NumberField v-model="form.filter_gender" label="جنسیت" suffix="تومان" :error="form.errors.filter_gender" />
          <NumberField v-model="form.filter_venue_cafe" label="سلیقه مکانی: کافه" suffix="تومان" :error="form.errors.filter_venue_cafe" />
          <NumberField v-model="form.filter_venue_restaurant" label="سلیقه مکانی: رستوران" suffix="تومان" :error="form.errors.filter_venue_restaurant" />
          <NumberField v-model="form.filter_grade" label="گرید مشتری" suffix="تومان" :error="form.errors.filter_grade" />
          <NumberField v-model="form.filter_time_day" label="زمانی: صبح تا عصر" suffix="تومان" :error="form.errors.filter_time_day" />
          <NumberField v-model="form.filter_time_night" label="زمانی: عصر تا شب" suffix="تومان" :error="form.errors.filter_time_night" />
          <NumberField v-model="form.filter_exclude_inactive" label="حذف مشتری خاموش" suffix="تومان" :error="form.errors.filter_exclude_inactive" />
          <NumberField v-model="form.link_surcharge" label="افزودن لینک به هر پیامک" suffix="تومان" :error="form.errors.link_surcharge" />
        </div>
      </section>

      <div class="save-bar"><div><i class="bx bx-info-circle"></i><span>تغییرات بلافاصله روی درخواست‌های جدید اعمال می‌شوند؛ درخواست‌های قبلی قیمت ثبت‌شده خود را حفظ می‌کنند.</span></div><button type="submit" :disabled="form.processing">{{ form.processing ? 'در حال ذخیره...' : 'ذخیره تنظیمات' }}</button></div>
    </form>
  </div>
</template>

<script>
import AppLayout from '../../../Layouts/AdminInertiaLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { defineComponent, h } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../../composables/useFlashToast';
import { useToast } from '../../../composables/useToast';
import SalesBoostAdminNav from '../../../components/salesBoost/SalesBoostAdminNav.vue';
import UiToastStack from '../../../components/ui/UiToastStack.vue';

const props = defineProps({
  settings: { type: Object, required: true },
  pendingRequests: { type: Number, default: 0 },
});

const NumberField = defineComponent({
  props: { modelValue: [Number, String], label: String, suffix: String, error: String, nullable: Boolean },
  emits: ['update:modelValue'],
  setup(fieldProps, { emit }) {
    return () => h('label', { class: 'number-field' }, [
      h('span', {}, fieldProps.label),
      h('div', { class: 'input-wrap' }, [
        h('input', {
          type: 'number',
          min: fieldProps.nullable ? undefined : 0,
          value: fieldProps.modelValue,
          onInput: (event) => emit('update:modelValue', event.target.value === '' ? null : Number(event.target.value)),
        }),
        h('small', {}, fieldProps.suffix),
      ]),
      fieldProps.error ? h('em', {}, fieldProps.error) : null,
    ]);
  },
});

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();
useFlashToast(showToast);
const form = useForm({ ...props.settings });
const submit = () => form.put(route('admin.sales-boost.settings.update'), {
  preserveScroll: true,
  onError: (errors) => showToast(firstFormError(errors) || 'تنظیمات را بررسی کنید.', 'error'),
});
</script>

<style scoped>
.settings-page{display:grid;gap:1rem;max-width:1000px;margin:0 auto}.settings-page>header{display:flex;justify-content:space-between;align-items:end;gap:1rem}.settings-page header>div>span{color:#0284c7;font-size:.72rem;font-weight:800}.settings-page h1{margin:.2rem 0;font-size:1.45rem}.settings-page header p{margin:0;color:var(--text-muted,#64748b);font-size:.78rem}
.switch-row{display:flex;align-items:center;gap:.5rem;cursor:pointer;font-size:.75rem}.switch-row input{position:absolute;opacity:0}.switch{position:relative;width:42px;height:23px;border-radius:999px;background:#cbd5e1;transition:.2s}.switch:after{content:'';position:absolute;top:3px;right:3px;width:17px;height:17px;border-radius:50%;background:#fff;transition:.2s;box-shadow:0 1px 4px rgba(0,0,0,.2)}.switch-row input:checked+.switch{background:#10b981}.switch-row input:checked+.switch:after{transform:translateX(-19px)}
.settings-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.8rem}.settings-card{display:grid;gap:1rem;padding:1rem;border:1px solid var(--panel-border,#e2e8f0);border-radius:18px;background:var(--panel-bg,#fff)}.settings-card.accent{background:linear-gradient(135deg,rgba(14,165,233,.1),rgba(99,102,241,.04));border-color:#bae6fd}.settings-card.full,.save-bar{grid-column:1/-1}.card-title{display:flex;align-items:center;gap:.6rem}.card-title>i{width:36px;height:36px;display:grid;place-items:center;border-radius:11px;background:#e0f2fe;color:#0369a1;font-size:1.15rem}.card-title h2{margin:0;font-size:.9rem}.card-title p{margin:.1rem 0 0;color:var(--text-muted,#64748b);font-size:.65rem}.field-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.65rem}.filter-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.65rem}
:deep(.number-field){display:grid;gap:.3rem;font-size:.7rem;font-weight:700}:deep(.input-wrap){display:flex;align-items:center;border:1px solid var(--panel-border,#e2e8f0);border-radius:10px;overflow:hidden;background:var(--panel-bg,#fff)}:deep(.input-wrap input){width:100%;min-width:0;padding:.58rem;border:0;outline:0;background:transparent;color:var(--text-main,#0f172a);font:inherit;direction:ltr;text-align:right}:deep(.input-wrap small){padding:0 .55rem;color:var(--text-muted,#64748b);font-size:.58rem;white-space:nowrap}:deep(.number-field em){color:#dc2626;font-size:.6rem;font-style:normal}
.save-bar{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.85rem 1rem;border:1px solid #bae6fd;border-radius:14px;background:#f0f9ff}.save-bar>div{display:flex;align-items:center;gap:.4rem;color:#475569;font-size:.68rem}.save-bar i{color:#0284c7;font-size:1rem}.save-bar button{padding:.6rem .9rem;border:0;border-radius:10px;background:#0284c7;color:#fff;font:inherit;font-size:.72rem;font-weight:800;cursor:pointer}.save-bar button:disabled{opacity:.5}
@media(max-width:760px){.settings-form{grid-template-columns:1fr}.settings-card.full,.save-bar{grid-column:1}.filter-grid{grid-template-columns:repeat(2,1fr)}}@media(max-width:480px){.settings-page>header{align-items:flex-start}.field-grid,.filter-grid{grid-template-columns:1fr}.save-bar{display:grid}.save-bar button{width:100%}}
</style>
