<template>
  <RoleForm
    mode="create"
    :permissions="permissions"
    :initial-role="null"
  />
</template>

<script>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import RoleForm from './RoleForm.vue';

export default {
  name: 'UserRolesCreate',
  layout: AppLayout,
  components: {
    RoleForm,
  },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});

    return {
      permissions: computed(() => props.value.permissions || []),
    };
  },
};
</script>
