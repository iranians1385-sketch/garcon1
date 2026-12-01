<template>
  <div
    class="menu-item"
    :class="{
      'is-inactive': !item.active,
      'is-suggested': item.suggested,
      'is-drag-over': dragOver,
      'is-nested': nested,
    }"
    data-drag-target="menu"
    :data-parent-id="parentId"
    :data-menu-id="item.id"
    @dragover.prevent
    @drop="$emit('drop', item.id)"
  >
    <button
      v-if="!dragDisabled"
      type="button"
      class="drag-handle"
      draggable="true"
      aria-label="جابجایی"
      @click.stop
      @dragstart.stop="$emit('drag-start', item.id)"
      @pointerdown.stop.prevent="$emit('pointer-drag', $event)"
    >
      <i></i><i></i><i></i>
    </button>

    <div class="menu-item__main" @click="$emit('edit', item)">
      <div class="menu-item__media">
        <img v-if="item.image" :src="item.image" :alt="item.name" />
        <i v-else class="bx bx-dish"></i>
      </div>
      <div class="menu-item__copy">
        <div class="menu-item__title">
          <strong>{{ item.name }}</strong>
          <span v-if="item.suggested" class="badge badge--star" :title="item.suggestion_title || 'پیشنهادی'"><i class="bx bxs-star"></i>{{ item.suggestion_title || 'ویژه' }}</span>
          <span v-if="!item.active" class="badge badge--mute">مخفی</span>
        </div>
        <p v-if="item.description" class="menu-item__desc">{{ item.description }}</p>
        <span class="menu-item__price">{{ formatPrice(item.price) }}</span>
      </div>
    </div>

    <div class="menu-item__actions">
      <button
        type="button"
        class="act"
        :class="{ 'is-on': item.active }"
        :title="item.active ? 'مخفی' : 'نمایش'"
        @click.stop="$emit('toggle', item)"
      >
        <i :class="item.active ? 'bx bx-show' : 'bx bx-hide'"></i>
      </button>
      <button type="button" class="act act--extras" title="تنوع" @click.stop="$emit('extras', item)">
        <i class="bx bx-layer"></i>
      </button>
      <button type="button" class="act" title="ویرایش" @click.stop="$emit('edit', item)">
        <i class="bx bx-edit-alt"></i>
      </button>
      <button type="button" class="act act--danger" title="حذف" @click.stop="$emit('delete', item)">
        <i class="bx bx-trash"></i>
      </button>
    </div>
  </div>
</template>

<script setup>
defineProps({
  item: { type: Object, required: true },
  parentId: { type: [String, Number], required: true },
  formatPrice: { type: Function, required: true },
  dragDisabled: { type: Boolean, default: false },
  dragOver: { type: Boolean, default: false },
  nested: { type: Boolean, default: false },
});

defineEmits(['edit', 'toggle', 'extras', 'delete', 'drag-start', 'pointer-drag', 'drop']);
</script>

<style scoped>
.menu-item {
  display: grid;
  grid-template-columns: auto 1fr auto;
  align-items: stretch;
  gap: 0.5rem;
  width: 100%;
  padding: 0.5rem 0.55rem;
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, #e2e8f0);
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.menu-item.is-nested {
  background: var(--btn-soft-bg, #fafbfc);
}

.menu-item:hover {
  border-color: color-mix(in srgb, var(--panel-border, #cbd5e1) 70%, #94a3b8);
  box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
}

.menu-item.is-drag-over {
  border-color: var(--brand-500, #e32652);
  box-shadow: 0 0 0 2px color-mix(in srgb, var(--brand-500, #e32652) 18%, transparent);
}

.menu-item.is-inactive { opacity: 0.65; }

.menu-item.is-suggested {
  position: relative;
  border-color: rgba(245, 158, 11, 0.4);
  /* translucent amber tint works on both light and dark panel backgrounds */
  background:
    linear-gradient(135deg, rgba(245, 158, 11, 0.12), rgba(245, 158, 11, 0.03) 60%),
    var(--panel-bg, #fff);
  box-shadow: inset -3px 0 0 rgba(245, 158, 11, 0.85);
}

.menu-item.is-suggested .menu-item__media {
  box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.45);
}

.drag-handle {
  align-self: center;
  width: 26px;
  height: 32px;
  flex-shrink: 0;
  border: none;
  border-radius: 8px;
  background: var(--nav-hover, #f1f5f9);
  cursor: grab;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 2px;
  padding: 0;
  touch-action: none;
}

.drag-handle:active { cursor: grabbing; }

.drag-handle i {
  display: block;
  width: 12px;
  height: 2px;
  border-radius: 2px;
  background: #94a3b8;
}

.menu-item__main {
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  cursor: pointer;
  text-align: right;
}

.menu-item__media {
  width: 42px;
  height: 42px;
  flex-shrink: 0;
  border-radius: 9px;
  overflow: hidden;
  background: var(--nav-hover, #f1f5f9);
  display: grid;
  place-items: center;
  color: #94a3b8;
  font-size: 1.1rem;
}

.menu-item__media img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.menu-item__copy {
  min-width: 0;
  flex: 1;
}

.menu-item__title {
  display: flex;
  align-items: center;
  justify-content: flex-start;
  gap: 0.3rem;
  flex-wrap: wrap;
}

.menu-item__title strong {
  font-size: 0.88rem;
  color: var(--text-main, #0f172a);
  line-height: 1.35;
}

.menu-item__desc {
  margin: 0.1rem 0 0;
  font-size: 0.74rem;
  color: var(--text-muted, #64748b);
  line-height: 1.45;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.menu-item__price {
  display: block;
  margin-top: 0.12rem;
  font-size: 0.78rem;
  font-weight: 700;
  color: var(--brand-500, #e32652);
}

.badge {
  display: inline-flex;
  align-items: center;
  padding: 0.08rem 0.3rem;
  border-radius: 6px;
  font-size: 0.65rem;
}

.badge--star {
  gap: 0.2rem;
  background: rgba(245, 158, 11, 0.16);
  color: #d97706;
  border: 1px solid rgba(245, 158, 11, 0.35);
  font-weight: 700;
}

[data-theme='dark'] .badge--star { color: #fbbf24; }
.badge--mute { background: var(--nav-hover, #f1f5f9); color: var(--text-muted, #64748b); }

.menu-item__actions {
  align-self: center;
  display: flex;
  gap: 0.15rem;
  flex-shrink: 0;
}

.act {
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 9px;
  background: transparent;
  color: var(--text-muted, #64748b);
  cursor: pointer;
  display: grid;
  place-items: center;
  font-size: 1rem;
}

.act:hover { background: var(--nav-hover, #f1f5f9); color: var(--text-main, #0f172a); }
.act.is-on { color: var(--brand-500, #e32652); }
.act--extras { color: var(--brand-500, #e32652); }
.act--extras:hover {
  background: var(--brand-soft, rgba(227, 38, 82, 0.1));
  color: var(--brand-600, #e83d64);
}
.act--danger:hover { background: #fef2f2; color: #dc2626; }

@media (max-width: 520px) {
  .menu-item {
    grid-template-columns: auto 1fr;
    grid-template-rows: auto auto;
  }

  .menu-item__actions {
    grid-column: 1 / -1;
    justify-content: flex-end;
    padding-top: 0.35rem;
    margin-top: 0.1rem;
    border-top: 1px solid var(--panel-border, #eef2f6);
  }

  .menu-item__actions .act {
    width: 36px;
    height: 36px;
  }
}
</style>
