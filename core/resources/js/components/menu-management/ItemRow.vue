<template>
  <div class="item-row" :class="{ 'is-inactive': !item.active }">
    <div class="item-row__main">
      <img v-if="item.image" :src="item.image" :alt="item.name" class="item-row__img" />
      <div v-else class="item-row__img is-placeholder"><i class="bx bx-dish"></i></div>
      <div class="item-row__copy">
        <strong>{{ item.name }}</strong>
        <span v-if="item.description" class="item-row__desc">{{ item.description }}</span>
        <div class="item-row__meta">
          <span>{{ formatPrice(item.price) }}</span>
          <span v-if="!item.active" class="badge badge--mute">مخفی</span>
          <span v-if="item.suggested" class="badge badge--star">پیشنهادی</span>
        </div>
      </div>
    </div>
    <ItemActionsMenu
      :item="item"
      @edit="$emit('edit', item)"
      @duplicate="$emit('duplicate', item)"
      @toggle="$emit('toggle', item)"
      @move="$emit('move', item)"
      @extras="$emit('extras', item)"
      @delete="$emit('delete', item)"
    />
  </div>
</template>

<script setup>
import ItemActionsMenu from './ItemActionsMenu.vue';

defineProps({
  item: { type: Object, required: true },
  formatPrice: { type: Function, required: true },
});

defineEmits(['edit', 'duplicate', 'toggle', 'move', 'extras', 'delete']);
</script>

<style scoped>
.item-row {
  display: flex; align-items: center; justify-content: space-between; gap: .75rem;
  padding: .65rem .75rem; border-radius: 10px; background: #f8fafc;
  border: 1px solid #e2e8f0;
}
.item-row.is-inactive { opacity: .65; }
.item-row__main { display: flex; align-items: center; gap: .65rem; min-width: 0; flex: 1; }
.item-row__img {
  width: 48px; height: 48px; border-radius: 10px; object-fit: cover; flex-shrink: 0;
}
.item-row__img.is-placeholder {
  display: grid; place-items: center; background: #e2e8f0; color: #64748b;
}
.item-row__copy { min-width: 0; }
.item-row__copy strong { display: block; font-size: .95rem; }
.item-row__desc {
  display: block; font-size: .8rem; color: #64748b;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.item-row__meta { display: flex; gap: .4rem; flex-wrap: wrap; margin-top: .2rem; font-size: .82rem; color: #334155; }
.badge { padding: .1rem .45rem; border-radius: 10px; font-size: .72rem; font-weight: 700; }
.badge--mute { background: #f1f5f9; color: #64748b; }
.badge--star { background: #fef3c7; color: #b45309; }
</style>
