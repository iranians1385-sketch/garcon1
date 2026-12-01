const trimSlashes = (value) => String(value || '').replace(/^\/+|\/+$/g, '');

const joinUrl = (base, path) => {
  const normalizedBase = String(base || '').replace(/\/+$/g, '');
  const normalizedPath = String(path || '').replace(/^\/+/g, '');
  if (!normalizedBase) return `/${normalizedPath}`;
  return `${normalizedBase}/${normalizedPath}`;
};

export function resolveAssetUrl(path) {
  const normalizedPath = String(path || '').replace(/^\/+/g, '');

  const assetsUrl = String(globalThis.assetsUrl || '').replace(/\/+$/g, '');
  if (assetsUrl) {
    return joinUrl(assetsUrl, normalizedPath);
  }

  const siteUrl = String(globalThis.siteurl || window.location.origin).replace(/\/+$/g, '');
  try {
    const basePath = trimSlashes(new URL(siteUrl, window.location.origin).pathname);
    if (basePath) {
      return joinUrl(window.location.origin, joinUrl(basePath, normalizedPath));
    }
  } catch (error) {
    // fallback below
  }

  return joinUrl(siteUrl, normalizedPath);
}
