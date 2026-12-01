<template>
  <div
    class="img-upload"
    :class="{
      'is-drag': dragOver,
      'has-preview': Boolean(previewUrl),
    }"
    @dragover.prevent="dragOver = true"
    @dragleave.prevent="dragOver = false"
    @drop.prevent="onDrop"
  >
    <template v-if="previewUrl">
      <img :src="previewUrl" :alt="alt" class="img-upload__preview" />
      <div class="img-upload__overlay">
        <button type="button" class="img-upload__btn" @click.stop="pick">
          <i class="bx bx-refresh"></i>
          <span>تعویض</span>
        </button>
        <button type="button" class="img-upload__btn img-upload__btn--danger" @click.stop="clear">
          <i class="bx bx-trash"></i>
          <span>حذف</span>
        </button>
      </div>
    </template>

    <button v-else type="button" class="img-upload__empty" @click="pick">
      <span class="img-upload__icon"><i class="bx bx-cloud-upload"></i></span>
      <strong>{{ title }}</strong>
      <small>{{ hint }}</small>
    </button>

    <input
      ref="inputRef"
      type="file"
      class="img-upload__input"
      accept="image/jpeg,image/png,image/webp,image/gif"
      @change="onFile"
    />
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
  modelValue: { type: [File, Object, String, null], default: null },
  preview: { type: String, default: '' },
  title: { type: String, default: 'افزودن تصویر' },
  hint: { type: String, default: 'بکشید و رها کنید یا کلیک کنید · JPG, PNG, WEBP' },
  alt: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue', 'update:preview', 'clear']);

const inputRef = ref(null);
const dragOver = ref(false);
const localPreview = ref('');

const previewUrl = ref(props.preview || '');

watch(() => props.preview, (value) => {
  if (!props.modelValue || !(props.modelValue instanceof File)) {
    previewUrl.value = value || '';
  }
});

watch(() => props.modelValue, (value) => {
  if (!value) {
    if (localPreview.value) {
      URL.revokeObjectURL(localPreview.value);
      localPreview.value = '';
    }
    previewUrl.value = props.preview || '';
  }
});

const applyFile = (file) => {
  if (!file || !file.type?.startsWith('image/')) return;
  if (localPreview.value) URL.revokeObjectURL(localPreview.value);
  localPreview.value = URL.createObjectURL(file);
  previewUrl.value = localPreview.value;
  emit('update:modelValue', file);
  emit('update:preview', localPreview.value);
};

const onFile = (event) => {
  applyFile(event?.target?.files?.[0]);
  if (inputRef.value) inputRef.value.value = '';
};

const onDrop = (event) => {
  dragOver.value = false;
  applyFile(event.dataTransfer?.files?.[0]);
};

const pick = () => inputRef.value?.click();

const clear = () => {
  if (localPreview.value) {
    URL.revokeObjectURL(localPreview.value);
    localPreview.value = '';
  }
  previewUrl.value = '';
  emit('update:modelValue', null);
  emit('update:preview', '');
  emit('clear');
  if (inputRef.value) inputRef.value.value = '';
};
</script>

<style scoped>
.img-upload {
  position: relative;
  border: 1.5px dashed var(--d-input-border, var(--panel-border, #d7dee8));
  border-radius: 14px;
  min-height: 148px;
  overflow: hidden;
  background:
    radial-gradient(circle at 20% 20%, rgba(227, 38, 82, 0.05), transparent 45%),
    var(--d-soft, var(--btn-soft-bg, #fafbfc));
  transition:
    border-color 0.22s ease,
    background 0.22s ease,
    box-shadow 0.22s ease,
    transform 0.22s ease;
}

.img-upload.is-drag {
  border-color: var(--brand-500, #e32652);
  background: var(--brand-soft, rgba(227, 38, 82, 0.08));
  box-shadow: 0 0 0 3px rgba(227, 38, 82, 0.12);
  transform: scale(1.01);
}

.img-upload.has-preview {
  border-style: solid;
  border-color: var(--d-border, var(--panel-border, #e8eef5));
  min-height: 168px;
}

.img-upload__input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.img-upload__empty {
  width: 100%;
  min-height: 148px;
  border: none;
  background: transparent;
  cursor: pointer;
  display: grid;
  place-items: center;
  gap: 0.35rem;
  padding: 1.1rem;
  text-align: center;
  color: var(--d-muted, var(--text-muted, #64748b));
}

.img-upload__empty:hover .img-upload__icon {
  background: var(--brand-soft, rgba(227, 38, 82, 0.12));
  color: var(--brand-500, #e32652);
  transform: translateY(-2px);
}

.img-upload__icon {
  width: 48px;
  height: 48px;
  border-radius: 14px;
  display: grid;
  place-items: center;
  background: var(--d-btn, var(--d-soft, var(--nav-hover, #eef2f6)));
  color: var(--d-muted, var(--text-muted, #64748b));
  font-size: 1.45rem;
  transition: all 0.22s ease;
  margin-bottom: 0.15rem;
}

.img-upload__empty strong {
  font-size: 0.88rem;
  color: var(--d-text, var(--text-main, #0f172a));
}

.img-upload__empty small {
  font-size: 0.74rem;
  color: var(--d-muted, var(--text-muted, #94a3b8));
  line-height: 1.45;
  max-width: 24ch;
}

.img-upload__preview {
  width: 100%;
  height: 168px;
  object-fit: cover;
  display: block;
}

.img-upload__overlay {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  gap: 0.45rem;
  padding: 0.75rem;
  background: linear-gradient(to top, rgba(15, 23, 42, 0.72), transparent 55%);
  opacity: 0;
  transition: opacity 0.2s ease;
}

.img-upload:hover .img-upload__overlay,
.img-upload:focus-within .img-upload__overlay {
  opacity: 1;
}

.img-upload__btn {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  border: none;
  border-radius: 10px;
  padding: 0.45rem 0.7rem;
  background: var(--d-bg, var(--dropdown-bg, rgba(255, 255, 255, 0.95)));
  color: var(--d-text, var(--text-main, #0f172a));
  font: inherit;
  font-size: 0.76rem;
  font-weight: 700;
  cursor: pointer;
  backdrop-filter: blur(6px);
}

.img-upload__btn--danger {
  color: #dc2626;
}

.img-upload__btn:hover {
  transform: translateY(-1px);
}

@media (hover: none) {
  .img-upload__overlay { opacity: 1; }
}

@media (prefers-reduced-motion: reduce) {
  .img-upload,
  .img-upload__icon,
  .img-upload__overlay,
  .img-upload__btn {
    transition: none !important;
  }
}
</style>
