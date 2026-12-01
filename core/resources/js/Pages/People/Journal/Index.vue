<template>
  <div class="journal-page">
    <header>
      <h1>دفتر قهوه 📖</h1>
      <p>خاطره‌ها و لحظه‌های معنادار دیدارها — نه گزارش، نه فرم اداری.</p>
    </header>

    <div class="journal-grid">
      <section class="gp-card">
        <h2 class="gp-section-title">یه خاطره تازه</h2>
        <p class="gp-section-sub">همین الان، در کمتر از یه دقیقه.</p>
        <JournalForm v-if="cafes.length" :cafes="cafes" :journal-types="journalTypes" :journal-moods="journalMoods" />
        <div v-else class="gp-empty">
          <div class="gp-empty-icon">🌱</div>
          <p>هنوز کافه‌ای بهت سپرده نشده تا خاطره‌ای براش ثبت کنی.</p>
        </div>
      </section>

      <section class="gp-card">
        <h2 class="gp-section-title">خاطره‌های تو</h2>
        <p class="gp-section-sub">{{ faNumber(entries.length) }} لحظه ثبت‌شده</p>
        <ul v-if="entries.length" class="entries">
          <li v-for="entry in entries" :key="entry.id">
            <span class="entry-mood">{{ moodEmoji(entry.mood) }}</span>
            <div>
              <div class="entry-head">
                <strong>{{ entry.restaurant_title }}</strong>
                <span class="gp-pill muted">{{ entry.type_label }}</span>
                <span v-if="entry.solved" class="gp-pill healthy">حل شد 💚</span>
                <span v-if="entry.needs_help" class="gp-pill attention">کمک لازم داره</span>
              </div>
              <p>{{ entry.happened }}</p>
              <p v-if="entry.learned" class="learned">یاد گرفتیم: {{ entry.learned }}</p>
              <div v-if="entry.photos && entry.photos.length" class="photos">
                <img v-for="(photo, i) in entry.photos" :key="i" :src="photo" alt="عکس دیدار" />
              </div>
              <small>{{ faDate(entry.created_at) }}<template v-if="entry.follow_up_at"> · پیگیری: {{ faDate(entry.follow_up_at) }}</template></small>
            </div>
          </li>
        </ul>
        <div v-else class="gp-empty">
          <div class="gp-empty-icon">☕</div>
          <p>دفترت هنوز خالیه. اولین دیدار رو همین‌جا ثبت کن.</p>
        </div>
      </section>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import JournalForm from '../../../components/people/JournalForm.vue';
import { faDate, faNumber } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleJournal',
  layout: PeopleLayout,
  components: { JournalForm },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const moodEmoji = (mood) => ({ great: '🤩', good: '😊', neutral: '😐', tough: '😓' }[mood] || '☕');
    return {
      entries: computed(() => props.value.entries || []),
      cafes: computed(() => props.value.cafes || []),
      journalTypes: computed(() => props.value.journalTypes || {}),
      journalMoods: computed(() => props.value.journalMoods || {}),
      moodEmoji, faDate, faNumber,
    };
  },
};
</script>

<style scoped>
.journal-page header { margin-bottom: 20px; }
.journal-page h1 { margin: 0 0 6px; font-size: 27px; }
.journal-page header p { margin: 0; color: var(--gp-muted); }
.journal-grid { display: grid; grid-template-columns: .9fr 1.1fr; gap: 18px; align-items: start; }
.entries { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
.entries li { display: flex; gap: 12px; padding: 15px 0; border-bottom: 1px solid var(--gp-border); }
.entries li:last-child { border-bottom: 0; }
.entry-mood { font-size: 24px; }
.entry-head { display: flex; gap: 7px; align-items: center; flex-wrap: wrap; }
.entries p { margin: 6px 0 0; line-height: 1.85; font-size: 13.5px; }
.entries .learned { color: #6B5560; }
.entries small { color: var(--gp-muted); display: block; margin-top: 6px; }
.photos { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.photos img { width: 80px; height: 80px; object-fit: cover; border-radius: 12px; }
@media (max-width: 900px) { .journal-grid { grid-template-columns: 1fr; } }
</style>
