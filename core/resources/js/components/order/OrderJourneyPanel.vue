<template>
  <div class="order-journey-panel">
    <div v-if="!journeySteps.length" class="journey-empty">
      <i class="fa-solid fa-circle-info"></i>
      <span>مسیر سفارش برای این نوع تعریف نشده است.</span>
    </div>

    <template v-else>
      <OrderJourneyTimeline
        :journey="{ steps: journeySteps }"
        :current-status="order.status"
        :notifications-sent="completedSmsSteps"
        :clickable="true"
        :loading-step-key="loadingStepKey"
        @step-click="changeStep"
      />

      <p class="status-hint">برای تغییر وضعیت، روی مرحله مورد نظر کلیک کنید. اگر پیامک برای آن مرحله فعال باشد، خودکار ارسال می‌شود.</p>
    </template>
  </div>
</template>

<script>
import { ref, computed } from 'vue';
import axios from 'axios';
import OrderJourneyTimeline from './OrderJourneyTimeline.vue';
import { getJourneyStepsForOrder, buildOrderStatusUrl } from '../../composables/useOrderJourney';

export default {
  name: 'OrderJourneyPanel',
  components: { OrderJourneyTimeline },
  props: {
    order: {
      type: Object,
      required: true,
    },
    orderJourneys: {
      type: Object,
      default: () => ({}),
    },
  },
  emits: ['updated', 'payment-settle'],
  setup(props, { emit }) {
    const loadingStepKey = ref('');

    const journeySteps = computed(() => getJourneyStepsForOrder(props.order, props.orderJourneys));

    const currentIndex = computed(() => {
      return journeySteps.value.findIndex((step) => step.step_key === props.order?.status);
    });

    const selectableSteps = computed(() => {
      if (currentIndex.value < 0) {
        return journeySteps.value;
      }
      return journeySteps.value.slice(currentIndex.value);
    });

    const completedSmsSteps = computed(() => {
      if (currentIndex.value <= 0) {
        return [];
      }
      return journeySteps.value
        .slice(0, currentIndex.value)
        .filter((step) => step.notify_on_enter)
        .map((step) => step.step_key);
    });

    const changeStep = async (step) => {
      if (!step?.step_key || !props.order || step.step_key === props.order.status || loadingStepKey.value) {
        return;
      }

      const action = {
        status: step.step_key,
        label: step.title || step.step_key,
        notify_on_enter: step.notify_on_enter,
      };

      const needsBillSplit = props.order.status === 'awaiting_payment'
        && props.order.payment_mode === 'on_table'
        && step.step_key !== 'awaiting_payment';

      if (needsBillSplit) {
        emit('payment-settle', { step, action });
        return;
      }

      loadingStepKey.value = step.step_key;
      try {
        const url = buildOrderStatusUrl(props.order, step.step_key);
        const response = await axios.post(url, {
          send_sms: Boolean(step.notify_on_enter && props.order?.phone_number),
        });

        if (response.data?.success) {
          emit('updated', response.data);
        } else {
          throw new Error(response.data?.message || 'خطا در به‌روزرسانی');
        }
      } catch (error) {
        const message = error.response?.data?.message || error.message || 'خطا در به‌روزرسانی وضعیت';
        alert(message);
      } finally {
        loadingStepKey.value = '';
      }
    };

    return {
      journeySteps,
      completedSmsSteps,
      loadingStepKey,
      changeStep,
    };
  },
};
</script>

<style scoped>
.order-journey-panel {
  display: grid;
  gap: 1.25rem;
}

.journey-empty,
.journey-done {
  margin: 0;
  padding: 0.85rem 1rem;
  border-radius: 10px;
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-muted, #64748b);
  font-size: 0.875rem;
}

.journey-empty {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.status-hint {
  margin: 0;
  font-size: 0.8rem;
  color: var(--text-muted, #64748b);
  line-height: 1.5;
}
</style>
