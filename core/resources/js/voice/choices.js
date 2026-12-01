/**
 * Pure helpers for the voice assistant's choice UI (cards) and the customer name/phone field.
 * Kept framework-free so they are unit-tested (tests/js/voice/choices.test.js).
 */
const FA = '۰۱۲۳۴۵۶۷۸۹';
const AR = '٠١٢٣٤٥٦٧٨٩';

/** Persian/Arabic digits → ASCII */
export function toAsciiDigits(s) {
  return String(s ?? '').replace(/[۰-۹٠-٩]/g, (d) => String(FA.includes(d) ? FA.indexOf(d) : AR.indexOf(d)));
}

/**
 * One free-text field for «اسم یا شماره»: digits → phone (normalised 09xxxxxxxxx when it is a mobile), otherwise a name.
 * Returns null for empty input. `text` is what is fed to the dialog (same path as a spoken answer).
 */
export function parseCustomerInput(raw) {
  const s = toAsciiDigits(raw).replace(/\s+/g, ' ').trim();
  if (!s) return null;
  const compact = s.replace(/[\s\-()+.]/g, '');
  if (/^\d+$/.test(compact)) {
    let d = compact;
    if (d.startsWith('0098')) d = `0${d.slice(4)}`;
    else if (d.startsWith('98') && d.length === 12) d = `0${d.slice(2)}`;
    if (d.length === 10 && d.startsWith('9')) d = `0${d}`;
    const mobile = /^09\d{9}$/.test(d);
    return { kind: 'phone', phone: d, valid: mobile || d.length >= 4, mobile, text: d };
  }
  const name = s.replace(/[<>{}]/g, '').slice(0, 80);
  return { kind: 'name', name, valid: name.length >= 2, text: name };
}

/** Grid layout for N option cards */
export function choiceLayout(n) {
  if (n <= 1) return 'one';
  if (n <= 8) return 'two';
  return 'list';
}

const SPECIAL = { skip: 'ghost', new: 'ghost', split: 'soft' };

/** Normalise any dialog chip into a card view model: { n, title, sub, price, image, tone, initial } */
export function choiceView(chip, i) {
  const v = chip?.value;
  const tone = typeof v === 'string' && SPECIAL[v] ? SPECIAL[v] : 'card';
  let title = String(chip?.title ?? chip?.label ?? '');
  let price = chip?.price ?? null;
  // «بزرگ +۲۰٬۰۰۰» style labels → title + price badge
  if (price == null && chip?.delta) price = chip.delta;
  const m = chip?.title == null && /^(.*?)\s\+(.+)$/.exec(title);
  if (m && chip?.delta) title = m[1];
  return {
    n: i + 1,
    title,
    sub: typeof chip?.sub === 'string' ? chip.sub : '',
    price: price ? Number(price) || null : null,
    plus: Boolean(chip?.delta),
    image: chip?.image || null,
    icon: chip?.icon || null,
    tone,
    initial: title.replace(/^[\s«»"']+/, '').charAt(0) || '•',
  };
}
/**
 * Answer from the two customer fields (name + phone), like the manual add-order form.
 * An exact phone match in the current suggestions → that loyalty customer; otherwise a new customer.
 * Returns null when nothing usable was entered.
 */
export function buildCustomerAnswer(form, suggestions = []) {
  // digits typed into the name box are a phone number (and a name typed into the phone box is a name)
  const nameAsPhone = parseCustomerInput(form?.name);
  if (nameAsPhone?.kind === 'phone' && !String(form?.phone ?? '').trim()) form = { name: '', phone: form.name };
  else if (parseCustomerInput(form?.phone)?.kind === 'name' && !String(form?.name ?? '').trim()) form = { name: form.phone, phone: '' };
  const name = String(form?.name ?? '').replace(/\s+/g, ' ').replace(/[<>{}]/g, '').trim().slice(0, 80);
  const p = parseCustomerInput(form?.phone);
  const phone = p?.kind === 'phone' && p.valid ? p.phone : '';
  if (p && p.kind === 'phone' && !p.valid) return null;
  if (!phone && name.length < 2) return null;
  const hit = phone && (suggestions || []).find((c) => parseCustomerInput(c?.phone)?.phone === phone);
  if (hit) return { name: hit.name || name, phone: hit.phone, loyalty: true, id: hit.id ?? null, points: hit.points ?? null };
  return { name, phone, loyalty: false, id: null };
}
/** dialog questions answered only by typing (customer name/phone): the mic is paused while they are shown */
export const MANUAL_ASK_KINDS = ['customer', 'open_account'];
export const isManualAsk = (kind) => MANUAL_ASK_KINDS.includes(kind);
