<template>
  <AccountantForm
    mode="create"
    :restaurants="restaurants"
    :countries="countries"
    :roles="roles"
    :permission-labels="permissionLabels"
    :page-props="pageProps"
  />
</template>

<script>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AccountantForm from './AccountantForm.vue';

export default {
  name: 'UserAccountantsCreate',
  layout: AppLayout,
  components: { AccountantForm },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});

    return {
      pageProps: props,
      restaurants: computed(() => props.value.restaurants || []),
      countries: computed(() => props.value.countries || []),
      roles: computed(() => props.value.roles || []),
      permissionLabels: computed(() => props.value.permissionLabels || {}),
    };
  },
};
</script>
