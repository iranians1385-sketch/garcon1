<template>
  <div class="cafe-show">
    <Link :href="route('people.cafes.index')" class="back-link"><i class="bx bx-right-arrow-alt"></i> همهٔ مجموعه‌ها</Link>

    <section class="cafe-hero gp-card">
      <div class="hero-body">
        <div class="hero-head">
          <img v-if="cafe.logo_url" class="hero-logo" :src="cafe.logo_url" :alt="cafe.title" />
          <span v-else class="avatar big">{{ initialsOf(cafe.title) }}</span>
          <div class="hero-title">
            <h1>{{ cafe.title }}</h1>
            <p v-if="cafe.sub_title">{{ cafe.sub_title }}</p>
          </div>
          <span class="gp-pill hero-status" :class="cafe.health.tone">
            <i class="bx bx-heart-circle" aria-hidden="true"></i>{{ cafe.health.label }}
          </span>
        </div>
        <p class="health-reason"><i class="bx bx-sparkles" aria-hidden="true"></i>{{ cafe.health.reason }}</p>
        <dl class="overview-grid">
          <div><dt><i class="bx bx-map" aria-hidden="true"></i> نشانی</dt><dd>{{ cafe.address || 'ثبت نشده' }}</dd></div>
          <div><dt><i class="bx bx-phone" aria-hidden="true"></i> تلفن مجموعه</dt><dd dir="ltr">{{ cafe.phone || 'ثبت نشده' }}</dd></div>
          <div><dt><i class="bx bx-user" aria-hidden="true"></i> مالک</dt><dd>{{ overview.owner_name || 'ثبت نشده' }}</dd></div>
          <div><dt><i class="bx bx-group" aria-hidden="true"></i> همراه مجموعه</dt><dd>{{ cafe.pr_name || '—' }}</dd></div>
          <div><dt><i class="bx bx-calendar-heart" aria-hidden="true"></i> شروع همراهی</dt><dd>{{ faDate(cafe.partnership_started_at) }}</dd></div>
          <div><dt><i class="bx bx-time-five" aria-hidden="true"></i> آخرین دیدار</dt><dd>{{ faRelative(cafe.last_interaction_at) }}</dd></div>
          <div v-if="overview.timing"><dt><i class="bx bx-time" aria-hidden="true"></i> ساعت کاری</dt><dd>{{ overview.timing }}</dd></div>
        </dl>
        <p v-if="overview.description" class="description"><i class="bx bx-notepad" aria-hidden="true"></i>{{ overview.description }}</p>
        <div class="hero-actions">
          <button type="button" class="gp-btn" @click="startAssist">
            <i class="bx bx-coffee"></i>{{ hasActiveGrant ? 'کمک به این مجموعه' : 'شروع همراهی' }}
          </button>
          <button v-if="hasActiveGrant" type="button" class="gp-btn ghost" @click="showJournal = true">
            <i class="bx bx-book-heart" aria-hidden="true"></i>ثبت خاطره دیدار
          </button>
        </div>
      </div>
    </section>

    <div class="show-grid">
      <div class="show-col">
        <section class="gp-card">
          <div class="contact-section-head">
            <div>
              <h2 class="gp-section-title">اعضای این مجموعه</h2>
              <p class="gp-section-sub">اطلاعات و نکته‌های کاری برای ارتباط بهتر.</p>
            </div>
            <button v-if="hasActiveGrant" type="button" class="gp-btn" @click="openContactCreate">
              <i class="bx bx-user-plus" aria-hidden="true"></i> افزودن عضو
            </button>
          </div>
          <ul v-if="contacts.length" class="contacts">
            <li v-for="contact in contacts" :key="contact.id">
              <span class="avatar">{{ initialsOf(contact.name) }}</span>
              <div>
                <strong>{{ contact.name }}</strong>
                <span class="gp-pill muted">{{ contact.role_label }}</span>
                <p v-if="contact.preferences">{{ contact.preferences }}</p>
                <p v-if="contact.notes" class="muted">{{ contact.notes }}</p>
              </div>
              <div class="contact-actions">
                <span v-if="contact.phone" class="phone" dir="ltr">{{ contact.phone }}</span>
                <button v-if="hasActiveGrant" type="button" class="gp-btn plain small" @click="openContactEdit(contact)">ویرایش</button>
              </div>
            </li>
          </ul>
          <div v-else class="gp-empty">
            <div class="gp-empty-icon"><i class="bx bx-user-plus"></i></div>
            <p>هنوز مخاطبی ثبت نشده.</p>
          </div>
        </section>

        <section class="gp-card">
          <h2 class="gp-section-title">یادداشت رابطه</h2>
          <p class="gp-section-sub">وضعیت فعلی رابطه و یادداشت پیگیری.</p>
          <form v-if="hasActiveGrant" @submit.prevent="submitRelationship">
            <PeopleFormStepper
              :steps="relationshipSteps"
              :current-step="relationshipStep"
              :processing="relationshipForm.processing"
              submit-label="ذخیره"
              @next="relationshipStep++"
              @previous="relationshipStep--"
            >
              <section v-if="relationshipStep === 0" class="step-fields">
                <label class="gp-label">وضعیت رابطه</label>
                <div class="chips">
                  <button v-for="(label, key) in relationshipStatuses" :key="key" type="button"
                    class="gp-chip" :class="{ selected: relationshipForm.relationship_status === key }"
                    @click="relationshipForm.relationship_status = key">{{ label }}</button>
                </div>
              </section>
              <section v-else class="step-fields">
                <label class="gp-label">یادداشت</label>
                <textarea v-model="relationshipForm.notes" class="gp-textarea" rows="3"
                  placeholder="نکته‌ای برای پیگیری"></textarea>
              </section>
            </PeopleFormStepper>
          </form>
          <div v-else class="gp-empty">
            <p>{{ relationshipStatuses[cafe.relationship_status] || cafe.relationship_label || 'همکار تازه' }}</p>
            <p v-if="cafe.notes">{{ cafe.notes }}</p>
            <small>برای ثبت یا ویرایش یادداشت، همراهی را شروع کن.</small>
          </div>
        </section>
      </div>

      <section class="gp-card">
        <h2 class="gp-section-title">قصه رابطه</h2>
        <p class="gp-section-sub">دیدارها، آموزش‌ها و کارهایی که با هم پیش برده‌اید.</p>
        <ol v-if="timeline.length" class="timeline">
          <li v-for="entry in timeline" :key="entry.id">
            <span class="timeline-dot"><i :class="moodIcon(entry.mood)" aria-hidden="true"></i></span>
            <div class="timeline-body">
              <div class="timeline-head">
                <strong>{{ entry.type_label }}</strong>
                <span v-if="entry.solved" class="gp-pill healthy"><i class="bx bx-check-circle"></i> حل شد</span>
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
          <div class="gp-empty-icon"><i class="bx bx-book-open"></i></div>
          <p>هنوز دیداری ثبت نشده. اولین خاطره را از بالای صفحه اضافه کن.</p>
        </div>
      </section>
    </div>

    <UiModalOverlay v-if="hasActiveGrant" v-model="contactModalOpen" layout="center">
      <section class="people-modal contact-modal" role="dialog" aria-modal="true" aria-labelledby="contact-modal-title">
        <header class="people-modal-head">
          <div class="people-modal-heading">
            <span class="people-modal-icon">
              <i :class="editingContact ? 'bx bx-user' : 'bx bx-user-plus'" aria-hidden="true"></i>
            </span>
            <div class="people-modal-copy">
              <span class="people-modal-kicker">اعضای مجموعه</span>
              <h2 id="contact-modal-title">{{ editingContact ? 'ویرایش عضو' : 'افزودن عضو' }}</h2>
              <p>اطلاعات کاری عضو این مجموعه را ثبت کن.</p>
            </div>
          </div>
          <button type="button" class="people-modal-close" aria-label="بستن" @click="closeContactModal">
            <i class="bx bx-x" aria-hidden="true"></i>
          </button>
        </header>
        <form class="contact-modal-form" @submit.prevent="submitContact">
          <PeopleFormStepper
            :steps="contactSteps"
            :current-step="contactStep"
            :processing="contactForm.processing"
            :submit-label="editingContact ? 'ذخیره تغییرات' : 'ثبت عضو'"
            @next="contactStep++"
            @previous="contactStep--"
          >
            <section v-if="contactStep === 0" class="step-fields">
              <label class="gp-label">نام
                <input v-model="contactForm.name" class="gp-input" required autocomplete="name" />
              </label>
              <label class="gp-label">نقش
                <select v-model="contactForm.role" class="gp-select">
                  <option value="owner">مالک</option>
                  <option value="manager">مدیر</option>
                  <option value="staff">همکار مجموعه</option>
                  <option value="other">سایر</option>
                </select>
              </label>
              <p v-if="contactForm.errors.name" class="gp-error">{{ contactForm.errors.name }}</p>
              <p v-if="contactForm.errors.role" class="gp-error">{{ contactForm.errors.role }}</p>
            </section>
            <section v-else class="step-fields">
              <label class="gp-label">تلفن کاری (اختیاری)
                <input v-model="contactForm.phone" type="tel" class="gp-input" autocomplete="tel" />
              </label>
              <label class="gp-label">ترجیحات یا نکتهٔ کاری (اختیاری)
                <input v-model="contactForm.preferences" class="gp-input" />
              </label>
              <label class="gp-label">یادداشت (اختیاری)
                <textarea v-model="contactForm.notes" class="gp-textarea" rows="3"></textarea>
              </label>
              <p v-if="contactForm.errors.phone" class="gp-error">{{ contactForm.errors.phone }}</p>
              <p v-if="contactForm.errors.preferences" class="gp-error">{{ contactForm.errors.preferences }}</p>
              <p v-if="contactForm.errors.notes" class="gp-error">{{ contactForm.errors.notes }}</p>
            </section>
          </PeopleFormStepper>
        </form>
      </section>
    </UiModalOverlay>

    <UiModalOverlay v-if="hasActiveGrant" v-model="showJournal" layout="center">
      <section class="people-modal journal-modal" role="dialog" aria-modal="true" aria-labelledby="journal-modal-title">
        <header class="people-modal-head">
          <div class="people-modal-heading">
            <span class="people-modal-icon"><i class="bx bx-book-heart" aria-hidden="true"></i></span>
            <div class="people-modal-copy">
              <span class="people-modal-kicker">ثبت دیدار</span>
              <h2 id="journal-modal-title">خاطره این دیدار</h2>
              <p>برای {{ cafe.title }} · مرحله‌به‌مرحله ثبت کن.</p>
            </div>
          </div>
          <button type="button" class="people-modal-close" aria-label="بستن" @click="showJournal = false">
            <i class="bx bx-x" aria-hidden="true"></i>
          </button>
        </header>
        <JournalForm
          :fixed-cafe="cafe"
          :journal-types="journalTypes"
          :journal-moods="journalMoods"
          @saved="showJournal = false"
        />
      </section>
    </UiModalOverlay>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import JournalForm from '../../../components/people/JournalForm.vue';
import PeopleFormStepper from '../../../components/people/PeopleFormStepper.vue';
import UiModalOverlay from '../../../components/ui/UiModalOverlay.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { faDate, faRelative, initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleCafeShow',
  layout: PeopleLayout,
  components: { Link, JournalForm, PeopleFormStepper, UiModalOverlay },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);
    const cafe = computed(() => props.value.cafe || {});
    const hasActiveGrant = computed(() => props.value.hasActiveGrant === true);
    const showJournal = ref(false);
    const contactStep = ref(0);
    const contactModalOpen = ref(false);
    const editingContact = ref(null);
    const relationshipStep = ref(0);
    const contactSteps = ['اطلاعات', 'جزئیات'];
    const relationshipSteps = ['وضعیت', 'یادداشت'];

    const contactForm = useForm({ name: '', role: 'staff', phone: '', preferences: '', notes: '' });
    const closeContactModal = () => {
      contactModalOpen.value = false;
      contactForm.reset();
      contactForm.clearErrors();
      editingContact.value = null;
      contactStep.value = 0;
    };
    const openContactCreate = () => {
      closeContactModal();
      contactModalOpen.value = true;
    };
    const openContactEdit = (contact) => {
      editingContact.value = contact;
      contactForm.name = contact.name;
      contactForm.role = contact.role;
      contactForm.phone = contact.phone || '';
      contactForm.preferences = contact.preferences || '';
      contactForm.notes = contact.notes || '';
      contactForm.clearErrors();
      contactStep.value = 0;
      contactModalOpen.value = true;
    };
    const submitContact = () => {
      const options = {
        preserveScroll: true,
        onSuccess: closeContactModal,
        onError: (errors) => { contactStep.value = errors.name || errors.role ? 0 : 1; },
      };
      if (editingContact.value) {
        contactForm.put(
          route('people.cafes.contacts.update', {
            restaurant: cafe.value.id,
            contact: editingContact.value.id,
          }),
          options
        );
      } else {
        contactForm.post(route('people.cafes.contacts.store', { restaurant: cafe.value.id }), options);
      }
    };

    const relationshipForm = useForm({
      relationship_status: cafe.value.relationship_status || 'new',
      notes: cafe.value.notes || '',
    });
    const submitRelationship = () => relationshipForm.put(
      route('people.cafes.relationship.update', { restaurant: cafe.value.id }),
      {
        preserveScroll: true,
        onError: (errors) => { relationshipStep.value = errors.relationship_status ? 0 : 1; },
      }
    );

    const startAssist = () => Inertia.post(route('people.assist.start', { restaurant: cafe.value.id }));
    const moodIcon = (mood) => ({
      great: 'bx bx-happy-heart-eyes',
      good: 'bx bx-smile',
      neutral: 'bx bx-meh',
      tough: 'bx bx-sad',
    }[mood] || 'bx bx-coffee');

    return {
      route, cafe, hasActiveGrant, showJournal,
      overview: computed(() => props.value.overview || {}),
      contacts: computed(() => props.value.contacts || []),
      timeline: computed(() => props.value.timeline || []),
      journalTypes: computed(() => props.value.journalTypes || {}),
      journalMoods: computed(() => props.value.journalMoods || {}),
      relationshipStatuses: computed(() => props.value.relationshipStatuses || {}),
      contactForm, submitContact, contactStep, contactSteps, contactModalOpen, editingContact,
      openContactCreate, openContactEdit, closeContactModal,
      relationshipForm, submitRelationship, relationshipStep, relationshipSteps,
      startAssist, moodIcon, faDate, faRelative, initialsOf,
    };
  },
};
</script>

<style scoped>
.cafe-show { display: flex; flex-direction: column; gap: 20px; }
.back-link { color: var(--gp-muted); text-decoration: none; font-weight: 700; display: inline-flex; gap: 5px; align-items: center; width: fit-content; transition: color .18s ease; }
.back-link:hover { color: var(--gp-primary-dark); }
.cafe-hero { position: relative; padding: 0; overflow: hidden; border-color: color-mix(in srgb, var(--gp-primary) 22%, var(--gp-border)); }
.cafe-hero::before { content: ''; position: absolute; inset: 0 0 auto; height: 4px; background: linear-gradient(90deg, var(--gp-primary), #f18a72); }
.hero-body { padding: clamp(20px, 3.5vw, 36px); }
.hero-head { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
.hero-title { min-width: 0; }
.hero-head h1 { margin: 0; font-size: clamp(23px, 3vw, 30px); letter-spacing: -.03em; }
.hero-head p { margin: 5px 0 0; color: var(--gp-muted); }
.hero-status { margin-inline-start: auto; padding: 7px 12px; }
.hero-status i { font-size: 16px; }
.hero-logo { width: 58px; height: 58px; border-radius: 12px; object-fit: cover; border: 1px solid var(--gp-border); background: var(--gp-bg); }
.avatar.big { width: 58px; height: 58px; font-size: 19px; }
.health-reason { display: flex; align-items: center; gap: 9px; margin: 22px 0 0; padding: 13px 15px; border: 1px solid var(--gp-border); border-radius: 12px; color: var(--gp-text); background: var(--gp-bg); line-height: 1.8; }
.health-reason i { color: var(--gp-primary-dark); font-size: 19px; flex: 0 0 auto; }
.overview-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; margin: 16px 0 0; }
.overview-grid > div { min-width: 0; padding: 13px 14px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-surface); }
.overview-grid dt { display: flex; align-items: center; gap: 6px; font-size: 11px; color: var(--gp-muted); margin-bottom: 7px; }
.overview-grid dt i { color: var(--gp-primary-dark); font-size: 15px; }
.overview-grid dd { margin: 0; font-weight: 650; font-size: 13px; overflow-wrap: anywhere; }
.description { display: flex; gap: 8px; align-items: flex-start; line-height: 1.9; color: var(--gp-muted); margin: 14px 0 0; }
.description i { color: var(--gp-primary-dark); font-size: 18px; flex: 0 0 auto; margin-top: 3px; }
.hero-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
.hero-actions .gp-btn { justify-content: center; min-height: 44px; }
.show-grid { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(300px, .8fr); gap: 18px; align-items: start; }
.show-col { display: flex; flex-direction: column; gap: 18px; }
.show-grid > .gp-card, .show-col > .gp-card { min-width: 0; }
.show-grid .gp-card { padding: clamp(18px, 2.5vw, 26px); }
.gp-section-title { display: flex; align-items: center; gap: 8px; }
.gp-section-title::before { content: ''; width: 4px; height: 20px; border-radius: 12px; background: var(--gp-primary); }
.contacts { list-style: none; margin: 0 0 18px; padding: 0; display: flex; flex-direction: column; gap: 14px; }
.contacts li { display: flex; gap: 12px; align-items: flex-start; padding: 13px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-bg); }
.contacts li > div { min-width: 0; }
.contacts p { margin: 5px 0 0; font-size: 13px; color: var(--gp-muted); line-height: 1.7; overflow-wrap: anywhere; }
.contacts .gp-pill { margin-inline-start: 8px; }
.contact-section-head { display: flex; justify-content: space-between; align-items: center; gap: 14px; margin-bottom: 16px; }
.contact-section-head .gp-section-sub { margin-bottom: 0; }
.contact-section-head .gp-btn { flex: 0 0 auto; }
.contact-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; margin-inline-start: auto; }
.contact-actions .phone { font-size: 12.5px; color: var(--gp-muted); white-space: nowrap; }
.gp-btn.small { padding: 7px 12px; font-size: 12px; }
.people-modal {
  --gp-primary: #E32652;
  --gp-primary-dark: #C21847;
  --gp-surface: var(--pmo-surface, var(--panel-bg, #FFFFFF));
  --gp-bg: var(--btn-soft-bg, #F7F8FA);
  --gp-text: var(--text-main, #2B2126);
  --gp-muted: var(--text-muted, #8A7B82);
  --gp-border: var(--panel-border, #F3E2E8);
  --gp-soft: color-mix(in srgb, var(--gp-primary) 8%, var(--gp-surface));
  --gp-soft-2: color-mix(in srgb, var(--gp-primary) 16%, var(--gp-surface));
  box-sizing: border-box;
  max-height: calc(100vh - 32px);
  max-height: calc(100dvh - 32px);
  overflow: auto;
  overscroll-behavior: contain;
  padding: clamp(20px, 4vw, 28px);
  color: var(--gp-text);
  background: var(--gp-surface);
  border: 1px solid var(--gp-border);
  border-radius: 12px;
  box-shadow: var(--pmo-surface-shadow, 0 28px 80px rgba(28, 12, 19, .28));
}
.contact-modal { width: min(500px, calc(100vw - 28px)); }
.journal-modal { width: min(640px, calc(100vw - 28px)); }
.people-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 22px; padding-bottom: 18px; border-bottom: 1px solid var(--gp-border); }
.people-modal-heading { display: flex; align-items: center; gap: 13px; min-width: 0; }
.people-modal-icon { display: grid; place-items: center; width: 48px; height: 48px; flex: 0 0 48px; border: 1px solid var(--gp-border); border-radius: 16px; background: var(--gp-soft); color: var(--gp-primary-dark); font-size: 23px; }
.people-modal-copy { min-width: 0; }
.people-modal-kicker { display: block; margin-bottom: 3px; color: var(--gp-primary-dark); font-size: 11px; font-weight: 800; }
.people-modal-copy h2 { margin: 0; color: var(--gp-text); font-size: 21px; font-weight: 800; letter-spacing: -.02em; }
.people-modal-copy p { margin: 5px 0 0; color: var(--gp-muted); font-size: 13px; line-height: 1.7; }
.people-modal-close { display: grid; place-items: center; width: 40px; height: 40px; flex: 0 0 40px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-bg); color: var(--gp-muted); cursor: pointer; font-size: 21px; transition: background .18s ease, color .18s ease, border-color .18s ease; }
.people-modal-close:hover { color: var(--gp-primary-dark); border-color: var(--gp-primary); background: var(--gp-soft); }
.people-modal-close:focus-visible { outline: 3px solid var(--gp-soft-2); outline-offset: 2px; }
.contact-modal-form { display: flex; flex-direction: column; gap: 12px; }
.contact-modal-form .gp-label { display: flex; flex-direction: column; gap: 6px; }
.contact-modal-form .gp-input, .contact-modal-form .gp-select, .contact-modal-form .gp-textarea { box-sizing: border-box; }
:global(.panel-modal-overlay[data-theme='dark'] .people-modal) {
  --gp-primary-dark: #F15C7B;
  --gp-soft: color-mix(in srgb, var(--gp-primary) 14%, var(--gp-surface));
  --gp-soft-2: color-mix(in srgb, var(--gp-primary) 22%, var(--gp-surface));
}
.step-fields { display: flex; flex-direction: column; gap: 12px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.timeline { list-style: none; margin: 0; padding: 0; position: relative; }
.timeline::before { content: ''; position: absolute; top: 8px; bottom: 8px; inset-inline-start: 17px; width: 2px; background: var(--gp-border); }
.timeline li { position: relative; display: flex; gap: 14px; padding: 0 0 20px; }
.timeline-dot { width: 36px; height: 36px; flex: 0 0 36px; border-radius: 50%; background: var(--gp-soft); display: grid; place-items: center; color: var(--gp-primary); font-size: 18px; z-index: 1; }
.timeline-body { flex: 1; }
.timeline-head { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.timeline-head small { margin-inline-start: auto; color: var(--gp-muted); }
.timeline-body p { margin: 6px 0 0; line-height: 1.85; font-size: 13.5px; }
.timeline-body .learned { color: var(--gp-muted); }
.timeline-body .solved { color: var(--gp-green); font-weight: 600; }
.timeline-body small { color: var(--gp-muted); }
.photos { display: flex; gap: 8px; margin-top: 10px; flex-wrap: wrap; }
.photos img { width: 84px; height: 84px; object-fit: cover; border-radius: 12px; }
@media (max-width: 900px) {
  .show-grid { grid-template-columns: 1fr; }
  .overview-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 540px) {
  .hero-head { gap: 11px; }
  .hero-status { margin-inline-start: 0; }
  .overview-grid { grid-template-columns: 1fr; gap: 8px; }
  .overview-grid > div { padding: 11px 12px; }
  .hero-actions { display: grid; grid-template-columns: 1fr; }
  .contact-section-head { align-items: stretch; flex-direction: column; }
  .contact-section-head .gp-btn { justify-content: center; }
  .contacts li { flex-wrap: wrap; }
  .contact-actions { flex-direction: row; align-items: center; margin-inline-start: 46px; }
}
</style>
