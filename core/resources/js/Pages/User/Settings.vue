<template>
  <div class="settings-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="settings-header">
      <h1>{{ labels.title }}</h1>
      <p>{{ labels.subtitle }}</p>
    </section>

    <section class="settings-grid">
      <UiCard>
        <header class="ui-card-header">
          <h2>پروفایل</h2>
          <p>ایمیل، آواتار و امنیت حساب</p>
        </header>

        <form class="ui-form" @submit.prevent="submitProfile">
          <div class="avatar-row">
            <img :src="avatarPreview" alt="آواتار" class="avatar-preview" />
            <label class="upload-label">
              <input type="file" accept="image/jpg,image/jpeg,image/png" class="hidden-input" @change="onAvatarChange" />
              تغییر آواتار
            </label>
          </div>
          <p v-if="profile.errors.avatar" class="ui-error">{{ profile.errors.avatar }}</p>

          <div class="ui-field">
            <label>نام کاربری</label>
            <UiInput :value="user.username" type="text" disabled />
          </div>

          <div class="ui-field">
            <label>ایمیل</label>
            <UiInput v-model="profile.email" type="email" :invalid="!!profile.errors.email" />
            <p v-if="profile.errors.email" class="ui-error">{{ profile.errors.email }}</p>
          </div>

          <div class="ui-field">
            <label>رمز عبور فعلی</label>
            <UiInput v-model="profile.current_password" type="password" :invalid="!!profile.errors.current_password" />
            <p v-if="profile.errors.current_password" class="ui-error">{{ profile.errors.current_password }}</p>
          </div>

          <div class="ui-field">
            <label>تایید رمز عبور</label>
            <UiInput v-model="profile.confirm_password" type="password" :invalid="!!profile.errors.confirm_password || confirmPasswordMismatch" />
            <p v-if="confirmPasswordMismatch" class="ui-error">تایید رمز عبور با رمز عبور فعلی یکسان نیست.</p>
            <p v-else-if="profile.errors.confirm_password" class="ui-error">{{ profile.errors.confirm_password }}</p>
          </div>

          <UiButton type="submit" :disabled="profile.processing || confirmPasswordMismatch">
            <span v-if="profile.processing" class="btn-loading">
              <i class="bx bx-loader-alt bx-spin" aria-hidden="true"></i>
            </span>
            <span v-else>ذخیره تغییرات</span>
          </UiButton>
        </form>
      </UiCard>

      <UiCard>
        <header class="ui-card-header">
          <h2>جزئیات صورتحساب</h2>
          <p>برای فاکتور و پرداخت استفاده می‌شود</p>
        </header>

        <form class="ui-form" @submit.prevent="submitBilling">
          <div class="ui-field">
            <label>نوع</label>
            <UiSelect v-model="billing.billing_details_type">
              <option value="personal">شخصی</option>
              <option value="business">حقوقی</option>
            </UiSelect>
          </div>

          <div v-if="billing.billing_details_type === 'business'" class="ui-field">
            <label>{{ invoiceTaxLabel }}</label>
            <UiInput v-model="billing.billing_tax_id" type="text" />
          </div>

          <div class="ui-field">
            <label>نام</label>
            <UiInput v-model="billing.billing_name" type="text" :invalid="!!billing.errors.billing_name" />
            <p v-if="billing.errors.billing_name" class="ui-error">{{ billing.errors.billing_name }}</p>
          </div>

          <div class="ui-field">
            <label>آدرس</label>
            <UiInput v-model="billing.billing_address" type="text" :invalid="!!billing.errors.billing_address" />
            <p v-if="billing.errors.billing_address" class="ui-error">{{ billing.errors.billing_address }}</p>
          </div>

          <div class="ui-field-row">
            <div class="ui-field">
              <label>شهر</label>
              <UiInput v-model="billing.billing_city" type="text" :invalid="!!billing.errors.billing_city" />
              <p v-if="billing.errors.billing_city" class="ui-error">{{ billing.errors.billing_city }}</p>
            </div>
            <div class="ui-field">
              <label>استان</label>
              <UiInput v-model="billing.billing_state" type="text" :invalid="!!billing.errors.billing_state" />
              <p v-if="billing.errors.billing_state" class="ui-error">{{ billing.errors.billing_state }}</p>
            </div>
          </div>

          <div class="ui-field-row">
            <div class="ui-field">
              <label>کد پستی</label>
              <UiInput v-model="billing.billing_zipcode" type="text" :invalid="!!billing.errors.billing_zipcode" />
              <p v-if="billing.errors.billing_zipcode" class="ui-error">{{ billing.errors.billing_zipcode }}</p>
            </div>
            <div class="ui-field">
              <label>کشور</label>
              <UiSelect v-model="billing.billing_country" :invalid="!!billing.errors.billing_country">
                <option value="" disabled>انتخاب کنید</option>
                <option v-for="country in countries" :key="country.code" :value="country.code">
                  {{ country.name }}
                </option>
              </UiSelect>
              <p v-if="billing.errors.billing_country" class="ui-error">{{ billing.errors.billing_country }}</p>
            </div>
          </div>

          <UiButton type="submit" :disabled="billing.processing">
            <span v-if="billing.processing" class="btn-loading">
              <i class="bx bx-loader-alt bx-spin" aria-hidden="true"></i>
              در حال ذخیره...
            </span>
            <span v-else>ذخیره اطلاعات صورتحساب</span>
          </UiButton>
        </form>
      </UiCard>
    </section>
  </div>
</template>

<script>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';

export default {
  name: 'UserSettings',
  layout: AppLayout,
  components: {
    UiCard,
    UiButton,
    UiInput,
    UiSelect,
    UiToastStack,
  },
  setup() {
    const page = usePage();
    const user = computed(() => page.props.value?.user || {});
    const countries = computed(() => page.props.value?.countries || []);
    const userOptions = computed(() => page.props.value?.user_options || {});
    const labels = computed(() => page.props.value?.labels || {});
    const invoiceTaxLabel = computed(() => page.props.value?.invoice_tax_label || 'شناسه مالیاتی');
    const { toasts, showToast, closeToast } = useToast();
    const settingsActionUrl = (action) => {
      const basePath = String(window.location.pathname || '/settings').replace(/\/+$/g, '');
      return `${basePath}/${action}`;
    };
    const profile = useForm({
      avatar: null,
      email: user.value.email || '',
      current_password: '',
      confirm_password: '',
    });

    const billing = useForm({
      billing_details_type: userOptions.value.billing_details_type || 'personal',
      billing_tax_id: userOptions.value.billing_tax_id || '',
      billing_name: userOptions.value.billing_name || '',
      billing_address: userOptions.value.billing_address || '',
      billing_city: userOptions.value.billing_city || '',
      billing_state: userOptions.value.billing_state || '',
      billing_zipcode: userOptions.value.billing_zipcode || '',
      billing_country: userOptions.value.billing_country || '',
    });

    const avatarPreview = computed(() => {
      if (profile.avatar) {
        return URL.createObjectURL(profile.avatar);
      }
      return user.value.image_url || '/storage/profile/default_user.png';
    });

    const confirmPasswordMismatch = computed(() => {
      if (!profile.current_password || !profile.confirm_password) {
        return false;
      }
      return profile.current_password !== profile.confirm_password;
    });

    const onAvatarChange = (event) => {
      const file = event?.target?.files?.[0];
      profile.avatar = file || null;
    };

    const submitProfile = () => {
      if (confirmPasswordMismatch.value) {
        return;
      }
      profile.post(settingsActionUrl('edit-profile'), {
        preserveScroll: true,
        onSuccess: () => {
          showToast('success', 'تغییرات پروفایل با موفقیت ذخیره شد.');
          profile.reset('current_password', 'confirm_password');
        },
        onError: () => {
          showToast('error', 'ذخیره پروفایل ناموفق بود. لطفا خطاها را بررسی کنید.');
        },
      });
    };

    const submitBilling = () => {
      billing.post(settingsActionUrl('edit-billing'), {
        preserveScroll: true,
        onSuccess: () => {
          showToast('success', 'اطلاعات صورتحساب با موفقیت ذخیره شد.');
        },
        onError: () => {
          showToast('error', 'ذخیره اطلاعات صورتحساب ناموفق بود. لطفا خطاها را بررسی کنید.');
        },
      });
    };

    return {
      user,
      countries,
      labels,
      invoiceTaxLabel,
      toasts,
      profile,
      billing,
      avatarPreview,
      confirmPasswordMismatch,
      closeToast,
      onAvatarChange,
      submitProfile,
      submitBilling,
    };
  },
};
</script>

<style scoped>
.settings-page { display: grid; gap: 1rem; }
.settings-header h1 { margin: 0; font-size: 1.4rem; }
.settings-header p { margin: .35rem 0 0; color: var(--text-muted, #64748b); }
.settings-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(320px,1fr)); gap: 1rem; }
.ui-card-header h2 { margin: 0; font-size: 1.05rem; }
.ui-card-header p { margin: .35rem 0 0; color: var(--text-muted,#64748b); font-size: .9rem; }
.ui-form { margin-top: 1rem; display: grid; gap: .85rem; }
.ui-field { display: grid; gap: .35rem; }
.ui-field-row { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
.ui-error { margin: 0; color: #ef4444; font-size: .82rem; }
.avatar-row { display: flex; align-items: center; gap: .75rem; }
.avatar-preview { width: 72px; height: 72px; border-radius: 10px; object-fit: cover; border: 1px solid var(--panel-border,#cbd5e1); }
.hidden-input { display: none; }
.upload-label {margin:0; border: 1px solid var(--panel-border, #cbd5e1); color: var(--text-main, #0f172a); border-radius: 10px; padding: .65rem .9rem; cursor: pointer; font-weight: 600; }
.btn-loading { display: inline-flex; align-items: center; gap: .35rem; }
@media (max-width: 768px) { .ui-field-row { grid-template-columns: 1fr; } }
</style>
