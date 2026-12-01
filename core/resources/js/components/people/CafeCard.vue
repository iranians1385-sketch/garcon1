<template>
  <article class="cafe-card">
    <div class="cafe-cover">
      <img v-if="cafe.cover_url" :src="cafe.cover_url" :alt="cafe.title" />
      <div v-else class="cafe-cover-fallback"><i class="bx bx-coffee"></i></div>
      <span class="gp-pill cafe-health" :class="cafe.health.tone">{{ cafe.health.label }}</span>
    </div>
    <div class="cafe-body">
      <div class="cafe-head">
        <img v-if="cafe.logo_url" class="cafe-logo" :src="cafe.logo_url" :alt="cafe.title" />
        <span v-else class="avatar">{{ initialsOf(cafe.title) }}</span>
        <div>
          <h3>{{ cafe.title }}</h3>
          <p v-if="cafe.address" class="cafe-address"><i class="bx bx-map"></i> {{ cafe.address }}</p>
        </div>
      </div>
      <p class="cafe-reason">{{ cafe.health.reason }}</p>
      <div class="cafe-meta">
        <span><i class="bx bx-time"></i> آخرین دیدار: {{ faRelative(cafe.last_interaction_at) }}</span>
        <span class="gp-pill muted">{{ cafe.relationship_label }}</span>
      </div>
      <div class="cafe-actions">
        <Link :href="showUrl" class="gp-btn ghost">قصه این کافه</Link>
        <button type="button" class="gp-btn" @click="$emit('assist', cafe)">کمک به این کافه ☕</button>
      </div>
    </div>
  </article>
</template>

<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { faRelative, initialsOf } from '../../utils/peopleFormat';

const props = defineProps({ cafe: { type: Object, required: true } });
defineEmits(['assist']);

const page = usePage();
const route = useAppRoute(() => page.props.value);
const showUrl = computed(() => route('people.cafes.show', { restaurant: props.cafe.id }));
</script>

<style scoped>
.cafe-card {
  background: var(--gp-surface); border: 1px solid var(--gp-border);
  border-radius: var(--gp-radius); overflow: hidden; box-shadow: var(--gp-shadow);
  display: flex; flex-direction: column;
  transition: transform .2s ease, box-shadow .2s ease;
}
.cafe-card:hover { transform: translateY(-3px); }
.cafe-cover { position: relative; height: 130px; background: var(--gp-soft); }
.cafe-cover img { width: 100%; height: 100%; object-fit: cover; display: block; }
.cafe-cover-fallback { height: 100%; display: grid; place-items: center; font-size: 44px; color: var(--gp-primary); }
.cafe-health { position: absolute; top: 12px; inset-inline-start: 12px; background: rgba(255,255,255,.94); }
.cafe-body { padding: 16px 18px 18px; display: flex; flex-direction: column; gap: 10px; flex: 1; }
.cafe-head { display: flex; gap: 12px; align-items: center; }
.cafe-head h3 { margin: 0; font-size: 17px; }
.cafe-logo { width: 42px; height: 42px; border-radius: 12px; object-fit: cover; }
.cafe-address { margin: 2px 0 0; color: var(--gp-muted); font-size: 12px; }
.cafe-reason { margin: 0; color: #5C4A52; font-size: 13px; line-height: 1.8; }
.cafe-meta { display: flex; justify-content: space-between; align-items: center; gap: 8px; font-size: 12px; color: var(--gp-muted); }
.cafe-actions { margin-top: auto; display: flex; gap: 8px; flex-wrap: wrap; }
.cafe-actions .gp-btn { padding: 9px 14px; font-size: 13px; }
</style>
