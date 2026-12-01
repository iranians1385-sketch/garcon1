<template>
  <RoleForm
    mode="edit"
    :permissions="permissions"
    :initial-role="role"
  />
</template>

<script>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import RoleForm from './RoleForm.vue';

export default {
  name: 'UserRolesEdit',
  layout: AppLayout,
  components: {
    RoleForm,
  },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});

    return {
      role: computed(() => props.value.role || {}),
      permissions: computed(() => props.value.permissions || []),
    };
  },
};
</script>
