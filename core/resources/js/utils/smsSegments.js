export function smsSegmentsFor(text, charsPerUnit = 64) {
  const value = String(text || '');
  const length = [...value].length;
  const per = Math.max(1, Number(charsPerUnit) || 64);
  if (length <= 0) return 0;
  return Math.ceil(length / per);
}

export function smsCharCount(text) {
  return [...String(text || '')].length;
}
