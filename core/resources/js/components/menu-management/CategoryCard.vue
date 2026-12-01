<template>
  <UiCard class="category-card">
    <header class="category-card__head">
      <div class="category-card__title">
        <img v-if="category.image" :src="category.image" :alt="category.name" class="category-card__img" />
        <div>
          <p v-if="counterMode" class="category-card__badge">پیشخوان</p>
          <h2>{{ category.name }}</h2>
          <p v-if="category.description" class="category-card__desc">{{ category.description }}</p>
          <span class="category-card__count">{{ itemCount }} آیتم</span>
        </div>
      </div>
      <div class="category-card__actions">
        <UiButton type="button" @click="$emit('add-item', category.id)">
          <i class="bx bx-plus"></i> آیتم
        </UiButton>
        <UiButton
          v-if="showSubcategories"
          ghost
          type="button"
          @click="$emit('add-subcategory', category)"
        >
          <i class="bx bx-folder-plus"></i> {{ subcategoryLabel }}
        </UiButton>
        <button type="button" class="icon-btn" title="ویرایش" @click="$emit('edit-category', category)">
          <i class="bx bx-edit-alt"></i>
        </button>
        <button type="button" class="icon-btn is-danger" title="حذف" @click="$emit('delete-category', category)">
          <i class="bx bx-trash"></i>
        </button>
      </div>
    </header>

    <div v-if="!items.length && !subcategories.length" class="category-card__empty">
      <EmptyCategoryState
        :title="emptyTitle"
        :description="emptyDescription"
        action-label="افزودن آیتم"
        @action="$emit('add-item', category.id)"
      />
    </div>

    <div v-else class="category-card__body">
      <ItemRow
        v-for="item in items"
        :key="item.id"
        :item="item"
        :format-price="formatPrice"
        @edit="$emit('edit-item', item)"
        @duplicate="$emit('duplicate-item', item)"
        @toggle="$emit('toggle-item', item)"
        @move="$emit('move-item', item)"
        @extras="$emit('extras-item', item)"
        @delete="$emit('delete-item', item)"
      />

      <div v-if="showSubcategories && subcategories.length" class="sub-list">
        <div v-for="sub in subcategories" :key="sub.id" class="sub-block">
          <div class="sub-block__head">
            <strong>{{ sub.name }}</strong>
            <div class="sub-block__actions">
              <UiButton ghost type="button" @click="$emit('add-item', sub.id)">+ آیتم</UiButton>
              <button type="button" class="icon-btn" :title="`ویرایش ${subcategoryLabel}`" @click="$emit('edit-subcategory', category, sub)">
                <i class="bx bx-edit-alt"></i>
              </button>
              <button type="button" class="icon-btn is-danger" :title="`حذف ${subcategoryLabel}`" @click="$emit('delete-subcategory', sub)">
                <i class="bx bx-trash"></i>
              </button>
            </div>
          </div>
          <ItemRow
            v-for="item in sub.menus"
            :key="item.id"
            :item="item"
            :format-price="formatPrice"
            @edit="$emit('edit-item', item)"
            @duplicate="$emit('duplicate-item', item)"
            @toggle="$emit('toggle-item', item)"
            @move="$emit('move-item', item)"
            @extras="$emit('extras-item', item)"
            @delete="$emit('delete-item', item)"
          />
          <p v-if="!(sub.menus || []).length" class="sub-block__empty">هنوز آیتمی در این {{ subcategoryLabel }} نیست.</p>
        </div>
      </div>
    </div>
  </UiCard>
</template>

<script setup>
import { computed } from 'vue';
import UiButton from '../ui/UiButton.vue';
import UiCard from '../ui/UiCard.vue';
import EmptyCategoryState from './EmptyCategoryState.vue';
import ItemRow from './ItemRow.vue';

const props = defineProps({
  category: { type: Object, required: true },
  formatPrice: { type: Function, required: true },
  showSubcategories: { type: Boolean, default: true },
  counterMode: { type: Boolean, default: false },
  subcategoryLabel: { type: String, default: 'زیردسته' },
});

defineEmits([
  'add-item', 'add-subcategory', 'edit-category', 'delete-category',
  'edit-subcategory', 'delete-subcategory',
  'edit-item', 'duplicate-item', 'toggle-item', 'move-item', 'extras-item', 'delete-item',
]);

const items = computed(() => props.category.menus || []);
const subcategories = computed(() => props.category.subcategories || []);
const itemCount = computed(() => {
  let count = items.value.length;
  if (props.showSubcategories) {
    subcategories.value.forEach((sub) => { count += (sub.menus || []).length; });
  }
  return count;
});

const emptyTitle = computed(() => (props.counterMode ? 'این پیشخوان خالی است' : 'این دسته خالی است'));
const emptyDescription = computed(() => (
  props.showSubcategories
    ? `اولین آیتم یا ${props.subcategoryLabel} را اضافه کنید.`
    : 'اولین آیتم را اضافه کنید.'
));
</script>

<style scoped>
.category-card { display: grid; gap: .85rem; }
.category-card__head {
  display: flex; justify-content: space-between; gap: .75rem; flex-wrap: wrap;
}
.category-card__title { display: flex; gap: .65rem; align-items: flex-start; }
.category-card__img { width: 52px; height: 52px; border-radius: 10px; object-fit: cover; }
.category-card__head h2 { margin: 0; font-size: 1.05rem; }
.category-card__badge {
  margin: 0 0 .15rem; font-size: .72rem; font-weight: 700; color: #0369a1; letter-spacing: .02em;
}
.category-card__desc { margin: .2rem 0 0; font-size: .82rem; color: #64748b; }
.category-card__count { font-size: .78rem; color: #94a3b8; }
.category-card__actions { display: flex; gap: .35rem; align-items: center; flex-wrap: wrap; }
.icon-btn {
  width: 36px; height: 36px; border: 1px solid #e2e8f0; border-radius: 10px;
  background: #fff; cursor: pointer;
}
.icon-btn.is-danger { color: #dc2626; }
.category-card__body { display: grid; gap: .5rem; }
.sub-list { display: grid; gap: .75rem; margin-top: .35rem; }
.sub-block { padding: .65rem; border-radius: 10px; background: #f8fafc; border: 1px dashed #cbd5e1; }
.sub-block__head { display: flex; justify-content: space-between; align-items: center; gap: .5rem; margin-bottom: .5rem; flex-wrap: wrap; }
.sub-block__actions { display: flex; gap: .3rem; align-items: center; }
.sub-block__empty { margin: 0; font-size: .8rem; color: #94a3b8; }
</style>
