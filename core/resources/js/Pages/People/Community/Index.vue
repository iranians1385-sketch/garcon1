<template>
  <div class="community-page">
    <header>
      <h1>جامعه ما ❤️</h1>
      <p>بردهای کوچیک، قصه کافه‌ها و قدردانی از همدیگه — بدون رقابت، فقط همراهی.</p>
    </header>

    <div class="community-grid">
      <section class="gp-card composer">
        <h2 class="gp-section-title">یه چیزی به اشتراک بذار</h2>
        <form @submit.prevent="submit">
          <div class="chips">
            <button v-for="(label, key) in communityTypes" :key="key" type="button"
              class="gp-chip" :class="{ selected: form.type === key }" @click="form.type = key">
              {{ typeIcon(key) }} {{ label }}
            </button>
          </div>

          <div v-if="form.type === 'shoutout'" class="field">
            <label class="gp-label">از کی قدردانی می‌کنی؟</label>
            <select v-model="form.shoutout_user_id" class="gp-select" required>
              <option value="" disabled>یه هم‌تیمی انتخاب کن…</option>
              <option v-for="mate in teammates" :key="mate.id" :value="mate.id">{{ mate.name }}</option>
            </select>
            <p v-if="form.errors.shoutout_user_id" class="gp-error">{{ form.errors.shoutout_user_id }}</p>
          </div>

          <div class="field">
            <label class="gp-label">{{ form.type === 'shoutout' ? 'چی شد که دلت خواست تشکر کنی؟' : 'قصه‌ت چیه؟' }}</label>
            <textarea v-model="form.body" class="gp-textarea" rows="4" required
              :placeholder="form.type === 'shoutout' ? 'مرسی از سارا که امروز مشکل منوی سه تا کافه رو حل کرد…' : 'امروز تو کافه آوان یه اتفاق قشنگ افتاد…'"></textarea>
            <p v-if="form.errors.body" class="gp-error">{{ form.errors.body }}</p>
          </div>

          <div class="field">
            <label class="gp-label">مربوط به کدوم کافه‌ست؟ <span class="optional">(اختیاری)</span></label>
            <select v-model="form.restaurant_id" class="gp-select">
              <option value="">بدون کافه مشخص</option>
              <option v-for="cafe in cafes" :key="cafe.id" :value="cafe.id">{{ cafe.title }}</option>
            </select>
          </div>

          <button type="submit" class="gp-btn" :disabled="form.processing">
            {{ form.type === 'shoutout' ? 'فرستادن قدردانی ❤️' : 'به اشتراک گذاشتن' }}
          </button>
        </form>
      </section>

      <section class="feed">
        <article v-for="post in posts" :key="post.id" class="gp-card post">
          <header>
            <span class="avatar">{{ initialsOf(post.author_name) }}</span>
            <div>
              <strong>{{ post.author_name }}</strong>
              <small>{{ faRelative(post.created_at) }}</small>
            </div>
            <span class="gp-pill">{{ typeIcon(post.type) }} {{ post.type_label }}</span>
          </header>
          <p v-if="post.shoutout_name" class="shoutout-line">❤️ قدردانی از <strong>{{ post.shoutout_name }}</strong></p>
          <p class="post-body">{{ post.body }}</p>
          <p v-if="post.restaurant_title" class="post-cafe"><i class="bx bx-coffee"></i> {{ post.restaurant_title }}</p>
          <footer>
            <button type="button" class="heart-btn" :class="{ active: post.hearted_by_me }" @click="react(post)">
              <i :class="post.hearted_by_me ? 'bx bxs-heart' : 'bx bx-heart'"></i>
              <span>{{ faNumber(post.hearts) }}</span>
            </button>
          </footer>
        </article>
        <div v-if="!posts.length" class="gp-card gp-empty">
          <div class="gp-empty-icon">🌱</div>
          <p>دیوار جامعه هنوز خالیه. اولین قصه رو تو بنویس.</p>
        </div>
      </section>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { faNumber, faRelative, initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleCommunity',
  layout: PeopleLayout,
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);

    const form = useForm({ type: 'win', body: '', restaurant_id: '', shoutout_user_id: '' });
    const submit = () => form.post(route('people.community.store'), {
      preserveScroll: true,
      onSuccess: () => form.reset('body', 'restaurant_id', 'shoutout_user_id'),
    });

    const react = (post) => Inertia.post(
      route('people.community.react', { post: post.id }),
      {},
      { preserveScroll: true, preserveState: true }
    );

    const typeIcon = (type) => ({ win: '🎉', shoutout: '❤️', story: '📖', discovery: '💡', feedback: '🧭' }[type] || '💬');

    return {
      posts: computed(() => props.value.posts || []),
      teammates: computed(() => props.value.teammates || []),
      cafes: computed(() => props.value.cafes || []),
      communityTypes: computed(() => props.value.communityTypes || {}),
      form, submit, react, typeIcon, faNumber, faRelative, initialsOf,
    };
  },
};
</script>

<style scoped>
.community-page header { margin-bottom: 20px; }
.community-page h1 { margin: 0 0 6px; font-size: 27px; }
.community-page header p { margin: 0; color: var(--gp-muted); }
.community-grid { display: grid; grid-template-columns: .85fr 1.15fr; gap: 18px; align-items: start; }
.composer form { display: flex; flex-direction: column; gap: 15px; }
.chips { display: flex; flex-wrap: wrap; gap: 8px; }
.field { display: flex; flex-direction: column; }
.optional { color: var(--gp-muted); font-weight: 400; font-size: 12px; }
.feed { display: flex; flex-direction: column; gap: 14px; }
.post header { display: flex; gap: 11px; align-items: center; margin-bottom: 10px; }
.post header small { display: block; color: var(--gp-muted); font-size: 12px; }
.post header .gp-pill { margin-inline-start: auto; }
.shoutout-line { background: var(--gp-soft); border-radius: 12px; padding: 9px 13px; font-size: 13.5px; }
.post-body { line-height: 1.95; margin: 8px 0; white-space: pre-line; }
.post-cafe { color: var(--gp-muted); font-size: 13px; margin: 4px 0; }
.post footer { margin-top: 10px; }
.heart-btn {
  display: inline-flex; gap: 6px; align-items: center; cursor: pointer;
  border: 1px solid var(--gp-border); background: #fff; border-radius: 999px;
  padding: 7px 13px; font-weight: 700; color: var(--gp-muted); transition: all .15s ease;
}
.heart-btn i { font-size: 17px; }
.heart-btn.active { color: var(--gp-primary); border-color: var(--gp-primary); background: var(--gp-soft); }
.heart-btn:hover { color: var(--gp-primary); }
@media (max-width: 900px) { .community-grid { grid-template-columns: 1fr; } }
</style>
