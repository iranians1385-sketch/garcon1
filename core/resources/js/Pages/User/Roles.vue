<template>
  <div class="roles-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="roles-hero">
      <div>
        <h1>{{ labels.title }}</h1>
        <p class="subtitle">{{ labels.subtitle }}</p>
      </div>
      <div class="hero-actions">
        <UiButton type="button" @click="goToCreate">
          <i class="bx bx-plus"></i>
          <span>{{ labels.create }}</span>
        </UiButton>
      </div>
    </section>

    <AccessManagementTabs
      active-tab="roles"
      :staff-count="staffCount"
      :roles-count="roles.length"
      :staff-href="route('accountants.index')"
      :roles-href="route('roles.index')"
    />

    <UiCard class="roles-card">
      <div v-if="roles.length" class="roles-list">
        <article
          v-for="role in roles"
          :key="role.id"
          class="role-item"
          :class="{ expanded: expandedRoleId === role.id }"
        >
          <div class="role-main">
            <div class="role-info">
              <div class="role-title">
                <strong>{{ role.display_name }}</strong>
                <span v-if="role.is_system" class="system-chip">{{ labels.system }}</span>
              </div>
              <div class="role-meta">
                <span>{{ role.permissions.length }} {{ labels.permissionCount }}</span>
                <span v-if="role.staff_count > 0" class="staff-count">
                  <i class="bx bx-user"></i>
                  {{ role.staff_count }} {{ labels.staffAssigned }}
                </span>
              </div>
            </div>
            <div class="role-actions">
              
              <UiButton v-if="!role.is_system" type="button" ghost @click="goToEdit(role.id)">
                <i class="bx bx-edit"></i>
              </UiButton>
              <UiButton
                v-if="!role.is_system"
                type="button"
                ghost
                class="delete-button"
                @click="openDeleteModal(role)"
              >
                <i class="bx bx-trash"></i>
              </UiButton>
              <button type="button" class="expand-btn" @click="toggleExpand(role.id)">
                <i :class="expandedRoleId === role.id ? 'bx bx-chevron-up' : 'bx bx-chevron-down'"></i>
              </button>
            </div>
          </div>

          <div v-if="expandedRoleId === role.id" class="role-permissions">
            <div v-if="role.permissions.length" class="perm-tags">
              <span v-for="perm in role.permissions" :key="perm" class="perm-tag">
                {{ permissionLabel(perm) }}
              </span>
            </div>
            <p v-else class="muted">{{ labels.noPermissions }}</p>
          </div>
        </article>
      </div>

      <div v-else class="empty-state">
        <i class="bx bx-shield-quarter"></i>
        <p>{{ labels.empty }}</p>
        <UiButton type="button" @click="goToCreate">{{ labels.create }}</UiButton>
      </div>
    </UiCard>

    <UiConfirmModal
      v-model="confirmState.open"
      :title="labels.confirmDeleteTitle"
      :message="deleteMessage"
      :confirm-text="labels.delete"
      :cancel-text="labels.cancel"
      :danger="true"
      @confirm="confirmDeleteRole"
    />
  </div>
</template>

<script>
import { computed, reactive, ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AccessManagementTabs from '../../components/access/AccessManagementTabs.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiConfirmModal from '../../components/ui/UiConfirmModal.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useAppRoute } from '../../composables/useAppRoute';
import { useToast } from '../../composables/useToast';
import { firstFormError, useFlashToast } from '../../composables/useFlashToast';

export default {
  name: 'UserRoles',
  layout: AppLayout,
  components: {
    AccessManagementTabs,
    UiButton,
    UiCard,
    UiConfirmModal,
    UiToastStack,
  },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => props.value);
    const { toasts, showToast, closeToast } = useToast();
    useFlashToast(showToast);

    const roles = computed(() => props.value.roles || []);
    const staffCount = computed(() => props.value.staffCount ?? 0);
    const permissionLabels = computed(() => props.value.permissionLabels || {});

    const expandedRoleId = ref(null);
    const confirmState = reactive({
      open: false,
      roleId: null,
      roleName: '',
      staffCount: 0,
    });

    const labels = {
      title: 'مدیریت دسترسی',
      subtitle: 'نقش‌ها را بسازید و دسترسی هر نقش را مشخص کنید',
      create: 'ایجاد نقش',
      system: 'سیستمی',
      permissionCount: 'دسترسی',
      staffAssigned: 'کارمند',
      noPermissions: 'دسترسی‌ای تعریف نشده',
      empty: 'هنوز نقش سفارشی ساخته نشده است.',
      delete: 'حذف',
      cancel: 'انصراف',
      confirmDeleteTitle: 'حذف نقش',
    };

    const deleteMessage = computed(() => {
      if (confirmState.staffCount > 0) {
        return `نقش «${confirmState.roleName}» به ${confirmState.staffCount} کارمند اختصاص دارد. حذف آن ممکن است دسترسی آن‌ها را مختل کند. ادامه می‌دهید؟`;
      }
      return `آیا از حذف نقش «${confirmState.roleName}» مطمئن هستید؟`;
    });

    const permissionLabel = (name) => permissionLabels.value[name] || name;

    const toggleExpand = (roleId) => {
      expandedRoleId.value = expandedRoleId.value === roleId ? null : roleId;
    };

    const visitOrToast = (url, errorMessage) => {
      if (!url || url === '#') {
        showToast('error', errorMessage);
        return;
      }
      Inertia.visit(url);
    };

    const goToCreate = () => visitOrToast(route('roles.create'), 'مسیر ایجاد نقش در دسترس نیست.');
    const goToEdit = (id) => visitOrToast(route('roles.edit', id), 'مسیر ویرایش نقش در دسترس نیست.');

    const openDeleteModal = (role) => {
      confirmState.open = true;
      confirmState.roleId = role.id;
      confirmState.roleName = role.display_name;
      confirmState.staffCount = role.staff_count || 0;
    };

    const confirmDeleteRole = () => {
      const roleId = confirmState.roleId;
      if (!roleId) return;

      Inertia.delete(route('roles.destroy', roleId), {
        preserveScroll: true,
        onError: (errors) => {
          showToast('error', firstFormError(errors) || 'حذف نقش انجام نشد.');
        },
      });

      confirmState.roleId = null;
    };

    return {
      labels,
      roles,
      staffCount,
      expandedRoleId,
      confirmState,
      deleteMessage,
      toasts,
      closeToast,
      route,
      permissionLabel,
      toggleExpand,
      goToCreate,
      goToEdit,
      openDeleteModal,
      confirmDeleteRole,
    };
  },
};
</script>

<style scoped>
.roles-page {
  max-width: 980px;
  margin: 0 auto;
  padding-top: 24px;
}

.roles-hero {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 0.5rem;
}

.roles-hero h1 {
  margin: 0;
  color: var(--text-main, #0f172a);
  font-size: 1.45rem;
}

.subtitle {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.9rem;
}

.hero-actions,
.role-actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.roles-card {
  padding: 0;
  overflow: hidden;
}

.roles-list {
  display: grid;
}

.role-item {
  border-bottom: 1px solid var(--panel-border, #e2e8f0);
}

.role-item:last-child {
  border-bottom: 0;
}

.role-main {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
}

.role-title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.role-title strong {
  color: var(--text-main, #0f172a);
}

.role-meta {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  margin-top: 0.3rem;
  color: var(--text-muted, #64748b);
  font-size: 0.84rem;
}

.staff-count {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
}

.system-chip {
  border-radius: 10px;
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: var(--brand-600, #e83d64);
  padding: 0.2rem 0.55rem;
  font-size: 0.74rem;
  font-weight: 700;
}

.expand-btn {
  width: 34px;
  height: 34px;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-muted, #64748b);
  cursor: pointer;
  display: grid;
  place-items: center;
}


.perm-tags {
  display: flex;
  flex-wrap: wrap;
  padding-top: 1rem;
  padding-bottom: 1rem;
  padding:0.3rem;
  gap: 0.35rem;
  background: var(--btn-soft-bg, #f8fafc);
}

.perm-tag {
  border-radius: 10px;
  background: var(--brand-soft, rgba(227, 38, 82, 0.1));
  color: var(--brand-600, #e83d64);
  padding: 0.22rem 0.6rem;
  font-size: 0.76rem;
  font-weight: 600;
}

.muted {
  margin: 0;
  color: var(--text-muted, #94a3b8);
  font-size: 0.84rem;
}

.delete-button {
  color: #dc2626 !important;
}

.empty-state {
  display: grid;
  justify-items: center;
  gap: 0.75rem;
  padding: 3rem 1.5rem;
  color: var(--text-muted, #64748b);
}

.empty-state i {
  font-size: 2.4rem;
}

@media (max-width: 640px) {
  .roles-hero {
    flex-direction: column;
    align-items: stretch;
  }

  .role-main {
    flex-direction: column;
    align-items: stretch;
  }

  .role-actions {
    justify-content: flex-end;
  }
}
</style>
