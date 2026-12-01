/**
 * Capacitor shell — splash handoff for local dist pages.
 * Offline stays on the branded loader (no hard redirect to offline.html).
 */
import { App } from '@capacitor/app';
import { Capacitor } from '@capacitor/core';
import { Network } from '@capacitor/network';
import { SplashScreen } from '@capacitor/splash-screen';
import { StatusBar, Style } from '@capacitor/status-bar';

const REMOTE_URL =
  import.meta.env.VITE_APP_URL ?? 'https://mydomain.com/employee/app';

const SLOW_LOAD_MS = 11000;
const LABEL_FADE_MS = 180;

type LoaderStage =
  | 'preparing'
  | 'checking'
  | 'connecting'
  | 'almost'
  | 'slow'
  | 'offline';

const STAGE_COPY: Record<LoaderStage, string> = {
  preparing: 'در حال آماده‌سازی…',
  checking: 'بررسی اتصال…',
  connecting: 'در حال اتصال به پنل…',
  almost: 'تقریباً آماده‌ایم…',
  slow: 'اتصال کمی طول کشید',
  offline: 'اینترنت قطع است · دوباره تلاش کنید',
};

let activeStage: LoaderStage | null = null;
let slowTimer: number | undefined;
let splashHidden = false;
let navigating = false;

function loaderEl(): HTMLElement | null {
  return document.getElementById('app-loader');
}

function labelEl(): HTMLElement | null {
  return document.getElementById('loader-label');
}

function actionsEl(): HTMLElement | null {
  return document.getElementById('loader-actions');
}

function setStage(stage: LoaderStage): void {
  if (activeStage === stage) {
    return;
  }

  activeStage = stage;
  const label = labelEl();
  const actions = actionsEl();
  const copy = STAGE_COPY[stage];

  if (!label) {
    return;
  }

  label.classList.add('is-updating');
  window.setTimeout(() => {
    label.textContent = copy;
    label.classList.remove('is-updating');
  }, LABEL_FADE_MS);

  if (actions) {
    actions.hidden = stage !== 'slow' && stage !== 'offline';
  }
}

async function configureNativeChrome(forLoader: boolean): Promise<void> {
  if (!Capacitor.isNativePlatform()) {
    return;
  }

  try {
    if (forLoader) {
      await StatusBar.setStyle({ style: Style.Dark });
      await StatusBar.setBackgroundColor({ color: '#0F0F17' });
      return;
    }

    await StatusBar.setStyle({ style: Style.Light });
    await StatusBar.setBackgroundColor({ color: '#FFFFFF' });
  } catch {
    // StatusBar may be unavailable on some devices.
  }
}

async function hideSplashOnce(): Promise<void> {
  if (splashHidden) {
    return;
  }

  splashHidden = true;
  try {
    await SplashScreen.hide({ fadeOutDuration: 0 });
  } catch {
    // Ignore if splash was already dismissed.
  }
}

async function dismissLoader(): Promise<void> {
  const screen = loaderEl();
  if (screen) {
    screen.classList.add('is-leaving');
    await new Promise((resolve) => window.setTimeout(resolve, 380));
    screen.remove();
  }

  await hideSplashOnce();
  await configureNativeChrome(false);
}

function clearSlowTimer(): void {
  if (slowTimer !== undefined) {
    window.clearTimeout(slowTimer);
    slowTimer = undefined;
  }
}

function armSlowTimer(): void {
  clearSlowTimer();
  slowTimer = window.setTimeout(() => {
    if (activeStage !== 'offline') {
      setStage('slow');
    }
  }, SLOW_LOAD_MS);
}

async function continueWhenOnline(): Promise<void> {
  if (navigating) {
    return;
  }

  setStage('connecting');
  armSlowTimer();
  await hideSplashOnce();

  const configUrl = (window as Window & { CAPACITOR_SERVER_URL?: string })
    .CAPACITOR_SERVER_URL;

  if (configUrl) {
    navigating = true;
    window.location.reload();
    return;
  }

  navigating = true;
  window.location.replace(REMOTE_URL);
}

function wireRetry(): void {
  document.getElementById('loader-retry')?.addEventListener('click', () => {
    void (async () => {
      clearSlowTimer();
      setStage('checking');
      try {
        const status = await Network.getStatus();
        if (!status.connected) {
          setStage('offline');
          await hideSplashOnce();
          return;
        }
      } catch {
        if (!navigator.onLine) {
          setStage('offline');
          await hideSplashOnce();
          return;
        }
      }
      await continueWhenOnline();
    })();
  });
}

async function waitForPaint(): Promise<void> {
  await new Promise<void>((resolve) => {
    requestAnimationFrame(() => requestAnimationFrame(() => resolve()));
  });
}

async function showOfflineOnLoader(): Promise<void> {
  setStage('offline');
  clearSlowTimer();
  await hideSplashOnce();
}

async function navigateToRemoteApp(): Promise<void> {
  setStage('checking');
  const status = await Network.getStatus();

  if (!status.connected) {
    await showOfflineOnLoader();
    return;
  }

  await continueWhenOnline();
}

async function bootstrapRemoteMode(): Promise<void> {
  setStage('checking');
  const status = await Network.getStatus();

  if (!status.connected) {
    await showOfflineOnLoader();
    return;
  }

  setStage('connecting');
  armSlowTimer();
  await hideSplashOnce();

  if (document.readyState === 'complete') {
    setStage('almost');
    clearSlowTimer();
    await dismissLoader();
    return;
  }

  window.addEventListener(
    'load',
    () => {
      void (async () => {
        setStage('almost');
        clearSlowTimer();
        await dismissLoader();
      })();
    },
    { once: true },
  );
}

async function bootstrap(): Promise<void> {
  wireRetry();
  setStage('preparing');
  await configureNativeChrome(true);
  await waitForPaint();
  // Hide native splash as soon as our loader paints — same #0F0F17 bg.
  await hideSplashOnce();

  if (Capacitor.getPlatform() === 'web') {
    await dismissLoader();
    return;
  }

  const configUrl = (window as Window & { CAPACITOR_SERVER_URL?: string })
    .CAPACITOR_SERVER_URL;

  if (configUrl) {
    await bootstrapRemoteMode();
    return;
  }

  await navigateToRemoteApp();
}

void bootstrap();

App.addListener('appStateChange', ({ isActive }) => {
  if (!isActive || navigating) {
    return;
  }

  void Network.getStatus().then((status) => {
    if (!status.connected) {
      void showOfflineOnLoader();
      return;
    }
    if (activeStage === 'offline') {
      void continueWhenOnline();
    }
  });
});

Network.addListener('networkStatusChange', (status) => {
  if (navigating) {
    return;
  }

  if (!status.connected) {
    void showOfflineOnLoader();
    return;
  }

  if (activeStage === 'offline') {
    void continueWhenOnline();
  }
});
