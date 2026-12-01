<template>
  <Teleport to="body">
    <div v-if="isOpen" class="panel-modal-overlay panel-modal-overlay--center" @click.self="close">
      <div class="modal-content">
      <div class="modal-header">
        <h3>تغییر وضعیت سفارش</h3>
        <button type="button" class="close-btn" @click="close">
          <i class="fa-solid fa-times"></i>
        </button>
      </div>

      <div class="modal-body">
        <div v-if="order" class="order-info">
          <div class="info-row">
            <span class="label">شماره سفارش:</span>
            <span class="value">#{{ order.id }}</span>
          </div>
          <div class="info-row">
            <span class="label">مشتری:</span>
            <span class="value">{{ order.customer_name }}</span>
          </div>
          <div class="info-row">
            <span class="label">نوع:</span>
            <span class="value">{{ orderTypeLabel }}</span>
          </div>
          <div class="info-row">
            <span class="label">وضعیت فعلی:</span>
            <span class="value status-badge">{{ order.status_label }}</span>
          </div>
        </div>

        <div class="steps-list">
          <div class="steps-label">انتخاب وضعیت جدید:</div>
          <button
            v-for="step in availableSteps"
            :key="step.step_key"
            type="button"
            :class="['step-option', { 'is-current': step.step_key === order.status }]"
            @click="selectStep(step)"
          >
            <span class="step-number">{{ steps.indexOf(step) + 1 }}</span>
            <span class="step-text">{{ step.title }}</span>
            <i v-if="step.step_key === order.status" class="fa-solid fa-check"></i>
          </button>
        </div>

        <div v-if="selectedStep && selectedStep.customer_text" class="customer-text-preview">
          <div class="preview-label">پیام برای مشتری:</div>
          <div class="preview-text">{{ selectedStep.customer_text }}</div>
        </div>

        <div class="action-options">
          <label class="checkbox-label">
            <input v-model="sendSms" type="checkbox" />
            <span>ارسال پیام متنی به مشتری</span>
          </label>
        </div>
      </div>

      <div class="modal-footer">
        <button
          type="button"
          class="btn btn-secondary"
          @click="close"
          :disabled="isLoading"
        >
          انصراف
        </button>
        <button
          type="button"
          class="btn btn-primary"
          @click="confirm"
          :disabled="!selectedStep || isLoading"
        >
          <span v-if="isLoading" class="spinner"></span>
          {{ isLoading ? 'درحال ارسال...' : 'تایید تغییر وضعیت' }}
        </button>
      </div>
      </div>
    </div>
  </Teleport>
</template>

<script>
import { ref, computed, watch } from 'vue';
import axios from 'axios';

export default {
  name: 'OrderStatusUpdateModal',
  props: {
    isOpen: {
      type: Boolean,
      default: false,
    },
    order: {
      type: Object,
      default: null,
    },
    steps: {
      type: Array,
      default: () => [],
    },
  },
  emits: ['close', 'updated'],
  setup(props, { emit }) {
    const selectedStep = ref(null);
    const sendSms = ref(true);
    const isLoading = ref(false);

    const buildStatusUrl = (order, status) => {
      if (order?.routes?.status) {
        return order.routes.status.replace('__STATUS__', status);
      }
      if (order?.routes?.delete) {
        const base = String(order.routes.delete).replace(/\/order\/\d+\/delete$/, '');
        return `${base}/venues/${order.id}/status/${status}`;
      }
      const base = String(globalThis.siteurl || window.location.origin).replace(/\/+$/g, '');
      return `${base}/venues/${order.id}/status/${status}`;
    };

    const orderTypeLabel = computed(() => {
      if (!props.order) return '';
      const labels = {
        'on-table': 'میز',
        'takeaway': 'بیرون بر',
        'delivery': 'تحویل خانه',
      };
      return labels[props.order.type] || props.order.type;
    });

    const availableSteps = computed(() => {
      if (!props.steps || props.steps.length === 0) return [];
      
      // Find current step index
      const currentIndex = props.steps.findIndex(s => s.step_key === props.order?.status);
      
      // Show current and all subsequent steps
      return props.steps.slice(currentIndex);
    });

    watch(
      () => props.isOpen,
      (newVal) => {
        if (newVal) {
          selectedStep.value = null;
          sendSms.value = true;
        }
      }
    );

    const selectStep = (step) => {
      selectedStep.value = step;
    };

    const confirm = async () => {
      if (!selectedStep.value || !props.order) return;

      isLoading.value = true;
      try {
        const url = buildStatusUrl(props.order, selectedStep.value.step_key);
        const response = await axios.post(url, {
          send_sms: sendSms.value,
        });

        emit('updated', response.data);
        close();
      } catch (error) {
        console.error('Error updating order status:', error);
        alert('خطا در به‌روزرسانی وضعیت سفارش');
      } finally {
        isLoading.value = false;
      }
    };

    const close = () => {
      selectedStep.value = null;
      emit('close');
    };

    return {
      selectedStep,
      sendSms,
      isLoading,
      orderTypeLabel,
      availableSteps,
      selectStep,
      confirm,
      close,
    };
  },
};
</script>

<style scoped>
.modal-content {
  background: white;
  border-radius: 10px;
  max-width: 500px;
  width: 100%;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #e2e8f0;
}

.modal-header h3 {
  margin: 0;
  font-size: 1.25rem;
}

.close-btn {
  border: none;
  background: transparent;
  font-size: 1.5rem;
  cursor: pointer;
  color: #64748b;
  transition: color 0.2s;
}

.close-btn:hover {
  color: #0f172a;
}

.modal-body {
  flex: 1;
  overflow-y: auto;
  padding: 1.5rem;
  display: grid;
  gap: 1.5rem;
}

.order-info {
  background: #f8fafc;
  border-radius: 10px;
  padding: 1rem;
  display: grid;
  gap: 0.75rem;
}

.info-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 0.9rem;
}

.label {
  color: #64748b;
  font-weight: 600;
}

.value {
  color: #0f172a;
  font-weight: 600;
}

.status-badge {
  background: rgba(227, 38, 82, 0.1);
  color: #e32652;
  padding: 0.25rem 0.6rem;
  border-radius: 10px;
}

.steps-list {
  display: grid;
  gap: 0.75rem;
}

.steps-label {
  font-weight: 700;
  color: #0f172a;
  font-size: 0.95rem;
}

.step-option {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1rem;
  border: 2px solid #e2e8f0;
  background: white;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s;
  text-align: right;
}

.step-option:hover {
  border-color: #e32652;
  background: #f0f4ff;
}

.step-option.is-current {
  border-color: #e32652;
  background: #eff6ff;
}

.step-number {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  background: #e32652;
  color: white;
  border-radius: 50%;
  font-weight: 700;
  font-size: 0.85rem;
  flex-shrink: 0;
}

.step-text {
  flex: 1;
  color: #0f172a;
  font-weight: 500;
}

.step-option i {
  color: #16a34a;
  font-size: 1.1rem;
  flex-shrink: 0;
}

.customer-text-preview {
  background: #eff6ff;
  border-left: 3px solid #e32652;
  border-radius: 10px;
  padding: 1rem;
  display: grid;
  gap: 0.5rem;
}

.preview-label {
  font-size: 0.85rem;
  font-weight: 700;
  color: #e32652;
}

.preview-text {
  font-size: 0.9rem;
  color: #0f172a;
  line-height: 1.5;
}

.action-options {
  display: grid;
  gap: 0.75rem;
}

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  cursor: pointer;
  font-size: 0.9rem;
  color: #0f172a;
}

.checkbox-label input {
  cursor: pointer;
  width: 18px;
  height: 18px;
}

.modal-footer {
  display: flex;
  gap: 0.75rem;
  justify-content: flex-end;
  padding: 1.5rem;
  border-top: 1px solid #e2e8f0;
  background: #f8fafc;
}

.btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 0.9rem;
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-primary {
  background: #e32652;
  color: white;
}

.btn-primary:hover:not(:disabled) {
  background: #e83d64;
}

.btn-secondary {
  background: white;
  color: #0f172a;
  border: 1px solid #e2e8f0;
}

.btn-secondary:hover:not(:disabled) {
  background: #f8fafc;
}

.spinner {
  display: inline-block;
  width: 14px;
  height: 14px;
  border: 2px solid #ffffff80;
  border-top: 2px solid white;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
