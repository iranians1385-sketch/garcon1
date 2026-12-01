<template>
  <div class="settlement-create-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <section class="create-hero">
      <div>
        <Link :href="route('settlements')" class="back-link">
          <span>{{ labels.back }}</span>

          <i class="bx bx-arrow-back"></i>
        </Link>
        <h1>{{ labels.title }}</h1>
        <p class="subtitle">{{ labels.subtitle }}</p>
      </div>
    </section>

    <UiCard v-if="restaurants.length > 1" class="filter-card">
      <div class="filter-block">
        <label>{{ labels.selectRestaurant }}</label>
        <UiSelect v-model="form.restaurant_id" @update:modelValue="onRestaurantChange">
          <option v-for="restaurant in restaurants" :key="restaurant.id" :value="String(restaurant.id)">
            {{ restaurant.title }}
          </option>
        </UiSelect>
      </div>
    </UiCard>

    <UiCard v-if="currentRestaurant" class="info-card">
      <div class="info-row">
        <div>
          <span class="info-label">{{ labels.restaurantInfo }}</span>
          <strong class="info-title">{{ currentRestaurant.title }}</strong>
        </div>
        <div class="wallet-pill">
          <i class="bx bx-wallet"></i>
          <span>{{ labels.walletBalance }}: {{ formatCurrency(currentRestaurant.wallet) }}</span>
        </div>
      </div>
    </UiCard>

    <UiCard v-if="currentRestaurant" class="form-card">
      <form class="settlement-form" @submit.prevent="submit">
        <div class="field">
          <label for="amount">{{ labels.amount }}</label>
          <UiInput
            id="amount"
            v-model="form.amount"
            type="number"
            min="10000"
            :invalid="!!form.errors.amount"
            :placeholder="labels.amountPlaceholder"
          />
          <p class="field-hint">{{ labels.minAmount }}</p>
          <p v-if="form.errors.amount" class="field-error">{{ form.errors.amount }}</p>
        </div>

        <div class="form-actions">
          <UiButton type="submit" :disabled="form.processing">
            <span v-if="form.processing" class="btn-loading">
              <i class="bx bx-loader-alt bx-spin"></i>
              {{ labels.submitting }}
            </span>
            <span v-else>{{ labels.submit }}</span>
          </UiButton>
        </div>
      </form>
    </UiCard>

    <UiCard v-else-if="!restaurants.length" class="empty-card">
      <i class="bx bx-store-alt"></i>
      <p>{{ labels.noRestaurants }}</p>
      <Link :href="route('venues.create')">{{ labels.createRestaurant }}</Link>
    </UiCard>

    <UiCard v-else class="empty-card">
      <i class="bx bx-info-circle"></i>
      <p>{{ labels.selectRestaurantFirst }}</p>
    </UiCard>
  </div>
</template>

<script>
import { computed, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiCard from '../../components/ui/UiCard.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';
import { firstFormError, useFlashToast } from '../../composables/useFlashToast';

export default {
  name: 'UserSettlementsCreate',
  layout: AppLayout,
  components: {
    UiButton,
    UiCard,
    UiInput,
    UiSelect,
    UiToastStack,
    Link,
  },
  setup() {
    const page = usePage();
    const sharedProps = computed(() => page.props.value || {});
    const route = useAppRoute(() => sharedProps.value);
    const { toasts, showToast, closeToast } = useToast();
    useFlashToast(showToast);

    const restaurants = computed(() => sharedProps.value.restaurants || []);
    const currentRestaurant = computed(() => {
      const selectedId = String(form.restaurant_id || '');
      if (!selectedId) {
        return sharedProps.value.current_restaurant || null;
      }
      return restaurants.value.find((item) => String(item.id) === selectedId)
        || sharedProps.value.current_restaurant
        || null;
    });

    const initialRestaurantId = String(
      sharedProps.value.current_restaurant?.id
      || restaurants.value[0]?.id
      || ''
    );

    const form = useForm({
      restaurant_id: initialRestaurantId,
      amount: '',
    });

    const labels = {
      title: 'ثبت درخواست تسویه حساب',
      subtitle: 'مبلغ برداشت را وارد کنید تا درخواست شما ثبت شود',
      selectRestaurant: 'انتخاب مجموعه',
      restaurantInfo: 'مجموعه انتخاب‌شده',
      walletBalance: 'موجودی کیف پول',
      amount: 'مبلغ تسویه (تومان)',
      amountPlaceholder: 'مثلاً ۵۰۰۰۰۰',
      minAmount: 'حداقل مبلغ: ۱۰٬۰۰۰ تومان',
      submit: 'ثبت درخواست',
      submitting: 'در حال ثبت...',
      noRestaurants: 'شما هیچ مجموعه‌ای ندارید. ابتدا یک مجموعه ایجاد کنید.',
      createRestaurant: 'ایجاد مجموعه',
      selectRestaurantFirst: 'لطفاً یک مجموعه را انتخاب کنید.',
    };

    watch(
      () => sharedProps.value.current_restaurant?.id,
      (id) => {
        if (id) {
          form.restaurant_id = String(id);
        }
      }
    );

    const formatCurrency = (value) => {
      const number = Number(value) || 0;
      return `${new Intl.NumberFormat('fa-IR').format(number)} تومان`;
    };

    const onRestaurantChange = () => {
      const url = route('settlements.create');
      if (!url || url === '#') return;

      const nextUrl = `${url}?restaurant_id=${encodeURIComponent(form.restaurant_id)}`;
      window.history.replaceState({}, '', nextUrl);
    };

    const submit = () => {
      form.post(route('settlements.store'), {
        preserveScroll: true,
        onError: (errors) => {
          showToast('error', firstFormError(errors) || 'ثبت درخواست انجام نشد. اطلاعات را بررسی کنید.');
        },
      });
    };

    return {
      labels,
      restaurants,
      currentRestaurant,
      form,
      route,
      toasts,
      closeToast,
      formatCurrency,
      onRestaurantChange,
      submit,
    };
  },
};
</script>

<style scoped>
.settlement-create-page {
  max-width: 720px;
  margin: 0 auto;
  padding: 24px 20px 40px;
  display: grid;
  gap: 16px;
}

.create-hero h1 {
  margin: 12px 0 0;
  font-size: 28px;
  color: var(--text-main, #0f172a);
}

.create-hero .subtitle {
  margin: 8px 0 0;
  color: var(--text-secondary, #64748b);
  line-height: 1.6;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--primary, #e32652);
  text-decoration: none;
  font-size: 14px;
  font-weight: 600;
}

.filter-block {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.filter-block label {
  color: var(--text-secondary, #64748b);
  font-size: 14px;
}

.info-card {
  padding: 18px 20px;
}

.info-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}

.info-label {
  display: block;
  font-size: 13px;
  color: var(--text-secondary, #64748b);
  margin-bottom: 4px;
}

.info-title {
  font-size: 18px;
  color: var(--text-main, #0f172a);
}

.wallet-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 14px;
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.1);
  color: #e83d64;
  font-size: 14px;
  font-weight: 600;
}

.settlement-form {
  display: grid;
  gap: 16px;
}

.field {
  display: grid;
  gap: 8px;
}

.field label {
  color: var(--text-secondary, #64748b);
  font-size: 14px;
}

.field-hint {
  margin: 0;
  font-size: 13px;
  color: var(--text-secondary, #94a3b8);
}

.field-error {
  margin: 0;
  color: #ef4444;
  font-size: 13px;
}

.form-actions {
  display: flex;
  justify-content: flex-start;
}

.btn-loading {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.empty-card {
  text-align: center;
  padding: 40px 24px;
  color: var(--text-secondary, #64748b);
}

.empty-card i {
  font-size: 40px;
  display: block;
  margin-bottom: 12px;
}

.empty-card a {
  color: var(--primary, #e32652);
  text-decoration: none;
  font-weight: 600;
}

@media (max-width: 768px) {
  .settlement-create-page {
    padding: 16px 12px 24px;
    max-width: 100%;
    box-sizing: border-box;
  }

  .create-hero h1 {
    font-size: 20px;
  }

  .create-hero .subtitle {
    font-size: 14px;
  }

  .info-row {
    flex-direction: column;
    align-items: flex-start;
  }

  .wallet-pill {
    width: 100%;
    box-sizing: border-box;
    justify-content: center;
    font-size: 13px;
  }

  .form-actions .ui-button {
    width: 100%;
    justify-content: center;
  }
}

@media (max-width: 480px) {
  .settlement-create-page {
    padding: 12px 10px 20px;
  }

  .create-hero h1 {
    font-size: 18px;
  }

  .info-title {
    font-size: 16px;
  }
}
</style>
