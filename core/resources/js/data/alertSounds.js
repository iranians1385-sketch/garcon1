import catalog from './alert-sounds.json';

export const DEFAULT_ALERT_SOUND = catalog.default || 'default';

export const ALERT_SOUNDS = Array.isArray(catalog.sounds) ? catalog.sounds : [];

const ORDER_DEFAULT = 'global/audio/message.mp3';
const COUNTER_DEFAULT = 'global/audio/call-waiter.mp3';

export const CUSTOM_ALERT_SOUND = 'custom';

export function normalizeAlertSound(key) {
  const value = String(key || '').trim();
  if (value === CUSTOM_ALERT_SOUND) {
    return CUSTOM_ALERT_SOUND;
  }
  return ALERT_SOUNDS.some((sound) => sound.key === value) ? value : DEFAULT_ALERT_SOUND;
}

export function alertSoundFile(kind, key) {
  const normalized = normalizeAlertSound(key);
  if (normalized === DEFAULT_ALERT_SOUND || normalized === CUSTOM_ALERT_SOUND) {
    return kind === 'counter' ? COUNTER_DEFAULT : ORDER_DEFAULT;
  }

  const sound = ALERT_SOUNDS.find((item) => item.key === normalized);
  return sound?.file || (kind === 'counter' ? COUNTER_DEFAULT : ORDER_DEFAULT);
}

export function alertSoundSource(kind, key, url) {
  if (normalizeAlertSound(key) === CUSTOM_ALERT_SOUND && url) {
    return url;
  }
  return alertSoundFile(kind, key);
}

export function playableSoundUrl(source) {
  const value = String(source || '');
  if (/^https?:\/\//i.test(value) || value.startsWith('blob:')) {
    return value;
  }
  return null;
}
