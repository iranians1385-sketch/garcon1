/**
 * Resolve restaurant-specific order journey steps for an order.
 * Supports per-type and per-payment-mode flows (on-table / takeaway).
 */
export function resolveOrderPaymentMode(order) {
  if (order?.payment_mode) {
    return order.payment_mode;
  }
  if (order?.is_paid) {
    return 'gateway';
  }
  if (['on-table', 'takeaway'].includes(order?.type)) {
    return 'on_table';
  }
  return null;
}

function normalizeJourneySteps(steps = []) {
  return steps
    .filter((step) => step?.step_key && step.is_enabled !== false)
    .sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0));
}

function stepsContainStatus(steps, status) {
  return Boolean(status && steps.some((step) => step.step_key === status));
}

export function getJourneyStepsForOrder(order, orderJourneys = {}) {
  if (!order) {
    return [];
  }

  const type = order.type || 'on-table';
  const config = orderJourneys[type];
  if (!config) {
    return [];
  }

  let rawSteps = [];
  const paymentMode = resolveOrderPaymentMode(order);

  if (
    ['on-table', 'takeaway'].includes(type)
    && paymentMode
    && Array.isArray(config.payment_modes?.[paymentMode]?.steps)
  ) {
    rawSteps = config.payment_modes[paymentMode].steps;
  } else if (Array.isArray(config.steps) && config.steps.length) {
    rawSteps = config.steps;
  } else if (Array.isArray(config.payment_modes?.gateway?.steps)) {
    rawSteps = config.payment_modes.gateway.steps;
  }

  let steps = normalizeJourneySteps(rawSteps);

  if (
    ['on-table', 'takeaway'].includes(type)
    && !stepsContainStatus(steps, order.status)
    && config.payment_modes
  ) {
    const matchingMode = Object.values(config.payment_modes).find((modeConfig) => {
      return stepsContainStatus(normalizeJourneySteps(modeConfig?.steps || []), order.status);
    });

    if (matchingMode) {
      steps = normalizeJourneySteps(matchingMode.steps || []);
    }
  }

  return steps;
}

export function getJourneyForOrder(order, orderJourneys = {}) {
  const type = order?.type || 'on-table';
  const config = orderJourneys[type] || {};
  return {
    name: config.name || '',
    paymentMode: resolveOrderPaymentMode(order),
    steps: getJourneyStepsForOrder(order, orderJourneys),
  };
}

export function getNextJourneyStep(order, orderJourneys = {}) {
  const steps = getJourneyStepsForOrder(order, orderJourneys);
  const currentIndex = steps.findIndex((step) => step.step_key === order?.status);
  if (currentIndex < 0 || currentIndex >= steps.length - 1) {
    return null;
  }
  return steps[currentIndex + 1];
}

export function buildOrderPaymentTendersUrl(order) {
  if (order?.routes?.payment_tenders) {
    return order.routes.payment_tenders;
  }
  if (order?.routes?.delete) {
    const base = String(order.routes.delete).replace(/\/order\/\d+\/delete$/, '');
    return `${base}/venues/${order.id}/payment-tenders`;
  }
  const base = String(globalThis.siteurl || window.location.origin).replace(/\/+$/g, '');
  return `${base}/venues/${order.id}/payment-tenders`;
}

export function buildOrderStatusUrl(order, status) {
  if (order?.routes?.status) {
    return order.routes.status.replace('__STATUS__', status);
  }
  if (order?.routes?.delete) {
    const base = String(order.routes.delete).replace(/\/order\/\d+\/delete$/, '');
    return `${base}/venues/${order.id}/status/${status}`;
  }
  const base = String(globalThis.siteurl || window.location.origin).replace(/\/+$/g, '');
  return `${base}/venues/${order.id}/status/${status}`;
}
