<template>
  <div class="zone-manager">
    <form class="zone-form" @submit.prevent="submitZone">
      <UiInput v-model="form.name" placeholder="نام منطقه / سالن / محیط" required />
      <label class="toggle-row">
        <span>ردیابی اشغال</span>
        <UiToggle v-model="form.tracks_occupancy" />
      </label>
      <button type="submit" class="primary-btn" :disabled="saving">
        {{ labels.addZone || 'افزودن منطقه' }}
      </button>
    </form>

    <div v-for="zone in zones" :key="zone.id" class="zone-row">
      <div class="zone-info">
        <strong>{{ zone.name }}</strong>
        <span>{{ zone.tracks_occupancy ? (labels.tracksOccupancy || 'ردیابی اشغال') : (labels.noOccupancy || 'بدون اشغال') }}</span>
        <span>{{ zone.tables?.length || 0 }} میز</span>
      </div>
      <div class="zone-actions">
        <button type="button" class="ghost-btn" @click="toggleOccupancy(zone)">
          {{ zone.tracks_occupancy ? 'خاموش کردن اشغال' : 'فعال‌سازی اشغال' }}
        </button>
        <button type="button" class="danger-btn" @click="removeZone(zone)">{{ labels.delete || 'حذف' }}</button>
      </div>
    </div>
  </div>
</template>

<script>
import { reactive, ref } from 'vue';
import axios from 'axios';
import UiInput from '../ui/UiInput.vue';
import UiToggle from '../ui/UiToggle.vue';

export default {
  name: 'ZoneManager',
  components: { UiInput, UiToggle },
  props: {
    zones: { type: Array, default: () => [] },
    restaurantId: { type: [Number, String], required: true },
    labels: { type: Object, default: () => ({}) },
    storeUrl: { type: String, required: true },
  },
  emits: ['changed'],
  setup(props, { emit }) {
    const saving = ref(false);
    const form = reactive({
      name: '',
      tracks_occupancy: true,
    });

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    const submitZone = async () => {
      if (!form.name.trim() || saving.value) return;
      saving.value = true;
      try {
        const response = await axios.post(props.storeUrl, {
          name: form.name.trim(),
          tracks_occupancy: form.tracks_occupancy ? 1 : 0,
        }, {
          headers: {
            'X-CSRF-TOKEN': csrf(),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });
        if (response.data?.success) {
          form.name = '';
          form.tracks_occupancy = true;
          emit('changed');
        }
      } finally {
        saving.value = false;
      }
    };

    const updateUrl = (zoneId) => {
      const base = props.storeUrl.replace(/\/zones\/?$/, `/zones/${zoneId}`);
      return base;
    };

    const toggleOccupancy = async (zone) => {
      await axios.put(updateUrl(zone.id), {
        tracks_occupancy: zone.tracks_occupancy ? 0 : 1,
      }, {
        headers: {
          'X-CSRF-TOKEN': csrf(),
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });
      emit('changed');
    };

    const removeZone = async (zone) => {
      if (!window.confirm(`منطقه «${zone.name}» و میزهایش حذف شوند؟`)) return;
      await axios.delete(updateUrl(zone.id), {
        headers: {
          'X-CSRF-TOKEN': csrf(),
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
      });
      emit('changed');
    };

    return { form, saving, submitZone, toggleOccupancy, removeZone };
  },
};
</script>

<style scoped>
.zone-manager {
  display: grid;
  gap: 0.85rem;
}

.zone-form {
  display: grid;
  gap: 0.65rem;
  grid-template-columns: 1fr auto auto;
  align-items: center;
}

.toggle-row {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-size: 0.82rem;
  color: #334155;
}

.primary-btn,
.ghost-btn,
.danger-btn {
  border-radius: 10px;
  padding: 0.5rem 0.8rem;
  font-size: 0.82rem;
  cursor: pointer;
  border: 1px solid transparent;
}

.primary-btn {
  background: #e32652;
  color: #fff;
}

.ghost-btn {
  background: #f8fafc;
  border-color: #cbd5e1;
  color: #0f172a;
}

.danger-btn {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b91c1c;
}

.zone-row {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  align-items: center;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.75rem 0.9rem;
  background: #fff;
}

.zone-info {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem 0.85rem;
  font-size: 0.8rem;
  color: #64748b;
}

.zone-info strong {
  color: #0f172a;
  font-size: 0.9rem;
}

.zone-actions {
  display: flex;
  gap: 0.4rem;
  flex-wrap: wrap;
}

@media (max-width: 720px) {
  .zone-form {
    grid-template-columns: 1fr;
  }
  .zone-row {
    flex-direction: column;
    align-items: stretch;
  }
}
</style>
