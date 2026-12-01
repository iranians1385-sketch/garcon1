<template>
  <div class="people-home">
    <section class="hero">
      <div class="hero-text">
        <p class="hero-kicker">{{ todayLabel }}</p>
        <h1>سلام رفیق! 👋</h1>
        <p class="hero-sub">امروز قراره چه اتفاق خوبی بسازیم؟</p>
        <div class="hero-actions">
          <Link :href="route('people.journal.index')" class="gp-btn">ثبت یه خاطره تازه</Link>
          <Link :href="route('people.assist.index')" class="gp-btn ghost">کمک به یه کافه ☕</Link>
        </div>
      </div>
      <div class="hero-level">
        <span class="avatar big">{{ userInitials }}</span>
        <strong>{{ userName }}</strong>
        <span class="gp-pill">{{ level }}</span>
        <div v-if="recentBadges.length" class="hero-badges">
          <span v-for="badge in recentBadges" :key="badge.key" :title="badge.title">{{ badge.icon }}</span>
        </div>
      </div>
    </section>

    <section class="stats-grid">
      <div v-for="stat in statCards" :key="stat.key" class="gp-card stat-card">
        <span class="stat-icon">{{ stat.icon }}</span>
        <div>
          <strong>{{ faNumber(stat.value) }}</strong>
          <p>{{ stat.label }}</p>
        </div>
      </div>
    </section>

    <div class="home-grid">
      <section class="gp-card">
        <h2 class="gp-section-title">ایده‌های امروز 💡</h2>
        <p class="gp-section-sub">این‌ها فقط پیشنهادن، نه کار اجباری. هر کدوم که حسش رو داشتی.</p>
        <div v-if="suggestions.length" class="suggestions">
          <article v-for="suggestion in suggestions" :key="suggestion.restaurant_id" class="suggestion">
            <p>{{ suggestion.text }}</p>
            <div class="suggestion-actions">
              <Link :href="route('people.cafes.show', { restaurant: suggestion.restaurant_id })" class="gp-btn ghost small">دیدن قصه کافه</Link>
              <button type="button" class="gp-btn small" @click="startAssist(suggestion.restaurant_id)">کمک به این کافه</button>
            </div>
          </article>
        </div>
        <div v-else class="gp-empty">
          <div class="gp-empty-icon">🌱</div>
          <p>فعلاً کافه‌ای بهت سپرده نشده. وقتی اولین کافه‌ت مشخص شد، ایده‌های قشنگ اینجا میان.</p>
        </div>
      </section>

      <section class="gp-card">
        <h2 class="gp-section-title">پیگیری‌های پیش رو</h2>
        <p class="gp-section-sub">قول‌های کوچیکی که به کافه‌ها دادی.</p>
        <ul v-if="followUps.length" class="followups">
          <li v-for="item in followUps" :key="item.id">
            <div>
              <strong>{{ item.restaurant_title }}</strong>
              <p>{{ item.happened }}</p>
            </div>
            <span class="gp-pill" :class="{ attention: isOverdue(item.follow_up_at) }">{{ faDate(item.follow_up_at) }}</span>
          </li>
        </ul>
        <div v-else class="gp-empty">
          <div class="gp-empty-icon">🕊️</div>
          <p>پیگیری بازی نداری. سبک و راحت!</p>
        </div>
      </section>
    </div>

    <section v-if="littleWins.length" class="gp-card wins">
      <h2 class="gp-section-title">بردهای کوچیک تو 💚</h2>
      <p class="gp-section-sub">لحظه‌هایی که روز یه کافه رو راحت‌تر کردی.</p>
      <div class="wins-grid">
        <article v-for="win in littleWins" :key="win.id" class="win">
          <strong>{{ win.restaurant_title }}</strong>
          <p>{{ win.solved_text || win.happened }}</p>
          <small>{{ faRelative(win.created_at) }}</small>
        </article>
      </div>
    </section>

    <section v-if="myCafes.length">
      <h2 class="gp-section-title">کافه‌های تو</h2>
      <p class="gp-section-sub">آدم‌ها و قصه‌هایی که همراهشونی.</p>
      <div class="cafes-grid">
        <CafeCard v-for="cafe in myCafes" :key="cafe.id" :cafe="cafe" @assist="startAssist(cafe.id)" />
      </div>
      <div class="more-row">
        <Link :href="route('people.cafes.index')" class="gp-btn ghost">همه کافه‌های ما</Link>
      </div>
    </section>

    <section v-if="recentActivity.length" class="gp-card">
      <h2 class="gp-section-title">تازه‌ترین لحظه‌ها</h2>
      <p class="gp-section-sub">از دفتر قهوه‌ت.</p>
      <ul class="activity">
        <li v-for="entry in recentActivity" :key="entry.id">
          <span class="activity-mood">{{ moodEmoji(entry.mood) }}</span>
          <div>
            <strong>{{ entry.restaurant_title }}</strong>
            <span class="gp-pill muted">{{ entry.type_label }}</span>
            <p>{{ entry.happened }}</p>
          </div>
          <small>{{ faRelative(entry.created_at) }}</small>
        </li>
      </ul>
    </section>
  </div>
</template>

<script>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import PeopleLayout from '../../Layouts/PeopleLayout.vue';
import CafeCard from '../../components/people/CafeCard.vue';
import { useAppRoute } from '../../composables/useAppRoute';
import { faDate, faNumber, faRelative, initialsOf } from '../../utils/peopleFormat';

export default {
  name: 'PeopleHome',
  layout: PeopleLayout,
  components: { Link, CafeCard },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);

    const userName = computed(() => props.value?.auth?.user?.name || 'رفیق');
    const todayLabel = computed(() => new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
      weekday: 'long', day: 'numeric', month: 'long',
    }).format(new Date()));

    const statCards = computed(() => [
      { key: 'cafes', icon: '☕', value: props.value.stats?.cafesSupported ?? 0, label: 'کافه‌ای که همراهشونی' },
      { key: 'relationships', icon: '🤝', value: props.value.stats?.relationshipsBuilt ?? 0, label: 'رابطه ساخته‌شده' },
      { key: 'solved', icon: '💚', value: props.value.stats?.problemsSolved ?? 0, label: 'مسئله حل‌شده' },
      { key: 'feedback', icon: '❤️', value: props.value.stats?.positiveFeedback ?? 0, label: 'قدردانی و بازخورد خوب' },
    ]);

    const moodEmoji = (mood) => ({ great: '🤩', good: '😊', neutral: '😐', tough: '😓' }[mood] || '☕');
    const isOverdue = (date) => date && new Date(date) < new Date(new Date().toDateString());
    const startAssist = (restaurantId) => Inertia.post(route('people.assist.start', { restaurant: restaurantId }));

    return {
      route,
      userName,
      userInitials: computed(() => initialsOf(userName.value)),
      todayLabel,
      statCards,
      stats: computed(() => props.value.stats || {}),
      suggestions: computed(() => props.value.suggestions || []),
      followUps: computed(() => props.value.followUps || []),
      littleWins: computed(() => props.value.littleWins || []),
      recentActivity: computed(() => props.value.recentActivity || []),
      myCafes: computed(() => props.value.myCafes || []),
      level: computed(() => props.value.level || ''),
      recentBadges: computed(() => props.value.recentBadges || []),
      faNumber, faDate, faRelative, moodEmoji, isOverdue, startAssist,
    };
  },
};
</script>

<style scoped>
.people-home { display: flex; flex-direction: column; gap: 26px; }
.hero {
  display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap;
  background: linear-gradient(135deg, #FFF0F3, #FFE3EB);
  border: 1px solid var(--gp-border); border-radius: 26px; padding: 28px;
}
.hero-kicker { color: var(--gp-primary-dark); font-weight: 700; margin: 0 0 6px; font-size: 13px; }
.hero h1 { margin: 0; font-size: 32px; }
.hero-sub { margin: 8px 0 18px; color: #6B5560; font-size: 16px; }
.hero-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.hero-level {
  display: flex; flex-direction: column; align-items: center; gap: 8px;
  background: rgba(255,255,255,.75); border-radius: 20px; padding: 18px 22px; min-width: 170px;
}
.avatar.big { width: 58px; height: 58px; font-size: 20px; }
.hero-badges { display: flex; gap: 6px; font-size: 19px; }
.stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
.stat-card { display: flex; gap: 14px; align-items: center; padding: 18px; }
.stat-icon { font-size: 28px; }
.stat-card strong { font-size: 24px; }
.stat-card p { margin: 2px 0 0; color: var(--gp-muted); font-size: 12.5px; }
.home-grid { display: grid; grid-template-columns: 1.2fr .8fr; gap: 18px; align-items: start; }
.suggestions { display: flex; flex-direction: column; gap: 12px; }
.suggestion { background: var(--gp-soft); border-radius: 16px; padding: 16px; }
.suggestion p { margin: 0 0 12px; line-height: 1.9; font-size: 14px; }
.suggestion-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.gp-btn.small { padding: 8px 13px; font-size: 12.5px; }
.followups { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px; }
.followups li { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px dashed var(--gp-border); }
.followups li:last-child { border-bottom: 0; }
.followups p { margin: 3px 0 0; color: var(--gp-muted); font-size: 12.5px; line-height: 1.7; }
.wins-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
.win { background: #F2FBF6; border-radius: 16px; padding: 16px; }
.win p { margin: 6px 0; font-size: 13px; line-height: 1.8; color: #41534A; }
.win small { color: var(--gp-muted); }
.cafes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; }
.more-row { display: flex; justify-content: center; margin-top: 16px; }
.activity { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
.activity li { display: flex; gap: 12px; padding: 13px 0; border-bottom: 1px solid var(--gp-border); }
.activity li:last-child { border-bottom: 0; }
.activity-mood { font-size: 22px; }
.activity p { margin: 4px 0 0; font-size: 13px; color: #5C4A52; line-height: 1.8; }
.activity small { margin-inline-start: auto; color: var(--gp-muted); white-space: nowrap; }
.activity .gp-pill { margin-inline-start: 8px; }
@media (max-width: 900px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } .home-grid { grid-template-columns: 1fr; } }
@media (max-width: 520px) { .stats-grid { grid-template-columns: 1fr 1fr; } .hero h1 { font-size: 26px; } }
</style>
