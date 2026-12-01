<template>
  <div class="item-actions">
    <button type="button" class="item-actions__trigger" @click.stop="open = !open">
      <i class="bx bx-dots-vertical-rounded"></i>
    </button>
    <div v-if="open" class="item-actions__menu" @click.stop>
      <button type="button" @click="emitAndClose('edit')"><i class="bx bx-edit-alt"></i> ویرایش</button>
      <button type="button" @click="emitAndClose('duplicate')"><i class="bx bx-copy"></i> کپی</button>
      <button type="button" @click="emitAndClose('toggle')">
        <i :class="item.active ? 'bx bx-hide' : 'bx bx-show'"></i>
        {{ item.active ? 'مخفی کردن' : 'نمایش' }}
      </button>
      <button type="button" @click="emitAndClose('move')"><i class="bx bx-move"></i> انتقال</button>
      <button type="button" @click="emitAndClose('extras')"><i class="bx bx-list-plus"></i> تنوع و افزودنی</button>
      <button type="button" class="is-danger" @click="emitAndClose('delete')"><i class="bx bx-trash"></i> حذف</button>
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
  item: { type: Object, required: true },
});

const emit = defineEmits(['edit', 'duplicate', 'toggle', 'move', 'extras', 'delete']);
const open = ref(false);

const close = () => { open.value = false; };
const emitAndClose = (event) => {
  emit(event, props.item);
  close();
};
const onDocClick = () => close();

onMounted(() => document.addEventListener('click', onDocClick));
onUnmounted(() => document.removeEventListener('click', onDocClick));
</script>

<style scoped>
.item-actions { position: relative; }
.item-actions__trigger {
  width: 34px; height: 34px; border: none; border-radius: 10px;
  background: rgba(148,163,184,.15); cursor: pointer; color: inherit;
}
.item-actions__menu {
  position: absolute; left: 0; top: calc(100% + 4px); z-index: 20;
  min-width: 170px;
  background: var(--dropdown-bg, var(--input-bg, #fff));
  border: 1px solid var(--panel-border, #e2e8f0);
  color: var(--text-main, inherit);
  border-radius: 10px; box-shadow: 0 8px 24px rgba(15,23,42,.12);
  padding: .35rem; display: grid;
}
.item-actions__menu button {
  display: flex; align-items: center; gap: .45rem;
  border: none; background: none; padding: .5rem .6rem;
  border-radius: 10px; cursor: pointer; text-align: right; font-size: .86rem;
  color: inherit;
}
.item-actions__menu button:hover { background: var(--nav-hover, #f1f5f9); }
.item-actions__menu .is-danger { color: #dc2626; }
</style>
