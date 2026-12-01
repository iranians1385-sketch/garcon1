<template>
  <div class="qr-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <VenueSetupBanner
      v-if="setupCoach"
      :coach="setupCoach"
      icon="bx bx-qr"
      storage-key="venue-setup-banner-qr"
    />

    <header class="qr-head">
      <div class="qr-head__copy">
        <Link :href="route('venues.index')" class="back-link">
          <i class="bx bx-right-arrow-alt"></i>
          مجموعه‌ها
        </Link>
        <h1>{{ labels.title }}</h1>
        <p>{{ restaurant.title }}</p>
      </div>
    </header>

    <form class="qr-shell" @submit.prevent="submit">
      <aside class="preview-pane">
        <div class="preview-card">
          <div class="preview-card__top">
            <h2>{{ labels.preview }}</h2>
            <span class="live-dot" aria-hidden="true"></span>
          </div>

          <div class="preview-stage">
            <canvas ref="qrCanvasRef" class="qr-canvas"></canvas>
          </div>

          <div class="preview-actions">
            <UiButton type="button" @click="downloadQr">
              <i class="bx bx-download"></i>
              <span>{{ labels.downloadImage }}</span>
            </UiButton>

            <div class="link-box" dir="ltr">
              <code class="link-box__url" :title="menuUrl">{{ menuUrl }}</code>
              <button
                type="button"
                class="link-box__copy"
                :class="{ 'is-copied': linkCopied }"
                :aria-label="linkCopied ? labels.linkCopied : labels.copyLink"
                @click="copyMenuLink"
              >
                <i :class="linkCopied ? 'bx bx-check' : 'bx bx-copy'" aria-hidden="true"></i>
                <span>{{ linkCopied ? labels.linkCopied : labels.copy }}</span>
              </button>
            </div>
          </div>

          <p class="preview-hint">{{ labels.previewHint }}</p>
        </div>
      </aside>

      <div class="controls-pane">
        <section class="control-block control-block--colors">
          <div class="colors-bar">
            <h2>{{ labels.colors }}</h2>
            <div class="colors-bar__swatches">
              <label class="color-chip">
                <span>{{ labels.foreground }}</span>
                <span class="custom-swatch" :title="labels.foreground">
                  <input v-model="form.qr_fg_color" type="color" :aria-label="labels.foreground" />
                  <span class="custom-swatch__fill" :style="{ background: form.qr_fg_color }"></span>
                </span>
              </label>
              <label class="color-chip">
                <span>{{ labels.background }}</span>
                <span class="custom-swatch custom-swatch--bg" :title="labels.background">
                  <input v-model="form.qr_bg_color" type="color" :aria-label="labels.background" />
                  <span class="custom-swatch__fill" :style="{ background: form.qr_bg_color }"></span>
                </span>
              </label>
            </div>
          </div>
        </section>

        <section class="control-block">
          <div class="block-head">
            <h2>{{ labels.centerContent }}</h2>
            <p>{{ labels.centerHint }}</p>
          </div>

          <div class="segmented" role="radiogroup" :aria-label="labels.centerContent">
            <button
              v-for="option in modeOptions"
              :key="option.value"
              type="button"
              class="segmented__btn"
              :class="{ 'is-active': form.qr_mode === option.value }"
              role="radio"
              :aria-checked="form.qr_mode === option.value"
              @click="form.qr_mode = option.value"
            >
              <i :class="option.icon" aria-hidden="true"></i>
              <span>{{ option.label }}</span>
            </button>
          </div>

          <div v-if="form.qr_mode === 2" class="mode-fields">
            <label class="text-field">
              <span>{{ labels.text }}</span>
              <input v-model="form.qr_text" type="text" maxlength="40" :placeholder="restaurant.title" />
            </label>
            <label class="text-color-inline">
              <span>{{ labels.textColor }}</span>
              <span class="custom-swatch custom-swatch--inline">
                <input v-model="form.qr_text_color" type="color" :aria-label="labels.textColor" />
                <span class="custom-swatch__fill" :style="{ background: form.qr_text_color }"></span>
              </span>
            </label>
          </div>

          <div v-else-if="form.qr_mode === 4" class="mode-fields">
            <label class="upload-zone">
              <input type="file" accept="image/png,image/jpg,image/jpeg" @change="onImageChange" />
              <i class="bx bx-image-add" aria-hidden="true"></i>
              <strong>{{ imageLabel }}</strong>
              <small>{{ labels.uploadHint }}</small>
            </label>
          </div>

          <label v-if="form.qr_mode !== 0" class="slider-field">
            <span>
              {{ labels.size }}
              <b>{{ form.qr_mode_size }}</b>
            </span>
            <input v-model.number="form.qr_mode_size" type="range" min="4" max="15" step="1" />
          </label>
        </section>

        <section class="control-block">
          <button
            type="button"
            class="advanced-toggle"
            :aria-expanded="showAdvanced"
            @click="showAdvanced = !showAdvanced"
          >
            <span>
              <i class="bx bx-slider-alt" aria-hidden="true"></i>
              {{ labels.advanced }}
            </span>
            <i :class="showAdvanced ? 'bx bx-chevron-up' : 'bx bx-chevron-down'" aria-hidden="true"></i>
          </button>

          <div v-if="showAdvanced" class="advanced-body">
            <label class="slider-field">
              <span>
                {{ labels.padding }}
                <b>{{ form.qr_padding }}</b>
              </span>
              <input v-model.number="form.qr_padding" type="range" min="0" max="5" step="1" />
              <small>{{ labels.paddingHint }}</small>
            </label>

            <label class="slider-field">
              <span>
                {{ labels.radius }}
                <b>{{ form.qr_radius }}</b>
              </span>
              <input v-model.number="form.qr_radius" type="range" min="0" max="50" step="10" />
              <small>{{ labels.radiusHint }}</small>
            </label>

            <template v-if="form.qr_mode !== 0">
              <label class="slider-field">
                <span>
                  {{ labels.positionX }}
                  <b>{{ form.qr_position_x }}</b>
                </span>
                <input v-model.number="form.qr_position_x" type="range" min="20" max="80" step="1" />
              </label>
              <label class="slider-field">
                <span>
                  {{ labels.positionY }}
                  <b>{{ form.qr_position_y }}</b>
                </span>
                <input v-model.number="form.qr_position_y" type="range" min="20" max="80" step="1" />
              </label>
            </template>
          </div>
        </section>

        <div class="save-bar">
          <UiButton type="submit" :disabled="form.processing">
            {{ form.processing ? labels.saving : labels.saveSettings }}
          </UiButton>
          <p>{{ labels.saveHint }}</p>
        </div>
      </div>
    </form>
  </div>
</template>

<script>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import UiButton from '../../components/ui/UiButton.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';
import VenueSetupBanner from '../../components/venue/VenueSetupBanner.vue';
import { useToast } from '../../composables/useToast';
import { useAppRoute } from '../../composables/useAppRoute';

export default {
  name: 'RestaurantsQrBuilder',
  layout: AppLayout,
  components: { Link, UiButton, UiToastStack, VenueSetupBanner },
  setup() {
    const page = usePage();
    const qrCanvasRef = ref(null);
    const embeddedImage = ref(null);
    const showAdvanced = ref(false);
    const linkCopied = ref(false);
    const imageFileName = ref('');
    const { toasts, showToast, closeToast } = useToast();

    const labels = computed(() => page.props.value?.labels || {});
    const restaurant = computed(() => page.props.value?.restaurant || {});
    const sharedProps = computed(() => page.props.value || {});
    const route = useAppRoute(() => sharedProps.value);

    const isSetupMode = computed(() => {
      if (typeof window === 'undefined') return false;
      return new URLSearchParams(window.location.search).get('setup') === '1';
    });

    const setupCoach = computed(() => page.props.value?.setupCoach || null);

    const setupGuideHref = computed(() => {
      const id = restaurant.value?.id;
      if (!id) return '';
      return typeof globalThis.route === 'function'
        ? globalThis.route('venues.setup', id)
        : `/venues/${id}/setup`;
    });

    const qr = computed(() => page.props.value?.qr || {});
    const menuUrl = computed(() => qr.value.url || '');
    const form = useForm({
      qr_fg_color: qr.value.fg_color || '#000000',
      qr_bg_color: qr.value.bg_color || '#ffffff',
      qr_padding: Number(qr.value.padding ?? 2),
      qr_radius: Number(qr.value.radius ?? 50),
      qr_mode: Number(qr.value.mode ?? 2),
      qr_text: qr.value.text || restaurant.value.title || '',
      qr_text_color: qr.value.text_color || '#111111',
      qr_image: null,
      qr_mode_size: Number(qr.value.mode_size ?? 10),
      qr_position_x: Number(qr.value.position_x ?? 50),
      qr_position_y: Number(qr.value.position_y ?? 50),
    });

    const modeOptions = computed(() => [
      { value: 0, label: labels.value.normal || 'ساده', icon: 'bx bx-qr' },
      { value: 2, label: labels.value.text || 'متن', icon: 'bx bx-text' },
      { value: 4, label: labels.value.image || 'لوگو', icon: 'bx bx-image' },
    ]);

    const imageLabel = computed(() => {
      if (imageFileName.value) return imageFileName.value;
      if (qr.value.image_url) return labels.value.changeImage || 'تغییر تصویر';
      return labels.value.uploadImage || 'آپلود لوگو';
    });

    const drawBrandSignature = (ctx, canvasWidth, qrHeight) => {
      const fontSize = Math.max(22, Math.round(canvasWidth * 0.032));
      const x = Math.round(canvasWidth / 2);
      const y = qrHeight + Math.round(fontSize * 0.72);

      ctx.save();
      ctx.globalAlpha = 0.72;
      ctx.fillStyle = form.qr_fg_color || '#000000';
      ctx.font = `700 ${fontSize}px Nunito, Arial, sans-serif`;
      ctx.direction = 'ltr';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('Garcon', x, y);
      ctx.restore();
    };

    const ensureImage = (url) => new Promise((resolve) => {
      if (!url) return resolve(null);
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = () => resolve(img);
      img.onerror = () => resolve(null);
      img.src = url;
    });

    const drawQr = async () => {
      const canvas = qrCanvasRef.value;
      if (!canvas || !window?.jQuery?.fn?.qrcode) return;

      const temp = document.createElement('div');
      window.jQuery(temp).qrcode({
        text: qr.value.url || window.location.href,
        fill: form.qr_fg_color,
        background: form.qr_bg_color,
        quiet: Number(form.qr_padding),
        radius: 0.01 * Number(form.qr_radius),
        mode: Number(form.qr_mode),
        label: form.qr_text,
        fontcolor: form.qr_text_color,
        image: embeddedImage.value,
        mSize: 0.01 * Number(form.qr_mode_size),
        mPosX: 0.01 * Number(form.qr_position_x),
        mPosY: 0.01 * Number(form.qr_position_y),
        render: 'image',
        fontname: 'Nunito',
        size: 1000,
        ecLevel: 'H',
        minVersion: 3,
      });

      const qrImg = temp.querySelector('img');
      if (!qrImg?.src) return;

      const generated = await ensureImage(qrImg.src);
      if (!generated) return;

      const footerHeight = Math.max(42, Math.round(generated.height * 0.052));
      canvas.width = generated.width;
      canvas.height = generated.height + footerHeight;
      const ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      ctx.fillStyle = form.qr_bg_color || '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(generated, 0, 0);
      drawBrandSignature(ctx, canvas.width, generated.height, footerHeight);
    };

    const onImageChange = async (event) => {
      const file = event?.target?.files?.[0] || null;
      form.qr_image = file;
      imageFileName.value = file?.name || '';
      if (!file) {
        embeddedImage.value = await ensureImage(qr.value.image_url || '');
        await drawQr();
        return;
      }

      const fileUrl = URL.createObjectURL(file);
      embeddedImage.value = await ensureImage(fileUrl);
      await drawQr();
    };

    const downloadQr = () => {
      const canvas = qrCanvasRef.value;
      if (!canvas) return;
      const safeName = String(restaurant.value.title || 'qr')
        .replace(/[^\w\u0600-\u06FF\-]+/g, '-')
        .slice(0, 40);
      const a = document.createElement('a');
      a.download = `${safeName || 'qr-code'}.png`;
      a.href = canvas.toDataURL('image/png');
      a.click();
    };

    const copyMenuLink = async () => {
      const url = menuUrl.value;
      if (!url) return;
      try {
        await navigator.clipboard.writeText(url);
        linkCopied.value = true;
        showToast('success', labels.value.linkCopiedToast || 'لینک منو کپی شد.');
        window.setTimeout(() => {
          linkCopied.value = false;
        }, 2000);
      } catch (error) {
        showToast('error', labels.value.linkCopyFailed || 'کپی لینک ممکن نشد.');
      }
    };

    const submit = () => {
      form.post(route('venues.qrbuilder', restaurant.value.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
          showToast('success', labels.value.saveSuccess || 'تنظیمات QR ذخیره شد.');
          if (isSetupMode.value && setupGuideHref.value) {
            window.setTimeout(() => {
              window.location.href = setupGuideHref.value;
            }, 600);
          }
        },
        onError: () => showToast('error', labels.value.saveFailed || 'ذخیره‌سازی انجام نشد.'),
      });
    };

    watch(
      () => [
        form.qr_fg_color, form.qr_bg_color, form.qr_padding, form.qr_radius, form.qr_mode,
        form.qr_text, form.qr_text_color, form.qr_mode_size, form.qr_position_x, form.qr_position_y,
      ],
      () => {
        drawQr();
      },
    );

    onMounted(async () => {
      const needsAdvanced = (
        Number(form.qr_padding) !== 2
        || Number(form.qr_radius) !== 50
        || Number(form.qr_position_x) !== 50
        || Number(form.qr_position_y) !== 50
      );
      showAdvanced.value = needsAdvanced;

      const appBase = String(globalThis.siteurl || window.location.origin)
        .replace(/\/+$/g, '')
        .replace(/\/[a-z]{2}$/, '');

      if (!window?.jQuery) {
        const jqueryScript = document.createElement('script');
        jqueryScript.src = `${appBase}/assets/global/js/jquery.min.js`;
        document.body.appendChild(jqueryScript);
        await new Promise((resolve) => {
          jqueryScript.onload = resolve;
          jqueryScript.onerror = resolve;
        });
      }

      if (!window?.jQuery?.fn?.qrcode) {
        const script = document.createElement('script');
        script.src = `${appBase}/assets/templates/classic/js/jquery-qrcode.min.js`;
        document.body.appendChild(script);
        await new Promise((resolve) => {
          script.onload = resolve;
          script.onerror = resolve;
        });
      }

      embeddedImage.value = await ensureImage(qr.value.image_url || '');
      await nextTick();
      await drawQr();
    });

    return {
      labels,
      restaurant,
      form,
      route,
      qrCanvasRef,
      toasts,
      closeToast,
      isSetupMode,
      setupCoach,
      setupGuideHref,
      showAdvanced,
      linkCopied,
      menuUrl,
      modeOptions,
      imageLabel,
      onImageChange,
      downloadQr,
      copyMenuLink,
      submit,
    };
  },
};
</script>

<style scoped>
.qr-page {
  --qr-ink: var(--text-main, #1d1d1d);
  --qr-muted: var(--text-muted, #585959);
  --qr-border: var(--panel-border, rgba(0, 0, 0, 0.08));
  --qr-panel: var(--panel-bg, #fff);
  --qr-brand: var(--brand-500, #e32652);
  --qr-soft: var(--nav-hover, rgba(0, 0, 0, 0.03));
  display: grid;
  gap: 1rem;
}

.qr-head {
  padding: 1.05rem 1.15rem;
  border: 1px solid var(--qr-border);
  border-radius: 14px;
  background:
    radial-gradient(ellipse 50% 120% at 100% 0%, rgba(227, 38, 82, 0.06), transparent 55%),
    var(--qr-panel);
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  margin-bottom: 0.55rem;
  color: var(--qr-muted);
  text-decoration: none;
  font-size: 0.84rem;
  font-weight: 600;
}

.back-link:hover {
  color: var(--qr-ink);
}

.qr-head h1 {
  margin: 0;
  font-size: 1.28rem;
  font-weight: 800;
  color: var(--qr-ink);
}

.qr-head p {
  margin: 0.3rem 0 0;
  font-size: 0.86rem;
  color: var(--qr-muted);
}

.qr-shell {
  display: grid;
  grid-template-columns: minmax(280px, 0.9fr) minmax(320px, 1.1fr);
  gap: 1rem;
  align-items: stretch;
}

.preview-pane {
  min-width: 0;
}

.preview-card,
.control-block {
  border: 1px solid var(--qr-border);
  border-radius: 14px;
  background: var(--qr-panel);
}

.preview-card {
  position: sticky;
  top: 5.5rem;
  z-index: 4;
  padding: 1rem;
  display: grid;
  gap: 0.85rem;
}

.preview-card__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
}

.preview-card__top h2,
.block-head h2 {
  margin: 0;
  font-size: 0.98rem;
  font-weight: 800;
  color: var(--qr-ink);
}

.live-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #22c55e;
  box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.15);
}

.preview-stage {
  display: grid;
  place-items: center;
  padding: 1rem;
  border-radius: 12px;
  background: var(--qr-soft);
  border: 1px solid var(--qr-border);
}

.qr-canvas {
  width: min(100%, 320px);
  height: auto;
  display: block;
  border-radius: 10px;
  background: #fff;
}

.preview-actions {
  display: grid;
  gap: 0.55rem;
}

.link-box {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: stretch;
  min-height: 44px;
  border: 1px solid var(--qr-border);
  border-radius: 11px;
  background: var(--qr-soft);
  overflow: hidden;
}

.link-box__url {
  display: block;
  min-width: 0;
  padding: 0.65rem 0.75rem;
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.74rem;
  line-height: 1.35;
  color: var(--qr-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  user-select: all;
}

.link-box__copy {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  padding: 0 0.85rem;
  border: 0;
  border-inline-start: 1px solid var(--qr-border);
  background: var(--qr-panel);
  color: var(--qr-ink);
  font: inherit;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
  white-space: nowrap;
  transition: background 0.15s ease, color 0.15s ease;
}

.link-box__copy:hover {
  background: rgba(227, 38, 82, 0.06);
  color: var(--qr-brand);
}

.link-box__copy.is-copied {
  color: #15803d;
  background: rgba(34, 197, 94, 0.1);
}

.preview-hint,
.block-head p,
.save-bar p,
.slider-field small,
.upload-zone small {
  margin: 0;
  font-size: 0.78rem;
  line-height: 1.5;
  color: var(--qr-muted);
}

.controls-pane {
  display: grid;
  gap: 0.85rem;
}

.control-block {
  padding: 1rem;
  display: grid;
  gap: 0.85rem;
}

.block-head {
  display: grid;
  gap: 0.25rem;
}

.control-block--colors {
  padding: 0.85rem 1rem;
}

.colors-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.colors-bar h2 {
  margin: 0;
  font-size: 0.98rem;
  font-weight: 800;
  color: var(--qr-ink);
  white-space: nowrap;
}

.colors-bar__swatches {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 0.65rem;
}

.color-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  cursor: pointer;
}

.color-chip > span:first-child {
  font-size: 0.8rem;
  font-weight: 600;
  color: var(--qr-muted);
}

.custom-swatch {
  position: relative;
  width: 32px;
  height: 32px;
  border-radius: 999px;
  border: 1px solid var(--qr-border);
  padding: 0;
  overflow: hidden;
  cursor: pointer;
  background: transparent;
  flex: 0 0 auto;
  display: inline-block;
  vertical-align: middle;
}

.custom-swatch__fill {
  position: absolute;
  inset: 0;
}

.custom-swatch--bg {
  box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.06);
}

.custom-swatch input[type='color'] {
  position: absolute;
  inset: 0;
  opacity: 0;
  width: 100%;
  height: 100%;
  cursor: pointer;
  border: 0;
  padding: 0;
}

.custom-swatch--inline {
  display: inline-block;
  vertical-align: middle;
}

.text-color-inline {
  display: inline-flex;
  align-items: center;
  gap: 0.55rem;
}

.text-color-inline > span:first-child {
  font-size: 0.84rem;
  font-weight: 700;
  color: var(--qr-ink);
}

.text-field,
.slider-field {
  display: grid;
  gap: 0.4rem;
}

.text-field > span,
.slider-field > span {
  font-size: 0.84rem;
  font-weight: 700;
  color: var(--qr-ink);
}

.segmented {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.35rem;
  padding: 0.3rem;
  border-radius: 12px;
  background: var(--qr-soft);
  border: 1px solid var(--qr-border);
}

.segmented__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  min-height: 42px;
  border: 0;
  border-radius: 9px;
  background: transparent;
  color: var(--qr-muted);
  font: inherit;
  font-size: 0.84rem;
  font-weight: 700;
  cursor: pointer;
}

.segmented__btn.is-active {
  background: var(--qr-panel);
  color: var(--qr-ink);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.06);
}

.mode-fields {
  display: grid;
  gap: 0.7rem;
}

.text-field input {
  width: 100%;
  min-height: 44px;
  border: 1px solid var(--qr-border);
  border-radius: 11px;
  padding: 0.55rem 0.75rem;
  background: var(--qr-panel);
  color: var(--qr-ink);
  font: inherit;
}

.upload-zone {
  display: grid;
  place-items: center;
  gap: 0.25rem;
  padding: 1.1rem 0.85rem;
  border: 1px dashed var(--qr-border);
  border-radius: 12px;
  background: var(--qr-soft);
  text-align: center;
  cursor: pointer;
  color: var(--qr-ink);
}

.upload-zone input {
  display: none;
}

.upload-zone i {
  font-size: 1.45rem;
  color: var(--qr-brand);
}

.upload-zone strong {
  font-size: 0.9rem;
}

.slider-field input[type='range'] {
  width: 100%;
  accent-color: var(--qr-brand);
}

.slider-field b {
  margin-inline-start: 0.35rem;
  color: var(--qr-muted);
  font-weight: 600;
}

.advanced-toggle {
  display: flex;
  align-items: center;
  justify-content: space-between;
  width: 100%;
  border: 0;
  background: transparent;
  padding: 0;
  color: var(--qr-ink);
  font: inherit;
  font-weight: 800;
  font-size: 0.95rem;
  cursor: pointer;
}

.advanced-toggle span {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.advanced-body {
  display: grid;
  gap: 0.8rem;
  padding-top: 0.15rem;
}

.save-bar {
  display: grid;
  gap: 0.45rem;
}

@media (max-width: 980px) {
  .qr-shell {
    grid-template-columns: 1fr;
  }

  .preview-card {
    position: static;
  }
}
</style>
