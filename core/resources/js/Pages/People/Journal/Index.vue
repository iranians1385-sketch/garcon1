<template>
  <div class="journal-page">
    <header class="journal-hero">
      <div class="hero-copy">
        <span class="eyebrow"><i class="bx bx-book-heart" aria-hidden="true"></i> دفتر همراهی</span>
        <h1>لحظه‌های خوب را نگه دار</h1>
        <p>دیدارها، نکته‌ها و پیگیری‌های هر مجموعه را یک‌جا ثبت کن.</p>
      </div>
      <button type="button" class="gp-btn hero-cta" :disabled="!cafes.length" @click="openCreate">
        <i class="bx bx-plus" aria-hidden="true"></i> ثبت خاطره تازه
      </button>
      <div class="journal-stats" aria-label="خلاصه دفتر">
        <div class="stat">
          <span class="stat-icon"><i class="bx bx-notepad" aria-hidden="true"></i></span>
          <span><strong>{{ faNumber(entries.length) }}</strong><small>خاطره ثبت‌شده</small></span>
        </div>
        <div class="stat">
          <span class="stat-icon solved"><i class="bx bx-check-circle" aria-hidden="true"></i></span>
          <span><strong>{{ faNumber(solvedCount) }}</strong><small>مسئله حل‌شده</small></span>
        </div>
        <div class="stat">
          <span class="stat-icon follow-up"><i class="bx bx-calendar-heart" aria-hidden="true"></i></span>
          <span><strong>{{ faNumber(followUpCount) }}</strong><small>نیازمند پیگیری</small></span>
        </div>
      </div>
    </header>

    <section class="journal-list gp-card" aria-labelledby="entries-title">
      <div class="list-heading">
        <div>
          <h2 id="entries-title">خاطره‌های تو</h2>
          <p>{{ entries.length ? 'ردّ همراهی‌های اخیرت' : 'شروع یک دفتر تازه با یک خاطره کوچک' }}</p>
        </div>
        <span v-if="entries.length" class="entry-count">{{ faNumber(entries.length) }} مورد</span>
      </div>

      <div v-if="entries.length" class="entries">
        <article v-for="entry in entries" :key="entry.id" class="entry-card">
          <div class="entry-rail">
            <span class="entry-mood"><i :class="moodIcon(entry.mood)" aria-hidden="true"></i></span>
            <span class="entry-line" aria-hidden="true"></span>
          </div>
          <div class="entry-content">
            <div class="entry-topline">
              <div class="entry-heading">
                <h3>{{ entry.restaurant_title }}</h3>
                <span class="gp-pill muted">{{ entry.type_label }}</span>
              </div>
              <button type="button" class="edit-button" :aria-label="`ویرایش خاطره ${entry.restaurant_title}`" @click="openEdit(entry)">
                <i class="bx bx-edit-alt" aria-hidden="true"></i><span>ویرایش</span>
              </button>
            </div>
            <div class="entry-badges">
              <span v-if="entry.solved" class="gp-pill healthy"><i class="bx bx-check-circle" aria-hidden="true"></i> حل شد</span>
              <span v-if="entry.needs_help" class="gp-pill attention"><i class="bx bx-time-five" aria-hidden="true"></i> پیگیری لازم</span>
              <span class="entry-date"><i class="bx bx-calendar" aria-hidden="true"></i>{{ faDate(entry.created_at) }}</span>
            </div>
            <p class="entry-happened">{{ entry.happened }}</p>
            <p v-if="entry.learned" class="learned"><i class="bx bx-bulb" aria-hidden="true"></i><span><strong>نکتهٔ دیدار</strong>{{ entry.learned }}</span></p>
            <p v-if="entry.solved_text" class="solved-note"><i class="bx bx-check" aria-hidden="true"></i>{{ entry.solved_text }}</p>
            <div v-if="entry.photos && entry.photos.length" class="photos">
              <img v-for="(photo, i) in entry.photos" :key="i" :src="photo" alt="عکس دیدار" loading="lazy" />
            </div>
            <div v-if="entry.follow_up_at" class="follow-up-note">
              <i class="bx bx-calendar-heart" aria-hidden="true"></i>
              <span>پیگیری در {{ faDate(entry.follow_up_at) }}</span>
            </div>
          </div>
        </article>
      </div>
      <div v-else class="journal-empty">
        <span class="empty-icon"><i class="bx bx-book-open" aria-hidden="true"></i></span>
        <h3>هنوز خاطره‌ای اینجا نیست</h3>
        <p>{{ cafes.length ? 'اولین دیدارت را ثبت کن تا نکته‌ها و پیگیری‌ها یادت بماند.' : 'وقتی مجموعه‌ای بهت سپرده شد، می‌توانی دیدارهایت را اینجا ثبت کنی.' }}</p>
        <button v-if="cafes.length" type="button" class="gp-btn" @click="openCreate">
          <i class="bx bx-plus" aria-hidden="true"></i> ثبت اولین خاطره
        </button>
      </div>
    </section>

    <div v-if="formOpen" class="journal-modal-overlay" tabindex="-1" @click.self="closeForm" @keydown.esc.window="closeForm">
      <section class="journal-modal" role="dialog" aria-modal="true" aria-labelledby="journal-modal-title">
        <header class="modal-heading">
          <div>
            <span class="eyebrow">{{ editingEntry ? 'ویرایش در دفتر' : 'یک لحظه برای یادگاری' }}</span>
            <h2 id="journal-modal-title">{{ editingEntry ? 'ویرایش خاطره' : 'ثبت خاطره تازه' }}</h2>
            <p>{{ editingEntry ? 'جزئیات این دیدار را به‌روز کن.' : 'با چند قدم کوتاه، دیدارت را ثبت کن.' }}</p>
          </div>
          <button type="button" class="modal-close" aria-label="بستن" @click="closeForm">
            <i class="bx bx-x" aria-hidden="true"></i>
          </button>
        </header>
        <JournalForm
          :key="editingEntry ? `edit-${editingEntry.id}` : 'create'"
          :entry="editingEntry"
          :cafes="cafes"
          :journal-types="journalTypes"
          :journal-moods="journalMoods"
          @saved="closeForm"
        />
      </section>
    </div>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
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
    const formOpen = ref(false);
    const editingEntry = ref(null);
    const entries = computed(() => props.value.entries || []);
    const cafes = computed(() => props.value.cafes || []);
    const openCreate = () => {
      editingEntry.value = null;
      formOpen.value = true;
    };
    const openEdit = (entry) => {
      editingEntry.value = entry;
      formOpen.value = true;
    };
    const closeForm = () => {
      formOpen.value = false;
      editingEntry.value = null;
    };
    const moodIcon = (mood) => ({
      great: 'bx bx-happy-heart-eyes',
      good: 'bx bx-smile',
      neutral: 'bx bx-meh',
      tough: 'bx bx-sad',
    }[mood] || 'bx bx-coffee');
    return {
      entries,
      cafes,
      journalTypes: computed(() => props.value.journalTypes || {}),
      journalMoods: computed(() => props.value.journalMoods || {}),
      formOpen,
      editingEntry,
      openCreate,
      openEdit,
      closeForm,
      solvedCount: computed(() => entries.value.filter((entry) => entry.solved).length),
      followUpCount: computed(() => entries.value.filter((entry) => entry.needs_help).length),
      moodIcon, faDate, faNumber,
    };
  },
};
</script>

<style scoped>
.journal-page { display: flex; flex-direction: column; gap: 22px; }
.journal-hero {
  position: relative; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 18px;
  align-items: center; padding: clamp(22px, 4vw, 36px); overflow: hidden;
  border: 1px solid var(--gp-border); border-radius: 12px;
  background: radial-gradient(ellipse at 10% 110%, var(--gp-soft-2), transparent 48%), var(--gp-surface);
  box-shadow: var(--gp-shadow);
}
.hero-copy { position: relative; z-index: 1; }
.eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--gp-primary-dark); font-size: 12px; font-weight: 800; }
.eyebrow i { font-size: 16px; }
.journal-hero h1 { margin: 9px 0 7px; font-size: clamp(23px, 3vw, 31px); letter-spacing: -.5px; }
.journal-hero p { margin: 0; color: var(--gp-muted); font-size: 14px; line-height: 1.8; }
.hero-cta { position: relative; z-index: 1; white-space: nowrap; padding-inline: 20px; }
.journal-stats { grid-column: 1 / -1; display: flex; flex-wrap: wrap; gap: 10px; margin-top: 4px; }
.stat { display: flex; align-items: center; gap: 10px; min-width: 154px; padding: 11px 14px; border: 1px solid var(--gp-border); border-radius: 12px; background: color-mix(in srgb, var(--gp-surface) 82%, transparent); }
.stat-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary); font-size: 19px; }
.stat-icon.solved { background: color-mix(in srgb, var(--gp-green) 14%, transparent); color: var(--gp-green); }
.stat-icon.follow-up { background: color-mix(in srgb, var(--gp-amber) 14%, transparent); color: var(--gp-amber); }
.stat strong, .stat small { display: block; }
.stat strong { font-size: 17px; line-height: 1.2; }
.stat small { margin-top: 3px; color: var(--gp-muted); font-size: 11px; }
.journal-list { padding: clamp(18px, 3vw, 26px); }
.list-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid var(--gp-border); }
.list-heading h2 { margin: 0; font-size: 19px; }
.list-heading p { margin: 5px 0 0; color: var(--gp-muted); font-size: 12px; }
.entry-count { padding: 6px 11px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary-dark); font-size: 12px; font-weight: 800; white-space: nowrap; }
.entries { display: flex; flex-direction: column; }
.entry-card { display: grid; grid-template-columns: 38px minmax(0, 1fr); gap: 12px; padding: 21px 0; border-bottom: 1px solid var(--gp-border); }
.entry-card:last-child { border-bottom: 0; padding-bottom: 0; }
.entry-rail { display: flex; flex-direction: column; align-items: center; }
.entry-mood { display: grid; place-items: center; width: 36px; height: 36px; flex: 0 0 36px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary); font-size: 20px; }
.entry-line { width: 1px; flex: 1; margin-top: 9px; background: var(--gp-border); }
.entry-card:last-child .entry-line { display: none; }
.entry-content { min-width: 0; }
.entry-topline, .entry-heading, .entry-badges { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
.entry-topline { justify-content: space-between; gap: 12px; }
.entry-heading h3 { margin: 0; font-size: 16px; }
.edit-button { display: inline-flex; align-items: center; gap: 5px; padding: 7px 10px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-surface); color: var(--gp-muted); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; transition: .18s ease; }
.edit-button i { font-size: 16px; }
.edit-button:hover { border-color: var(--gp-primary); color: var(--gp-primary-dark); background: var(--gp-soft); }
.entry-badges { margin-top: 9px; }
.entry-date { display: inline-flex; align-items: center; gap: 4px; color: var(--gp-muted); font-size: 11px; }
.entry-date i { font-size: 14px; }
.entry-happened { margin: 12px 0 0; white-space: pre-line; line-height: 1.9; font-size: 14px; }
.learned, .solved-note { display: flex; align-items: flex-start; gap: 8px; margin: 12px 0 0; padding: 11px 12px; border-radius: 12px; background: var(--gp-bg); color: var(--gp-muted); font-size: 12px; line-height: 1.75; }
.learned > i, .solved-note > i { flex: 0 0 16px; margin-top: 2px; color: var(--gp-primary); font-size: 16px; }
.learned strong { display: block; margin-bottom: 2px; color: var(--gp-text); }
.solved-note { background: color-mix(in srgb, var(--gp-green) 8%, var(--gp-bg)); }
.solved-note > i { color: var(--gp-green); }
.photos { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }
.photos img { width: 76px; height: 76px; object-fit: cover; border: 1px solid var(--gp-border); border-radius: 12px; }
.follow-up-note { display: inline-flex; align-items: center; gap: 6px; margin-top: 12px; padding: 7px 10px; border-radius: 12px; background: color-mix(in srgb, var(--gp-amber) 12%, transparent); color: var(--gp-amber); font-size: 11px; font-weight: 700; }
.journal-empty { display: flex; flex-direction: column; align-items: center; padding: 46px 20px 30px; text-align: center; }
.empty-icon { display: grid; place-items: center; width: 64px; height: 64px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary); font-size: 31px; }
.journal-empty h3 { margin: 16px 0 5px; font-size: 17px; }
.journal-empty p { max-width: 390px; margin: 0 0 17px; color: var(--gp-muted); font-size: 13px; line-height: 1.8; }
.journal-modal-overlay { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 18px; overflow-y: auto; background: rgba(15, 10, 12, .62); backdrop-filter: blur(7px); }
.journal-modal { box-sizing: border-box; width: min(620px, 100%); max-height: min(90vh, 820px); padding: clamp(18px, 4vw, 28px); overflow-y: auto; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-surface); color: var(--gp-text); box-shadow: 0 24px 80px rgba(0, 0, 0, .28); }
.modal-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 22px; }
.modal-heading h2 { margin: 5px 0 3px; font-size: 20px; }
.modal-heading p { margin: 0; color: var(--gp-muted); font-size: 12px; }
.modal-close { display: grid; place-items: center; width: 38px; height: 38px; flex: 0 0 38px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-bg); color: var(--gp-muted); cursor: pointer; font-size: 21px; }
.modal-close:hover { color: var(--gp-text); border-color: var(--gp-primary); }
.edit-button:focus-visible, .modal-close:focus-visible { outline: 3px solid rgba(227, 38, 82, .28); outline-offset: 2px; }
@media (max-width: 620px) {
  .journal-page { gap: 14px; }
  .journal-hero { grid-template-columns: 1fr; gap: 16px; border-radius: 12px; }
  .hero-cta { justify-self: start; }
  .journal-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 7px; }
  .stat { min-width: 0; flex-direction: column; align-items: flex-start; gap: 7px; padding: 10px; }
  .stat-icon { width: 31px; height: 31px; }
  .stat small { font-size: 10px; }
  .journal-list { padding: 16px; }
  .entry-card { grid-template-columns: 30px minmax(0, 1fr); gap: 9px; }
  .entry-mood { width: 30px; height: 30px; flex-basis: 30px; font-size: 17px; }
  .entry-heading h3 { font-size: 14px; }
  .edit-button span { display: none; }
  .edit-button { width: 34px; height: 34px; justify-content: center; padding: 0; }
  .journal-modal-overlay { padding: 10px; align-items: end; }
  .journal-modal { max-height: 92vh; border-radius: 12px; }
}
</style>
