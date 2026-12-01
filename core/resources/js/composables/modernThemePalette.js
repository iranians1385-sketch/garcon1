export const MODERN_THEME_ROLES = [
  { key: 'accent', label: 'رنگ اصلی' },
  { key: 'bg', label: 'پس‌زمینه' },
  { key: 'surface', label: 'کارت‌ها' },
  { key: 'text', label: 'متن' },
  { key: 'muted', label: 'متن کم‌رنگ' },
];

export const MODERN_THEME_DEFAULTS = {
  light: {
    accent: '#e32652',
    bg: '#ffffff',
    surface: '#ffffff',
    text: '#141414',
    muted: '#6b7280',
  },
  dark: {
    accent: '#e32652',
    bg: '#1c1c1e',
    surface: '#18181b',
    text: '#fafafa',
    muted: '#a1a1aa',
  },
};

const STYLE_ID = 'modern-theme-palette';
const HEX = /^#[0-9a-f]{6}$/i;

export function normalizeHex(value, fallback) {
  const hex = String(value || '').trim().toLowerCase();
  return HEX.test(hex) ? hex : fallback;
}

export function cloneModernThemePalette(palette = MODERN_THEME_DEFAULTS) {
  return {
    light: { ...palette.light },
    dark: { ...palette.dark },
  };
}

export function palettesEqual(left, right) {
  return ['light', 'dark'].every((mode) => (
    MODERN_THEME_ROLES.every((role) => left?.[mode]?.[role.key] === right?.[mode]?.[role.key])
  ));
}

export function normalizeModernThemePalette(value) {
  if (!value || typeof value !== 'object') return null;

  const source = value;
  const palette = cloneModernThemePalette();
  let valid = true;

  ['light', 'dark'].forEach((mode) => {
    const colors = source[mode];
    if (!colors || typeof colors !== 'object') {
      valid = false;
      return;
    }

    MODERN_THEME_ROLES.forEach((role) => {
      const hex = String(colors[role.key] || '').trim().toLowerCase();
      if (!HEX.test(hex)) {
        valid = false;
        return;
      }
      palette[mode][role.key] = hex;
    });
  });

  return valid ? palette : null;
}

export function storedModernThemePalette(value) {
  const palette = normalizeModernThemePalette(value);
  if (!palette || palettesEqual(palette, MODERN_THEME_DEFAULTS)) return null;
  return palette;
}

function escapeCssColor(hex) {
  return HEX.test(hex) ? hex : '#000000';
}

export function contrastOnAccent(hex) {
  const value = String(hex || '').replace('#', '');
  if (value.length !== 6) return '#ffffff';
  const r = parseInt(value.slice(0, 2), 16);
  const g = parseInt(value.slice(2, 4), 16);
  const b = parseInt(value.slice(4, 6), 16);
  return (r * 299 + g * 587 + b * 114) / 1000 >= 160 ? '#141414' : '#ffffff';
}

function modeCss(selector, colors, elevated, softAmount, glowAmount) {
  const accent = escapeCssColor(colors.accent);
  const bg = escapeCssColor(colors.bg);
  const surface = escapeCssColor(colors.surface);
  const text = escapeCssColor(colors.text);
  const muted = escapeCssColor(colors.muted);
  const onAccent = contrastOnAccent(accent);

  return `${selector} {
  --mm-bg: ${bg} !important;
  --mm-bg-elevated: ${elevated} !important;
  --mm-surface: ${surface} !important;
  --mm-surface-2: color-mix(in srgb, var(--mm-text) 7%, var(--mm-surface)) !important;
  --mm-text: ${text} !important;
  --mm-text-muted: ${muted} !important;
  --mm-accent: ${accent} !important;
  --mm-on-accent: ${onAccent} !important;
  --mm-accent-soft: color-mix(in srgb, ${accent} ${softAmount}, transparent) !important;
  --mm-accent-glow: color-mix(in srgb, ${accent} ${glowAmount}, transparent) !important;
  --mm-border: color-mix(in srgb, var(--mm-text) 8%, transparent) !important;
  --mm-border-strong: color-mix(in srgb, var(--mm-text) 14%, transparent) !important;
  --theme-color-1: ${accent} !important;
}`;
}

export function buildModernThemePaletteCss(palette) {
  return [
    modeCss(
      'html[data-theme="light"], html:not([data-theme])',
      palette.light,
      'var(--mm-surface)',
      '12%',
      '28%',
    ),
    modeCss(
      'html[data-theme="dark"]',
      palette.dark,
      'color-mix(in srgb, var(--mm-bg) 78%, #000000)',
      '18%',
      '35%',
    ),
  ].join('\n');
}

export function applyModernThemePalette(value) {
  if (typeof document === 'undefined') return false;

  const palette = storedModernThemePalette(value);
  const existing = document.getElementById(STYLE_ID);
  if (!palette) {
    existing?.remove();
    return false;
  }

  const style = existing || document.createElement('style');
  style.id = STYLE_ID;
  style.textContent = buildModernThemePaletteCss(palette);
  if (!existing) document.head.appendChild(style);
  document.documentElement.style.setProperty('--theme-color-1', palette.light.accent);
  return true;
}
