<template>
  <div class="role-form-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="form-head">
      <Link :href="route('roles.index')" class="back-link">
        <span>{{ labels.back }}</span>

        <i class="bx bx-arrow-back"></i>
      </Link>
      <p class="subtitle">{{ labels.subtitle }}</p>
    </section>

    <form @submit.prevent="submit">
      <h1>{{ isEdit ? labels.editTitle : labels.createTitle }}</h1>

      <UiCard class="form-card">
        <div class="field">
          <label>{{ labels.name }}</label>
          <UiInput v-model="form.name" :invalid="!!form.errors.name" />
          <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
        </div>

        <div class="permissions-section">
          <div class="section-title">
            <div>
              <strong>{{ labels.permissions }}</strong>
              <small>{{ labels.permissionsHint }}</small>
            </div>
            <span class="selected-count">{{ form.permissions.length }} {{ labels.selected }}</span>
          </div>

          <div class="search-wrap">
            <i class="bx bx-search"></i>
            <input
              v-model="permissionSearch"
              type="search"
              :placeholder="labels.searchPermissions"
              class="search-input"
            />
          </div>

          <div v-for="(items, group) in filteredGroupedPermissions" :key="group" class="permission-group">
            <div class="group-head">
              <h2>{{ group }}</h2>
              <button type="button" class="group-toggle" @click="toggleGroup(items)">
                {{ isGroupFullySelected(items) ? labels.deselectAll : labels.selectAll }}
              </button>
            </div>
            <label
              v-for="permission in items"
              :key="permission.name"
              class="permission-option"
              :class="{ selected: form.permissions.includes(permission.name) }"
            >
              <input v-model="form.permissions" type="checkbox" :value="permission.name" class="permission-input" />
              <span class="permission-check">
                <i class="bx bx-check"></i>
              </span>
              <span class="permission-text">
                <strong>{{ permission.label }}</strong>
                <small>{{ permission.name }}</small>
              </span>
            </label>
          </div>

          <p v-if="!hasVisiblePermissions" class="hint">{{ labels.noSearchResults }}</p>
          <p v-if="form.errors.permissions" class="error">{{ form.errors.permissions }}</p>
        </div>
      </UiCard>

      <div class="actions-center">
        <UiButton type="submit" class="submit-button" :disabled="form.processing">
          {{ form.processing ? labels.saving : labels.submit }}
        </UiButton>
      </div>
    </form>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useAppRoute } from '../../composables/useAppRoute';
import { useToast } from '../../composables/useToast';
import { firstFormError } from '../../composables/useFlashToast';

export default {
  name: 'UserRoleForm',
  components: {
    Link,
    UiButton,
    UiCard,
    UiInput,
    UiToastStack,
  },
  props: {
    mode: {
      type: String,
      required: true,
    },
    permissions: {
      type: Array,
      default: () => [],
    },
    initialRole: {
      type: Object,
      default: null,
    },
  },
  setup(props) {
    const page = usePage();
    const pageProps = computed(() => page.props.value || {});
    const route = useAppRoute(() => pageProps.value);
    const { toasts, showToast, closeToast } = useToast();
    const permissionSearch = ref('');

    const isEdit = computed(() => props.mode === 'edit');
    const form = useForm({
      name: props.initialRole?.name || '',
      permissions: [...(props.initialRole?.permissions || [])],
      _method: isEdit.value ? 'put' : undefined,
    });

    const labels = {
      back: 'بازگشت به نقش‌ها',
      createTitle: 'ایجاد نقش',
      editTitle: 'ویرایش نقش',
      subtitle: 'دسترسی‌هایی را انتخاب کنید که کاربران این نقش باید داشته باشند.',
      name: 'نام نقش',
      permissions: 'دسترسی‌ها',
      permissionsHint: 'حداقل یک دسترسی انتخاب کنید.',
      selected: 'انتخاب‌شده',
      searchPermissions: 'جستجو در دسترسی‌ها...',
      selectAll: 'انتخاب همه',
      deselectAll: 'لغو همه',
      noSearchResults: 'دسترسی‌ای با این عبارت پیدا نشد.',
      submit: 'ذخیره نقش',
      saving: 'در حال ذخیره...',
    };

    const groupedPermissions = computed(() => {
      return props.permissions.reduce((groups, permission) => {
        const group = permission.group || 'عمومی';
        groups[group] = groups[group] || [];
        groups[group].push(permission);
        return groups;
      }, {});
    });

    const filteredGroupedPermissions = computed(() => {
      const query = permissionSearch.value.trim().toLowerCase();
      if (!query) return groupedPermissions.value;

      return Object.entries(groupedPermissions.value).reduce((result, [group, items]) => {
        const filtered = items.filter((permission) =>
          [permission.label, permission.name, group].join(' ').toLowerCase().includes(query)
        );
        if (filtered.length) result[group] = filtered;
        return result;
      }, {});
    });

    const hasVisiblePermissions = computed(() =>
      Object.keys(filteredGroupedPermissions.value).length > 0
    );

    const isGroupFullySelected = (items) =>
      items.every((permission) => form.permissions.includes(permission.name));

    const toggleGroup = (items) => {
      const names = items.map((permission) => permission.name);
      if (isGroupFullySelected(items)) {
        form.permissions = form.permissions.filter((name) => !names.includes(name));
        return;
      }
      form.permissions = [...new Set([...form.permissions, ...names])];
    };

    const submit = () => {
      const action = isEdit.value
        ? route('roles.update', props.initialRole?.id)
        : route('roles.store');

      if (!action || action === '#') {
        showToast('error', 'مسیر ذخیره‌سازی نقش در دسترس نیست.');
        return;
      }

      form.post(action, {
        preserveScroll: true,
        onError: (errors) => {
          showToast('error', firstFormError(errors) || 'ذخیره نقش انجام نشد.');
        },
      });
    };

    return {
      labels,
      isEdit,
      form,
      permissionSearch,
      filteredGroupedPermissions,
      hasVisiblePermissions,
      toasts,
      closeToast,
      route,
      isGroupFullySelected,
      toggleGroup,
      submit,
    };
  },
};
</script>

<style scoped>
.role-form-page {
  max-width: 860px;
  width: 100%;
  min-width: 0;
  margin: 0 auto;
  box-sizing: border-box;
}

.form-head h1 {
  margin: 0.35rem 0 0;
  color: var(--text-main, #0f172a);
}

.subtitle {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  color: var(--text-muted, #64748b);
  text-decoration: none;
  font-weight: 700;
}

.form-card {
  display: grid;
  gap: 1rem;
  margin-top: 1rem;
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
}

.field {
  display: grid;
  gap: 0.35rem;
}

.field label,
.section-title strong {
  color: var(--text-main, #0f172a);
  font-weight: 800;
}

.section-title {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
}

.section-title > div {
  min-width: 0;
}

.section-title small {
  display: block;
  color: var(--text-muted, #64748b);
  font-weight: 400;
  margin-top: 0.2rem;
}

.selected-count {
  color: var(--brand-600, #e83d64);
  background: var(--brand-soft, rgba(227, 38, 82, 0.1));
  border-radius: 10px;
  padding: 0.25rem 0.65rem;
  font-size: 0.76rem;
  font-weight: 700;
  white-space: nowrap;
}

.search-wrap {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  min-width: 0;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 0 0.75rem;
  background: var(--btn-soft-bg, #f8fafc);
}

.search-wrap i {
  color: var(--text-muted, #94a3b8);
}

.search-input {
  flex: 1 1 0;
  width: 0;
  min-width: 0;
  max-width: 100%;
  border: 0;
  background: transparent;
  padding: 0.62rem 0;
  font: inherit;
  outline: none;
  color: var(--text-main, #0f172a);
  box-sizing: border-box;
}

.permissions-section {
  display: grid;
  gap: 0.85rem;
  min-width: 0;
  max-width: 100%;
}

.permission-group {
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 0.9rem;
  display: grid;
  gap: 0.65rem;
  min-width: 0;
}

.group-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  min-width: 0;
}

.permission-group h2 {
  margin: 0;
  min-width: 0;
  color: var(--text-main, #0f172a);
  font-size: 0.95rem;
}

.group-toggle {
  flex-shrink: 0;
  border: 0;
  background: transparent;
  color: var(--brand-600, #e83d64);
  font: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}

.permission-option {
  position: relative;
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  min-width: 0;
  max-width: 100%;
  margin: 0;
  color: var(--text-main, #334155);
  cursor: pointer;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 0.72rem 0.78rem;
  background: var(--panel-bg, #fff);
  overflow: hidden;
  transition: border-color 0.18s ease, background 0.18s ease, box-shadow 0.18s ease;
}

.permission-option:hover {
  border-color: var(--brand-500, #e32652);
  box-shadow: var(--shadow-soft, 0 10px 24px rgba(15, 23, 42, 0.06));
}

.permission-option.selected {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.1));
  box-shadow: var(--shadow-soft, 0 12px 28px rgba(227, 38, 82, 0.12));
}

.permission-input {
  position: absolute;
  inset: auto;
  width: 1px;
  height: 1px;
  margin: 0;
  padding: 0;
  opacity: 0;
  pointer-events: none;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.permission-check {
  width: 24px;
  height: 24px;
  flex: 0 0 24px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  border: 1px solid var(--btn-border, #cbd5e1);
  background: var(--btn-bg, #fff);
  color: transparent;
  transition: all 0.18s ease;
}

.permission-option.selected .permission-check {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-500, #e32652);
  color: #fff;
}

.permission-check i {
  font-size: 1rem;
  font-weight: 800;
}

.permission-text {
  display: grid;
  gap: 0.18rem;
  min-width: 0;
  flex: 1;
  line-height: 1.35;
}

.permission-text strong {
  color: var(--text-main, #0f172a);
  font-size: 0.9rem;
}

.permission-text small {
  display: block;
  max-width: 100%;
  direction: ltr;
  unicode-bidi: isolate;
  text-align: right;
  color: var(--text-muted, #94a3b8);
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.72rem;
  overflow-wrap: anywhere;
  word-break: break-all;
}

.permission-option.selected .permission-text small {
  color: var(--brand-600, #e83d64);
}

.app-shell[data-theme='dark'] .search-wrap {
  background: var(--input-bg, #282b34);
}

.app-shell[data-theme='dark'] .permission-group {
  background: var(--btn-bg, #171a21);
}

.app-shell[data-theme='dark'] .permission-option:hover {
  background: var(--nav-hover, #1b1d24);
}

.app-shell[data-theme='dark'] .permission-option.selected {
  background: var(--brand-soft, rgba(227, 38, 82, 0.22));
}

.hint {
  margin: 0;
  color: var(--text-muted, #94a3b8);
  font-size: 0.84rem;
}

.error {
  margin: 0;
  color: #dc2626;
  font-size: 0.8rem;
}

.actions-center {
  display: flex;
  justify-content: center;
  min-width: 0;
  padding-top: 1.2rem;
}

.submit-button {
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  padding: 0.9rem 2.4rem !important;
}

@media (max-width: 640px) {
  .role-form-page {
    padding-inline: 0;
  }

  .section-title {
    flex-wrap: wrap;
  }
}
</style>
