<template>
  <div>
    <header class="page-head">
      <div>
        <h1>کافه‌های ما ☕</h1>
        <p>آدم‌ها و قصه‌هایی که همراهشونی — نه «مشتری»، نه «پرونده».</p>
      </div>
      <form class="search" @submit.prevent="applyFilters">
        <input v-model="search" class="gp-input" placeholder="جست‌وجوی کافه…" />
        <button type="submit" class="gp-btn ghost">بگرد</button>
      </form>
    </header>

    <div class="filters" role="tablist">
      <button v-for="item in filters" :key="item.key" type="button"
        class="gp-chip" :class="{ selected: filter === item.key }" @click="setFilter(item.key)">
        {{ item.label }}
      </button>
    </div>

    <div v-if="cafes.length" class="cafes-grid">
      <CafeCard v-for="cafe in cafes" :key="cafe.id" :cafe="cafe" @assist="startAssist(cafe.id)" />
    </div>
    <div v-else class="gp-card gp-empty">
      <div class="gp-empty-icon">🌱</div>
      <h3>اینجا هنوز خالیه</h3>
      <p v-if="search">کافه‌ای با این اسم پیدا نشد. یه جست‌وجوی دیگه امتحان کن.</p>
      <p v-else>در این دسته کافه‌ای نیست. شاید فیلتر دیگه‌ای قصه‌های بیشتری داشته باشه.</p>
    </div>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import PeopleLayout from '../../../Layouts/PeopleLayout.vue';
import CafeCard from '../../../components/people/CafeCard.vue';
import { useAppRoute } from '../../../composables/useAppRoute';

export default {
  name: 'PeopleCafesIndex',
  layout: PeopleLayout,
  components: { CafeCard },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);

    const filter = computed(() => props.value.filter || 'all');
    const search = ref(props.value.search || '');

    const filters = [
      { key: 'all', label: 'همه کافه‌ها' },
      { key: 'active', label: 'رابطه‌های فعال' },
      { key: 'attention', label: 'نیازمند توجه' },
      { key: 'recent', label: 'تازه سر زدیم' },
      { key: 'new', label: 'همکارهای تازه' },
      { key: 'inactive', label: 'رابطه‌های خوابیده' },
    ];

    const visit = (params) => Inertia.get(route('people.cafes.index'), params, { preserveState: true, preserveScroll: true });
    const setFilter = (key) => visit({ filter: key, q: search.value || undefined });
    const applyFilters = () => visit({ filter: filter.value, q: search.value || undefined });
    const startAssist = (restaurantId) => Inertia.post(route('people.assist.start', { restaurant: restaurantId }));

    return {
      cafes: computed(() => props.value.cafes || []),
      filter, search, filters, setFilter, applyFilters, startAssist,
    };
  },
};
</script>

<style scoped>
.page-head { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 18px; }
.page-head h1 { margin: 0 0 6px; font-size: 27px; }
.page-head p { margin: 0; color: var(--gp-muted); }
.search { display: flex; gap: 8px; min-width: min(340px, 100%); }
.filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
.cafes-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 16px; }
</style>
