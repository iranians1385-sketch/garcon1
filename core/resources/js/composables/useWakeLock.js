/**
 * useWakeLock - Keep screen awake while monitoring orders
 *
 * Uses Screen Wake Lock API with a silent-video fallback for older mobile browsers.
 */

import { ref, onUnmounted } from 'vue';

const STORAGE_KEY = 'orders_keep_awake';

export function useWakeLock() {
  const isEnabled = ref(false);
  const isSupported = ref(false);
  const isActive = ref(false);

  let wakeLock = null;
  let noSleepVideo = null;

  const checkSupport = () => {
    isSupported.value = 'wakeLock' in navigator || typeof document !== 'undefined';
  };

  const createNoSleepVideo = () => {
    if (noSleepVideo) return noSleepVideo;

    noSleepVideo = document.createElement('video');
    noSleepVideo.setAttribute('playsinline', '');
    noSleepVideo.setAttribute('webkit-playsinline', '');
    noSleepVideo.muted = true;
    noSleepVideo.loop = true;
    noSleepVideo.style.cssText = 'position:fixed;opacity:0;pointer-events:none;width:1px;height:1px;left:-9999px;top:-9999px;';
    noSleepVideo.src = 'data:video/mp4;base64,AAAAIGZ0eXBpc29tAAACAGlzb21pc28yYXZjMW1wNDEAAAAIZnJlZQAAAs1tZGF0AAACrgYF//+q3EXpvebZSLeWLNgg2SPu73gyNjQgLSBjb3JlIDE1MiByMjg1NCBlOWE1OTAzIC0gSC4yNjQvTVBFRy00IEFWQyBjb2RlYyAtIENvcHlsZWZ0IDIwMDMtMjAxNyAtIGh0dHA6Ly93d3cudmlkZW9sYW4ub3JnL3gyNjQuaHRtbCAtIG9wdGlvbnM6IGNhYmFjPTEgcmVmPTMgZGVibG9jaz0xOjA6MCBhbmFseXNlPTB4MzoweDExMyBtZT1oZXggc3VibWU9NyBwc3k9MSBwc3lfcmQ9MS4wMDowLjAwIG1peGVkX3JlZj0xIG1lX3JhbmdlPTE2IGNocm9tYV9tZT0xIHRyZWxsaXM9MSA4eDhkY3Q9MSBjcW09MCBkZWFkem9uZT0yMSwxMSBmYXN0X3Bza2lwPTEgY2hyb21hX3FwX29mZnNldD0tMiB0aHJlYWRzPTEgbG9va2FoZWFkX3RocmVhZHM9MSBzbGljZWRfdGhyZWFkcz0wIG5yPTAgZGVjaW1hdGU9MSBpbnRlcmxhY2VkPTAgYmx1cmF5X2NvbXBhdD0wIGNvbnN0cmFpbmVkX2ludHJhPTAgYmZyYW1lcz0zIGJfcHlyYW1pZD0yIGJfYWRhcHQ9MSBiX2JpYXM9MCBkaXJlY3Q9MSB3ZWlnaHRiPTEgb3Blbl9nb3A9MCB3ZWlnaHRwPTIga2V5aW50PTI1MCBrZXlpbnRfbWluPTI1IHNjZW5lY3V0PTQwIGludHJhX3JlZnJlc2g9MCByY19sb29rYWhlYWQ9NDAgcmM9Y3JmIG1idHJlZT0xIGNyZj0yMy4wIHFjb21wPTAuNjAgcXBtaW49MCBxcG1heD02OSBxcHN0ZXA9NCBpcF9yYXRpbz0xLjQwIGFxPTE6MS4wMACAAAAAUGWIhAA3//728P4FNjuY0J8r8fH8KAbL9gQRExQSFQAA';
    document.body.appendChild(noSleepVideo);
    return noSleepVideo;
  };

  const releaseNoSleepVideo = async () => {
    if (!noSleepVideo) return;
    try {
      noSleepVideo.pause();
    } catch (error) {
      // ignore
    }
  };

  const requestWakeLock = async () => {
    if ('wakeLock' in navigator) {
      try {
        wakeLock = await navigator.wakeLock.request('screen');
        isActive.value = true;

        wakeLock.addEventListener('release', () => {
          isActive.value = false;
          wakeLock = null;
        });
        return true;
      } catch (error) {
        // fallback below
      }
    }

    try {
      const video = createNoSleepVideo();
      await video.play();
      isActive.value = true;
      return true;
    } catch (error) {
      isActive.value = false;
      return false;
    }
  };

  const releaseWakeLock = async () => {
    if (wakeLock) {
      try {
        await wakeLock.release();
      } catch (error) {
        // ignore
      }
      wakeLock = null;
    }

    await releaseNoSleepVideo();
    isActive.value = false;
  };

  const enable = async () => {
    if (!isSupported.value) return false;

    const granted = await requestWakeLock();
    if (granted) {
      isEnabled.value = true;
      localStorage.setItem(STORAGE_KEY, '1');
    }
    return granted;
  };

  const disable = async () => {
    isEnabled.value = false;
    localStorage.setItem(STORAGE_KEY, '0');
    await releaseWakeLock();
  };

  const toggle = async () => {
    if (isEnabled.value) {
      await disable();
      return false;
    }
    return enable();
  };

  const loadPreference = () => {
    checkSupport();
    const saved = localStorage.getItem(STORAGE_KEY);
    isEnabled.value = saved === '1';
  };

  const reacquireIfNeeded = async () => {
    if (!isEnabled.value || document.visibilityState !== 'visible') return;
    if (!isActive.value) {
      await requestWakeLock();
    }
  };

  const handleVisibilityChange = () => {
    void reacquireIfNeeded();
  };

  const init = async () => {
    loadPreference();
    document.addEventListener('visibilitychange', handleVisibilityChange);

    if (isEnabled.value) {
      await enable();
    }
  };

  const cleanup = async () => {
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    await disable();

    if (noSleepVideo?.parentNode) {
      noSleepVideo.parentNode.removeChild(noSleepVideo);
      noSleepVideo = null;
    }
  };

  onUnmounted(() => {
    void cleanup();
  });

  return {
    isEnabled,
    isSupported,
    isActive,
    enable,
    disable,
    toggle,
    loadPreference,
    init,
    cleanup,
    reacquireIfNeeded,
  };
}
