/**
 * Capacitor bridge — mobile shell + self-hosted realtime alerts (no Firebase).
 * Network banner / back-to-exit live in capacitor-splash.js (always loaded).
 */
import { Capacitor, registerPlugin } from '@capacitor/core';
import { App } from '@capacitor/app';
import { PushNotifications } from '@capacitor/push-notifications';
import { StatusBar, Style } from '@capacitor/status-bar';
import '../css/capacitor-app.css';

const AlertRealtime = registerPlugin('AlertRealtime');

const API_BASE = import.meta.env.VITE_API_BASE_URL ?? window.location.origin;
const REALTIME_TOKEN_ENDPOINT = `${API_BASE}/api/mobile/realtime-token`;

const MIN_START_INTERVAL_MS = 30_000;
const TOKEN_REFRESH_AFTER_MS = 15 * 60_000;
const BATTERY_PROMPT_INTERVAL_MS = 7 * 24 * 60 * 60_000;
const BATTERY_PROMPT_KEY = 'garcon-battery-prompt-at';

let refreshTimer = null;
let startInFlight = null;
let lastStartAt = 0;

function markMobileShell() {
  document.documentElement.classList.add('capacitor-app');
  document.body?.classList.add('capacitor-app');
}

function readTheme() {
  return document.documentElement.getAttribute('data-theme')
    || localStorage.getItem('app-theme')
    || 'light';
}

async function syncStatusBar(theme = readTheme()) {
  if (!Capacitor.isNativePlatform()) {
    return;
  }

  try {
    await StatusBar.setOverlaysWebView({ overlay: false });

    if (theme === 'dark') {
      await StatusBar.setStyle({ style: Style.Dark });
      await StatusBar.setBackgroundColor({ color: '#17171a' });
    } else {
      await StatusBar.setStyle({ style: Style.Light });
      await StatusBar.setBackgroundColor({ color: '#ffffff' });
    }
  } catch (error) {
    console.warn('[Capacitor] status bar sync failed', error);
  }
}

function syncThemeColorMeta(theme = readTheme()) {
  const meta = document.querySelector('meta[name="theme-color"]');
  if (meta) {
    meta.setAttribute('content', theme === 'dark' ? '#17171a' : '#ffffff');
  }
}

function authHeaders() {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const xsrf = document.cookie
    .split('; ')
    .find((row) => row.startsWith('XSRF-TOKEN='))
    ?.split('=')[1];

  return {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
    ...(xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) } : {}),
  };
}

async function requestNotificationPermission() {
  if (!Capacitor.isNativePlatform() || Capacitor.getPlatform() !== 'android') {
    return;
  }

  try {
    let permission = await PushNotifications.checkPermissions();
    if (permission.receive === 'prompt' || permission.receive === 'prompt-with-rationale') {
      permission = await PushNotifications.requestPermissions();
    }
    if (permission.receive !== 'granted') {
      console.warn('[Realtime] notification permission not granted');
    }
  } catch (error) {
    console.warn('[Realtime] permission request skipped', error);
  }
}

async function fetchRealtimeCredentials() {
  const response = await fetch(REALTIME_TOKEN_ENDPOINT, {
    method: 'POST',
    credentials: 'include',
    headers: authHeaders(),
  });

  if (response.status === 401) {
    return null;
  }

  if (!response.ok) {
    throw new Error(`realtime-token failed: ${response.status}`);
  }

  return response.json();
}

async function realtimeStatus() {
  try {
    return await AlertRealtime.status();
  } catch (error) {
    return { running: false, connected: false };
  }
}

async function ensureBackgroundAllowed() {
  const askedAt = Number(localStorage.getItem(BATTERY_PROMPT_KEY) || 0);
  if (Date.now() - askedAt < BATTERY_PROMPT_INTERVAL_MS) {
    return;
  }

  try {
    const result = await AlertRealtime.ensureBackgroundAllowed();
    if (result?.prompted) {
      localStorage.setItem(BATTERY_PROMPT_KEY, String(Date.now()));
    }
  } catch (error) {
    console.warn('[Realtime] battery exemption request skipped', error);
  }
}

async function requestRealtimeStart() {
  if (!navigator.onLine) {
    console.warn('[Realtime] skip start while offline');
    return;
  }

  const payload = await fetchRealtimeCredentials();
  if (!payload?.token || !payload?.url) {
    console.warn('[Realtime] no credentials — stopping alert service');
    await stopRealtimeAlerts();
    return;
  }

  await AlertRealtime.start({
    url: payload.url,
    token: payload.token,
  });
  lastStartAt = Date.now();

  const refreshMs = Math.max(60_000, ((payload.expires_in || 3600) - 300) * 1000);
  if (refreshTimer) {
    window.clearTimeout(refreshTimer);
  }
  refreshTimer = window.setTimeout(() => {
    void startRealtimeAlerts({ force: true });
  }, refreshMs);

  void ensureBackgroundAllowed();
}

async function startRealtimeAlerts({ force = false } = {}) {
  if (!Capacitor.isNativePlatform()) {
    return;
  }

  if (startInFlight) {
    return startInFlight;
  }

  if (!force && Date.now() - lastStartAt < MIN_START_INTERVAL_MS) {
    const status = await realtimeStatus();
    if (status?.running) {
      return;
    }
  }

  startInFlight = requestRealtimeStart();
  try {
    await startInFlight;
  } finally {
    startInFlight = null;
  }
}

async function ensureRealtimeAlerts() {
  if (!Capacitor.isNativePlatform()) {
    return;
  }

  if (!navigator.onLine) {
    return;
  }

  const status = await realtimeStatus();
  if (!status?.running || Date.now() - lastStartAt > TOKEN_REFRESH_AFTER_MS) {
    await startRealtimeAlerts({ force: true });
  }
}

async function stopRealtimeAlerts() {
  if (refreshTimer) {
    window.clearTimeout(refreshTimer);
    refreshTimer = null;
  }
  lastStartAt = 0;

  if (!Capacitor.isNativePlatform()) {
    return;
  }

  try {
    await AlertRealtime.stop();
  } catch (error) {
    console.warn('[Realtime] stop failed', error);
  }
}

function bindThemeSync() {
  window.addEventListener('app-theme-change', (event) => {
    const theme = event.detail?.theme || readTheme();
    void syncStatusBar(theme);
    syncThemeColorMeta(theme);
  });
}

function bindLifecycle() {
  window.addEventListener('garcon:realtime-stop', () => {
    void stopRealtimeAlerts();
  });

  window.addEventListener('garcon:realtime-start', () => {
    void startRealtimeAlerts({ force: true });
  });

  window.addEventListener('garcon:network-online', () => {
    void startRealtimeAlerts({ force: true });
  });

  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      void ensureRealtimeAlerts();
    }
  });
}

async function bootstrap() {
  if (!Capacitor.isNativePlatform()) {
    return;
  }

  markMobileShell();

  if (!localStorage.getItem('app-theme')) {
    localStorage.setItem('app-theme', 'light');
    document.documentElement.setAttribute('data-theme', 'light');
  }

  bindThemeSync();
  bindLifecycle();
  await syncStatusBar();
  syncThemeColorMeta();
  await requestNotificationPermission();

  try {
    await startRealtimeAlerts({ force: true });
  } catch (error) {
    console.error('[Realtime] init failed', error);
  }

  App.addListener('appStateChange', ({ isActive }) => {
    if (isActive) {
      void ensureRealtimeAlerts();
    }
  });

  App.addListener('appUrlOpen', ({ url }) => {
    if (url) {
      window.location.href = url;
    }
  });
}

window.GarconRealtime = {
  start: () => startRealtimeAlerts({ force: true }),
  ensure: ensureRealtimeAlerts,
  stop: stopRealtimeAlerts,
  status: realtimeStatus,
};

void bootstrap();
