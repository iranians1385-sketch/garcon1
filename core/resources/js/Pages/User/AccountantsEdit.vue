<template>
  <AccountantForm
    mode="edit"
    :restaurants="restaurants"
    :countries="countries"
    :roles="roles"
    :permission-labels="permissionLabels"
    :initial-user="user"
    :user-restaurant-ids="userRestaurantIds"
    :page-props="pageProps"
  />
</template>

<script>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AccountantForm from './AccountantForm.vue';

export default {
  name: 'UserAccountantsEdit',
  layout: AppLayout,
  components: { AccountantForm },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});

    return {
      pageProps: props,
      user: computed(() => props.value.user || {}),
      restaurants: computed(() => props.value.restaurants || []),
      countries: computed(() => props.value.countries || []),
      roles: computed(() => props.value.roles || []),
      userRestaurantIds: computed(() => props.value.userRestaurantIds || []),
      permissionLabels: computed(() => props.value.permissionLabels || {}),
    };
  },
};
</script>
