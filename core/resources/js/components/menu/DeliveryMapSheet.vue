<template>
  <Teleport to="body">
    <Transition name="dms-root">
      <div v-if="open" class="dms-overlay" @click.self="close">
        <section class="dms-sheet" role="dialog" aria-modal="true" aria-labelledby="dms-title">
          <div class="dms-handle" aria-hidden="true" />

          <header class="dms-head">
            <button type="button" class="dms-close" aria-label="بستن" @click="close">
              <ChevronDown :size="20" />
            </button>
            <div class="dms-head__copy">
              <h2 id="dms-title">انتخاب آدرس روی نقشه</h2>
              <p>نقشه را جابه‌جا کنید تا پین روی محل تحویل قرار بگیرد</p>
            </div>
          </header>

          <div class="dms-search-wrap">
            <Search :size="18" class="dms-search-icon" aria-hidden="true" />
            <input
              v-model="searchQuery"
              type="search"
              class="dms-search"
              placeholder="جستجوی محله، خیابان یا مکان..."
              autocomplete="off"
              @input="onSearchInput"
              @keydown.enter.prevent="runSearch"
            >
            <button
              v-if="searchQuery"
              type="button"
              class="dms-search-clear"
              aria-label="پاک کردن"
              @click="clearSearch"
            >
              ×
            </button>
          </div>

          <ul v-if="searchResults.length" class="dms-results">
            <li v-for="(row, index) in searchResults" :key="index">
              <button type="button" @click="selectSearchResult(row)">
                <strong>{{ row.title || row.label }}</strong>
                <span>{{ row.label }}</span>
              </button>
            </li>
          </ul>

          <div class="dms-map-stage">
            <div ref="mapEl" class="dms-map" :class="{ 'is-loading': mapLoading }">
              <p v-if="mapLoading" class="dms-map-loading">در حال بارگذاری نقشه...</p>
            </div>

            <div class="dms-pin" aria-hidden="true">
              <MapPin :size="34" />
              <span class="dms-pin__shadow" />
            </div>

            <button
              type="button"
              class="dms-locate"
              :disabled="locating"
              aria-label="مکان فعلی من"
              @click="goToMyLocation"
            >
              <LocateFixed :size="18" />
            </button>
          </div>

          <footer class="dms-foot">
            <div class="dms-preview" :class="{ 'is-empty': !previewAddress && !resolving }">
              <p class="dms-preview__label">آدرس انتخاب‌شده</p>
              <p v-if="resolving" class="dms-preview__text is-loading-text">در حال یافتن آدرس...</p>
              <p v-else-if="previewAddress" class="dms-preview__text">{{ previewAddress }}</p>
              <p v-else class="dms-preview__text is-muted">روی نقشه محل تحویل را مشخص کنید</p>
            </div>

            <button
              type="button"
              class="dms-confirm"
              :disabled="!canConfirm"
              @click="confirm"
            >
              تأیید آدرس
            </button>
          </footer>
        </section>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onUnmounted, ref, watch } from 'vue';
import { ChevronDown, LocateFixed, MapPin, Search } from '@lucide/vue';
import { getApiBase } from '../../composables/useMenuBootstrap';
import { useScrollLock } from '../../composables/useScrollLock';

const props = defineProps({
  open: { type: Boolean, default: false },
  lat: { type: Number, default: null },
  lng: { type: Number, default: null },
  address: { type: String, default: '' },
});

const emit = defineEmits(['close', 'confirm']);

useScrollLock(computed(() => props.open));

const mapEl = ref(null);
const mapLoading = ref(true);
const locating = ref(false);
const resolving = ref(false);
const searchQuery = ref('');
const searchResults = ref([]);
const previewAddress = ref('');
const previewLat = ref(null);
const previewLng = ref(null);

const DEFAULT_CENTER = [35.6892, 51.3890];
const LEAFLET_CSS = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
const LEAFLET_JS = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';

let map = null;
let reverseTimer = null;
let searchTimer = null;

const canConfirm = computed(() => Boolean(
  !resolving.value
  && previewAddress.value.trim()
  && previewLat.value != null
  && previewLng.value != null,
));

function loadStyle(href) {
  return new Promise((resolve, reject) => {
    if (document.querySelector(`link[href="${href}"]`)) {
      resolve();
      return;
    }
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = href;
    link.onload = () => resolve();
    link.onerror = () => reject(new Error('css load failed'));
    document.head.appendChild(link);
  });
}

function loadScript(src) {
  return new Promise((resolve, reject) => {
    if (window.L) {
      resolve();
      return;
    }
    const script = document.createElement('script');
    script.src = src;
    script.async = true;
    script.onload = () => resolve();
    script.onerror = () => reject(new Error('script load failed'));
    document.head.appendChild(script);
  });
}

async function mapApi(path, params = {}) {
  const base = getApiBase();
  const url = new URL(`${base}${path.startsWith('/') ? path : `/${path}`}`, window.location.origin);
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      url.searchParams.set(key, String(value));
    }
  });
  const response = await fetch(url.toString(), {
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    credentials: 'same-origin',
  });
  return response.json();
}

async function reverseAt(lat, lng, { fast = true } = {}) {
  resolving.value = true;
  try {
    const data = await mapApi('/map/reverse', { lat, lon: lng, fast: fast ? 1 : 0 });
    if (data?.success && data.address) {
      previewAddress.value = data.address;
      previewLat.value = lat;
      previewLng.value = lng;
    }
  } finally {
    resolving.value = false;
  }
}

function scheduleReverse() {
  if (!map) return;
  if (reverseTimer) clearTimeout(reverseTimer);
  reverseTimer = setTimeout(() => {
    const center = map.getCenter();
    void reverseAt(center.lat, center.lng, { fast: true });
  }, 380);
}

async function runSearch() {
  const q = searchQuery.value.trim();
  if (q.length < 2) return;
  const center = map?.getCenter();
  const data = await mapApi('/map/search', {
    q,
    lat: center?.lat,
    lon: center?.lng,
  });
  searchResults.value = Array.isArray(data?.results) ? data.results : [];
}

function onSearchInput() {
  if (searchTimer) clearTimeout(searchTimer);
  const q = searchQuery.value.trim();
  if (q.length < 2) {
    searchResults.value = [];
    return;
  }
  searchTimer = setTimeout(() => {
    void runSearch();
  }, 320);
}

function clearSearch() {
  searchQuery.value = '';
  searchResults.value = [];
}

function selectSearchResult(row) {
  searchResults.value = [];
  searchQuery.value = row.title || row.label;
  if (!map) return;
  map.setView([row.lat, row.lng], 16, { animate: true });
  previewAddress.value = row.label;
  previewLat.value = row.lat;
  previewLng.value = row.lng;
  void reverseAt(row.lat, row.lng, { fast: false });
}

function goToMyLocation() {
  if (!navigator.geolocation) return;
  locating.value = true;
  navigator.geolocation.getCurrentPosition(
    (pos) => {
      locating.value = false;
      if (!map) return;
      map.setView([pos.coords.latitude, pos.coords.longitude], 16, { animate: true });
      scheduleReverse();
    },
    () => {
      locating.value = false;
    },
    { enableHighAccuracy: true, timeout: 12000 },
  );
}

async function initMap() {
  mapLoading.value = true;
  try {
    await Promise.all([loadStyle(LEAFLET_CSS), loadScript(LEAFLET_JS)]);
    await nextTick();
    if (!mapEl.value || !window.L) return;

    const startLat = props.lat ?? DEFAULT_CENTER[0];
    const startLng = props.lng ?? DEFAULT_CENTER[1];

    map = window.L.map(mapEl.value, {
      center: [startLat, startLng],
      zoom: props.lat ? 16 : 13,
      zoomControl: false,
      attributionControl: false,
    });

    const tileBase = getApiBase().replace(/\/+$/, '');
    window.L.tileLayer(`${tileBase}/map/tiles/{z}/{x}/{y}.png`, {
      maxZoom: 20,
      minZoom: 5,
    }).addTo(map);

    window.L.control.zoom({ position: 'bottomleft' }).addTo(map);

    map.on('moveend', scheduleReverse);

    previewAddress.value = props.address || '';
    previewLat.value = props.lat;
    previewLng.value = props.lng;

    if (props.lat && props.lng) {
      map.setView([props.lat, props.lng], 16);
    } else {
      scheduleReverse();
    }

    setTimeout(() => map?.invalidateSize(), 150);
  } finally {
    mapLoading.value = false;
  }
}

function destroyMap() {
  if (reverseTimer) clearTimeout(reverseTimer);
  if (searchTimer) clearTimeout(searchTimer);
  if (map) {
    map.remove();
    map = null;
  }
}

function close() {
  emit('close');
}

function confirm() {
  if (!canConfirm.value) return;
  emit('confirm', {
    address: previewAddress.value.trim(),
    lat: previewLat.value,
    lng: previewLng.value,
  });
  emit('close');
}

watch(
  () => props.open,
  (isOpen) => {
    if (isOpen) {
      previewAddress.value = props.address || '';
      previewLat.value = props.lat;
      previewLng.value = props.lng;
      searchQuery.value = '';
      searchResults.value = [];
      void nextTick(() => initMap());
      return;
    }
    destroyMap();
  },
);

onUnmounted(() => {
  destroyMap();
});
</script>

<style scoped>
.dms-overlay {
  position: fixed;
  inset: 0;
  z-index: 12000;
  display: flex;
  align-items: flex-end;
  justify-content: center;
  background: rgba(0, 0, 0, 0.62);
  backdrop-filter: blur(4px);
}

.dms-sheet {
  width: min(100%, 520px);
  height: min(92dvh, 760px);
  display: flex;
  flex-direction: column;
  background: var(--mm-bg, #121110);
  color: var(--mm-text, #f0e8dc);
  border-radius: 18px 18px 0 0;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-bottom: 0;
  box-shadow: 0 -24px 60px rgba(0, 0, 0, 0.45);
  overflow: hidden;
}

.dms-handle {
  width: 42px;
  height: 4px;
  border-radius: 99px;
  background: rgba(255, 255, 255, 0.18);
  margin: 0.55rem auto 0;
  flex-shrink: 0;
}

.dms-head {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  padding: 0.65rem 1rem 0.75rem;
  flex-shrink: 0;
}

.dms-close {
  flex-shrink: 0;
  width: 2.2rem;
  height: 2.2rem;
  display: grid;
  place-items: center;
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.04);
  color: inherit;
  cursor: pointer;
}

.dms-head__copy h2 {
  margin: 0;
  font-size: 1rem;
  font-weight: 800;
  letter-spacing: -0.02em;
}

.dms-head__copy p {
  margin: 0.25rem 0 0;
  font-size: 0.76rem;
  color: rgba(255, 255, 255, 0.58);
  line-height: 1.45;
}

.dms-search-wrap {
  position: relative;
  margin: 0 1rem 0.65rem;
  flex-shrink: 0;
}

.dms-search-icon {
  position: absolute;
  right: 0.75rem;
  top: 50%;
  transform: translateY(-50%);
  color: rgba(255, 255, 255, 0.45);
  pointer-events: none;
}

.dms-search {
  width: 100%;
  border: 1px solid rgba(255, 255, 255, 0.12);
  background: rgba(255, 255, 255, 0.05);
  color: inherit;
  border-radius: 12px;
  padding: 0.72rem 2.2rem 0.72rem 0.75rem;
  font: inherit;
  font-size: 0.86rem;
}

.dms-search-clear {
  position: absolute;
  left: 0.55rem;
  top: 50%;
  transform: translateY(-50%);
  border: 0;
  background: transparent;
  color: rgba(255, 255, 255, 0.55);
  font-size: 1.2rem;
  line-height: 1;
  cursor: pointer;
}

.dms-results {
  list-style: none;
  margin: 0 1rem 0.55rem;
  padding: 0;
  max-height: 8.5rem;
  overflow-y: auto;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  flex-shrink: 0;
}

.dms-results button {
  width: 100%;
  text-align: right;
  border: 0;
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
  background: rgba(255, 255, 255, 0.02);
  color: inherit;
  padding: 0.65rem 0.8rem;
  cursor: pointer;
  display: grid;
  gap: 0.15rem;
}

.dms-results button:hover {
  background: rgba(255, 255, 255, 0.06);
}

.dms-results strong {
  font-size: 0.82rem;
  font-weight: 700;
}

.dms-results span {
  font-size: 0.74rem;
  color: rgba(255, 255, 255, 0.58);
  line-height: 1.4;
}

.dms-map-stage {
  position: relative;
  flex: 1;
  min-height: 0;
  margin: 0 1rem;
  border-radius: 14px;
  overflow: hidden;
  border: 1px solid rgba(255, 255, 255, 0.1);
}

.dms-map {
  width: 100%;
  height: 100%;
}

.dms-map.is-loading {
  display: grid;
  place-items: center;
  background: rgba(255, 255, 255, 0.03);
}

.dms-map-loading {
  margin: 0;
  font-size: 0.82rem;
  color: rgba(255, 255, 255, 0.55);
}

.dms-pin {
  position: absolute;
  left: 50%;
  top: 50%;
  transform: translate(-50%, calc(-100% + 4px));
  z-index: 500;
  color: #ef4444;
  pointer-events: none;
  filter: drop-shadow(0 6px 10px rgba(0, 0, 0, 0.35));
}

.dms-pin__shadow {
  display: block;
  width: 12px;
  height: 4px;
  margin: -2px auto 0;
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.28);
}

.dms-locate {
  position: absolute;
  left: 0.75rem;
  bottom: 0.75rem;
  z-index: 500;
  width: 2.4rem;
  height: 2.4rem;
  display: grid;
  place-items: center;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 12px;
  background: rgba(18, 17, 16, 0.88);
  color: #fff;
  cursor: pointer;
  backdrop-filter: blur(8px);
}

.dms-locate:disabled {
  opacity: 0.5;
}

.dms-foot {
  flex-shrink: 0;
  padding: 0.85rem 1rem calc(0.95rem + env(safe-area-inset-bottom));
  display: grid;
  gap: 0.65rem;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
  background: rgba(255, 255, 255, 0.02);
}

.dms-preview {
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  padding: 0.7rem 0.8rem;
  background: rgba(255, 255, 255, 0.03);
}

.dms-preview.is-empty {
  border-style: dashed;
}

.dms-preview__label {
  margin: 0 0 0.25rem;
  font-size: 0.72rem;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.52);
}

.dms-preview__text {
  margin: 0;
  font-size: 0.84rem;
  line-height: 1.55;
}

.dms-preview__text.is-muted {
  color: rgba(255, 255, 255, 0.45);
}

.dms-preview__text.is-loading-text {
  color: var(--mm-accent, #d4b87a);
}

.dms-confirm {
  width: 100%;
  border: 0;
  border-radius: 12px;
  padding: 0.85rem 1rem;
  font: inherit;
  font-size: 0.92rem;
  font-weight: 800;
  background: var(--mm-accent, #d4b87a);
  color: #121110;
  cursor: pointer;
  transition: opacity 0.15s ease, transform 0.15s ease;
}

.dms-confirm:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}

.dms-confirm:not(:disabled):active {
  transform: scale(0.99);
}

.dms-root-enter-active,
.dms-root-leave-active {
  transition: opacity 0.22s ease;
}

.dms-root-enter-active .dms-sheet,
.dms-root-leave-active .dms-sheet {
  transition: transform 0.28s cubic-bezier(0.32, 0.72, 0, 1);
}

.dms-root-enter-from,
.dms-root-leave-to {
  opacity: 0;
}

.dms-root-enter-from .dms-sheet,
.dms-root-leave-to .dms-sheet {
  transform: translateY(100%);
}
</style>

<style>
.dms-map .leaflet-control-zoom {
  border: 0 !important;
  overflow: hidden;
  border-radius: 10px !important;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25) !important;
}

.dms-map .leaflet-control-zoom a {
  background: rgba(18, 17, 16, 0.9) !important;
  color: #fff !important;
  border-color: rgba(255, 255, 255, 0.1) !important;
}
</style>
