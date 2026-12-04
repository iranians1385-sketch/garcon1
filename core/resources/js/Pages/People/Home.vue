<template>
  <div class="people-home">
    <section class="hero">
      <div class="hero-text">
        <p class="hero-kicker">{{ todayLabel }}</p>
        <h1>سلام، رفیق</h1>
        <p class="hero-sub">برای همراهی با مجموعه‌ها از اینجا شروع کن.</p>
        <div class="hero-actions">
          <Link :href="route('people.journal.index')" class="gp-btn"><i class="bx bx-book-heart"></i> ثبت خاطره</Link>
          <Link :href="route('people.assist.index')" class="gp-btn ghost"><i class="bx bx-coffee"></i> کمک به مجموعه</Link>
        </div>
      </div>
    </section>

    <section class="stats-grid">
      <div v-for="stat in statCards" :key="stat.key" class="gp-card stat-card">
        <i class="stat-icon" :class="stat.icon" aria-hidden="true"></i>
        <div>
          <strong>{{ faNumber(stat.value) }}</strong>
          <p>{{ stat.label }}</p>
        </div>
      </div>
    </section>

    <div class="home-grid">
      <section class="home-panel home-panel--suggestions">
        <h2 class="gp-section-title"><i class="bx bx-bulb" aria-hidden="true"></i> پیشنهادها</h2>
        <div v-if="suggestions.length" class="suggestions">
          <article v-for="suggestion in suggestions" :key="suggestion.restaurant_id" class="suggestion">
            <p>{{ suggestion.text }}</p>
            <div class="suggestion-actions">
              <Link :href="route('people.cafes.show', { restaurant: suggestion.restaurant_id })" class="gp-btn ghost small">نمایش مجموعه</Link>
              <button type="button" class="gp-btn small" @click="startAssist(suggestion.restaurant_id)">شروع همراهی</button>
            </div>
          </article>
        </div>
        <div v-else class="gp-empty">
          <div class="gp-empty-icon"><i class="bx bx-bulb"></i></div>
          <p>هنوز مجموعه‌ای بهت سپرده نشده.</p>
        </div>
      </section>

      <section class="home-panel home-panel--followups">
        <h2 class="gp-section-title"><i class="bx bx-time-five" aria-hidden="true"></i> پیگیری‌های پیش رو</h2>
        <p class="gp-section-sub">قول‌های کوچیکی که به مجموعه‌ها دادی.</p>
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
          <div class="gp-empty-icon"><i class="bx bx-check-circle"></i></div>
          <p>پیگیری بازی نداری.</p>
        </div>
      </section>
    </div>

    <section v-if="littleWins.length" class="home-panel home-panel--wins wins">
      <h2 class="gp-section-title"><i class="bx bx-check-circle" aria-hidden="true"></i> مسئله‌های حل‌شده</h2>
      <div class="wins-grid">
        <article v-for="win in littleWins" :key="win.id" class="win">
          <strong>{{ win.restaurant_title }}</strong>
          <p>{{ win.solved_text || win.happened }}</p>
          <small>{{ faRelative(win.created_at) }}</small>
        </article>
      </div>
    </section>

    <section v-if="recentActivity.length" class="home-panel home-panel--activity">
      <h2 class="gp-section-title"><i class="bx bx-history" aria-hidden="true"></i> فعالیت‌های اخیر</h2>
      <ul class="activity">
        <li v-for="entry in recentActivity" :key="entry.id">
          <i class="activity-mood" :class="moodIcon(entry.mood)" aria-hidden="true"></i>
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
import { useAppRoute } from '../../composables/useAppRoute';
import { faDate, faNumber, faRelative } from '../../utils/peopleFormat';

export default {
  name: 'PeopleHome',
  layout: PeopleLayout,
  components: { Link },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);

    const todayLabel = computed(() => new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
      weekday: 'long', day: 'numeric', month: 'long',
    }).format(new Date()));

    const statCards = computed(() => [
      { key: 'cafes', icon: 'bx bx-coffee', value: props.value.stats?.cafesSupported ?? 0, label: 'مجموعه‌های همراهی‌شده' },
      { key: 'relationships', icon: 'bx bx-group', value: props.value.stats?.relationshipsBuilt ?? 0, label: 'رابطه‌های ساخته‌شده' },
      { key: 'solved', icon: 'bx bx-check-circle', value: props.value.stats?.problemsSolved ?? 0, label: 'مسئله‌های حل‌شده' },
      { key: 'feedback', icon: 'bx bx-heart', value: props.value.stats?.positiveFeedback ?? 0, label: 'قدردانی‌ها' },
    ]);

    const moodIcon = (mood) => ({
      great: 'bx bx-happy-heart-eyes',
      good: 'bx bx-smile',
      neutral: 'bx bx-meh',
      tough: 'bx bx-sad',
    }[mood] || 'bx bx-coffee');
    const isOverdue = (date) => date && new Date(date) < new Date(new Date().toDateString());
    const startAssist = (restaurantId) => Inertia.post(route('people.assist.start', { restaurant: restaurantId }));

    return {
      route,
      todayLabel,
      statCards,
      stats: computed(() => props.value.stats || {}),
      suggestions: computed(() => props.value.suggestions || []),
      followUps: computed(() => props.value.followUps || []),
      littleWins: computed(() => props.value.littleWins || []),
      recentActivity: computed(() => props.value.recentActivity || []),
      faNumber, faDate, faRelative, moodIcon,
      isOverdue, startAssist,
    };
  },
};
</script>

<style scoped>
.people-home { display: flex; flex-direction: column; gap: 28px; min-width: 0; }
.hero {
  display: block;
  background: transparent; border: 0; border-bottom: 1px solid var(--gp-border);
  border-radius: 12px; padding: 6px 0 18px;
}
.hero-kicker { color: var(--gp-primary-dark); font-weight: 700; margin: 0 0 4px; font-size: 12px; }
.hero-kicker::before {
  content: ''; display: inline-block; width: 7px; height: 7px; margin-inline-end: 7px;
  border-radius: 50%; background: var(--gp-primary); vertical-align: 1px;
}
.hero h1 { margin: 0; font-size: 30px; letter-spacing: -.03em; }
.hero-sub { margin: 4px 0 13px; color: var(--gp-muted); font-size: 14px; }
.hero-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.hero-actions .gp-btn { padding: 9px 14px; font-size: 13px; }
.people-shell[data-theme='dark'] .people-home .hero { background: transparent; }
.stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.stat-card { display: flex; gap: 10px; align-items: center; min-width: 0; padding: 12px 14px; }
.stat-icon {
  display: grid; place-items: center; flex: 0 0 36px; width: 36px; height: 36px;
  border-radius: 12px; background: var(--gp-soft); color: var(--gp-primary); font-size: 20px;
}
.stat-card > div { min-width: 0; }
.stat-card strong { font-size: 21px; line-height: 1.2; }
.stat-card p { margin: 3px 0 0; color: var(--gp-muted); font-size: 11.5px; line-height: 1.45; }
.home-grid { display: grid; grid-template-columns: 1fr; gap: 24px; align-items: start; }
.home-panel {
  --section-accent: var(--gp-primary);
  --section-tint: var(--gp-soft);
  min-width: 0; border-top: 1px solid var(--gp-border); padding-top: 20px;
}
.home-panel--followups { --section-accent: var(--gp-amber); --section-tint: color-mix(in srgb, var(--gp-amber) 14%, transparent); }
.home-panel--wins { --section-accent: var(--gp-green); --section-tint: color-mix(in srgb, var(--gp-green) 14%, transparent); }
.home-panel--activity { --section-accent: #536FBD; --section-tint: rgba(83, 111, 189, .12); }
.home-panel .gp-section-title { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
.home-panel .gp-section-title i {
  display: grid; place-items: center; flex: 0 0 34px; width: 34px; height: 34px;
  border-radius: 12px; background: var(--section-tint); color: var(--section-accent); font-size: 19px;
}
.home-panel .gp-empty { display: flex; align-items: center; gap: 10px; padding: 18px 0; text-align: start; }
.home-panel .gp-empty .gp-empty-icon { display: block; margin: 0; color: var(--gp-primary); font-size: 22px; }
.home-panel .gp-empty p { margin: 0; }
.suggestions { display: flex; flex-direction: column; gap: 9px; }
.suggestion,
.win,
.activity li {
  min-width: 0; border: 1px solid color-mix(in srgb, var(--section-accent) 18%, var(--gp-border));
  border-inline-start: 3px solid var(--section-accent); border-radius: 12px;
  background: color-mix(in srgb, var(--section-accent) 7%, var(--gp-surface));
  padding: 12px 14px; transition: background-color .18s ease, transform .18s ease;
}
.suggestion:hover,
.win:hover,
.activity li:hover { transform: translateY(-1px); background: color-mix(in srgb, var(--section-accent) 11%, var(--gp-surface)); }
.suggestion p { margin: 0 0 10px; line-height: 1.8; font-size: 14px; }
.suggestion-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.gp-btn.small { padding: 8px 13px; font-size: 12.5px; }
.followups { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 9px; }
.followups li {
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
  min-width: 0; padding: 12px 14px; border: 1px solid color-mix(in srgb, var(--section-accent) 18%, var(--gp-border));
  border-inline-start: 3px solid var(--section-accent); border-radius: 12px;
  background: color-mix(in srgb, var(--section-accent) 7%, var(--gp-surface));
  transition: background-color .18s ease, transform .18s ease;
}
.followups li:hover { transform: translateY(-1px); background: color-mix(in srgb, var(--section-accent) 11%, var(--gp-surface)); }
.followups li > div { min-width: 0; }
.followups li .gp-pill { flex: 0 0 auto; white-space: nowrap; }
.followups p { margin: 3px 0 0; color: var(--gp-muted); font-size: 12.5px; line-height: 1.7; }
.wins-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 9px; }
.win p { margin: 5px 0; font-size: 13px; line-height: 1.8; color: var(--gp-muted); }
.win small { color: var(--gp-muted); }
.activity { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 9px; }
.activity li { display: flex; align-items: center; gap: 12px; }
.activity li > div { min-width: 0; flex: 1; }
.activity-mood { color: var(--gp-primary); font-size: 22px; flex: 0 0 22px; }
.activity p { margin: 4px 0 0; font-size: 13px; color: var(--gp-muted); line-height: 1.8; }
.activity small { margin-inline-start: auto; color: var(--gp-muted); white-space: nowrap; }
.activity .gp-pill { margin-inline-start: 8px; }
@media (max-width: 900px) {
  .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 440px) {
  .stats-grid { gap: 8px; }
  .stat-card { gap: 8px; padding: 10px; }
  .stat-icon { flex-basis: 32px; width: 32px; height: 32px; font-size: 18px; border-radius: 12px; }
  .stat-card strong { font-size: 19px; }
}
@media (max-width: 520px) { .hero h1 { font-size: 26px; } }
</style>
