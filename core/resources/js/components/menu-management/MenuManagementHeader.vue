<template>
  <section class="menu-hero">
    <button type="button" class="menu-hero__back" aria-label="بازگشت" @click="$emit('back')">
      <i class="bx bx-chevron-right"></i>
    </button>

    <div class="menu-hero__copy">
      <p class="menu-hero__chip">مدیریت منو</p>
      <h1>{{ restaurant.title }}</h1>
      <p v-if="metaLine" class="menu-hero__meta">{{ metaLine }}</p>
    </div>

    <button type="button" class="menu-hero__add" @click="$emit('add-category')">
      <i class="bx bx-plus"></i>
      <span>{{ categoryLabel }}</span>
    </button>
  </section>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  restaurant: { type: Object, required: true },
  categoryLabel: { type: String, default: 'افزودن دسته' },
  categoryWord: { type: String, default: 'دسته' },
  stats: {
    type: Object,
    default: () => ({ total: 0, active: 0, suggested: 0, categories: 0 }),
  },
});

defineEmits(['add-category', 'back']);

const metaLine = computed(() => {
  const s = props.stats;
  if (!s.categories && !s.total) return '';
  const parts = [];
  if (s.categories) parts.push(`${s.categories} ${props.categoryWord}`);
  if (s.total) parts.push(`${s.total} آیتم`);
  if (s.active && s.active !== s.total) parts.push(`${s.active} فعال`);
  return parts.join(' · ');
});
</script>

<style scoped>
.menu-hero {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 0.85rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #dbe5f2);
  background:
    radial-gradient(circle at 85% 20%, color-mix(in srgb, var(--brand-500, #e32652) 12%, transparent), transparent 38%),
    radial-gradient(circle at 10% 90%, rgba(201, 31, 71, 0.08), transparent 45%),
    var(--panel-bg, #fff);
}

.menu-hero__back {
  width: 36px;
  height: 36px;
  flex-shrink: 0;
  border: 1px solid var(--panel-border, #dbe5f2);
  border-radius: 10px;
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-muted, #64748b);
  cursor: pointer;
  display: grid;
  place-items: center;
  font-size: 1.25rem;
  transition: border-color 0.15s ease, color 0.15s ease;
}

.menu-hero__back:hover {
  border-color: var(--brand-500, #e32652);
  color: var(--brand-500, #e32652);
}

.menu-hero__copy {
  flex: 1;
  min-width: 0;
}

.menu-hero__chip {
  margin: 0 0 0.2rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  border-radius: 8px;
  padding: 0.12rem 0.5rem;
  display: inline-block;
}

.menu-hero h1 {
  margin: 0;
  font-size: clamp(0.95rem, 2.2vw, 1.15rem);
  font-weight: 800;
  color: var(--text-main, #0f172a);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.menu-hero__meta {
  margin: 0.2rem 0 0;
  font-size: 0.74rem;
  color: var(--text-muted, #64748b);
  line-height: 1.4;
}

.menu-hero__add {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  flex-shrink: 0;
  padding: 0.55rem 0.85rem;
  border: none;
  border-radius: 10px;
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  font-weight: 800;
  font-size: 0.78rem;
  cursor: pointer;
  white-space: nowrap;
  box-shadow: 0 4px 14px rgba(201, 31, 71, 0.22);
}

.menu-hero__add i { font-size: 1rem; }

@media (max-width: 640px) {
  .menu-hero {
    flex-wrap: wrap;
    align-items: flex-start;
  }

  .menu-hero__copy {
    order: 2;
    flex: 1 1 calc(100% - 48px);
  }

  .menu-hero__add {
    order: 3;
    width: 100%;
    justify-content: center;
    margin-top: 0.15rem;
  }

  .menu-hero__add span { display: inline; }
}
</style>
