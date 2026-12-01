<template>
  <div class="type-cards">
    <button
      v-for="type in businessTypes"
      :key="type.value"
      type="button"
      class="type-card"
      :class="{ 'is-selected': modelValue === type.value }"
      @click="$emit('update:modelValue', type.value)"
    >
      <span class="type-icon">
        <i :class="iconFor(type.value)"></i>
      </span>
      <span class="type-copy">
        <strong>{{ type.label }}</strong>
        <small>{{ type.description }}</small>
      </span>
      <span class="type-check">
        <i class="bx bx-check"></i>
      </span>
    </button>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: String, default: '' },
  businessTypes: { type: Array, default: () => [] },
});

defineEmits(['update:modelValue']);

const iconFor = (value) => {
  const icons = {
    cafe: 'bx bx-coffee',
    restaurant: 'bx bx-food-menu',
    cafe_restaurant: 'bx bx-restaurant',
    food_court: 'bx bx-store',
  };
  return icons[value] || 'bx bx-store-alt';
};
</script>

<style scoped>
.type-cards {
  display: grid;
  gap: 0.65rem;
}

.type-card {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  width: 100%;
  padding: 0.85rem 1rem;
  border: 2px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  text-align: right;
  cursor: pointer;
  transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.15s ease;
}

.type-card:hover {
  transform: translateY(-1px);
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
}

.type-card.is-selected {
  border-color: #e83d64;
  background: linear-gradient(135deg, rgba(201, 31, 71, 0.06), rgba(168, 26, 60, 0.04));
  box-shadow: 0 8px 24px rgba(201, 31, 71, 0.12);
}

.type-icon {
  width: 42px;
  height: 42px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: var(--nav-hover, #f1f5f9);
  color: #e83d64;
  font-size: 1.25rem;
}

.type-card.is-selected .type-icon {
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
}

.type-copy {
  display: grid;
  gap: 0.2rem;
  flex: 1;
  min-width: 0;
}

.type-copy strong {
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
}

.type-copy small {
  font-size: 0.78rem;
  line-height: 1.55;
  color: var(--text-muted, #64748b);
}

.type-check {
  width: 22px;
  height: 22px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 50%;
  border: 2px solid var(--panel-border, #cbd5e1);
  color: transparent;
  font-size: 0.85rem;
  transition: all 0.18s ease;
}

.type-card.is-selected .type-check {
  border-color: #e83d64;
  background: #e83d64;
  color: #fff;
}
</style>
