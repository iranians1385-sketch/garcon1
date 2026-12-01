<template>
  <form class="journal-form" @submit.prevent="submit">
    <div v-if="!fixedCafe" class="field">
      <label class="gp-label">کدوم کافه؟</label>
      <select v-model="form.restaurant_id" class="gp-select" required>
        <option value="" disabled>یه کافه انتخاب کن…</option>
        <option v-for="cafe in cafes" :key="cafe.id" :value="cafe.id">{{ cafe.title }}</option>
      </select>
      <p v-if="form.errors.restaurant_id" class="gp-error">{{ form.errors.restaurant_id }}</p>
    </div>

    <div class="field">
      <label class="gp-label">چه جور دیداری بود؟</label>
      <div class="chips">
        <button v-for="(label, key) in journalTypes" :key="key" type="button"
          class="gp-chip" :class="{ selected: form.type === key }" @click="form.type = key">
          {{ label }}
        </button>
      </div>
    </div>

    <div class="field">
      <label class="gp-label">حس‌وحال دیدار چطور بود؟</label>
      <div class="chips">
        <button v-for="mood in moods" :key="mood.key" type="button"
          class="gp-chip" :class="{ selected: form.mood === mood.key }" @click="form.mood = mood.key">
          {{ mood.emoji }} {{ mood.label }}
        </button>
      </div>
    </div>

    <div class="field">
      <label class="gp-label">چی شد؟</label>
      <textarea v-model="form.happened" class="gp-textarea" rows="3" required
        placeholder="مثلاً: با مریم درباره منوی تازه حرف زدیم و چند تا آیتم رو با هم مرتب کردیم…"></textarea>
      <p v-if="form.errors.happened" class="gp-error">{{ form.errors.happened }}</p>
    </div>

    <div class="field">
      <label class="gp-label">چی یاد گرفتیم؟ <span class="optional">(اگه دوست داشتی)</span></label>
      <textarea v-model="form.learned" class="gp-textarea" rows="2"
        placeholder="یه نکته کوچیک که برای دفعه بعد به کار میاد…"></textarea>
    </div>

    <div class="toggles">
      <label class="toggle">
        <input v-model="form.solved" type="checkbox" />
        <span>یه مشکلی حل شد 💚</span>
      </label>
      <label class="toggle">
        <input v-model="form.needs_help" type="checkbox" />
        <span>این کافه هنوز کمک لازم داره</span>
      </label>
    </div>

    <div v-if="form.solved" class="field">
      <label class="gp-label">چی حل شد؟</label>
      <input v-model="form.solved_text" class="gp-input" placeholder="مثلاً: منوی تصویری دوباره فعال شد" />
    </div>

    <div class="field-row">
      <div class="field">
        <label class="gp-label">پیگیری بعدی</label>
        <input v-model="form.follow_up_at" type="date" class="gp-input" />
      </div>
      <div class="field">
        <label class="gp-label">عکس از لحظه‌ها</label>
        <input type="file" accept="image/*" multiple class="gp-input" @change="onPhotos" />
      </div>
    </div>

    <button type="submit" class="gp-btn" :disabled="form.processing">
      {{ form.processing ? 'در حال ثبت…' : 'ثبت این خاطره ☕' }}
    </button>
  </form>
</template>

<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';

const props = defineProps({
  cafes: { type: Array, default: () => [] },
  journalTypes: { type: Object, required: true },
  journalMoods: { type: Object, required: true },
  fixedCafe: { type: Object, default: null },
});
const emit = defineEmits(['saved']);

const page = usePage();
const route = useAppRoute(() => page.props.value);

const moodEmojis = { great: '🤩', good: '😊', neutral: '😐', tough: '😓' };
const moods = computed(() => Object.entries(props.journalMoods).map(([key, label]) => ({
  key, label, emoji: moodEmojis[key] || '🙂',
})));

const form = useForm({
  restaurant_id: props.fixedCafe?.id || '',
  type: 'friendly_conversation',
  mood: 'good',
  happened: '',
  learned: '',
  solved: false,
  solved_text: '',
  needs_help: false,
  follow_up_at: '',
  photos: [],
});

const onPhotos = (event) => {
  form.photos = Array.from(event.target.files || []).slice(0, 4);
};

const submit = () => {
  form.post(route('people.journal.store'), {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      form.reset('happened', 'learned', 'solved_text', 'follow_up_at', 'photos');
      form.solved = false;
      form.needs_help = false;
      emit('saved');
    },
  });
};
</script>

<style scoped>
.journal-form { display: flex; flex-direction: column; gap: 16px; }
.field { display: flex; flex-direction: column; }
.field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.optional { color: var(--gp-muted); font-weight: 400; font-size: 12px; }
.toggles { display: flex; flex-wrap: wrap; gap: 10px; }
.toggle {
  display: inline-flex; align-items: center; gap: 8px; cursor: pointer;
  padding: 10px 14px; border-radius: 999px; border: 1px solid var(--gp-border);
  font-size: 13px; font-weight: 600; background: #fff;
}
.toggle:has(input:checked) { background: var(--gp-soft); border-color: var(--gp-primary); color: var(--gp-primary-dark); }
.toggle input { accent-color: var(--gp-primary); width: 16px; height: 16px; }
@media (max-width: 560px) { .field-row { grid-template-columns: 1fr; } }
</style>
