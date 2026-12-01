export const DEFAULT_ORDER_SERVICE_FEE_RATE = 0;

/** @deprecated Use DEFAULT_ORDER_SERVICE_FEE_RATE */
export const ORDER_SERVICE_FEE_RATE = DEFAULT_ORDER_SERVICE_FEE_RATE;

export function resolveFeeRate(feeRate) {
  const rate = Number(feeRate);
  if (!Number.isFinite(rate) || rate < 0) {
    return DEFAULT_ORDER_SERVICE_FEE_RATE;
  }

  return rate > 1 ? rate / 100 : rate;
}

export function gatewayPayableToman(orderAmount, feeRate = DEFAULT_ORDER_SERVICE_FEE_RATE) {
  const base = Number(orderAmount || 0);
  if (base <= 0) return 0;
  const rate = resolveFeeRate(feeRate);
  return Math.ceil(base * (1 + rate));
}

export function serviceFeeToman(orderAmount, feeRate = DEFAULT_ORDER_SERVICE_FEE_RATE) {
  const base = Number(orderAmount || 0);
  if (base <= 0) return 0;
  return gatewayPayableToman(base, feeRate) - Math.round(base);
}

export function getOrderPaymentBreakdown(orderAmount, feeRate = DEFAULT_ORDER_SERVICE_FEE_RATE) {
  const base = Math.round(Number(orderAmount || 0));
  const resolvedRate = resolveFeeRate(feeRate);
  const payable = gatewayPayableToman(base, resolvedRate);
  const fee = payable - base;

  return {
    orderAmount: base,
    serviceFee: fee,
    payable,
    feeRate: resolvedRate,
  };
}

export function formatOrderAmount(amount, currencySign = '') {
  const value = Number(amount || 0).toLocaleString('fa-IR');
  return currencySign ? `${value} ${currencySign}` : `${value} تومان`;
}

export function formatFeePercentLabel(feeRate = DEFAULT_ORDER_SERVICE_FEE_RATE) {
  return `${Math.round(resolveFeeRate(feeRate) * 100)}٪`;
}

export function getItemLineBase(item) {
  if (!item) return 0;
  if (item.line_total != null) return Math.round(Number(item.line_total));

  const unitPrice = Number(item.unit_price ?? item.menu?.price ?? 0);
  const extrasTotal = (item.extras || []).reduce(
    (sum, extra) => sum + Number(extra.price || 0),
    0
  );

  return Math.round((unitPrice + extrasTotal) * Number(item.quantity || 1));
}

export function buildOrderLines(items = [], deliveryCharge = 0) {
  const lines = (items || []).map((item) => {
    const lineBase = getItemLineBase(item);
    return {
      id: item.id,
      name: item.menu?.name || 'آیتم',
      quantity: Number(item.quantity || 1),
      variantTitle: item.variant_title || '',
      extras: item.extras || [],
      unitPrice: Number(item.unit_price ?? item.menu?.price ?? 0),
      lineBase,
    };
  });

  if (deliveryCharge > 0) {
    lines.push({
      id: 'delivery',
      name: 'هزینه ارسال',
      quantity: 1,
      variantTitle: '',
      extras: [],
      unitPrice: deliveryCharge,
      lineBase: Math.round(deliveryCharge),
    });
  }

  return lines;
}

export function proportionalFeeShare(lineBase, orderAmount, totalFee) {
  const base = Math.round(Number(orderAmount || 0));
  const fee = Math.round(Number(totalFee || 0));
  if (base <= 0 || fee <= 0 || lineBase <= 0) return 0;
  return Math.round((lineBase / base) * fee);
}

export function getLinePayableShare(lineBase, orderAmount, totalFee) {
  return lineBase + proportionalFeeShare(lineBase, orderAmount, totalFee);
}

export function getSelectedShare(selectedLineIds, lines, orderAmount, totalFee) {
  const selected = lines.filter((line) => selectedLineIds.has(line.id));
  const selectedBase = selected.reduce((sum, line) => sum + line.lineBase, 0);
  const feeShare = proportionalFeeShare(selectedBase, orderAmount, totalFee);

  return {
    selectedBase,
    feeShare,
    payable: selectedBase + feeShare,
    selectedCount: selected.length,
  };
}

export function splitBillEqually(payable, personCount) {
  const total = Math.round(Number(payable || 0));
  const count = Math.max(1, Math.min(20, Math.round(Number(personCount || 1))));

  if (total <= 0) {
    return { count, shares: Array(count).fill(0), perPerson: 0 };
  }

  const perPerson = Math.floor(total / count);
  const remainder = total - (perPerson * count);
  const shares = Array.from({ length: count }, (_, index) => (
    index === 0 ? perPerson + remainder : perPerson
  ));

  return { count, shares, perPerson: shares[0] };
}

export function useOrderPayment(currencySignRef) {
  const formatAmount = (amount) => {
    const sign = typeof currencySignRef === 'function'
      ? currencySignRef()
      : (currencySignRef?.value ?? currencySignRef ?? '');
    return formatOrderAmount(amount, sign);
  };

  return {
    DEFAULT_ORDER_SERVICE_FEE_RATE,
    ORDER_SERVICE_FEE_RATE,
    resolveFeeRate,
    gatewayPayableToman,
    serviceFeeToman,
    getOrderPaymentBreakdown,
    formatFeePercentLabel,
    formatAmount,
  };
}
