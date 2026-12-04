<template>
  <form class="journal-form" @submit.prevent="submit">
    <PeopleFormStepper
      :steps="steps"
      :current-step="currentStep"
      :processing="form.processing"
      :submit-label="entry ? 'ذخیره تغییرات' : assistMode ? 'ثبت گزارش' : 'ثبت خاطره'"
      @next="currentStep++"
      @previous="currentStep--"
    >
      <section v-if="currentStep === 0" class="step-fields">
        <div v-if="!fixedCafe" class="field">
          <label class="gp-label">مجموعه</label>
          <select v-model="form.restaurant_id" class="gp-select" required>
            <option value="" disabled>انتخاب مجموعه</option>
            <option v-for="cafe in cafes" :key="cafe.id" :value="cafe.id">{{ cafe.title }}</option>
          </select>
          <p v-if="form.errors.restaurant_id" class="gp-error">{{ form.errors.restaurant_id }}</p>
        </div>
        <div class="field">
          <label class="gp-label">نوع دیدار</label>
          <div class="chips">
            <button v-for="(label, key) in journalTypes" :key="key" type="button"
              class="gp-chip" :class="{ selected: form.type === key }" @click="form.type = key">
              {{ label }}
            </button>
          </div>
        </div>
        <div class="field">
          <label class="gp-label">حال‌وهوای دیدار</label>
          <div class="chips">
            <button v-for="mood in moods" :key="mood.key" type="button"
              class="gp-chip mood-chip" :class="{ selected: form.mood === mood.key }" @click="form.mood = mood.key">
              <i :class="mood.icon" aria-hidden="true"></i> {{ mood.label }}
            </button>
          </div>
        </div>
      </section>
      <section v-else-if="currentStep === 1" class="step-fields">
        <div class="field">
          <label class="gp-label">{{ assistMode ? 'شرح مشاهده یا مشکل' : 'خلاصه دیدار' }}</label>
          <textarea v-model="form.happened" class="gp-textarea" rows="4" required
            :placeholder="assistMode ? 'چه تغییر یا مشکلی مشاهده شد؟ اطلاعات شخصی یا مالی را وارد نکن.' : 'چه اتفاقی افتاد؟'"></textarea>
          <p v-if="form.errors.happened" class="gp-error">{{ form.errors.happened }}</p>
        </div>
        <div class="field">
          <label class="gp-label">نکته‌ای برای دفعه بعد <span class="optional">(اختیاری)</span></label>
          <textarea v-model="form.learned" class="gp-textarea" rows="3"
            placeholder="یادداشت کوتاه"></textarea>
        </div>
      </section>
      <section v-else class="step-fields">
        <div class="toggles">
          <label class="toggle">
            <input v-model="form.solved" type="checkbox" />
            <span>مشکلی حل شد</span>
          </label>
          <label class="toggle">
            <input v-model="form.needs_help" type="checkbox" />
            <span>پیگیری لازم است</span>
          </label>
        </div>
        <div v-if="form.solved" class="field">
          <label class="gp-label">چه چیزی حل شد؟</label>
          <input v-model="form.solved_text" class="gp-input" placeholder="خلاصه راه‌حل" />
        </div>
        <div class="field">
          <label class="gp-label">تاریخ پیگیری <span class="optional">(اختیاری)</span></label>
          <input v-model="form.follow_up_at" type="date" class="gp-input" />
        </div>
        <div class="field">
          <label class="gp-label">عکس <span class="optional">(اختیاری)</span></label>
          <input type="file" accept="image/*" multiple class="gp-input" @change="onPhotos" />
          <p v-if="existingPhotos.length" class="photo-hint">عکس‌های فعلی حفظ می‌شوند؛ عکس تازه به آن‌ها اضافه می‌شود.</p>
          <div v-if="existingPhotos.length" class="existing-photos">
            <img v-for="(photo, index) in existingPhotos" :key="index" :src="photo" alt="عکس ثبت‌شدهٔ دیدار" />
          </div>
          <p v-if="form.errors.photos" class="gp-error">{{ form.errors.photos }}</p>
          <p v-if="form.errors['photos.0']" class="gp-error">{{ form.errors['photos.0'] }}</p>
        </div>
      </section>
    </PeopleFormStepper>
  </form>
</template>

<script setup>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import PeopleFormStepper from './PeopleFormStepper.vue';

const props = defineProps({
  cafes: { type: Array, default: () => [] },
  journalTypes: { type: Object, required: true },
  journalMoods: { type: Object, required: true },
  fixedCafe: { type: Object, default: null },
  assistMode: { type: Boolean, default: false },
  entry: { type: Object, default: null },
});
const emit = defineEmits(['saved']);

const page = usePage();
const route = useAppRoute(() => page.props.value);
const currentStep = ref(0);
const steps = ['دیدار', 'خلاصه', 'پیگیری'];

const moodIcons = {
  great: 'bx bx-happy-heart-eyes',
  good: 'bx bx-smile',
  neutral: 'bx bx-meh',
  tough: 'bx bx-sad',
};
const moods = computed(() => Object.entries(props.journalMoods).map(([key, label]) => ({
  key, label, icon: moodIcons[key] || 'bx bx-smile',
})));
const existingPhotos = computed(() => props.entry?.photos || []);

const form = useForm({
  restaurant_id: props.entry?.restaurant_id || props.fixedCafe?.id || '',
  type: props.entry?.type || 'friendly_conversation',
  mood: props.entry?.mood || 'good',
  happened: props.entry?.happened || '',
  learned: props.entry?.learned || '',
  solved: props.entry?.solved || false,
  solved_text: props.entry?.solved_text || '',
  needs_help: props.entry?.needs_help || false,
  follow_up_at: props.entry?.follow_up_at || '',
  photos: [],
});

const onPhotos = (event) => {
  const remainingSlots = Math.max(0, 4 - existingPhotos.value.length);
  form.photos = Array.from(event.target.files || []).slice(0, remainingSlots);
};

const submit = () => {
  const options = {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
      currentStep.value = 0;
      form.reset('happened', 'learned', 'solved_text', 'follow_up_at', 'photos');
      form.solved = false;
      form.needs_help = false;
      emit('saved');
    },
    onError: (errors) => {
      currentStep.value = errors.restaurant_id || errors.type || errors.mood
        ? 0
        : errors.happened || errors.learned
          ? 1
          : 2;
    },
  };

  if (props.entry) {
    form.put(route('people.journal.update', props.entry.id), options);
    return;
  }

  const target = props.assistMode && props.fixedCafe?.id
    ? route('people.assist.observations.store', { restaurant: props.fixedCafe.id })
    : route('people.journal.store');
  form.post(target, options);
};
</script>

<style scoped>
.journal-form { display: flex; flex-direction: column; gap: 16px; }
.step-fields, .field { display: flex; flex-direction: column; gap: 14px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.optional { color: var(--gp-muted); font-weight: 400; font-size: 12px; }
.toggles { display: flex; flex-wrap: wrap; gap: 10px; }
.toggle {
  display: inline-flex; align-items: center; gap: 8px; cursor: pointer;
  padding: 10px 14px; border-radius: 12px; border: 1px solid var(--gp-border);
  color: var(--gp-text); font-size: 13px; font-weight: 600; background: var(--gp-surface);
}
.toggle:has(input:checked) { background: var(--gp-soft); border-color: var(--gp-primary); color: var(--gp-primary-dark); }
.toggle input { accent-color: var(--gp-primary); width: 16px; height: 16px; }
.mood-chip i { font-size: 18px; }
.photo-hint { margin: 0; color: var(--gp-muted); font-size: 11px; }
.existing-photos { display: flex; flex-wrap: wrap; gap: 7px; }
.existing-photos img { width: 58px; height: 58px; border: 1px solid var(--gp-border); border-radius: 12px; object-fit: cover; }
</style>
