<template>
  <div class="accountant-form-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="form-head">
      <Link :href="route('accountants.index')" class="back-link">
        <span>{{ labels.back }}</span>

        <i class="bx bx-arrow-back"></i>
      </Link>
      <h1>{{ isEdit ? labels.editTitle : labels.createTitle }}</h1>
      <p class="subtitle">{{ isEdit ? labels.editSubtitle : labels.createSubtitle }}</p>
    </section>

    <form class="form-grid" autocomplete="off" @submit.prevent="submit">
      <UiCard class="form-card">
        <div class="field">
          <label>{{ labels.restaurants }}</label>
          <UiMultiSelect
            v-model="form.restaurants"
            :options="restaurantOptions"
            :invalid="!!form.errors.restaurants"
            :placeholder="labels.restaurantsPlaceholder"
            :search-placeholder="labels.restaurantsSearch"
          />
          <p class="hint">{{ labels.restaurantsHint }}</p>
          <p v-if="form.errors.restaurants" class="error">{{ form.errors.restaurants }}</p>
        </div>

        <div class="field-row">
          <div class="field">
            <label>{{ labels.name }}</label>
            <UiInput v-model="form.name" no-autofill :invalid="!!form.errors.name" />
            <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
          </div>
          <div class="field">
            <label>{{ labels.username }}</label>
            <UiInput v-model="form.username" no-autofill :invalid="!!form.errors.username" />
            <p v-if="form.errors.username" class="error">{{ form.errors.username }}</p>
          </div>
        </div>

        <div class="field-row">
          <div class="field">
            <label>{{ labels.phoneNumber }}</label>
            <UiInput
              v-model="form.phone_number"
              type="tel"
              inputmode="numeric"
              placeholder="09123456789"
              class="phone-input"
              no-autofill
              :invalid="!!form.errors.phone_number"
            />
            <p v-if="form.errors.phone_number" class="error">{{ form.errors.phone_number }}</p>
          </div>
          <div class="field">
            <label>{{ labels.password }}</label>
            <UiInput v-model="form.password" type="password" no-autofill :invalid="!!form.errors.password" />
            <p v-if="isEdit" class="hint">{{ labels.passwordHint }}</p>
            <p v-if="form.errors.password" class="error">{{ form.errors.password }}</p>
          </div>
        </div>

        <div class="field role-field">
          <div class="role-field-head">
            <label>{{ labels.role }}</label>
            <Link :href="route('roles.create')" class="inline-link">
              <i class="bx bx-plus"></i>
              {{ labels.createRole }}
            </Link>
          </div>
          <UiSelect v-model="form.role_id" :invalid="!!form.errors.role_id">
            <option value="" disabled>{{ labels.chooseRole }}</option>
            <option v-for="role in roles" :key="role.id" :value="role.id">
              {{ role.display_name }}{{ role.is_system ? ` (${labels.system})` : '' }}
            </option>
          </UiSelect>
          <p v-if="form.errors.role_id" class="error">{{ form.errors.role_id }}</p>

          <div v-if="selectedRole" class="role-preview">
            <div class="role-preview-head">
              <strong>{{ selectedRole.display_name }}</strong>
              <span class="perm-count">{{ selectedRole.permissions.length }} {{ labels.permissionCount }}</span>
            </div>
            <div v-if="selectedRolePermissions.length" class="perm-tags">
              <span v-for="perm in selectedRolePermissions" :key="perm" class="perm-tag">
                {{ permissionLabel(perm) }}
              </span>
            </div>
            <p v-else class="hint">{{ labels.noPermissions }}</p>
          </div>
        </div>

        <div class="field">
          <label>{{ labels.avatar }}</label>
          <label class="upload-drop">
            <input type="file" accept="image/*" class="hidden-input" @change="onAvatarChange" />
            <img v-if="avatarPreview" :src="avatarPreview" class="avatar-preview" alt="avatar preview" />
            <div v-else class="upload-empty">
              <i class="bx bx-image-add"></i>
              <span>{{ labels.chooseAvatar }}</span>
            </div>
          </label>
          <p v-if="form.errors.avatar" class="error">{{ form.errors.avatar }}</p>
        </div>
      </UiCard>

      <div class="actions-center">
        <UiButton type="submit" class="submit-button" :disabled="form.processing">
          {{ form.processing ? labels.saving : (isEdit ? labels.save : labels.submit) }}
        </UiButton>
      </div>
    </form>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/inertia-vue3';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiMultiSelect from '../../components/ui/UiMultiSelect.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';
import { resolveAssetUrl } from '../../composables/useAssetUrl';
import { firstFormError } from '../../composables/useFlashToast';

export default {
  name: 'UserAccountantForm',
  components: {
    Link,
    UiButton,
    UiCard,
    UiInput,
    UiSelect,
    UiMultiSelect,
    UiToastStack,
  },
  props: {
    mode: {
      type: String,
      required: true,
    },
    restaurants: {
      type: Array,
      default: () => [],
    },
    countries: {
      type: Array,
      default: () => [],
    },
    roles: {
      type: Array,
      default: () => [],
    },
    permissionLabels: {
      type: Object,
      default: () => ({}),
    },
    initialUser: {
      type: Object,
      default: null,
    },
    userRestaurantIds: {
      type: Array,
      default: () => [],
    },
    pageProps: {
      type: Object,
      default: () => ({}),
    },
  },
  setup(props) {
    const route = useAppRoute(() => props.pageProps);
    const { toasts, showToast, closeToast } = useToast();
    const isEdit = computed(() => props.mode === 'edit');

    const labels = {
      back: 'بازگشت به لیست',
      createTitle: 'ایجاد حساب دسترسی',
      editTitle: 'ویرایش حساب دسترسی',
      createSubtitle: 'کاربر جدید بسازید و نقش مناسب را به او اختصاص دهید',
      editSubtitle: 'اطلاعات کاربر و دسترسی مجموعه‌ها را به‌روزرسانی کنید',
      restaurants: 'مجموعه‌های مرتبط',
      restaurantsPlaceholder: 'مجموعه‌های مرتبط را انتخاب کنید',
      restaurantsSearch: 'جستجو در مجموعه‌ها...',
      restaurantsHint: 'روی کادر کلیک کنید و مجموعه‌های مورد نظر را انتخاب یا حذف کنید.',
      name: 'نام',
      username: 'نام کاربری',
      phoneNumber: 'شماره همراه',
      password: isEdit.value ? 'رمز عبور جدید' : 'رمز عبور',
      passwordHint: 'در صورت عدم نیاز به تغییر، خالی بگذارید.',
      role: 'نقش دسترسی',
      chooseRole: 'انتخاب نقش',
      createRole: 'نقش جدید',
      system: 'سیستمی',
      permissionCount: 'دسترسی',
      noPermissions: 'این نقش هنوز دسترسی‌ای ندارد.',
      avatar: 'آواتار',
      chooseAvatar: 'انتخاب تصویر پروفایل',
      submit: 'ایجاد کاربر',
      save: 'ذخیره تغییرات',
      saving: 'در حال ذخیره...',
    };

    const restaurantOptions = computed(() =>
      props.restaurants.map((restaurant) => ({
        value: restaurant.id,
        label: restaurant.title,
      }))
    );

    const form = useForm({
      restaurants: isEdit.value ? [...props.userRestaurantIds] : [],
      name: props.initialUser?.name || '',
      username: props.initialUser?.username || '',
      phone_number: props.initialUser?.phone_number || '',
      password: '',
      country: props.initialUser?.country_id || props.countries[0]?.id || '',
      role_id: props.initialUser?.role_id || props.roles[0]?.id || '',
      avatar: null,
      _method: isEdit.value ? 'put' : undefined,
    });

    const existingAvatarUrl = computed(() => {
      const image = props.initialUser?.image;
      if (!image) return '';
      if (image.startsWith('http://') || image.startsWith('https://') || image.startsWith('/')) {
        return image.startsWith('/') ? resolveAssetUrl(image) : image;
      }
      return resolveAssetUrl(`storage/profile/${image}`);
    });

    const avatarPreview = ref(existingAvatarUrl.value);

    const selectedRole = computed(() =>
      props.roles.find((role) => String(role.id) === String(form.role_id)) || null
    );

    const selectedRolePermissions = computed(() => selectedRole.value?.permissions || []);

    const permissionLabel = (name) => props.permissionLabels[name] || name;

    const onAvatarChange = (event) => {
      const file = event?.target?.files?.[0] || null;
      form.avatar = file;
      avatarPreview.value = file ? URL.createObjectURL(file) : existingAvatarUrl.value;
    };

    const submit = () => {
      const action = isEdit.value
        ? route('accountants.update', props.initialUser?.id)
        : route('accountants.store');

      if (!action || action === '#') {
        showToast('error', 'مسیر ذخیره‌سازی در دسترس نیست.');
        return;
      }

      form.post(action, {
        forceFormData: true,
        preserveScroll: true,
        onError: (errors) => {
          showToast('error', firstFormError(errors) || 'ذخیره اطلاعات انجام نشد.');
        },
      });
    };

    return {
      labels,
      isEdit,
      form,
      restaurantOptions,
      avatarPreview,
      selectedRole,
      selectedRolePermissions,
      permissionLabel,
      toasts,
      closeToast,
      route,
      onAvatarChange,
      submit,
    };
  },
};
</script>

<style scoped>
.accountant-form-page {
  max-width: 860px;
  margin: 0 auto;
  padding-top: 24px;
  display: grid;
  gap: 1rem;
}

.form-head h1 {
  margin: 0.35rem 0 0;
  color: var(--text-main, #0f172a);
}

.form-head .subtitle {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.9rem;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  color: var(--text-muted, #64748b);
  text-decoration: none;
  font-size: 0.86rem;
  font-weight: 600;
}

.back-link:hover {
  color: var(--text-main, #0f172a);
}

.form-card {
  display: grid;
  gap: 0.85rem;
}

.field {
  display: grid;
  gap: 0.35rem;
}

.field label {
  color: var(--text-main, #0f172a);
  font-weight: 700;
  font-size: 0.9rem;
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}

.role-field-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.inline-link {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  color: #e83d64;
  text-decoration: none;
  font-size: 0.8rem;
  font-weight: 700;
}

.role-preview {
  margin-top: 0.35rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 0.75rem;
  background: var(--btn-soft-bg, #f8fafc);
}

.role-preview-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.role-preview-head strong {
  color: var(--text-main, #0f172a);
  font-size: 0.88rem;
}

.perm-count {
  color: var(--text-muted, #64748b);
  font-size: 0.76rem;
  font-weight: 700;
}

.perm-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
  padding-top: 1rem;
  padding-bottom: 1rem;
}

.perm-tag {
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.1);
  color: #e83d64;
  padding: 0.2rem 0.55rem;
  font-size: 0.74rem;
  font-weight: 600;
}

.hint {
  margin: 0;
  color: var(--text-muted, #94a3b8);
  font-size: 0.78rem;
}

:deep(.phone-input) {
  direction: ltr;
  text-align: left;
}

.upload-drop {
  height: 160px;
  border: 1px dashed var(--panel-border, #cbd5e1);
  border-radius: 10px;
  background: var(--btn-bg, #fff);
  cursor: pointer;
  overflow: hidden;
  display: block;
}

.upload-empty {
  height: 100%;
  display: grid;
  place-content: center;
  gap: 0.35rem;
  color: #64748b;
  font-weight: 700;
}

.upload-empty i {
  font-size: 1.7rem;
  margin: 0 auto;
}

.hidden-input {
  display: none;
}

.avatar-preview {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.error {
  margin: 0;
  color: #dc2626;
  font-size: 0.8rem;
}

.actions-center {
  display: flex;
  justify-content: center;
  padding: 1.25rem 0 0.5rem;
}

.submit-button {
  width: 100%;
  padding: 0.9rem 2.4rem !important;
  font-size: 1.02rem !important;
}

@media (max-width: 768px) {
  .field-row {
    grid-template-columns: 1fr;
  }
}
</style>
