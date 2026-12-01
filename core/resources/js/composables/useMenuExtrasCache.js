const cache = new Map();
const inflight = new Map();

export function useMenuExtrasCache() {
  const cacheKey = (menuId) => String(menuId);

  const getCached = (menuId) => cache.get(cacheKey(menuId)) || null;

  const setCached = (menuId, data) => {
    cache.set(cacheKey(menuId), data);
  };

  const invalidateCached = (menuId) => {
    const key = cacheKey(menuId);
    cache.delete(key);
    inflight.delete(key);
  };

  const prefetch = async (menuId, fetcher) => {
    const key = cacheKey(menuId);
    if (cache.has(key)) return cache.get(key);
    if (inflight.has(key)) return inflight.get(key);

    const promise = Promise.resolve()
      .then(fetcher)
      .then((data) => {
        if (data) cache.set(key, data);
        inflight.delete(key);
        return data;
      })
      .catch((error) => {
        inflight.delete(key);
        throw error;
      });

    inflight.set(key, promise);
    return promise;
  };

  return {
    getCached,
    setCached,
    invalidateCached,
    prefetch,
  };
}
