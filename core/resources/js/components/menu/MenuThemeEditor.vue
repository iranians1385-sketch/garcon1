<template>
  <div class="theme-editor" :class="{ 'is-open': open }">
    <button
      v-if="!open"
      type="button"
      class="theme-editor__fab"
      @click="open = true"
    >
      تنظیم رنگ
    </button>

    <section v-else class="theme-editor__sheet" aria-label="تنظیم رنگ منو">
      <header class="theme-editor__head">
        <div>
          <strong>تنظیم رنگ منو</strong>
          <p>همین صفحه را مشتری می‌بیند. رنگ را عوض کنید و منو را ورق بزنید.</p>
        </div>
        <button type="button" class="theme-editor__hide" @click="open = false">
          مخفی
        </button>
      </header>

      <div class="theme-editor__modes" role="tablist" aria-label="حالت رنگ">
        <button
          type="button"
          :class="{ 'is-active': mode === 'light' }"
          @click="setMode('light', $event)"
        >
          روشن
        </button>
        <button
          type="button"
          :class="{ 'is-active': mode === 'dark' }"
          @click="setMode('dark', $event)"
        >
          تیره
        </button>
      </div>

      <div class="theme-editor__roles">
        <label v-for="role in roles" :key="role.key">
          <span>{{ role.label }}</span>
          <input
            type="color"
            :value="draft[mode][role.key]"
            :aria-label="role.label"
            @input="setColor(role.key, $event.target.value)"
          />
        </label>
      </div>

      <footer class="theme-editor__actions">
        <button type="button" class="theme-editor__ghost" @click="resetMode">
          پیش‌فرض {{ mode === 'dark' ? 'تیره' : 'روشن' }}
        </button>
        <a class="theme-editor__ghost" :href="returnUrl">بازگشت</a>
        <button
          type="button"
          class="theme-editor__save"
          :disabled="saving"
          @click="save"
        >
          {{ saving ? 'در حال ذخیره...' : 'ذخیره رنگ‌ها' }}
        </button>
      </footer>
      <p v-if="message" class="theme-editor__note" :class="{ 'is-error': messageError }">
        {{ message }}
      </p>
    </section>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { applyMenuColorScheme, transitionMenuColorScheme } from '../../composables/useMenuTheme';
import {
  MODERN_THEME_DEFAULTS,
  MODERN_THEME_ROLES,
  applyModernThemePalette,
  cloneModernThemePalette,
  normalizeHex,
  palettesEqual,
  storedModernThemePalette,
} from '../../composables/modernThemePalette';

const props = defineProps({
  palette: { type: Object, default: null },
  saveUrl: { type: String, required: true },
  returnUrl: { type: String, default: '' },
});

const roles = MODERN_THEME_ROLES;
const open = ref(false);
const mode = ref(document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');
const draft = ref(cloneModernThemePalette(storedModernThemePalette(props.palette) || MODERN_THEME_DEFAULTS));
const initialLightAccent = draft.value.light.accent;
const saving = ref(false);
const message = ref('');
const messageError = ref(false);

const applyDraft = () => {
  applyModernThemePalette(cloneModernThemePalette(draft.value));
  applyMenuColorScheme(mode.value, { persist: false });
};

watch(open, (value) => {
  if (!value) return;
  mode.value = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
});

const setMode = (next, event) => {
  if (mode.value === next) return;
  transitionMenuColorScheme(next, event, {
    persist: false,
    afterApply: () => {
      mode.value = next;
    },
  });
};

const setColor = (role, value) => {
  const fallback = draft.value[mode.value][role];
  draft.value[mode.value][role] = normalizeHex(value, fallback);
  applyDraft();
};

const resetMode = () => {
  draft.value[mode.value] = { ...MODERN_THEME_DEFAULTS[mode.value] };
  applyDraft();
};

const save = async () => {
  saving.value = true;
  message.value = '';
  messageError.value = false;
  const palette = palettesEqual(draft.value, MODERN_THEME_DEFAULTS)
    ? null
    : cloneModernThemePalette(draft.value);
  const body = { modern_theme_colors: palette };
  if (draft.value.light.accent !== initialLightAccent) {
    body.brand_color = draft.value.light.accent;
  }

  try {
    const response = await fetch(props.saveUrl, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || data.ok === false) {
      messageError.value = true;
      message.value = data.message || 'ذخیره رنگ‌ها ناموفق بود.';
      return;
    }
    message.value = 'رنگ‌ها ذخیره شد. مشتری همین را می‌بیند.';
  } catch {
    messageError.value = true;
    message.value = 'ارتباط با سرور برقرار نشد.';
  } finally {
    saving.value = false;
  }
};
</script>

<style scoped>
.theme-editor {
  position: fixed;
  z-index: 80;
  inset-inline: 0;
  top: 0;
  display: flex;
  justify-content: center;
  pointer-events: none;
  font-family: var(--mm-font, inherit);
}

.theme-editor__fab,
.theme-editor__sheet {
  pointer-events: auto;
}

.theme-editor__fab {
  display: inline-flex;
  align-items: center;
  gap: .45rem;
  margin-top: calc(.75rem + env(safe-area-inset-top));
  border: 0;
  border-radius: 999px;
  background: linear-gradient(135deg, #e32652, #be123c);
  color: #fff;
  font: inherit;
  font-weight: 800;
  padding: .72rem 1rem;
  box-shadow: 0 12px 28px rgba(227, 38, 82, .34);
}

.theme-editor__fab::before {
  content: '';
  width: .7rem;
  height: .7rem;
  border-radius: 50%;
  background: #fff;
  box-shadow: .85rem 0 0 #f0f1f4, 1.7rem 0 0 #141414;
  margin-inline-end: 1.7rem;
}

.theme-editor__sheet {
  width: min(100% - 1rem, 26rem);
  margin-top: calc(.5rem + env(safe-area-inset-top));
  padding: .85rem;
  border-radius: 22px;
  border: 1px solid rgba(255, 255, 255, .08);
  background:
    radial-gradient(90% 80% at 100% 0%, rgba(227, 38, 82, .28), transparent 42%),
    rgba(18, 18, 20, .94);
  color: #fafafa;
  box-shadow: 0 22px 50px rgba(0, 0, 0, .38);
  backdrop-filter: blur(18px);
}

.theme-editor__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: .75rem;
}

.theme-editor__head strong {
  display: block;
  font-size: .95rem;
}

.theme-editor__head p,
.theme-editor__note {
  margin: .25rem 0 0;
  color: rgba(255, 255, 255, .68);
  font-size: .74rem;
  line-height: 1.6;
}

.theme-editor__hide,
.theme-editor__ghost,
.theme-editor__save {
  border: 0;
  background: transparent;
  font: inherit;
  font-weight: 800;
  cursor: pointer;
}

.theme-editor__hide,
.theme-editor__ghost {
  color: rgba(255, 255, 255, .72);
  text-decoration: none;
}

.theme-editor__modes {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: .3rem;
  margin-top: .8rem;
  padding: .22rem;
  border-radius: 14px;
  background: rgba(255, 255, 255, .06);
}

.theme-editor__modes button {
  border: 0;
  border-radius: 11px;
  min-height: 2.25rem;
  background: transparent;
  color: rgba(255, 255, 255, .62);
  font: inherit;
  font-weight: 800;
}

.theme-editor__modes button.is-active {
  background: #fff;
  color: #141414;
}

.theme-editor__roles {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(4.5rem, 1fr));
  gap: .45rem;
  margin-top: .8rem;
}

.theme-editor__roles label {
  display: grid;
  justify-items: center;
  gap: .35rem;
  color: rgba(255, 255, 255, .78);
  font-size: .68rem;
  font-weight: 800;
  text-align: center;
}

.theme-editor__roles input {
  width: 2.55rem;
  height: 2.55rem;
  padding: .18rem;
  border: 0;
  border-radius: 50%;
  background: transparent;
  box-shadow: 0 0 0 2px rgba(255, 255, 255, .16);
  cursor: pointer;
}

.theme-editor__actions {
  display: flex;
  align-items: center;
  gap: .55rem;
  margin-top: .85rem;
}

.theme-editor__save {
  margin-inline-start: auto;
  border-radius: 999px;
  background: linear-gradient(135deg, #e32652, #be123c);
  color: #fff;
  padding: .65rem 1rem;
  box-shadow: 0 8px 18px rgba(227, 38, 82, .32);
}

.theme-editor__save:disabled {
  opacity: .6;
}

.theme-editor__note.is-error {
  color: #fda4af;
}
</style>
