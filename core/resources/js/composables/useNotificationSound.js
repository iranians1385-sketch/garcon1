/**
 * useNotificationSound - Reliable notification audio for order alerts
 *
 * Preloads audio after a user gesture (required by browser autoplay policies)
 * and falls back to Web Audio beeps when files cannot play.
 */

import { ref } from 'vue';
import { alertSoundSource, playableSoundUrl } from '../data/alertSounds';
import { resolveAssetUrl } from './useAssetUrl';

const STORAGE_KEY = 'notification_sound_enabled';

export function useNotificationSound() {
  const isEnabled = ref(true);
  const isUnlocked = ref(false);
  const audioContext = ref(null);
  const audioSources = ref([]);
  let gestureUnlockBound = false;

  const initAudioContext = () => {
    if (typeof window === 'undefined' || audioContext.value) return;

    try {
      audioContext.value = new (window.AudioContext || window.webkitAudioContext)();
    } catch (error) {
      console.warn('AudioContext not supported:', error);
    }
  };

  const resumeAudioContext = async () => {
    initAudioContext();
    if (audioContext.value?.state === 'suspended') {
      await audioContext.value.resume();
    }
  };

  const preloadAudioSources = () => {
    if (audioSources.value.length) return audioSources.value;

    const sources = [
      resolveAssetUrl('global/audio/message.mp3'),
      resolveAssetUrl('global/audio/message.ogg'),
      resolveAssetUrl('global/audio/call-waiter.mp3'),
    ];

    audioSources.value = sources.map((src) => {
      const audio = new Audio(src);
      audio.preload = 'auto';
      return audio;
    });

    return audioSources.value;
  };

  const unlockAudio = async () => {
    await resumeAudioContext();

    const sources = preloadAudioSources();
    let unlocked = false;

    for (const audio of sources) {
      try {
        audio.muted = true;
        audio.currentTime = 0;
        await audio.play();
        audio.pause();
        audio.currentTime = 0;
        audio.muted = false;
        unlocked = true;
      } catch (error) {
        // try next source
      }
    }

    if (!unlocked) {
      try {
        playBeep(80, 440, 0.01);
        unlocked = true;
      } catch (error) {
        // ignore
      }
    }

    isUnlocked.value = unlocked;
    return unlocked;
  };

  const playBeep = (duration = 200, frequency = 800, volume = 0.3) => {
    if (!isEnabled.value) return;

    initAudioContext();

    if (audioContext.value?.state === 'suspended') {
      void audioContext.value.resume();
    }

    try {
      if (!audioContext.value) return;

      const now = audioContext.value.currentTime;
      const oscillator = audioContext.value.createOscillator();
      const gainNode = audioContext.value.createGain();

      oscillator.connect(gainNode);
      gainNode.connect(audioContext.value.destination);

      oscillator.frequency.value = frequency;
      oscillator.type = 'sine';

      gainNode.gain.setValueAtTime(volume, now);
      gainNode.gain.exponentialRampToValueAtTime(0.01, now + duration / 1000);

      oscillator.start(now);
      oscillator.stop(now + duration / 1000);
    } catch (error) {
      console.warn('Could not play beep:', error);
    }
  };

  const playFallbackBeeps = () => {
    playBeep(280, 880, 0.45);
    setTimeout(() => playBeep(280, 1100, 0.35), 320);
  };

  const playAudioFile = async (relativePath) => {
    if (!isEnabled.value) return false;

    await resumeAudioContext();

    try {
      const direct = playableSoundUrl(relativePath);
      const audio = new Audio(direct || resolveAssetUrl(relativePath));
      audio.preload = 'auto';
      audio.currentTime = 0;
      await audio.play();
      return true;
    } catch (error) {
      return false;
    }
  };

  const playKindSound = async (kind, soundKey, soundUrl) => {
    if (!isEnabled.value) return false;

    const primary = await playAudioFile(alertSoundSource(kind, soundKey, soundUrl));
    if (primary) {
      return true;
    }

    if (soundKey && soundKey !== 'default') {
      const fallback = await playAudioFile(alertSoundFile(kind, 'default'));
      if (fallback) {
        return true;
      }
    }

    if (kind === 'counter') {
      playBeep(320, 740, 0.45);
      setTimeout(() => playBeep(260, 980, 0.35), 280);
      return false;
    }

    playFallbackBeeps();
    return false;
  };

  const playNotificationSound = async (soundKey = 'default', soundUrl = '') => playKindSound('order', soundKey, soundUrl);

  const playWaiterCallSound = async (soundKey = 'default', soundUrl = '') => playKindSound('counter', soundKey, soundUrl);

  const toggleSound = (value) => {
    if (typeof value === 'boolean') {
      isEnabled.value = value;
    } else {
      isEnabled.value = !isEnabled.value;
    }
    localStorage.setItem(STORAGE_KEY, isEnabled.value ? '1' : '0');
  };

  const loadPreference = () => {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved !== null) {
      isEnabled.value = saved === '1';
      return;
    }

    const legacy = localStorage.getItem('notification_sound');
    if (legacy !== null) {
      isEnabled.value = legacy === '1';
      localStorage.setItem(STORAGE_KEY, isEnabled.value ? '1' : '0');
    }
  };

  const handleVisibilityChange = () => {
    if (document.visibilityState === 'visible' && isUnlocked.value) {
      void resumeAudioContext();
    }
  };

  const handleUserGesture = () => {
    if (isUnlocked.value) {
      return;
    }

    void unlockAudio().finally(() => {
      if (isUnlocked.value) {
        document.removeEventListener('pointerdown', handleUserGesture);
        document.removeEventListener('keydown', handleUserGesture);
        gestureUnlockBound = false;
      }
    });
  };

  const bindGestureUnlock = () => {
    if (gestureUnlockBound || typeof document === 'undefined') {
      return;
    }

    gestureUnlockBound = true;
    document.addEventListener('pointerdown', handleUserGesture, { passive: true });
    document.addEventListener('keydown', handleUserGesture);
  };

  const init = () => {
    loadPreference();
    preloadAudioSources();
    bindGestureUnlock();
    document.addEventListener('visibilitychange', handleVisibilityChange);
  };

  const cleanup = () => {
    document.removeEventListener('visibilitychange', handleVisibilityChange);
    document.removeEventListener('pointerdown', handleUserGesture);
    document.removeEventListener('keydown', handleUserGesture);
    gestureUnlockBound = false;
  };

  return {
    isEnabled,
    isUnlocked,
    playBeep,
    playNotificationSound,
    playWaiterCallSound,
    unlockAudio,
    toggleSound,
    loadPreference,
    init,
    cleanup,
  };
}
