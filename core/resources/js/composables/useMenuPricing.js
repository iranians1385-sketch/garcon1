export function useMenuPricing(currencyRef) {
  const formatPrice = (price) => {
    const value = Number(price);
    const formatted = Number.isFinite(value) ? value.toLocaleString('fa-IR') : '0';
    const sign = currencyRef?.value?.sign ?? window.CURRENCY_SIGN ?? '';
    const left = currencyRef?.value?.position === 'after'
      ? false
      : (window.CURRENCY_LEFT == 1 || currencyRef?.value?.position === 'before');

    return left ? `${sign} ${formatted}` : `${formatted} ${sign}`;
  };

  return { formatPrice };
}
