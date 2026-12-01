<template>
  <nav
    class="mm-category-tabs mm-category-tabs--chips"
    :class="hscrollClass()"
    aria-label="دسته‌بندی‌ها"
  >
    <div
      class="mm-category-tabs__track mm-hscroll__track"
      ref="trackRef"
      :class="{ 'is-nudging': nudging }"
    >
      <button
        v-for="category in categories"
        :key="category.id"
        type="button"
        class="mm-category-tabs__tab"
        :class="{ 'is-active': category.id === activeId }"
        :aria-current="category.id === activeId ? 'true' : undefined"
        @click="$emit('select', category)"
      >
        <span class="mm-category-tabs__dot" aria-hidden="true" />

        <span class="mm-category-tabs__label">{{ category.name || category.title || category.label }}</span>
      </button>
    </div>
  </nav>
</template>

<script setup>
import { ref, watch, nextTick } from 'vue';
import { useHorizontalScrollAffordance } from '../../composables/useHorizontalScrollAffordance';

const props = defineProps({
  categories: { type: Array, default: () => [] },
  activeId: { type: [Number, String], default: null },
});

defineEmits(['select']);

const trackRef = ref(null);

const { nudging, measure, hscrollClass } = useHorizontalScrollAffordance(trackRef, {
  deps: () => [props.categories?.length, props.activeId],
});

/**
 * Keep the active chip visible by adjusting the horizontal track only.
 * Never call scrollIntoView — that scrolls the page and fights scroll-spy.
 */
const chipScrollBehavior = () =>
  (typeof window !== 'undefined' && window.matchMedia?.('(max-width: 768px)').matches)
    ? 'auto'
    : 'smooth';

const scrollActiveChipIntoTrack = () => {
  const track = trackRef.value;
  if (!track) return;
  const active = track.querySelector('.mm-category-tabs__tab.is-active');
  if (!active) return;

  const trackRect = track.getBoundingClientRect();
  const activeRect = active.getBoundingClientRect();
  const padding = 12;
  const fullyVisible =
    activeRect.left >= trackRect.left + padding &&
    activeRect.right <= trackRect.right - padding;

  const centerDelta =
    (activeRect.left + activeRect.right) / 2 - (trackRect.left + trackRect.right) / 2;

  if (fullyVisible && Math.abs(centerDelta) < trackRect.width * 0.22) {
    measure();
    return;
  }

  const nextLeft = track.scrollLeft + centerDelta;
  if (typeof track.scrollTo === 'function') {
    track.scrollTo({ left: nextLeft, behavior: chipScrollBehavior() });
  } else {
    track.scrollLeft = nextLeft;
  }
  window.setTimeout(measure, chipScrollBehavior() === 'auto' ? 0 : 280);
};

watch(
  () => props.activeId,
  async () => {
    await nextTick();
    scrollActiveChipIntoTrack();
  },
);
</script>
