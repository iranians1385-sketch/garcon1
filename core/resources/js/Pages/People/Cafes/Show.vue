<template>
  <div class="cafe-show">
    <Link :href="route('people.cafes.index')" class="back-link"><i class="bx bx-right-arrow-alt"></i> برگشت به کافه‌های ما</Link>

    <section class="cafe-hero gp-card">
      <div class="hero-cover">
        <img v-if="cafe.cover_url" :src="cafe.cover_url" :alt="cafe.title" />
        <div v-else class="cover-fallback"><i class="bx bx-coffee"></i></div>
      </div>
      <div class="hero-body">
        <div class="hero-head">
          <img v-if="cafe.logo_url" class="hero-logo" :src="cafe.logo_url" :alt="cafe.title" />
          <span v-else class="avatar big">{{ initialsOf(cafe.title) }}</span>
          <div>
            <h1>{{ cafe.title }}</h1>
            <p v-if="cafe.sub_title">{{ cafe.sub_title }}</p>
          </div>
          <span class="gp-pill" :class="cafe.health.tone">{{ cafe.health.label }}</span>
        </div>
        <p class="health-reason">{{ cafe.health.reason }}</p>
        <dl class="overview-grid">
          <div><dt>نشانی</dt><dd>{{ cafe.address || '—' }}</dd></div>
          <div><dt>تلفن کافه</dt><dd dir="ltr">{{ cafe.phone || '—' }}</dd></div>
          <div><dt>مالک</dt><dd>{{ overview.owner_name || '—' }}</dd></div>
          <div><dt>همراه این کافه</dt><dd>{{ cafe.pr_name || '—' }}</dd></div>
          <div><dt>شروع همراهی</dt><dd>{{ faDate(cafe.partnership_started_at) }}</dd></div>
          <div><dt>آخرین دیدار</dt><dd>{{ faRelative(cafe.last_interaction_at) }}</dd></div>
          <div v-if="overview.timing"><dt>ساعت کاری</dt><dd>{{ overview.timing }}</dd></div>
        </dl>
        <p v-if="overview.description" class="description">{{ overview.description }}</p>
        <div class="hero-actions">
          <button type="button" class="gp-btn" @click="startAssist">کمک به این کافه ☕</button>
          <button type="button" class="gp-btn ghost" @click="showJournal = !showJournal">ثبت خاطره دیدار</button>
        </div>
      </div>
    </section>

    <section v-if="showJournal" class="gp-card">
      <h2 class="gp-section-title">خاطره این دیدار</h2>
      <p class="gp-section-sub">کمتر از یه دقیقه طول می‌کشه.</p>
      <JournalForm :fixed-cafe="cafe" :journal-types="journalTypes" :journal-moods="journalMoods" @saved="showJournal = false" />
    </section>

    <div class="show-grid">
      <div class="show-col">
        <section class="gp-card">
          <h2 class="gp-section-title">آدم‌های این کافه</h2>
          <p class="gp-section-sub">کسایی که باهاشون در تماسیم و سلیقه‌هاشون.</p>
          <ul v-if="contacts.length" class="contacts">
            <li v-for="contact in contacts" :key="contact.id">
              <span class="avatar">{{ initialsOf(contact.name) }}</span>
              <div>
                <strong>{{ contact.name }}</strong>
                <span class="gp-pill muted">{{ contact.role_label }}</span>
                <p v-if="contact.preferences">{{ contact.preferences }}</p>
                <p v-if="contact.notes" class="muted">{{ contact.notes }}</p>
              </div>
              <span v-if="contact.phone" class="phone" dir="ltr">{{ contact.phone }}</span>
            </li>
          </ul>
          <div v-else class="gp-empty">
            <div class="gp-empty-icon">👋</div>
            <p>هنوز کسی رو اینجا نشناختیم. اولین آدم رو اضافه کن.</p>
          </div>

          <form class="contact-form" @submit.prevent="submitContact">
            <h3>آدم تازه</h3>
            <div class="form-row">
              <input v-model="contactForm.name" class="gp-input" placeholder="نام" required />
              <select v-model="contactForm.role" class="gp-select">
                <option value="owner">مالک</option>
                <option value="manager">مدیر</option>
                <option value="staff">همکار کافه</option>
                <option value="other">سایر</option>
              </select>
            </div>
            <input v-model="contactForm.phone" class="gp-input" placeholder="تلفن کاری (اختیاری)" />
            <input v-model="contactForm.preferences" class="gp-input" placeholder="سلیقه یا نکته کاری، مثلاً: صبح‌ها زودتر در دسترسه" />
            <button type="submit" class="gp-btn ghost" :disabled="contactForm.processing">اضافه کردن</button>
          </form>
        </section>

        <section class="gp-card">
          <h2 class="gp-section-title">یادداشت رابطه</h2>
          <p class="gp-section-sub">وضعیت رابطه و نکته‌هایی که برای دفعه بعد مهمه.</p>
          <form @submit.prevent="submitRelationship">
            <label class="gp-label">وضعیت رابطه</label>
            <div class="chips">
              <button v-for="(label, key) in relationshipStatuses" :key="key" type="button"
                class="gp-chip" :class="{ selected: relationshipForm.relationship_status === key }"
                @click="relationshipForm.relationship_status = key">{{ label }}</button>
            </div>
            <label class="gp-label" style="margin-top:14px">یادداشت مهم</label>
            <textarea v-model="relationshipForm.notes" class="gp-textarea" rows="3"
              placeholder="مثلاً: برای منوی صبحانه دنبال عکس‌های تازه‌ن…"></textarea>
            <button type="submit" class="gp-btn" style="margin-top:12px" :disabled="relationshipForm.processing">ذخیره یادداشت</button>
          </form>
        </section>
      </div>

      <section class="gp-card">
        <h2 class="gp-section-title">قصه رابطه</h2>
        <p class="gp-section-sub">دیدارها، آموزش‌ها، مسئله‌های حل‌شده و لحظه‌های خوب.</p>
        <ol v-if="timeline.length" class="timeline">
          <li v-for="entry in timeline" :key="entry.id">
            <span class="timeline-dot">{{ moodEmoji(entry.mood) }}</span>
            <div class="timeline-body">
              <div class="timeline-head">
                <strong>{{ entry.type_label }}</strong>
                <span v-if="entry.solved" class="gp-pill healthy">حل شد 💚</span>
                <span v-if="entry.needs_help" class="gp-pill attention">کمک لازم داره</span>
                <small>{{ faDate(entry.created_at) }}</small>
              </div>
              <p>{{ entry.happened }}</p>
              <p v-if="entry.learned" class="learned">یاد گرفتیم: {{ entry.learned }}</p>
              <p v-if="entry.solved_text" class="solved">{{ entry.solved_text }}</p>
              <div v-if="entry.photos && entry.photos.length" class="photos">
                <img v-for="(photo, i) in entry.photos" :key="i" :src="photo" alt="عکس دیدار" />
              </div>
              <small v-if="entry.follow_up_at">پیگیری: {{ faDate(entry.follow_up_at) }} · ثبت توسط {{ entry.author_name }}</small>
            </div>
          </li>
        </ol>
        <div v-else class="gp-empty">
          <div class="gp-empty-icon">📖</div>
          <p>قصه این کافه هنوز شروع نشده. اولین دیدار رو ثبت کن.</p>
        </div>
      </section>
    </div>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import JournalForm from '../../../components/people/JournalForm.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { faDate, faRelative, initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleCafeShow',
  layout: PeopleLayout,
  components: { Link, JournalForm },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);
    const cafe = computed(() => props.value.cafe || {});
    const showJournal = ref(false);

    const contactForm = useForm({ name: '', role: 'staff', phone: '', preferences: '', notes: '' });
    const submitContact = () => contactForm.post(
      route('people.cafes.contacts.store', { restaurant: cafe.value.id }),
      { preserveScroll: true, onSuccess: () => contactForm.reset() }
    );

    const relationshipForm = useForm({
      relationship_status: cafe.value.relationship_status || 'new',
      notes: cafe.value.notes || '',
    });
    const submitRelationship = () => relationshipForm.put(
      route('people.cafes.relationship.update', { restaurant: cafe.value.id }),
      { preserveScroll: true }
    );

    const startAssist = () => Inertia.post(route('people.assist.start', { restaurant: cafe.value.id }));
    const moodEmoji = (mood) => ({ great: '🤩', good: '😊', neutral: '😐', tough: '😓' }[mood] || '☕');

    return {
      route, cafe, showJournal,
      overview: computed(() => props.value.overview || {}),
      contacts: computed(() => props.value.contacts || []),
      timeline: computed(() => props.value.timeline || []),
      journalTypes: computed(() => props.value.journalTypes || {}),
      journalMoods: computed(() => props.value.journalMoods || {}),
      relationshipStatuses: computed(() => props.value.relationshipStatuses || {}),
      contactForm, submitContact, relationshipForm, submitRelationship,
      startAssist, moodEmoji, faDate, faRelative, initialsOf,
    };
  },
};
</script>

<style scoped>
.cafe-show { display: flex; flex-direction: column; gap: 20px; }
.back-link { color: var(--gp-primary-dark); text-decoration: none; font-weight: 700; display: inline-flex; gap: 4px; align-items: center; }
.cafe-hero { padding: 0; overflow: hidden; }
.hero-cover { height: 190px; background: var(--gp-soft); }
.hero-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
.cover-fallback { height: 100%; display: grid; place-items: center; font-size: 56px; color: var(--gp-primary); }
.hero-body { padding: 22px; }
.hero-head { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
.hero-head h1 { margin: 0; font-size: 25px; }
.hero-head p { margin: 3px 0 0; color: var(--gp-muted); }
.hero-head .gp-pill { margin-inline-start: auto; }
.hero-logo { width: 56px; height: 56px; border-radius: 16px; object-fit: cover; }
.avatar.big { width: 56px; height: 56px; font-size: 19px; }
.health-reason { color: #5C4A52; line-height: 1.9; }
.overview-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin: 16px 0; }
.overview-grid dt { font-size: 12px; color: var(--gp-muted); margin-bottom: 3px; }
.overview-grid dd { margin: 0; font-weight: 600; font-size: 14px; }
.description { line-height: 1.9; color: #5C4A52; }
.hero-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 14px; }
.show-grid { display: grid; grid-template-columns: .9fr 1.1fr; gap: 18px; align-items: start; }
.show-col { display: flex; flex-direction: column; gap: 18px; }
.contacts { list-style: none; margin: 0 0 18px; padding: 0; display: flex; flex-direction: column; gap: 14px; }
.contacts li { display: flex; gap: 12px; align-items: flex-start; }
.contacts p { margin: 4px 0 0; font-size: 13px; color: #5C4A52; line-height: 1.7; }
.contacts .gp-pill { margin-inline-start: 8px; }
.contacts .phone { margin-inline-start: auto; font-size: 12.5px; color: var(--gp-muted); }
.contact-form { display: flex; flex-direction: column; gap: 10px; border-top: 1px dashed var(--gp-border); padding-top: 16px; }
.contact-form h3 { margin: 0; font-size: 15px; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.timeline { list-style: none; margin: 0; padding: 0; position: relative; }
.timeline::before { content: ''; position: absolute; top: 8px; bottom: 8px; inset-inline-start: 17px; width: 2px; background: var(--gp-border); }
.timeline li { position: relative; display: flex; gap: 14px; padding: 0 0 20px; }
.timeline-dot { width: 36px; height: 36px; flex: 0 0 36px; border-radius: 50%; background: var(--gp-soft); display: grid; place-items: center; font-size: 17px; z-index: 1; }
.timeline-body { flex: 1; }
.timeline-head { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.timeline-head small { margin-inline-start: auto; color: var(--gp-muted); }
.timeline-body p { margin: 6px 0 0; line-height: 1.85; font-size: 13.5px; }
.timeline-body .learned { color: #6B5560; }
.timeline-body .solved { color: var(--gp-green); font-weight: 600; }
.timeline-body small { color: var(--gp-muted); }
.photos { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.photos img { width: 84px; height: 84px; object-fit: cover; border-radius: 12px; }
@media (max-width: 900px) { .show-grid { grid-template-columns: 1fr; } }
</style>
