<template>
  <div class="journey-page">
    <section class="journey-hero">
      <div>
        <h1>مسیر {{ userName }}</h1>
        <span v-if="level" class="journey-level">{{ level }}</span>
        <span class="earned-count">{{ faNumber(earnedCount) }} از {{ faNumber(badges.length) }} نشان</span>
      </div>
    </section>

    <section class="journey-section stats-section">
      <h2 class="section-title">آمار</h2>
      <div class="stats-grid">
        <div v-for="stat in statCards" :key="stat.key" class="stat-card" :class="`stat-${stat.key}`">
          <i class="stat-icon" :class="stat.icon" aria-hidden="true"></i>
          <div><strong>{{ faNumber(stat.value) }}</strong><p>{{ stat.label }}</p></div>
        </div>
      </div>
    </section>

    <section class="journey-section">
      <h2 class="section-title">نشان‌ها</h2>
      <div class="badges-grid">
        <article
          v-for="badge in badges"
          :key="badge.key"
          class="badge-row"
          :class="[`badge--${badge.key}`, { earned: badge.earned }]"
        >
          <i class="badge-icon" :class="badgeIcon(badge.key)" aria-hidden="true"></i>
          <strong>{{ badge.title }}</strong>
          <span class="badge-state">{{ badge.earned ? 'گرفته‌شده' : 'در مسیر' }}</span>
        </article>
      </div>
    </section>

    <div class="journey-grid">
      <section class="journey-section">
        <h2 class="section-title">قدردانی</h2>
        <ul v-if="recognition.length" class="recognition">
          <li v-for="post in recognition" :key="post.id">
            <div>
              <strong>{{ post.author_name }}</strong>
              <p>{{ post.body }}</p>
              <small>{{ faRelative(post.created_at) }}</small>
            </div>
          </li>
        </ul>
        <p v-else class="empty-state">هنوز قدردانی‌ای نیست.</p>
      </section>

      <section class="journey-section">
        <h2 class="section-title">حل‌شده‌ها</h2>
        <ul v-if="littleWins.length" class="wins">
          <li v-for="win in littleWins" :key="win.id">
            <strong>{{ win.restaurant_title }}</strong>
            <p>{{ win.solved_text || win.happened }}</p>
            <small>{{ faRelative(win.created_at) }}</small>
          </li>
        </ul>
        <p v-else class="empty-state">هنوز موردی نیست.</p>
      </section>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import { faNumber, faRelative } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleJourney',
  layout: PeopleLayout,
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const userName = computed(() => props.value?.auth?.user?.name || 'رفیق');

    const statCards = computed(() => [
      { key: 'cafes', icon: 'bx bx-coffee', value: props.value.stats?.cafesSupported ?? 0, label: 'مجموعه' },
      { key: 'relationships', icon: 'bx bx-group', value: props.value.stats?.relationshipsBuilt ?? 0, label: 'رابطه' },
      { key: 'solved', icon: 'bx bx-check-circle', value: props.value.stats?.problemsSolved ?? 0, label: 'حل مسئله' },
      { key: 'feedback', icon: 'bx bx-heart', value: props.value.stats?.positiveFeedback ?? 0, label: 'قدردانی‌ها' },
    ]);
    const badgeIcons = {
      coffee_friend: 'bx bx-coffee',
      problem_solver: 'bx bx-check-circle',
      culture_builder: 'bx bx-book-heart',
      community_hero: 'bx bx-star',
      product_friend: 'bx bx-compass',
    };

    return {
      userName,
      statCards,
      badges: computed(() => props.value.badges || []),
      earnedCount: computed(() => props.value.earnedCount || 0),
      level: computed(() => props.value.level || ''),
      badgeIcon: (key) => badgeIcons[key] || 'bx bx-award',
      recognition: computed(() => props.value.recognition || []),
      littleWins: computed(() => props.value.littleWins || []),
      faNumber, faRelative,
    };
  },
};
</script>

<style scoped>
.journey-page {
  --stat-cafes: #B96822;
  --stat-relationships: #8154A6;
  --stat-solved: #23845E;
  --stat-feedback: #D92F58;
  --badge-coffee: #B96822;
  --badge-solver: #23845E;
  --badge-culture: #538A43;
  --badge-community: #8154A6;
  --badge-product: #3174B9;
  display: flex;
  flex-direction: column;
  gap: 36px;
}
.people-shell[data-theme='dark'] .journey-page {
  --stat-cafes: #E6A15D;
  --stat-relationships: #C29BE0;
  --stat-solved: #62C99B;
  --stat-feedback: #F47895;
  --badge-coffee: #E6A15D;
  --badge-solver: #62C99B;
  --badge-culture: #9DCF84;
  --badge-community: #C29BE0;
  --badge-product: #8DBEF0;
}
.journey-hero {
  padding: 8px 0 26px;
  border-bottom: 1px solid var(--gp-border);
}
.journey-hero h1 { margin: 0 0 8px; font-size: clamp(22px, 2.5vw, 28px); }
.journey-level, .earned-count { color: var(--gp-muted); font-size: 13px; }
.journey-level { font-weight: 700; }
.journey-level::after { content: '·'; margin: 0 8px; color: var(--gp-border); }
.section-title {
  display: flex;
  align-items: center;
  gap: 10px;
  margin: 0 0 14px;
  font-size: 17px;
  font-weight: 750;
}
.section-title::before {
  content: '';
  width: 4px;
  height: 19px;
  border-radius: 12px;
  background: var(--gp-primary);
}
.stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); }
.stat-card { display: flex; align-items: center; gap: 12px; min-width: 0; padding: 4px 20px; }
.stat-card:first-child { padding-inline-start: 0; }
.stat-card + .stat-card { border-inline-start: 1px solid var(--gp-border); }
.stat-icon { color: var(--item-color, var(--gp-primary)); font-size: 21px; }
.stat-card strong { color: var(--item-color, var(--gp-text)); font-size: 23px; line-height: 1.2; }
.stat-card p { margin: 3px 0 0; color: var(--gp-muted); font-size: 12px; }
.stat-cafes { --item-color: var(--stat-cafes); }
.stat-relationships { --item-color: var(--stat-relationships); }
.stat-solved { --item-color: var(--stat-solved); }
.stat-feedback { --item-color: var(--stat-feedback); }
.journey-section { min-width: 0; }
.badges-grid { display: grid; grid-template-columns: 1fr; }
.badge-row {
  --item-color: var(--gp-primary);
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
  padding: 13px 0;
  border-bottom: 1px solid var(--gp-border);
}
.badge--coffee_friend { --item-color: var(--badge-coffee); }
.badge--problem_solver { --item-color: var(--badge-solver); }
.badge--culture_builder { --item-color: var(--badge-culture); }
.badge--community_hero { --item-color: var(--badge-community); }
.badge--product_friend { --item-color: var(--badge-product); }
.badge-row strong { flex: 1; font-size: 14px; }
.badge-icon {
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: color-mix(in srgb, var(--item-color) 14%, transparent);
  color: var(--item-color);
  font-size: 19px;
}
.badge-state { color: var(--gp-muted); font-size: 12px; white-space: nowrap; }
.badge-row.earned .badge-state { color: var(--gp-green); }
.journey-grid { display: flex; flex-direction: column; gap: 36px; }
.recognition, .wins { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
.recognition li {
  padding: 14px 14px 14px 0;
  border-inline-start: 3px solid var(--stat-feedback);
  border-bottom: 1px solid var(--gp-border);
}
.recognition li:last-child, .wins li:last-child { border-bottom: 0; }
.recognition p, .wins p { margin: 5px 0; font-size: 13px; line-height: 1.8; overflow-wrap: anywhere; }
.recognition small, .wins small { color: var(--gp-muted); font-size: 11px; }
.recognition strong { color: var(--stat-feedback); }
.wins li { padding: 14px 14px 14px 0; border-inline-start: 3px solid var(--stat-solved); border-bottom: 1px solid var(--gp-border); }
.wins strong { color: var(--stat-solved); }
.empty-state { margin: 0; padding: 10px 0; color: var(--gp-muted); font-size: 13px; }

@media (max-width: 1000px) {
  .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .stat-card { padding: 14px 8px; }
  .stat-card:first-child { padding-inline-start: 8px; }
  .stat-card:nth-child(odd) { border-inline-start: 0; }
  .stat-card:nth-child(n + 3) { border-top: 1px solid var(--gp-border); }
  .journey-grid { gap: 30px; }
}
@media (max-width: 560px) {
  .journey-page { gap: 26px; }
  .journey-hero { padding-bottom: 20px; }
  .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .stat-card { gap: 8px; }
  .stat-card strong { font-size: 20px; }
  .badges-grid { grid-template-columns: 1fr; }
  .journey-grid { gap: 26px; }
}
</style>
