<template>
  <div class="accountants-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="accountants-hero">
      <div>
        <h1>{{ labels.title }}</h1>
        <p class="subtitle">{{ labels.subtitle }}</p>
      </div>
      <div v-if="!assistMode" class="hero-actions">
        <UiButton type="button" @click="goToCreate">
          <i class="bx bx-user-plus"></i>
          <span>{{ labels.createAccount }}</span>
        </UiButton>
      </div>
    </section>

    <AccessManagementTabs
      active-tab="staff"
      :staff-count="accounts.length"
      :roles-count="rolesCount"
      :staff-href="route('accountants.index')"
      :roles-href="route('roles.index')"
      :assist-mode="assistMode"
    />

    <UiCard v-if="assistRoleNotice" class="toolbar-card">
      <p>{{ assistRoleNotice }}</p>
    </UiCard>

    <UiCard v-if="accounts.length" class="toolbar-card">
      <div class="toolbar">
        <div class="search-wrap">
          <i class="bx bx-search"></i>
          <input
            v-model="searchQuery"
            type="search"
            :placeholder="labels.searchPlaceholder"
            class="search-input"
          />
        </div>
        <UiSelect v-model="roleFilter" class="filter-select">
          <option value="">{{ labels.allRoles }}</option>
          <option v-for="role in availableRoles" :key="role.id" :value="String(role.id)">
            {{ role.display_name }}
          </option>
        </UiSelect>
      </div>
      <p v-if="filteredAccounts.length !== accounts.length" class="filter-meta">
        {{ filteredAccounts.length }} {{ labels.from }} {{ accounts.length }} {{ labels.result }}
      </p>
    </UiCard>

    <UiCard class="table-card">
      <div v-if="filteredAccounts.length" class="table-wrapper">
        <table class="accountants-table">
          <thead>
            <tr>
              <th>{{ labels.name }}</th>
              <th v-if="!assistMode">{{ labels.phoneNumber }}</th>
              <th>{{ labels.permission }}</th>
              <th>{{ labels.restaurants }}</th>
              <th>{{ labels.actions }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="account in filteredAccounts" :key="account.id">
              <td :data-label="labels.name">
                <div class="user-cell">
                  <span class="user-avatar">{{ initials(account.name) }}</span>
                  <div>
                    <strong>{{ account.name }}</strong>
                    <small v-if="!assistMode" class="username">@{{ account.username }}</small>
                  </div>
                </div>
              </td>
              <td v-if="!assistMode" :data-label="labels.phoneNumber" class="mono phone-cell">{{ account.phone_number || '—' }}</td>
              <td :data-label="labels.permission">
                <span :class="['permission-chip', roleChipClass(account)]">
                  {{ account.role_name || permissionLabel(account.permission) }}
                </span>
                <select
                  v-if="assistMode"
                  v-model="selectedRoleByUser[account.id]"
                  class="assist-role-select"
                  :disabled="!availableRoles.length || processingRoleId === account.id"
                  aria-label="انتخاب نقش عملیاتی"
                >
                  <option value="">انتخاب نقش امن</option>
                  <option v-for="role in availableRoles" :key="role.id" :value="String(role.id)">
                    {{ role.display_name }}
                  </option>
                </select>
              </td>
              <td :data-label="labels.restaurants">
                <div v-if="account.restaurants?.length" class="restaurant-tags">
                  <span v-for="title in account.restaurants" :key="title" class="restaurant-tag">
                    {{ title }}
                  </span>
                </div>
                <span v-else class="muted">{{ labels.noRestaurants }}</span>
              </td>
              <td :data-label="labels.actions">
                <div v-if="assistMode" class="row-actions">
                  <UiButton
                    type="button"
                    :disabled="!selectedRoleByUser[account.id] || processingRoleId === account.id"
                    @click="saveAssistRole(account.id)"
                  >
                    <i class="bx bx-shield-quarter"></i>
                    <span>ثبت نقش</span>
                  </UiButton>
                </div>
                <div v-else class="row-actions">
                  <UiButton type="button" ghost class="edit-button" @click="goToEdit(account.id)">
                    <i class="bx bx-edit"></i>
                  </UiButton>
                  <UiButton type="button" ghost class="delete-button" @click="openDeleteModal(account.id)">
                    <i class="bx bx-trash"></i>
                  </UiButton>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-else-if="accounts.length" class="empty-state">
        <i class="bx bx-search-alt"></i>
        <p>{{ labels.noResults }}</p>
        <UiButton type="button" ghost @click="clearFilters">{{ labels.clearFilters }}</UiButton>
      </div>

      <div v-else class="empty-state">
        <i class="bx bx-group"></i>
        <p>{{ labels.noData }}</p>
        <UiButton v-if="!assistMode" type="button" @click="goToCreate">
          {{ labels.createFirst }}
        </UiButton>
        <p v-else>افزودن یا حذف حساب کارکنان در حالت همراهی در دسترس نیست.</p>
      </div>
    </UiCard>

    <UiConfirmModal
      v-if="!assistMode"
      v-model="confirmState.open"
      :title="labels.confirmDeleteTitle"
      :message="labels.confirmDeleteMessage"
      :confirm-text="labels.delete"
      :cancel-text="labels.cancel"
      :danger="true"
      @confirm="confirmDeleteAccount"
    />
  </div>
</template>

<script>
import { computed, reactive, ref, watch } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AccessManagementTabs from '../../components/access/AccessManagementTabs.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../composables/useFlashToast';

export default {
  name: 'UserAccountants',
  layout: AppLayout,
  components: {
    AccessManagementTabs,
    UiButton,
    UiCard,
    UiConfirmModal,
    UiSelect,
    UiToastStack,
  },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => props.value);
    const { toasts, showToast, closeToast } = useToast();
    useFlashToast(showToast);

    const accounts = computed(() => props.value.accounts || []);
    const availableRoles = computed(() => props.value.roles || []);
    const rolesCount = computed(() => props.value.rolesCount ?? availableRoles.value.length);
    const assistMode = computed(() => props.value.assistMode === true);
    const assistRoleNotice = computed(() => props.value.assistRoleNotice || '');
    const restaurantId = computed(() => props.value.restaurantId || props.value.assistContext?.restaurantId);

    const searchQuery = ref('');
    const roleFilter = ref('');
    const selectedRoleByUser = reactive({});
    const processingRoleId = ref(null);

    watch(accounts, (items) => {
      Object.keys(selectedRoleByUser).forEach((id) => delete selectedRoleByUser[id]);
      items.forEach((account) => {
        selectedRoleByUser[account.id] = account.role_id ? String(account.role_id) : '';
      });
    }, { immediate: true });

    const labels = {
      title: 'مدیریت دسترسی',
      subtitle: 'کارکنان و نقش‌های دسترسی را در یکجا مدیریت کنید',
      createAccount: 'افزودن کارمند',
      name: 'نام',
      phoneNumber: 'شماره همراه',
      permission: 'نقش',
      restaurants: 'مجموعه‌ها',
      actions: 'عملیات',
      noRestaurants: 'بدون مجموعه',
      noData: 'هنوز کارمندی ثبت نشده است.',
      createFirst: 'افزودن اولین کارمند',
      noResults: 'نتیجه‌ای با این فیلتر پیدا نشد.',
      clearFilters: 'پاک کردن فیلترها',
      searchPlaceholder: 'جستجو بر اساس نام، نام کاربری یا موبایل...',
      allRoles: 'همه نقش‌ها',
      from: 'از',
      result: 'نتیجه',
      delete: 'حذف',
      cancel: 'انصراف',
      confirmDeleteTitle: 'حذف کارمند',
      confirmDeleteMessage: 'آیا مطمئن هستید؟ دسترسی این کاربر به مجموعه‌ها حذف می‌شود.',
    };

    const confirmState = reactive({
      open: false,
      accountId: null,
    });

    const filteredAccounts = computed(() => {
      const query = searchQuery.value.trim().toLowerCase();
      return accounts.value.filter((account) => {
        const matchesRole = !roleFilter.value || String(account.role_id) === roleFilter.value;
        if (!matchesRole) return false;
        if (!query) return true;
        const haystack = [account.name, account.username, account.phone_number]
          .filter(Boolean)
          .join(' ')
          .toLowerCase();
        return haystack.includes(query);
      });
    });

    const permissionLabel = (permission) => {
      if (permission === 'accountant') return 'حسابدار';
      if (permission === 'receiver') return 'دریافت‌کننده';
      return 'نامشخص';
    };

    const roleChipClass = (account) => {
      if (account.role_name === 'حسابدار' || account.permission === 'accountant') return 'chip-accountant';
      if (account.role_name === 'دریافت‌کننده' || account.permission === 'receiver') return 'chip-receiver';
      if (account.is_system_role) return 'chip-system';
      return 'chip-custom';
    };

    const initials = (name) => {
      const normalized = String(name || '').trim();
      return normalized ? normalized.slice(0, 1) : '؟';
    };

    const visitOrToast = (url, errorMessage) => {
      if (!url || url === '#') {
        showToast('error', errorMessage);
        return;
      }
      Inertia.visit(url);
    };

    const goToCreate = () => visitOrToast(route('accountants.create'), 'مسیر ایجاد حساب در دسترس نیست.');
    const goToEdit = (id) => visitOrToast(route('accountants.edit', id), 'مسیر ویرایش حساب در دسترس نیست.');
    const saveAssistRole = (id) => {
      if (!assistMode.value || !restaurantId.value || !selectedRoleByUser[id] || processingRoleId.value) return;
      processingRoleId.value = id;
      Inertia.put(
        route('people.assist.access.role.update', { restaurant: restaurantId.value, user: id }),
        { role_id: Number(selectedRoleByUser[id]) },
        {
          preserveScroll: true,
          onSuccess: () => showToast('success', 'نقش عملیاتی بروزرسانی شد.'),
          onError: (errors) => showToast('error', firstFormError(errors) || 'بروزرسانی نقش انجام نشد.'),
          onFinish: () => { processingRoleId.value = null; },
        },
      );
    };

    const reloadPage = () => {
      Inertia.reload({ preserveScroll: true, preserveState: true });
    };

    const clearFilters = () => {
      searchQuery.value = '';
      roleFilter.value = '';
    };

    const openDeleteModal = (accountId) => {
      if (assistMode.value) return;
      confirmState.open = true;
      confirmState.accountId = accountId;
    };

    const confirmDeleteAccount = () => {
      const accountId = confirmState.accountId;
      if (!accountId) return;

      Inertia.delete(route('accountants.destroy', accountId), {
        preserveScroll: true,
        onError: (errors) => {
          showToast('error', firstFormError(errors) || 'حذف کارمند انجام نشد.');
        },
      });

      confirmState.accountId = null;
    };

    return {
      labels,
      accounts,
      availableRoles,
      rolesCount,
      assistMode,
      assistRoleNotice,
      filteredAccounts,
      searchQuery,
      roleFilter,
      selectedRoleByUser,
      processingRoleId,
      confirmState,
      toasts,
      closeToast,
      route,
      permissionLabel,
      roleChipClass,
      initials,
      goToCreate,
      goToEdit,
      saveAssistRole,
      reloadPage,
      clearFilters,
      openDeleteModal,
      confirmDeleteAccount,
    };
  },
};
</script>

<style scoped>
.accountants-page {
  max-width: 1120px;
  margin: 0 auto;
  padding: 24px 20px 40px;
}

.accountants-hero {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.accountants-hero h1 {
  margin: 0;
  font-size: 1.45rem;
  color: var(--text-main, #0f172a);
}

.accountants-hero .subtitle {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.9rem;
}

.hero-actions {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  flex-shrink: 0;
}

.hero-actions .ui-button {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.toolbar-card {
  padding: 0.85rem 1rem;
  margin-bottom: 0.85rem;
}

.toolbar {
  display: flex;
  gap: 0.65rem;
  align-items: center;
}

.search-wrap {
  flex: 1;
  display: flex;
  align-items: center;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 0 0.75rem;
  background: var(--btn-soft-bg, #f8fafc);
}

.search-wrap i {
  color: var(--text-muted, #94a3b8);
  font-size: 1.1rem;
}

.search-input {
  flex: 1;
  border: 0;
  background: transparent;
  padding: 0.62rem 0;
  font: inherit;
  color: var(--text-main, #0f172a);
  outline: none;
}

.filter-select {
  min-width: 150px;
}

.filter-meta {
  margin: 0.55rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.78rem;
}

.table-card {
  padding: 0;
  overflow: hidden;
}

.table-wrapper {
  overflow-x: auto;
}

.accountants-table {
  width: 100%;
  border-collapse: collapse;
  min-width: 760px;
}

.accountants-table th,
.accountants-table td {
  padding: 0.85rem 1rem;
  text-align: center;
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
}

.accountants-table th {
  font-size: 0.82rem;
  color: var(--text-muted, #64748b);
  background: var(--btn-soft-bg, #f8fafc);
}

.user-cell {
  display: flex;
  align-items: center;
  gap: 0.65rem;
}

.user-avatar {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  font-weight: 700;
  font-size: 0.9rem;
}

.user-cell strong {
  display: block;
  color: var(--text-main, #0f172a);
}

.username {
  display: block;
  color: var(--text-muted, #64748b);
  font-size: 0.78rem;
}

.mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.86rem;
}

.phone-cell {
  direction: ltr;
  text-align: right;
}

.muted {
  color: var(--text-muted, #94a3b8);
  font-size: 0.86rem;
}

.permission-chip {
  display: inline-flex;
  align-items: center;
  border-radius: 10px;
  padding: 0.25rem 0.65rem;
  font-size: 0.78rem;
  font-weight: 700;
}

.assist-role-select {
  display: block;
  width: 100%;
  min-width: 150px;
  margin-top: 0.45rem;
  padding: 0.5rem 0.65rem;
  border: 1px solid var(--panel-border, #dbe5f2);
  border-radius: 9px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  font: inherit;
}

.assist-role-select:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

.chip-accountant {
  background: rgba(227, 38, 82, 0.12);
  color: #e83d64;
}

.chip-receiver {
  background: rgba(16, 185, 129, 0.12);
  color: #047857;
}

.chip-system {
  background: rgba(168, 26, 60, 0.12);
  color: #4338ca;
}

.chip-custom {
  background: rgba(245, 158, 11, 0.12);
  color: #b45309;
}

.restaurant-tags {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.35rem;
}

.restaurant-tag {
  border: 1px solid var(--panel-border, #dbe5f2);
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #334155);
  border-radius: 10px;
  padding: 0.2rem 0.55rem;
  font-size: 0.76rem;
}

.row-actions {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  justify-content: center;
}

.edit-button,
.delete-button {
  padding: 10px;
  display: inline-grid;
  place-items: center;
}

.delete-button {
  color: #dc2626 !important;
  border-color: rgba(220, 38, 38, 0.25) !important;
}

.empty-state {
  padding: 3rem 1.5rem;
  text-align: center;
  display: grid;
  gap: 0.75rem;
  justify-items: center;
}

.empty-state i {
  font-size: 2.4rem;
  color: var(--text-muted, #94a3b8);
}

.empty-state p {
  margin: 0;
  color: var(--text-muted, #64748b);
}

@media (max-width: 768px) {
  .accountants-page {
  }

  .accountants-hero {
    flex-direction: column;
    gap: 0.85rem;
  }

  .hero-actions {
    width: 100%;
    flex-wrap: wrap;
  }

  .hero-actions .ui-button {
    flex: 1 1 140px;
    justify-content: center;
  }

  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }

  .filter-select {
    min-width: 0;
  }

  .table-card {
    overflow: visible;
    background: transparent;
    box-shadow: none;
  }

  .table-wrapper {
    overflow: visible;
  }

  .accountants-table,
  .accountants-table thead,
  .accountants-table tbody,
  .accountants-table tr,
  .accountants-table td {
    display: block;
    width: 100%;
  }

  .accountants-table {
    min-width: 0;
    border-collapse: separate;
    border-spacing: 0 0.75rem;
  }

  .accountants-table thead {
    display: none;
  }

  .accountants-table tbody tr {
    padding: 0.85rem;
    border: 1px solid var(--panel-border, #e2e8f0);
    border-radius: 10px;
    background: var(--panel-bg, #fff);
    box-shadow: 0 14px 34px rgba(15, 23, 42, 0.06);
  }

  .accountants-table td {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.7rem 0;
    text-align: left;
    border-bottom: 1px dashed rgba(148, 163, 184, 0.22);
  }

  .accountants-table td::before {
    content: attr(data-label);
    flex: 0 0 auto;
    color: var(--text-muted, #64748b);
    font-size: 0.78rem;
    font-weight: 700;
    white-space: nowrap;
  }

  .user-cell,
  .restaurant-tags,
  .row-actions {
    justify-content: center;
  }
}
</style>
