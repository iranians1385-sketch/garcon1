<template>
  <div class="sound-field">
    <div class="sound-field__head">
      <div>
        <strong>{{ title }}</strong>
        <p>{{ description }}</p>
      </div>
    </div>

    <div class="sound-options" role="radiogroup" :aria-label="title">
      <div
        v-for="sound in sounds"
        :key="sound.key"
        class="sound-option"
        :class="{ 'is-selected': sound.key === modelValue }"
      >
        <button
          type="button"
          class="sound-option__pick"
          role="radio"
          :aria-checked="sound.key === modelValue"
          @click="select(sound.key)"
        >
          <span class="sound-option__radio" aria-hidden="true"></span>
          <span class="sound-option__copy">
            <span class="sound-option__label">{{ sound.label }}</span>
            <span v-if="sound.hint" class="sound-option__hint">{{ sound.hint }}</span>
          </span>
        </button>
        <button
          type="button"
          class="sound-option__play"
          :disabled="playingKey === sound.key"
          :aria-label="`شنیدن ${sound.label}`"
          @click="preview(sound)"
        >
          <i class="bx bx-play"></i>
        </button>
      </div>

      <div class="sound-option" :class="{ 'is-selected': modelValue === 'custom' }">
        <button
          type="button"
          class="sound-option__pick"
          role="radio"
          :aria-checked="modelValue === 'custom'"
          @click="select('custom')"
        >
          <span class="sound-option__radio" aria-hidden="true"></span>
          <span class="sound-option__copy">
            <span class="sound-option__label">صدای خودم</span>
            <span class="sound-option__hint">فایل کوتاه mp3، wav، ogg یا m4a — حداکثر ۱.۵ مگابایت</span>
          </span>
        </button>
        <button
          v-if="customSource"
          type="button"
          class="sound-option__play"
          :disabled="playingKey === 'custom'"
          aria-label="شنیدن صدای شخصی"
          @click="previewCustom"
        >
          <i class="bx bx-play"></i>
        </button>
      </div>
    </div>

    <div v-if="modelValue === 'custom'" class="sound-upload">
      <div class="sound-upload__file">
        <i class="bx bx-music"></i>
        <span>{{ pendingLabel || customName || 'هنوز فایلی انتخاب نشده' }}</span>
      </div>
      <div class="sound-upload__actions">
        <label class="sound-upload__btn">
          <input
            ref="fileInput"
            type="file"
            accept=".mp3,.wav,.ogg,.m4a,audio/mpeg,audio/wav,audio/ogg,audio/mp4"
            @change="onFile"
          >
          {{ customSource ? 'تعویض فایل' : 'انتخاب فایل' }}
        </label>
        <button
          v-if="customSource || customUrl"
          type="button"
          class="sound-upload__btn sound-upload__btn--ghost"
          @click="clearCustom"
        >
          حذف
        </button>
      </div>
      <p v-if="localError" class="sound-field__error">{{ localError }}</p>
    </div>

    <p v-if="error" class="sound-field__error">{{ error }}</p>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { resolveAssetUrl } from '../../composables/useAssetUrl';
import { alertSoundFile, playableSoundUrl } from '../../data/alertSounds';

const MAX_BYTES = 1572864;
const ALLOWED = ['mp3', 'wav', 'ogg', 'm4a'];

const props = defineProps({
  modelValue: { type: String, default: 'default' },
  sounds: { type: Array, default: () => [] },
  kind: { type: String, default: 'order' },
  title: { type: String, required: true },
  description: { type: String, default: '' },
  error: { type: String, default: '' },
  customUrl: { type: String, default: '' },
  customName: { type: String, default: '' },
  pendingFile: { type: Object, default: null },
});

const emit = defineEmits(['update:modelValue', 'file', 'clear-custom']);

const playingKey = ref('');
const localError = ref('');
const fileInput = ref(null);
const objectUrl = ref('');
let previewAudio = null;

const pendingLabel = computed(() => props.pendingFile?.name || '');
const customSource = computed(() => objectUrl.value || props.customUrl || '');

watch(() => props.pendingFile, (file) => {
  if (objectUrl.value) {
    URL.revokeObjectURL(objectUrl.value);
    objectUrl.value = '';
  }
  if (file) {
    objectUrl.value = URL.createObjectURL(file);
  }
}, { immediate: true });

const select = (key) => {
  localError.value = '';
  emit('update:modelValue', key);
};

const stopPreview = () => {
  if (!previewAudio) return;
  previewAudio.pause();
  previewAudio.currentTime = 0;
  previewAudio = null;
  playingKey.value = '';
};

const playSource = async (key, source) => {
  stopPreview();
  const direct = playableSoundUrl(source);
  const audio = new Audio(direct || resolveAssetUrl(source));
  previewAudio = audio;
  playingKey.value = key;
  audio.addEventListener('ended', stopPreview, { once: true });
  try {
    await audio.play();
  } catch (error) {
    stopPreview();
  }
};

const preview = async (sound) => {
  const file = sound.file || alertSoundFile(props.kind, sound.key);
  await playSource(sound.key, file);
};

const previewCustom = async () => {
  if (!customSource.value) return;
  await playSource('custom', customSource.value);
};

const onFile = (event) => {
  const file = event.target?.files?.[0];
  event.target.value = '';
  if (!file) return;

  const extension = String(file.name || '').split('.').pop().toLowerCase();
  if (!ALLOWED.includes(extension)) {
    localError.value = 'فقط mp3، wav، ogg یا m4a قابل قبول است.';
    return;
  }
  if (file.size > MAX_BYTES) {
    localError.value = 'حجم فایل باید کمتر از ۱.۵ مگابایت باشد.';
    return;
  }

  localError.value = '';
  emit('file', file);
  emit('update:modelValue', 'custom');
};

const clearCustom = () => {
  localError.value = '';
  if (objectUrl) {
    URL.revokeObjectURL(objectUrl);
    objectUrl = '';
  }
  emit('file', null);
  emit('clear-custom');
};

onBeforeUnmount(() => {
  stopPreview();
  if (objectUrl.value) URL.revokeObjectURL(objectUrl.value);
});
</script>

<style scoped>
.sound-field {
  display: grid;
  gap: 0.7rem;
  padding: 0.9rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  background: var(--btn-soft-bg, transparent);
}

.sound-field__head strong,
.sound-option__label {
  display: block;
  color: var(--text-main, #1d1d1d);
}

.sound-field__head strong {
  font-size: 0.9rem;
}

.sound-field__head p,
.sound-option__hint {
  margin: 0.2rem 0 0;
  color: var(--text-muted, #585959);
  font-size: 0.78rem;
  line-height: 1.5;
}

.sound-options {
  display: grid;
  gap: 0.4rem;
}

.sound-option {
  display: flex;
  align-items: stretch;
  min-height: 58px;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  border-radius: 10px;
  background: var(--input-bg, #fff);
  color: var(--text-main, #1d1d1d);
}

.sound-option.is-selected {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
}

.sound-option__pick {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 0.65rem;
  padding: 0.65rem 0.75rem;
  border: 0;
  background: transparent;
  color: inherit;
  text-align: right;
  cursor: pointer;
}

.sound-option__radio {
  width: 16px;
  height: 16px;
  flex-shrink: 0;
  border-radius: 50%;
  border: 2px solid color-mix(in srgb, var(--text-muted, #585959) 65%, transparent);
  background: transparent;
}

.sound-option.is-selected .sound-option__radio {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-500, #e32652);
  box-shadow: inset 0 0 0 3px var(--input-bg, #fff);
}

.sound-option__copy {
  min-width: 0;
}

.sound-option__label {
  font-size: 0.84rem;
  font-weight: 700;
}

.sound-option__play {
  width: 42px;
  flex-shrink: 0;
  border: 0;
  border-inline-start: 1px solid var(--panel-border, rgba(0, 0, 0, 0.08));
  background: transparent;
  color: var(--text-main, #1d1d1d);
  cursor: pointer;
  font-size: 1.25rem;
}

.sound-option.is-selected .sound-option__play {
  border-inline-start-color: color-mix(in srgb, var(--brand-500, #e32652) 35%, transparent);
  color: var(--text-main, #1d1d1d);
}

.sound-option__play:disabled {
  opacity: 0.45;
  cursor: wait;
}

.sound-upload {
  display: grid;
  gap: 0.55rem;
  padding: 0.75rem;
  border-radius: 10px;
  border: 1px dashed color-mix(in srgb, var(--brand-500, #e32652) 45%, var(--panel-border, transparent));
  background: var(--input-bg, #fff);
}

.sound-upload__file {
  display: flex;
  align-items: center;
  gap: 0.45rem;
  min-width: 0;
  color: var(--text-main, #1d1d1d);
  font-size: 0.8rem;
}

.sound-upload__file span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sound-upload__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.sound-upload__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 34px;
  padding: 0.35rem 0.75rem;
  border: 0;
  border-radius: 8px;
  background: var(--brand-500, #e32652);
  color: #fff;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}

.sound-upload__btn input {
  display: none;
}

.sound-upload__btn--ghost {
  background: transparent;
  color: var(--text-main, #1d1d1d);
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.12));
}

.sound-field__error {
  margin: 0;
  color: #f87171;
  font-size: 0.78rem;
}
</style>
