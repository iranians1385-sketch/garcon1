<template>
  <div class="empty-state">
    <div class="empty-state__icon"><i class="bx bx-food-menu"></i></div>
    <h3>{{ title }}</h3>
    <p>{{ description }}</p>
    <button type="button" class="empty-state__btn" @click="$emit('action')">
      <i class="bx bx-plus"></i>
      {{ actionLabel }}
    </button>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, default: 'منوی شما خالی است' },
  description: { type: String, default: 'اولین دسته را بسازید و آیتم اضافه کنید.' },
  actionLabel: { type: String, default: 'افزودن دسته' },
});

defineEmits(['action']);
</script>

<style scoped>
.empty-state {
  text-align: center;
  padding: 2rem 1.25rem;
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  border: 1px dashed var(--panel-border, #dbe5f2);
}

.empty-state__icon {
  width: 56px;
  height: 56px;
  margin: 0 auto 0.85rem;
  border-radius: 10px;
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  display: grid;
  place-items: center;
  font-size: 1.6rem;
  color: var(--brand-500, #e32652);
}

.empty-state h3 {
  margin: 0 0 0.35rem;
  font-size: 1rem;
  color: var(--text-main, #0f172a);
}

.empty-state p {
  margin: 0 0 1rem;
  font-size: 0.84rem;
  color: var(--text-muted, #64748b);
  line-height: 1.55;
}

.empty-state__btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.6rem 1rem;
  border: none;
  border-radius: 10px;
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  font-weight: 800;
  font-size: 0.82rem;
  cursor: pointer;
}
</style>
