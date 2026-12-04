<template>
  <div class="community-page">
    <header class="community-hero">
      <div class="hero-copy">
        <span class="eyebrow"><i class="bx bx-group" aria-hidden="true"></i> جامعهٔ همراهان</span>
        <h1>خوبی‌ها را با هم شریک شو</h1>
        <p>بردها، کشف‌ها و قدردانی‌های جامعه را اینجا بخوان و به اشتراک بگذار.</p>
      </div>
      <button type="button" class="gp-btn hero-cta" @click="openCreate">
        <i class="bx bx-plus" aria-hidden="true"></i> نوشتهٔ تازه
      </button>
      <div class="community-stats" aria-label="خلاصه جامعه">
        <div class="stat">
          <span class="stat-icon"><i class="bx bx-message-square-detail" aria-hidden="true"></i></span>
          <span><strong>{{ faNumber(posts.length) }}</strong><small>گفت‌وگو</small></span>
        </div>
        <div class="stat">
          <span class="stat-icon thanks"><i class="bx bx-heart" aria-hidden="true"></i></span>
          <span><strong>{{ faNumber(shoutoutCount) }}</strong><small>قدردانی</small></span>
        </div>
        <div class="stat">
          <span class="stat-icon hearts"><i class="bx bxs-heart" aria-hidden="true"></i></span>
          <span><strong>{{ faNumber(heartCount) }}</strong><small>قلب دریافت‌شده</small></span>
        </div>
      </div>
    </header>

    <section class="community-feed gp-card" aria-labelledby="feed-title">
      <div class="feed-heading">
        <div>
          <h2 id="feed-title">تازه‌های جامعه</h2>
          <p>آخرین لحظه‌ها و خبرهای همراهان</p>
        </div>
        <span v-if="posts.length" class="post-count">{{ faNumber(posts.length) }} نوشته</span>
      </div>

      <div v-if="posts.length" class="post-list">
        <article v-for="post in posts" :key="post.id" class="post-card">
          <header class="post-header">
            <img v-if="post.author_avatar" class="community-avatar" :src="post.author_avatar" :alt="post.author_name" />
            <span v-else class="community-avatar fallback">{{ initialsOf(post.author_name) }}</span>
            <div class="author-details">
              <strong>{{ post.author_name }}</strong>
              <small>{{ faRelative(post.created_at) }}</small>
            </div>
            <span class="gp-pill post-type"><i :class="typeIcon(post.type)" aria-hidden="true"></i>{{ post.type_label }}</span>
            <button
              v-if="isAuthor(post)"
              type="button"
              class="edit-button"
              :aria-label="`ویرایش نوشتهٔ ${post.author_name}`"
              @click="openEdit(post)"
            >
              <i class="bx bx-edit-alt" aria-hidden="true"></i><span>ویرایش</span>
            </button>
          </header>

          <div class="post-copy">
            <p v-if="post.shoutout_name" class="shoutout-line">
              <i class="bx bx-heart" aria-hidden="true"></i>
              قدردانی از <strong>{{ post.shoutout_name }}</strong>
            </p>
            <p class="post-body">{{ post.body }}</p>
            <p v-if="post.restaurant_title" class="post-cafe">
              <i class="bx bx-coffee" aria-hidden="true"></i>{{ post.restaurant_title }}
            </p>
          </div>

          <footer class="post-footer">
            <button
              type="button"
              class="heart-button"
              :class="{ active: post.hearted_by_me }"
              :aria-pressed="post.hearted_by_me"
              :aria-label="post.hearted_by_me ? 'برداشتن قلب' : 'قلب دادن'"
              @click="react(post)"
            >
              <i :class="post.hearted_by_me ? 'bx bxs-heart' : 'bx bx-heart'" aria-hidden="true"></i>
              <span>{{ faNumber(post.hearts) }}</span>
              <span class="heart-label">{{ post.hearted_by_me ? 'قلب دادی' : 'همراهی می‌کنم' }}</span>
            </button>
          </footer>
        </article>
      </div>

      <div v-else class="community-empty">
        <span class="empty-icon"><i class="bx bx-message-square-detail" aria-hidden="true"></i></span>
        <h3>هنوز گفت‌وگویی شروع نشده</h3>
        <p>یک برد، کشف یا قدردانی کوچک می‌تواند شروع خوبی برای جامعه باشد.</p>
        <button type="button" class="gp-btn" @click="openCreate">
          <i class="bx bx-plus" aria-hidden="true"></i> شروع گفت‌وگو
        </button>
      </div>
    </section>

    <div v-if="formOpen" class="community-modal-overlay" tabindex="-1" @click.self="closeComposer" @keydown.esc.window="closeComposer">
      <section class="community-modal" role="dialog" aria-modal="true" aria-labelledby="community-modal-title">
        <header class="modal-heading">
          <div>
            <span class="eyebrow">{{ editingPost ? 'ویرایش در جامعه' : 'به اشتراک گذاشتن' }}</span>
            <h2 id="community-modal-title">{{ editingPost ? 'ویرایش نوشته' : 'نوشتهٔ تازه' }}</h2>
            <p>{{ editingPost ? 'متن یا جزئیات نوشته‌ات را به‌روز کن.' : 'چیزی خوب، آموزنده یا ارزشمند برای گفتن داری؟' }}</p>
          </div>
          <button type="button" class="modal-close" aria-label="بستن" @click="closeComposer">
            <i class="bx bx-x" aria-hidden="true"></i>
          </button>
        </header>

        <form @submit.prevent="submit">
          <PeopleFormStepper
            :steps="steps"
            :current-step="currentStep"
            :processing="form.processing"
            :submit-label="editingPost ? 'ذخیره تغییرات' : 'انتشار نوشته'"
            @next="currentStep++"
            @previous="currentStep--"
          >
            <section v-if="currentStep === 0" class="step-fields">
              <div class="chips">
                <button
                  v-for="(label, key) in communityTypes"
                  :key="key"
                  type="button"
                  class="gp-chip"
                  :class="{ selected: form.type === key }"
                  @click="selectType(key)"
                >
                  <i :class="typeIcon(key)" aria-hidden="true"></i>{{ label }}
                </button>
              </div>
              <p v-if="form.errors.type" class="gp-error">{{ form.errors.type }}</p>

              <div v-if="form.type === 'shoutout'" class="field">
                <label class="gp-label" for="community-shoutout-target">هم‌تیمی‌ای که می‌خواهی از او قدردانی کنی</label>
                <select id="community-shoutout-target" v-model="form.shoutout_user_id" class="gp-select" required>
                  <option value="" disabled>انتخاب هم‌تیمی</option>
                  <option v-for="mate in teammates" :key="mate.id" :value="mate.id">{{ mate.name }}</option>
                </select>
                <p v-if="form.errors.shoutout_user_id" class="gp-error">{{ form.errors.shoutout_user_id }}</p>
              </div>
            </section>

            <section v-else class="step-fields">
              <div class="field">
                <label class="gp-label" for="community-post-body">{{ form.type === 'shoutout' ? 'دلیل قدردانی' : 'متن نوشته' }}</label>
                <textarea
                  id="community-post-body"
                  v-model="form.body"
                  class="gp-textarea"
                  rows="5"
                  maxlength="2000"
                  required
                  :placeholder="form.type === 'shoutout' ? 'از چه چیزی قدردانی می‌کنی؟' : 'متنت را بنویس…'"
                ></textarea>
                <div class="body-meta">
                  <p v-if="form.errors.body" class="gp-error">{{ form.errors.body }}</p>
                  <small>{{ faNumber(form.body.length) }} / {{ faNumber(2000) }}</small>
                </div>
              </div>

              <div class="field">
                <label class="gp-label" for="community-cafe">مجموعه <span class="optional">(اختیاری)</span></label>
                <select id="community-cafe" v-model="form.restaurant_id" class="gp-select">
                  <option value="">بدون مجموعه</option>
                  <option v-for="cafe in cafes" :key="cafe.id" :value="cafe.id">{{ cafe.title }}</option>
                </select>
              </div>
            </section>
          </PeopleFormStepper>
        </form>
      </section>
    </div>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import PeopleFormStepper from '../../../components/people/PeopleFormStepper.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { faNumber, faRelative, initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleCommunity',
  layout: PeopleLayout,
  components: { PeopleFormStepper },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);
    const posts = computed(() => props.value.posts || []);
    const formOpen = ref(false);
    const editingPost = ref(null);
    const currentStep = ref(0);
    const steps = ['نوع نوشته', 'جزئیات'];
    const form = useForm({ type: 'win', body: '', restaurant_id: '', shoutout_user_id: '' });

    const resetForm = () => {
      form.reset();
      form.clearErrors();
      currentStep.value = 0;
    };
    const openCreate = () => {
      editingPost.value = null;
      resetForm();
      formOpen.value = true;
    };
    const openEdit = (post) => {
      editingPost.value = post;
      form.type = post.type;
      form.body = post.body;
      form.restaurant_id = post.restaurant_id || '';
      form.shoutout_user_id = post.shoutout_user_id || '';
      form.clearErrors();
      currentStep.value = 0;
      formOpen.value = true;
    };
    const closeComposer = () => {
      formOpen.value = false;
      editingPost.value = null;
    };
    const selectType = (type) => {
      form.type = type;
      if (type !== 'shoutout') form.shoutout_user_id = '';
    };
    const submit = () => {
      const options = {
        preserveScroll: true,
        onSuccess: () => {
          closeComposer();
          resetForm();
        },
        onError: (errors) => {
          currentStep.value = errors.shoutout_user_id || errors.type ? 0 : 1;
        },
      };

      if (editingPost.value) {
        form.put(route('people.community.update', { post: editingPost.value.id }), options);
      } else {
        form.post(route('people.community.store'), options);
      }
    };

    const react = (post) => Inertia.post(
      route('people.community.react', { post: post.id }),
      {},
      { preserveScroll: true, preserveState: true }
    );

    const typeIcon = (type) => ({
      win: 'bx bx-trophy',
      shoutout: 'bx bx-heart',
      story: 'bx bx-book-open',
      discovery: 'bx bx-bulb',
      feedback: 'bx bx-message-square-detail',
    }[type] || 'bx bx-message');
    const isAuthor = (post) => Number(post.author_id) === Number(props.value?.auth?.user?.id);

    return {
      posts,
      teammates: computed(() => props.value.teammates || []),
      cafes: computed(() => props.value.cafes || []),
      communityTypes: computed(() => props.value.communityTypes || {}),
      form,
      formOpen,
      editingPost,
      currentStep,
      steps,
      openCreate,
      openEdit,
      closeComposer,
      selectType,
      submit,
      react,
      typeIcon,
      isAuthor,
      shoutoutCount: computed(() => posts.value.filter((post) => post.type === 'shoutout').length),
      heartCount: computed(() => posts.value.reduce((total, post) => total + Number(post.hearts || 0), 0)),
      faNumber,
      faRelative,
      initialsOf,
    };
  },
};
</script>

<style scoped>
.community-page { display: flex; flex-direction: column; gap: 22px; }
.community-hero {
  position: relative; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 18px;
  align-items: center; padding: clamp(22px, 4vw, 36px); overflow: hidden;
  border: 1px solid var(--gp-border); border-radius: 12px;
  background: radial-gradient(ellipse at 10% 110%, var(--gp-soft-2), transparent 48%), var(--gp-surface);
  box-shadow: var(--gp-shadow);
}
.hero-copy { position: relative; z-index: 1; }
.eyebrow { display: inline-flex; align-items: center; gap: 6px; color: var(--gp-primary-dark); font-size: 12px; font-weight: 800; }
.eyebrow i { font-size: 16px; }
.community-hero h1 { margin: 9px 0 7px; font-size: clamp(23px, 3vw, 31px); letter-spacing: -.5px; }
.community-hero p { margin: 0; color: var(--gp-muted); font-size: 14px; line-height: 1.8; }
.hero-cta { position: relative; z-index: 1; white-space: nowrap; padding-inline: 20px; }
.community-stats { grid-column: 1 / -1; display: flex; flex-wrap: wrap; gap: 10px; margin-top: 4px; }
.stat { display: flex; align-items: center; gap: 10px; min-width: 154px; padding: 11px 14px; border: 1px solid var(--gp-border); border-radius: 12px; background: color-mix(in srgb, var(--gp-surface) 82%, transparent); }
.stat-icon { display: grid; place-items: center; width: 36px; height: 36px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary); font-size: 19px; }
.stat-icon.thanks { background: color-mix(in srgb, var(--gp-primary) 12%, transparent); }
.stat-icon.hearts { background: color-mix(in srgb, #EF6686 14%, transparent); color: #E34D70; }
.stat strong, .stat small { display: block; }
.stat strong { font-size: 17px; line-height: 1.2; }
.stat small { margin-top: 3px; color: var(--gp-muted); font-size: 11px; }
.community-feed { padding: clamp(18px, 3vw, 26px); }
.feed-heading { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding-bottom: 16px; border-bottom: 1px solid var(--gp-border); }
.feed-heading h2 { margin: 0; font-size: 19px; }
.feed-heading p { margin: 5px 0 0; color: var(--gp-muted); font-size: 12px; }
.post-count { padding: 6px 11px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary-dark); font-size: 12px; font-weight: 800; white-space: nowrap; }
.post-list { display: flex; flex-direction: column; }
.post-card { padding: 20px 2px 17px; border-bottom: 1px solid var(--gp-border); }
.post-card:last-child { padding-bottom: 0; border-bottom: 0; }
.post-header { display: flex; align-items: center; gap: 10px; }
.community-avatar { display: grid; place-items: center; width: 42px; height: 42px; flex: 0 0 42px; border-radius: 12px; object-fit: cover; background: var(--gp-soft); color: var(--gp-primary-dark); font-size: 13px; font-weight: 800; }
.community-avatar.fallback { display: grid; }
.author-details { display: flex; flex-direction: column; min-width: 0; gap: 3px; }
.author-details strong { font-size: 13px; }
.author-details small { color: var(--gp-muted); font-size: 11px; }
.post-type { margin-inline-start: auto; white-space: nowrap; }
.post-type i { font-size: 14px; }
.edit-button { display: inline-flex; align-items: center; gap: 5px; padding: 7px 10px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-surface); color: var(--gp-muted); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; transition: .18s ease; }
.edit-button i { font-size: 16px; }
.edit-button:hover { border-color: var(--gp-primary); color: var(--gp-primary-dark); background: var(--gp-soft); }
.post-copy { padding-inline-start: 52px; }
.shoutout-line { display: inline-flex; align-items: center; gap: 5px; margin: 12px 0 0; padding: 7px 11px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary-dark); font-size: 12px; }
.shoutout-line i { font-size: 15px; }
.post-body { margin: 10px 0 0; white-space: pre-line; line-height: 1.95; font-size: 14px; }
.post-cafe { display: inline-flex; align-items: center; gap: 5px; margin: 10px 0 0; color: var(--gp-muted); font-size: 12px; }
.post-cafe i { font-size: 16px; }
.post-footer { display: flex; padding-inline-start: 52px; margin-top: 14px; }
.heart-button { display: inline-flex; align-items: center; gap: 7px; padding: 7px 12px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-surface); color: var(--gp-muted); font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; transition: .18s ease; }
.heart-button i { color: var(--gp-primary); font-size: 16px; }
.heart-button:hover, .heart-button.active { border-color: var(--gp-primary); background: var(--gp-soft); color: var(--gp-primary-dark); }
.heart-label { border-inline-start: 1px solid var(--gp-border); padding-inline-start: 7px; }
.community-empty { display: flex; flex-direction: column; align-items: center; padding: 46px 20px 30px; text-align: center; }
.empty-icon { display: grid; place-items: center; width: 64px; height: 64px; border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary); font-size: 31px; }
.community-empty h3 { margin: 16px 0 5px; font-size: 17px; }
.community-empty p { max-width: 390px; margin: 0 0 17px; color: var(--gp-muted); font-size: 13px; line-height: 1.8; }
.community-modal-overlay { position: fixed; inset: 0; z-index: 80; display: grid; place-items: center; padding: 18px; overflow-y: auto; background: rgba(15, 10, 12, .62); backdrop-filter: blur(7px); }
.community-modal { box-sizing: border-box; width: min(620px, 100%); max-height: min(90vh, 820px); padding: clamp(18px, 4vw, 28px); overflow-y: auto; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-surface); color: var(--gp-text); box-shadow: 0 24px 80px rgba(0, 0, 0, .28); }
.modal-heading { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; margin-bottom: 22px; }
.modal-heading h2 { margin: 5px 0 3px; font-size: 20px; }
.modal-heading p { margin: 0; color: var(--gp-muted); font-size: 12px; }
.modal-close { display: grid; place-items: center; width: 38px; height: 38px; flex: 0 0 38px; border: 1px solid var(--gp-border); border-radius: 12px; background: var(--gp-bg); color: var(--gp-muted); cursor: pointer; font-size: 21px; }
.modal-close:hover { color: var(--gp-text); border-color: var(--gp-primary); }
.step-fields, .field { display: flex; flex-direction: column; gap: 14px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.field { gap: 7px; }
.optional { color: var(--gp-muted); font-weight: 400; font-size: 12px; }
.body-meta { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.body-meta small { color: var(--gp-muted); font-size: 11px; }
.body-meta .gp-error { margin: 0; }
.edit-button:focus-visible, .modal-close:focus-visible, .heart-button:focus-visible { outline: 3px solid rgba(227, 38, 82, .28); outline-offset: 2px; }
@media (max-width: 620px) {
  .community-page { gap: 14px; }
  .community-hero { grid-template-columns: 1fr; gap: 16px; border-radius: 12px; }
  .hero-cta { justify-self: start; }
  .community-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 7px; }
  .stat { min-width: 0; flex-direction: column; align-items: flex-start; gap: 7px; padding: 10px; }
  .stat-icon { width: 31px; height: 31px; }
  .stat small { font-size: 10px; }
  .community-feed { padding: 16px; }
  .post-header { gap: 7px; }
  .community-avatar { width: 36px; height: 36px; flex-basis: 36px; border-radius: 12px; }
  .post-type { padding: 4px 7px; font-size: 10px; }
  .edit-button span { display: none; }
  .edit-button { width: 34px; height: 34px; justify-content: center; padding: 0; }
  .post-copy, .post-footer { padding-inline-start: 43px; }
  .heart-label { display: none; }
  .community-modal-overlay { padding: 10px; align-items: end; }
  .community-modal { max-height: 92vh; border-radius: 12px; }
}
</style>
