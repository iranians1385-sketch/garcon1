import { ref, computed, nextTick, onUnmounted } from 'vue';

const HERO_DEFAULTS = {
  loopBaseUrl: 'assets/kaf/hero/loop/new',
  loopFrameCount: 98,
  loopFrameOffset: 0,
  loopFrameNaming: 'paren1',
  fps: 24,
};

function encodePathSegments(path) {
  return String(path || '')
    .split('/')
    .filter(Boolean)
    .map((part) => encodeURIComponent(decodeURIComponent(part)))
    .join('/');
}

function detectPublicRoot(cfg) {
  const fromConfig = String(cfg.publicRoot || '').replace(/\/+$/g, '');
  if (fromConfig) return fromConfig;

  const assetLink = document.querySelector('link[href*="/assets/"]');
  if (assetLink) {
    try {
      const url = new URL(assetLink.href, window.location.origin);
      const marker = '/assets/';
      const index = url.pathname.indexOf(marker);
      if (index > 0) {
        return `${url.origin}${url.pathname.slice(0, index)}`;
      }
    } catch {
      // fall through
    }
  }

  const { origin, pathname } = window.location;
  const trimmed = pathname.replace(/\/+$/, '');
  const lastSlash = trimmed.lastIndexOf('/');
  if (lastSlash > 0) {
    return `${origin}${trimmed.slice(0, lastSlash)}`;
  }

  return `${origin}${trimmed}`;
}

function resolveHeroBaseUrl(cfg, key) {
  const raw = String(cfg[key] || HERO_DEFAULTS[key] || '').trim();
  if (/^https?:\/\//i.test(raw)) {
    return raw.replace(/\/+$/g, '');
  }

  const relative = raw.replace(/^\/+/, '') || HERO_DEFAULTS[key];
  const root = detectPublicRoot(cfg);
  return `${root}/${encodePathSegments(relative)}`;
}

export function getKafHeroConfig() {
  const cfg = window.__KAF_HERO__ || {};

  return {
    loopBaseUrl: resolveHeroBaseUrl(cfg, 'loopBaseUrl'),
    loopFrameCount: Number(cfg.loopFrameCount) || HERO_DEFAULTS.loopFrameCount,
    loopFrameOffset: Number(cfg.loopFrameOffset) || HERO_DEFAULTS.loopFrameOffset,
    loopFrameNaming: cfg.loopFrameNaming || HERO_DEFAULTS.loopFrameNaming,
    fps: Number(cfg.fps) || HERO_DEFAULTS.fps,
  };
}

export function heroFrameFileName(naming, offset, index) {
  if (naming === 'paren1') {
    return `00 (${index + 1}).webp`;
  }

  return `${String(offset + index).padStart(4, '0')}.webp`;
}

export function kafFrameUrl(baseUrl, frameNumber, naming = 'padded4', frameIndex = frameNumber) {
  const file = naming === 'padded4'
    ? `${String(frameNumber).padStart(4, '0')}.webp`
    : heroFrameFileName(naming, 0, frameIndex);
  return encodeURI(`${String(baseUrl).replace(/\/+$/g, '')}/${file}`);
}

function preloadSequence(baseUrl, offset, count, onFrameLoaded, naming = 'padded4') {
  const results = new Array(count);

  return Promise.all(
    Array.from({ length: count }, (_, i) => {
      const frameNumber = offset + i;
      const file = heroFrameFileName(naming, offset, i);
      const src = encodeURI(`${String(baseUrl).replace(/\/+$/g, '')}/${file}`);

      return new Promise((resolve, reject) => {
        const img = new Image();
        img.decoding = 'async';
        img.onload = () => {
          results[i] = img;
          onFrameLoaded();
          resolve();
        };
        img.onerror = () => reject(new Error(`فریم ${frameNumber} بارگذاری نشد (${src})`));
        img.src = src;
      });
    }),
  ).then(() => results);
}

export function useKafHeroFrames() {
  const loopImages = ref([]);
  const loaded = ref(false);
  const loading = ref(false);
  const progress = ref(0);
  const error = ref(null);
  const currentFrame = ref(0);

  const images = computed(() => loopImages.value);

  let rafId = null;
  let lastTick = 0;
  let frameInterval = 1000 / HERO_DEFAULTS.fps;
  let playbackToken = 0;

  const preload = async () => {
    if (loaded.value || loading.value) return;

    const config = getKafHeroConfig();
    frameInterval = 1000 / config.fps;

    loading.value = true;
    error.value = null;
    progress.value = 0;

    const totalFrames = config.loopFrameCount;
    let completed = 0;
    const onFrameLoaded = () => {
      completed += 1;
      progress.value = completed / totalFrames;
    };

    try {
      const loop = await preloadSequence(
        config.loopBaseUrl,
        config.loopFrameOffset,
        config.loopFrameCount,
        onFrameLoaded,
        config.loopFrameNaming,
      );

      loopImages.value = loop;
      currentFrame.value = 0;
      loaded.value = true;
    } catch (err) {
      error.value = err.message || 'خطا در بارگذاری هیرو';
    } finally {
      loading.value = false;
    }
  };

  const advanceFrame = () => {
    const config = getKafHeroConfig();
    currentFrame.value = (currentFrame.value + 1) % config.loopFrameCount;
  };

  const runAnimation = () => {
    const tick = (time) => {
      if (!lastTick) lastTick = time;

      if (time - lastTick >= frameInterval) {
        advanceFrame();
        lastTick = time;
      }

      rafId = requestAnimationFrame(tick);
    };

    rafId = requestAnimationFrame(tick);
  };

  const startPlayback = async () => {
    if (!loaded.value || loopImages.value.length === 0) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) {
      currentFrame.value = 0;
      return;
    }

    stopLoop();
    lastTick = 0;
    currentFrame.value = 0;

    const token = ++playbackToken;
    await nextTick();
    if (token !== playbackToken) return;

    requestAnimationFrame(() => {
      if (token !== playbackToken) return;
      lastTick = 0;
      runAnimation();
    });
  };

  const startLoop = () => {
    startPlayback();
  };

  const stopLoop = () => {
    playbackToken += 1;
    if (rafId) {
      cancelAnimationFrame(rafId);
      rafId = null;
    }
  };

  onUnmounted(stopLoop);

  return {
    config: computed(() => getKafHeroConfig()),
    images,
    loopImages,
    loaded,
    loading,
    progress,
    error,
    currentFrame,
    preload,
    startPlayback,
    startLoop,
    stopLoop,
  };
}
