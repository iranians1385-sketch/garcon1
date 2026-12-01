<template>
  <section
    v-if="items.length && editorial"
    class="sg-picks"
    aria-label="پیشنهادهای ویژه"
  >
    <header class="sg-picks__head">
      <span class="sg-picks__mark" aria-hidden="true" />
      <h2>{{ title }}</h2>
    </header>

    <div class="sg-picks__list">
      <article
        v-for="menu in items"
        :key="menu.id"
        class="sg-picks__row"
      >
        <button
          type="button"
          class="sg-picks__open"
          :aria-label="cardLabel(menu)"
          @click="$emit('select', menu)"
        >
          <span class="sg-picks__text">
            <em v-if="menu.suggestion_title">{{ menu.suggestion_title }}</em>
            <strong>{{ menu.name }}</strong>
            <small v-if="blurb(menu)">{{ blurb(menu) }}</small>
          </span>
          <span v-if="hasImage(menu)" class="sg-picks__thumb">
            <MenuImage
              :src="menu.image"
              :alt="''"
              variant="row"
              @error="markBroken(menu.id)"
            />
          </span>
          <b v-if="shouldShowPrice(menu)" class="sg-picks__price pelak">{{ formatPrice(menu.price) }}</b>
        </button>
        <button
          v-if="allowOrder"
          type="button"
          class="sg-picks__add"
          :class="{ 'is-pulsing': pulsing[menu.id] }"
          :aria-label="`افزودن ${menu.name || ''}`"
          @click.stop="onAdd(menu)"
        >
          <Plus :size="16" aria-hidden="true" />
        </button>
      </article>
    </div>
  </section>

  <section
    v-else-if="items.length"
    class="fx-rail mm-hscroll"
    :class="hscrollClass()"
    aria-label="پیشنهادهای ویژه"
  >
    <header class="fx-rail__head">
      <span class="fx-rail__mark" aria-hidden="true">
        <Sparkles :size="16" />
      </span>
      <div class="fx-rail__copy">
        <strong>{{ title }}</strong>
        <small v-if="subtitle">{{ subtitle }}</small>
      </div>
      <span class="fx-rail__count" aria-hidden="true">{{ toFa(items.length) }} مورد</span>
    </header>

    <div
      ref="trackRef"
      class="fx-rail__track mm-hscroll__track"
      :class="{ 'is-nudging': nudging }"
    >
      <article
        v-for="(menu, index) in items"
        :key="menu.id"
        class="fx-card"
        :style="{ '--fx-i': index }"
        role="button"
        tabindex="0"
        :aria-label="menu.name"
        @click="$emit('select', menu)"
        @keydown.enter.prevent="$emit('select', menu)"
        @keydown.space.prevent="$emit('select', menu)"
      >
        <div class="fx-card__media" :class="{ 'is-empty': !hasImage(menu) }">
          <MenuImage
            v-if="hasImage(menu)"
            :src="menu.image"
            :alt="menu.name || ''"
            variant="rail"
            @error="markBroken(menu.id)"
          />
          <span v-else class="fx-card__initial" aria-hidden="true">{{ initial(menu.name) }}</span>
          <span class="fx-card__ribbon">
            <Star :size="11" aria-hidden="true" />
            {{ menu.suggestion_title || 'ویژه' }}
          </span>
        </div>

        <div class="fx-card__body">
          <strong class="fx-card__name">{{ menu.name }}</strong>
          <div class="fx-card__foot">
            <b v-if="shouldShowPrice(menu)" class="fx-card__price pelak">{{ formatPrice(menu.price) }}</b>
            <button
              v-if="allowOrder"
              type="button"
              class="fx-card__add"
              :aria-label="'افزودن ' + (menu.name || '')"
              @click.stop="$emit('add', menu)"
              @keydown.stop
            >
              <Plus :size="16" aria-hidden="true" />
            </button>
          </div>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';
import { Plus, Sparkles, Star } from '@lucide/vue';
import MenuImage from './MenuImage.vue';
import { useHorizontalScrollAffordance } from '../../composables/useHorizontalScrollAffordance';
import { menuHasCardVariants } from '../../composables/useMenuVariants';

const props = defineProps({
  items: { type: Array, default: () => [] },
  formatPrice: { type: Function, required: true },
  allowOrder: { type: Boolean, default: false },
  title: { type: String, default: 'پیشنهادهای ویژه' },
  subtitle: { type: String, default: 'انتخاب‌های برجسته این منو' },
  variant: { type: String, default: 'compact' },
  totalMenus: { type: Object, default: () => ({}) },
  hidePriceIfVariants: { type: Boolean, default: false },
});

const emit = defineEmits(['select', 'add']);

const pulsing = reactive({});
const editorial = computed(() => props.variant === 'editorial');

const shouldShowPrice = (menu) => (
  !props.hidePriceIfVariants || !menuHasCardVariants(menu?.id, props.totalMenus)
);

const blurb = (menu) => {
  const text = String(menu?.description || '').replace(/\s+/g, ' ').trim();
  if (!text) return '';
  if (text === String(menu?.suggestion_title || '').trim()) return '';
  return text;
};

const cardLabel = (menu) => {
  const name = menu?.name || 'آیتم';
  if (!shouldShowPrice(menu)) return name;
  const price = props.formatPrice?.(menu?.price) || '';
  return price ? `${name}، ${price}` : name;
};

const onAdd = (menu) => {
  emit('add', menu);
  pulsing[menu.id] = true;
  window.setTimeout(() => {
    pulsing[menu.id] = false;
  }, 420);
};

const trackRef = ref(null);
// Images that failed to load fall back to the initial-letter tile.
const brokenImages = reactive({});
const markBroken = (id) => {
  brokenImages[id] = true;
};
const hasImage = (menu) => Boolean(menu?.image) && !brokenImages[menu.id];
const initial = (name) => String(name || '★').trim().charAt(0) || '★';
const toFa = (n) => Number(n || 0).toLocaleString('fa-IR');

const { nudging, hscrollClass } = useHorizontalScrollAffordance(trackRef, {
  deps: () => [props.items?.length, props.variant],
});
</script>

<style scoped>
.fx-rail {
  --fx-accent: var(--mm-accent, #e32652);
  --fx-surface: var(--mm-surface, #fff);
  --fx-border: var(--mm-border, rgba(15, 23, 42, .08));
  --mm-hscroll-fade-from: var(--mm-bg);
  position: relative;
  display: grid;
  gap: .8rem;
  width: 100%;
  max-width: 100%;
  min-width: 0;
  margin: .25rem 0 1.15rem;
  padding: .95rem 0 .35rem;
  isolation: isolate;
}

/* soft accent glow behind the rail */
.fx-rail::before {
  content: "";
  position: absolute;
  inset: 0 -.25rem auto;
  height: 7.5rem;
  z-index: -1;
  border-radius: 1.4rem;
  background:
    radial-gradient(120% 90% at 100% 0%, color-mix(in srgb, var(--fx-accent) 16%, transparent), transparent 70%),
    radial-gradient(80% 80% at 0% 0%, color-mix(in srgb, var(--fx-accent) 8%, transparent), transparent 70%);
  pointer-events: none;
}

.fx-rail__head {
  display: flex;
  align-items: center;
  gap: .65rem;
  padding-inline: .15rem;
}

.fx-rail__mark {
  flex: 0 0 auto;
  width: 2.1rem;
  height: 2.1rem;
  border-radius: .8rem;
  display: grid;
  place-items: center;
  color: #fff;
  background: linear-gradient(135deg, color-mix(in srgb, var(--fx-accent) 80%, #fff), var(--fx-accent));
  box-shadow: 0 6px 16px color-mix(in srgb, var(--fx-accent) 35%, transparent);
}

.fx-rail__copy {
  flex: 1 1 auto;
  display: grid;
  gap: .1rem;
  min-width: 0;
}

.fx-rail__copy strong {
  font-size: .98rem;
  font-weight: 800;
  color: var(--mm-text, inherit);
  line-height: 1.4;
}

.fx-rail__copy small {
  font-size: .74rem;
  color: var(--mm-text-muted, inherit);
  opacity: .9;
}

.fx-rail__count {
  flex: 0 0 auto;
  padding: .28rem .6rem;
  border-radius: 999px;
  font-size: .7rem;
  font-weight: 700;
  color: var(--fx-accent);
  background: color-mix(in srgb, var(--fx-accent) 12%, transparent);
  border: 1px solid color-mix(in srgb, var(--fx-accent) 22%, transparent);
}

.fx-rail__track {
  display: flex;
  flex-wrap: nowrap;
  gap: .75rem;
  width: 100%;
  min-width: 0;
  overflow-x: auto;
  overflow-y: hidden;
  overscroll-behavior-x: contain;
  -webkit-overflow-scrolling: touch;
  scroll-snap-type: x mandatory;
  scroll-padding-inline: .15rem;
  padding: .2rem .15rem .9rem;
  scrollbar-width: none;
}

.fx-rail__track::-webkit-scrollbar {
  display: none;
}

.fx-card {
  flex: 0 0 auto;
  width: clamp(9.5rem, 42vw, 12.5rem);
  display: flex;
  flex-direction: column;
  border-radius: 1.25rem;
  overflow: hidden;
  background: var(--fx-surface);
  border: 1px solid var(--fx-border);
  box-shadow: 0 1px 2px rgba(0, 0, 0, .04), 0 10px 26px color-mix(in srgb, var(--fx-accent) 10%, rgba(0, 0, 0, .06));
  color: var(--mm-text, inherit);
  cursor: pointer;
  scroll-snap-align: start;
  text-align: start;
  outline: none;
  transition: transform .25s cubic-bezier(.22, 1, .36, 1), box-shadow .25s ease, border-color .25s ease;
  animation: fx-card-in .5s cubic-bezier(.22, 1, .36, 1) both;
  animation-delay: calc(min(var(--fx-i, 0), 8) * 45ms);
}

.fx-card:hover {
  transform: translateY(-3px);
  border-color: color-mix(in srgb, var(--fx-accent) 35%, var(--fx-border));
}

.fx-card:active {
  transform: scale(.98);
}

.fx-card:focus-visible {
  border-color: var(--fx-accent);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--fx-accent) 30%, transparent);
}

@keyframes fx-card-in {
  from { opacity: 0; transform: translateY(10px) scale(.98); }
  to { opacity: 1; transform: none; }
}

.fx-card__media {
  position: relative;
  aspect-ratio: 4 / 3;
  overflow: hidden;
  background: var(--mm-surface-2, #f1f1f1);
}

.fx-card__media::after {
  content: "";
  position: absolute;
  inset: 45% 0 0;
  background: linear-gradient(180deg, transparent, rgba(0, 0, 0, .28));
  pointer-events: none;
}

.fx-card__media :deep(.mm-menu-img),
.fx-card__media :deep(.mm-menu-img__img) {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform .5s cubic-bezier(.22, 1, .36, 1);
}

.fx-card:hover .fx-card__media :deep(.mm-menu-img__img) {
  transform: scale(1.05);
}

.fx-card__media.is-empty::after { display: none; }

.fx-card__media.is-empty {
  display: grid;
  place-items: center;
  background:
    radial-gradient(90% 90% at 80% 10%, color-mix(in srgb, var(--fx-accent) 30%, transparent), transparent 70%),
    linear-gradient(135deg, color-mix(in srgb, var(--fx-accent) 14%, var(--mm-surface-2, #f3f3f3)), var(--mm-surface-2, #f3f3f3));
}

.fx-card__initial {
  font-size: 2.2rem;
  font-weight: 900;
  color: color-mix(in srgb, var(--fx-accent) 75%, var(--mm-text, #222));
  opacity: .85;
}

.fx-card__ribbon {
  position: absolute;
  z-index: 1;
  top: .5rem;
  inset-inline-start: .5rem;
  max-width: calc(100% - 1rem);
  display: inline-flex;
  align-items: center;
  gap: .25rem;
  padding: .22rem .55rem;
  border-radius: 999px;
  font-size: .66rem;
  font-weight: 800;
  line-height: 1.5;
  color: #fff;
  background: color-mix(in srgb, var(--fx-accent) 88%, #000);
  box-shadow: 0 4px 12px rgba(0, 0, 0, .18);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.fx-card__body {
  display: grid;
  gap: .45rem;
  padding: .65rem .75rem .75rem;
  flex: 1 1 auto;
  align-content: space-between;
}

.fx-card__name {
  font-size: .86rem;
  font-weight: 800;
  line-height: 1.55;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  min-height: 2.65rem;
}

.fx-card__foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: .4rem;
}

.fx-card__price {
  font-size: .82rem;
  font-weight: 800;
  color: var(--fx-accent);
  white-space: nowrap;
}

.fx-card__add {
  flex: 0 0 auto;
  width: 2rem;
  height: 2rem;
  border: 0;
  border-radius: .7rem;
  display: grid;
  place-items: center;
  color: #fff;
  background: var(--fx-accent);
  box-shadow: 0 6px 14px color-mix(in srgb, var(--fx-accent) 35%, transparent);
  cursor: pointer;
  transition: transform .2s ease;
}

.fx-card__add:active {
  transform: scale(.9);
}

html[data-theme=dark] .fx-card {
  box-shadow: 0 1px 2px rgba(0, 0, 0, .4), 0 12px 28px rgba(0, 0, 0, .35);
}

html[data-theme=dark] .fx-rail::before {
  opacity: .7;
}

@media (min-width: 768px) {
  .fx-card {
    width: 12.5rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .fx-card,
  .fx-card__media :deep(.mm-menu-img__img) {
    animation: none;
    transition: none;
  }
}

.sg-picks {
  display: grid;
  gap: 0.55rem;
  margin-bottom: 1.15rem;
}

.sg-picks__head {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  min-width: 0;
}

.sg-picks__mark {
  width: 0.42rem;
  height: 0.42rem;
  border-radius: 50%;
  background: var(--mm-accent);
  flex: 0 0 auto;
}

.sg-picks__head h2 {
  margin: 0;
  font-size: 0.95rem;
  font-weight: 800;
  line-height: 1.3;
  letter-spacing: -0.01em;
}

.sg-picks__list {
  border: 1px solid var(--mm-border);
  border-radius: 1.05rem;
  background: var(--mm-surface);
  overflow: hidden;
}

.sg-picks__row {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding-block: 0.78rem;
  padding-inline: 0.85rem 0.7rem;
  border-bottom: 1px solid color-mix(in srgb, var(--mm-border) 85%, transparent);
}

.sg-picks__row:last-child {
  border-bottom: 0;
}

.sg-picks__open {
  flex: 1 1 auto;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.7rem;
  padding: 0;
  border: 0;
  background: transparent;
  color: inherit;
  text-align: start;
  cursor: pointer;
  font-family: inherit;
}

.sg-picks__open:focus-visible {
  outline: 2px solid var(--mm-accent);
  outline-offset: 3px;
  border-radius: 0.55rem;
}

.sg-picks__thumb {
  width: 46px;
  height: 46px;
  flex: 0 0 46px;
  border-radius: 0.75rem;
  overflow: hidden;
  background: var(--mm-surface-2);
}

.sg-picks__thumb :deep(.mm-menu-img),
.sg-picks__thumb :deep(.mm-menu-img__img) {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.sg-picks__text {
  flex: 1 1 auto;
  min-width: 0;
  display: grid;
  gap: 0.08rem;
}

.sg-picks__text em {
  font-style: normal;
  font-size: 0.68rem;
  font-weight: 700;
  line-height: 1.3;
  color: var(--mm-accent);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sg-picks__text strong {
  font-size: 0.92rem;
  font-weight: 800;
  line-height: 1.4;
  letter-spacing: -0.01em;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.sg-picks__text small {
  font-size: 0.74rem;
  font-weight: 500;
  line-height: 1.4;
  color: var(--mm-text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sg-picks__price {
  flex: 0 0 auto;
  max-width: 42%;
  font-size: 0.84rem;
  font-weight: 800;
  line-height: 1.3;
  letter-spacing: -0.01em;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sg-picks__add {
  flex: 0 0 auto;
  width: 2.35rem;
  height: 2.35rem;
  border: 0;
  border-radius: 0.85rem;
  padding: 0;
  display: grid;
  place-items: center;
  background: var(--mm-accent);
  color: var(--mm-on-accent, #fff);
  box-shadow: 0 6px 14px var(--mm-accent-glow);
  cursor: pointer;
}

.sg-picks__add:active,
.sg-picks__add.is-pulsing {
  transform: scale(1.06);
}

html[data-theme='dark'] .sg-picks__list {
  background: color-mix(in srgb, var(--mm-surface) 88%, #000);
  border-color: color-mix(in srgb, var(--mm-border) 75%, transparent);
}

@media (hover: hover) {
  .sg-picks__row:hover {
    background: color-mix(in srgb, var(--mm-accent) 5%, transparent);
  }
}

@media (max-width: 380px) {
  .sg-picks__price {
    font-size: 0.76rem;
  }

  .sg-picks__row {
    gap: 0.4rem;
    padding-inline: 0.65rem;
  }
}
</style>
