<template>
  <div class="brand-media" :style="{ '--brand-color': brandColor || '#e32652' }">
    <div class="brand-media__head">
      <div>
        <strong>لوگو و تصویر کاور</strong>
        <p>برای نمایش شفاف‌تر در منو، فایل اصلی و باکیفیت لوگو را آپلود کنید (PNG یا JPG تا ۲ مگابایت).</p>
      </div>
      <span class="optional-pill">اختیاری</span>
    </div>

    <div
      class="brand-stage"
      :class="{
        'is-drag-cover': dragTarget === 'cover',
        'is-invalid-cover': !!coverError,
        'is-invalid-logo': !!logoError,
      }"
    >
      <div
        class="cover-zone"
        role="button"
        tabindex="0"
        :aria-label="coverLabel"
        @click="pick('cover')"
        @keydown.enter.prevent="pick('cover')"
        @keydown.space.prevent="pick('cover')"
        @dragenter.prevent="onDragEnter('cover')"
        @dragover.prevent="onDragEnter('cover')"
        @dragleave.prevent="onDragLeave('cover')"
        @drop.prevent="onDrop($event, 'cover')"
      >
        <img
          v-if="displayCover"
          :src="displayCover"
          class="cover-img"
          alt="پیش‌نمایش کاور"
        />
        <div v-else class="cover-fallback"></div>

        <div class="cover-shade"></div>

        <div class="cover-overlay">
          <div class="overlay-copy">
            <i class="bx bx-landscape"></i>
            <strong>{{ coverLabel }}</strong>
            <small>برای تغییر، اینجا کلیک کنید · PNG یا JPG</small>
          </div>
          <div class="overlay-actions">
            <button type="button" class="media-btn primary" @click.stop="pick('cover')">
              <i class="bx bx-upload"></i>
              {{ hasCustomCover ? 'تغییر کاور' : 'آپلود کاور' }}
            </button>
            <button
              v-if="hasCustomCover"
              type="button"
              class="media-btn ghost"
              @click.stop="clearCover"
            >
              <i class="bx bx-reset"></i>
              پیش‌فرض
            </button>
          </div>
        </div>

        <span v-if="!hasCustomCover" class="status-chip">پیش‌فرض</span>
        <span v-else class="status-chip is-custom">سفارشی</span>
      </div>

      <div
        class="logo-zone"
        :class="{ 'is-drag': dragTarget === 'logo' }"
        @dragenter.prevent="onDragEnter('logo')"
        @dragover.prevent="onDragEnter('logo')"
        @dragleave.prevent="onDragLeave('logo')"
        @drop.prevent="onDrop($event, 'logo')"
      >
        <button
          type="button"
          class="logo-ring"
          :aria-label="logoLabel"
          @click="pick('logo')"
        >
          <img v-if="displayLogo" :src="displayLogo" class="logo-img" alt="پیش‌نمایش لوگو" />
          <div v-else class="logo-fallback">
            <i class="bx bx-store"></i>
          </div>
          <span class="logo-edit" aria-hidden="true">
            <i class="bx bx-camera"></i>
          </span>
        </button>

        <div class="logo-meta">
          <strong>{{ lightLogoLabel }}</strong>
          <small>{{ hasCustomLogo ? 'تصویر سفارشی' : 'برای تغییر لوگو کلیک کنید' }}</small>
          <div class="logo-actions">
            <button type="button" class="link-btn" @click="pick('logo')">
              <i class="bx bx-upload"></i>
              {{ hasCustomLogo ? 'تغییر لوگو' : 'آپلود لوگو' }}
            </button>
            <button
              v-if="hasCustomLogo"
              type="button"
              class="link-btn muted"
              @click="clearLogo"
            >
              پیش‌فرض
            </button>
          </div>
        </div>
      </div>
    </div>

    <div v-if="logoError || coverError || localError" class="error-row">
      <small v-if="localError" class="error">{{ localError }}</small>
      <small v-if="logoError" class="error">{{ logoError }}</small>
      <small v-if="coverError" class="error">{{ coverError }}</small>
    </div>

    <input
      ref="logoInput"
      type="file"
      class="hidden-input"
      accept="image/png,image/jpeg,image/jpg"
      @change="onFile($event, 'logo')"
    />
    <input
      ref="coverInput"
      type="file"
      class="hidden-input"
      accept="image/png,image/jpeg,image/jpg"
      @change="onFile($event, 'cover')"
    />
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
  brandColor: { type: String, default: '#e32652' },
  defaultLogoUrl: { type: String, default: '' },
  defaultCoverUrl: { type: String, default: '' },
  existingLogoUrl: { type: String, default: '' },
  existingCoverUrl: { type: String, default: '' },
  initiallyCustomLogo: { type: Boolean, default: false },
  initiallyCustomCover: { type: Boolean, default: false },
  lightLogoLabel: { type: String, default: 'لوگو' },
  logoError: { type: String, default: '' },
  coverError: { type: String, default: '' },
});

const emit = defineEmits([
  'update:logo',
  'update:cover',
  'update:clearLogo',
  'update:clearCover',
  'preview-change',
]);

const logoInput = ref(null);
const coverInput = ref(null);
const dragTarget = ref(null);
const logoObjectUrl = ref('');
const coverObjectUrl = ref('');
const localLogoCustom = ref(props.initiallyCustomLogo);
const localCoverCustom = ref(props.initiallyCustomCover);
const clearedLogo = ref(false);
const clearedCover = ref(false);

const revoke = (url) => {
  if (url && String(url).startsWith('blob:')) {
    try {
      URL.revokeObjectURL(url);
    } catch {
      // ignore
    }
  }
};

watch(() => props.initiallyCustomLogo, (value) => {
  if (!logoObjectUrl.value && !clearedLogo.value) {
    localLogoCustom.value = value;
  }
});

watch(() => props.initiallyCustomCover, (value) => {
  if (!coverObjectUrl.value && !clearedCover.value) {
    localCoverCustom.value = value;
  }
});

const displayLogo = computed(() => {
  if (logoObjectUrl.value) return logoObjectUrl.value;
  if (clearedLogo.value) return props.defaultLogoUrl;
  return props.existingLogoUrl || props.defaultLogoUrl;
});

const displayCover = computed(() => {
  if (coverObjectUrl.value) return coverObjectUrl.value;
  if (clearedCover.value) return props.defaultCoverUrl;
  return props.existingCoverUrl || props.defaultCoverUrl;
});

const hasCustomLogo = computed(() => localLogoCustom.value);
const hasCustomCover = computed(() => localCoverCustom.value);

const logoLabel = computed(() => (hasCustomLogo.value ? 'تغییر لوگو' : 'آپلود لوگو'));
const coverLabel = computed(() => (hasCustomCover.value ? 'تغییر تصویر کاور' : 'آپلود تصویر کاور'));

const emitPreview = () => {
  emit('preview-change', {
    logo: displayLogo.value,
    cover: displayCover.value,
  });
};

watch([displayLogo, displayCover], emitPreview, { immediate: true });

const pick = (kind) => {
  if (kind === 'logo') logoInput.value?.click();
  else coverInput.value?.click();
};

const localError = ref('');

const validateFile = (file) => {
  if (!file) return 'فایلی انتخاب نشد.';
  const okType = ['image/png', 'image/jpeg', 'image/jpg'].includes(file.type);
  if (!okType) return 'فقط فایل‌های PNG و JPG مجاز هستند.';
  if (file.size > 2 * 1024 * 1024) return 'حجم فایل باید کمتر از ۲ مگابایت باشد.';
  return '';
};

const applyFile = (file, kind) => {
  const error = validateFile(file);
  if (error) {
    localError.value = error;
    return;
  }

  localError.value = '';

  if (kind === 'logo') {
    revoke(logoObjectUrl.value);
    logoObjectUrl.value = URL.createObjectURL(file);
    localLogoCustom.value = true;
    clearedLogo.value = false;
    emit('update:logo', file);
    emit('update:clearLogo', false);
  } else {
    revoke(coverObjectUrl.value);
    coverObjectUrl.value = URL.createObjectURL(file);
    localCoverCustom.value = true;
    clearedCover.value = false;
    emit('update:cover', file);
    emit('update:clearCover', false);
  }
};

const onFile = (event, kind) => {
  const file = event?.target?.files?.[0] || null;
  if (file) applyFile(file, kind);
  if (event?.target) event.target.value = '';
};

const clearLogo = () => {
  revoke(logoObjectUrl.value);
  logoObjectUrl.value = '';
  localLogoCustom.value = false;
  clearedLogo.value = true;
  emit('update:logo', null);
  emit('update:clearLogo', true);
};

const clearCover = () => {
  revoke(coverObjectUrl.value);
  coverObjectUrl.value = '';
  localCoverCustom.value = false;
  clearedCover.value = true;
  emit('update:cover', null);
  emit('update:clearCover', true);
};

const onDragEnter = (kind) => {
  dragTarget.value = kind;
};

const onDragLeave = (kind) => {
  if (dragTarget.value === kind) dragTarget.value = null;
};

const onDrop = (event, kind) => {
  dragTarget.value = null;
  const file = event?.dataTransfer?.files?.[0] || null;
  if (file) applyFile(file, kind);
};

onBeforeUnmount(() => {
  revoke(logoObjectUrl.value);
  revoke(coverObjectUrl.value);
});
</script>

<style scoped>
.brand-media {
  display: grid;
  gap: 0.75rem;
}

.brand-media__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 0.75rem;
}

.brand-media__head strong {
  display: block;
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
}

.brand-media__head p {
  margin: 0.25rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.78rem;
  line-height: 1.55;
}

.optional-pill {
  flex: 0 0 auto;
  padding: 0.3rem 0.65rem;
  border-radius: 999px;
  background: #f1f5f9;
  color: #475569;
  font-size: 0.72rem;
  font-weight: 800;
}

.brand-stage {
  position: relative;
  overflow: hidden;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 14px;
  background: var(--panel-bg, #fff);
  box-shadow: 0 10px 28px rgba(15, 23, 42, 0.05);
  transition: border-color 0.18s ease, box-shadow 0.18s ease;
}

.brand-stage.is-invalid-cover,
.brand-stage.is-invalid-logo {
  border-color: #dc2626;
}

.brand-stage.is-drag-cover {
  border-color: #e83d64;
  box-shadow: 0 12px 32px rgba(201, 31, 71, 0.16);
}

.cover-zone {
  position: relative;
  height: 190px;
  overflow: hidden;
  cursor: pointer;
}

.cover-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
  transition: transform 0.35s ease;
}

.cover-zone:hover .cover-img {
  transform: scale(1.03);
}

.cover-fallback {
  width: 100%;
  height: 100%;
  background:
    radial-gradient(circle at 20% 20%, color-mix(in srgb, var(--brand-color) 35%, #fff), transparent 45%),
    linear-gradient(135deg, var(--brand-color), color-mix(in srgb, var(--brand-color) 45%, #0f172a));
}

.cover-shade {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, rgba(15, 23, 42, 0.08), rgba(15, 23, 42, 0.55));
  pointer-events: none;
}

.cover-overlay {
  position: absolute;
  inset: 0;
  display: grid;
  place-content: center;
  gap: 0.75rem;
  padding: 1rem;
  opacity: 1;
  transition: background 0.2s ease;
  background: rgba(15, 23, 42, 0.42);
  backdrop-filter: blur(2px);
  pointer-events: none;
}

.cover-overlay .media-btn {
  pointer-events: auto;
}

.cover-zone:hover .cover-overlay,
.brand-stage.is-drag-cover .cover-overlay {
  background: rgba(15, 23, 42, 0.52);
}

.overlay-copy {
  display: grid;
  justify-items: center;
  gap: 0.2rem;
  color: #fff;
  text-align: center;
}

.overlay-copy i {
  font-size: 1.6rem;
}

.overlay-copy strong {
  font-size: 0.9rem;
}

.overlay-copy small {
  font-size: 0.72rem;
  opacity: 0.88;
}

.overlay-actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 0.45rem;
}

.media-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  min-height: 36px;
  padding: 0.45rem 0.85rem;
  border: none;
  border-radius: 10px;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 800;
  cursor: pointer;
  transition: transform 0.15s ease, opacity 0.15s ease;
}

.media-btn:hover {
  transform: translateY(-1px);
}

.media-btn.primary {
  background: #fff;
  color: #0f172a;
}

.media-btn.ghost {
  background: rgba(255, 255, 255, 0.16);
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.35);
}

.status-chip {
  position: absolute;
  top: 0.75rem;
  left: 0.75rem;
  z-index: 2;
  padding: 0.28rem 0.6rem;
  border-radius: 999px;
  background: rgba(15, 23, 42, 0.55);
  color: #fff;
  font-size: 0.68rem;
  font-weight: 800;
  backdrop-filter: blur(6px);
}

.status-chip.is-custom {
  background: rgba(227, 38, 82, 0.88);
}

.logo-zone {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 0.85rem;
  align-items: center;
  padding: 0 1rem 1rem;
  margin-top: -42px;
  position: relative;
  z-index: 3;
}

.logo-zone.is-drag .logo-ring {
  box-shadow: 0 0 0 3px rgba(232, 61, 100, 0.35), 0 10px 24px rgba(15, 23, 42, 0.18);
}

.logo-ring {
  position: relative;
  width: 84px;
  height: 84px;
  border-radius: 50%;
  border: 3px solid #fff;
  background: #fff;
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.16);
  overflow: hidden;
  flex: 0 0 auto;
  padding: 0;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease;
}

.logo-ring:hover {
  transform: translateY(-1px);
  box-shadow: 0 0 0 3px rgba(232, 61, 100, 0.2), 0 12px 28px rgba(15, 23, 42, 0.18);
}

.logo-img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.logo-fallback {
  width: 100%;
  height: 100%;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, var(--brand-color), color-mix(in srgb, var(--brand-color) 65%, #0f172a));
  color: #fff;
  font-size: 2rem;
}

.logo-edit {
  position: absolute;
  inset-inline-end: 4px;
  bottom: 4px;
  width: 28px;
  height: 28px;
  border: 2px solid #fff;
  border-radius: 50%;
  background: linear-gradient(135deg, #e83d64, #e32652);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  padding: 0;
  box-shadow: 0 4px 12px rgba(201, 31, 71, 0.35);
}

.logo-edit i {
  font-size: 0.95rem;
}

.logo-meta {
  padding-top: 2.4rem;
  min-width: 0;
}

.logo-meta strong {
  display: block;
  font-size: 0.88rem;
  color: var(--text-main, #0f172a);
}

.logo-meta small {
  display: block;
  margin-top: 0.15rem;
  color: var(--text-muted, #64748b);
  font-size: 0.75rem;
}

.logo-actions {
  display: flex;
  gap: 0.75rem;
  margin-top: 0.4rem;
}

.link-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  border: none;
  background: none;
  padding: 0;
  font: inherit;
  font-size: 0.78rem;
  font-weight: 800;
  color: #e32652;
  cursor: pointer;
}

.link-btn.muted {
  color: #64748b;
}

.hidden-input {
  display: none;
}

.error-row {
  display: grid;
  gap: 0.25rem;
}

.error {
  color: #dc2626;
  font-size: 0.78rem;
}

@media (max-width: 560px) {
  .cover-zone {
    height: 160px;
  }

  .logo-ring {
    width: 72px;
    height: 72px;
  }

  .logo-meta {
    padding-top: 2.1rem;
  }

}
</style>
