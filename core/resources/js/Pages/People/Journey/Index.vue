<template>
  <div class="journey-page">
    <section class="journey-hero gp-card">
      <span class="avatar big">{{ userInitials }}</span>
      <div>
        <h1>سفر {{ userName }} 🌱</h1>
        <p>اینجا اثر واقعی کارت دیده می‌شه — نه تعداد بازدیدها، بلکه رابطه‌ها و لحظه‌هایی که ساختی.</p>
        <span class="gp-pill">{{ level }}</span>
        <span class="earned-count">{{ faNumber(earnedCount) }} نشان از {{ faNumber(badges.length) }}</span>
      </div>
    </section>

    <section class="stats-grid">
      <div v-for="stat in statCards" :key="stat.key" class="gp-card stat-card">
        <span class="stat-icon">{{ stat.icon }}</span>
        <div><strong>{{ faNumber(stat.value) }}</strong><p>{{ stat.label }}</p></div>
      </div>
    </section>

    <section>
      <h2 class="gp-section-title">نشان‌های تو</h2>
      <p class="gp-section-sub">برای کیفیت، همراهی و اثری که می‌ذاری — نه برای سرعت و تعداد.</p>
      <div class="badges-grid">
        <article v-for="badge in badges" :key="badge.key" class="gp-card badge" :class="{ earned: badge.earned }">
          <span class="badge-icon">{{ badge.icon }}</span>
          <h3>{{ badge.title }}</h3>
          <p>{{ badge.description }}</p>
          <span v-if="badge.earned" class="gp-pill healthy">به دست اومده ✓</span>
          <span v-else class="gp-pill muted">در راهه…</span>
        </article>
      </div>
    </section>

    <div class="journey-grid">
      <section class="gp-card">
        <h2 class="gp-section-title">قدردانی‌های هم‌تیمی‌ها ❤️</h2>
        <p class="gp-section-sub">حضورت برای بقیه هم دیده می‌شه.</p>
        <ul v-if="recognition.length" class="recognition">
          <li v-for="post in recognition" :key="post.id">
            <span class="avatar">{{ initialsOf(post.author_name) }}</span>
            <div>
              <strong>{{ post.author_name }}</strong>
              <p>{{ post.body }}</p>
              <small>{{ faRelative(post.created_at) }}</small>
            </div>
          </li>
        </ul>
        <div v-else class="gp-empty">
          <div class="gp-empty-icon">💌</div>
          <p>هنوز قدردانی‌ای ثبت نشده. اولینش خیلی زود میاد.</p>
        </div>
      </section>

      <section class="gp-card">
        <h2 class="gp-section-title">بردهای کوچیک 💚</h2>
        <p class="gp-section-sub">مسئله‌هایی که حل کردی و روز کافه‌ها رو راحت‌تر کردی.</p>
        <ul v-if="littleWins.length" class="wins">
          <li v-for="win in littleWins" :key="win.id">
            <strong>{{ win.restaurant_title }}</strong>
            <p>{{ win.solved_text || win.happened }}</p>
            <small>{{ faRelative(win.created_at) }}</small>
          </li>
        </ul>
        <div v-else class="gp-empty">
          <div class="gp-empty-icon">🌱</div>
          <p>اولین برد کوچیکت در راهه.</p>
        </div>
      </section>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import { faNumber, faRelative, initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleJourney',
  layout: PeopleLayout,
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const userName = computed(() => props.value?.auth?.user?.name || 'رفیق');

    const statCards = computed(() => [
      { key: 'cafes', icon: '☕', value: props.value.stats?.cafesSupported ?? 0, label: 'کافه‌ای که همراهشونی' },
      { key: 'relationships', icon: '🤝', value: props.value.stats?.relationshipsBuilt ?? 0, label: 'رابطه ساخته‌شده' },
      { key: 'solved', icon: '💚', value: props.value.stats?.problemsSolved ?? 0, label: 'مسئله حل‌شده' },
      { key: 'feedback', icon: '❤️', value: props.value.stats?.positiveFeedback ?? 0, label: 'قدردانی و بازخورد خوب' },
    ]);

    return {
      userName,
      userInitials: computed(() => initialsOf(userName.value)),
      statCards,
      badges: computed(() => props.value.badges || []),
      earnedCount: computed(() => props.value.earnedCount || 0),
      level: computed(() => props.value.level || ''),
      recognition: computed(() => props.value.recognition || []),
      littleWins: computed(() => props.value.littleWins || []),
      faNumber, faRelative, initialsOf,
    };
  },
};
</script>

<style scoped>
.journey-page { display: flex; flex-direction: column; gap: 24px; }
.journey-hero { display: flex; gap: 18px; align-items: center; background: linear-gradient(135deg, #FFF0F3, #fff); }
.journey-hero h1 { margin: 0 0 6px; font-size: 25px; }
.journey-hero p { margin: 0 0 10px; color: #6B5560; line-height: 1.85; }
.avatar.big { width: 66px; height: 66px; font-size: 22px; flex: 0 0 66px; }
.earned-count { margin-inline-start: 10px; color: var(--gp-muted); font-size: 13px; }
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
.stat-card { display: flex; gap: 14px; align-items: center; padding: 18px; }
.stat-icon { font-size: 28px; }
.stat-card strong { font-size: 24px; }
.stat-card p { margin: 2px 0 0; color: var(--gp-muted); font-size: 12.5px; }
.badges-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 14px; }
.badge { text-align: center; opacity: .62; transition: all .25s ease; }
.badge.earned { opacity: 1; border-color: var(--gp-soft-2); background: linear-gradient(180deg, #fff, var(--gp-soft)); }
.badge-icon { font-size: 40px; display: block; margin-bottom: 8px; }
.badge h3 { margin: 0 0 6px; }
.badge p { color: var(--gp-muted); font-size: 13px; line-height: 1.8; margin: 0 0 12px; }
.journey-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; align-items: start; }
.recognition, .wins { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
.recognition li { display: flex; gap: 12px; padding: 13px 0; border-bottom: 1px solid var(--gp-border); }
.recognition li:last-child, .wins li:last-child { border-bottom: 0; }
.recognition p, .wins p { margin: 4px 0; font-size: 13.5px; line-height: 1.85; }
.recognition small, .wins small { color: var(--gp-muted); }
.wins li { padding: 13px 0; border-bottom: 1px solid var(--gp-border); }
@media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } .journey-grid { grid-template-columns: 1fr; } }
</style>
