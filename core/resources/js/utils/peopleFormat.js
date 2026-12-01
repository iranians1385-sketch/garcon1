export const faNumber = (value) => new Intl.NumberFormat('fa-IR').format(Number(value) || 0);

export const faMoney = (value) => `${faNumber(value)} تومان`;

export const faDate = (value) => {
  if (!value) return '—';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;
  return new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  }).format(date);
};

export const faDateTime = (value) => {
  if (!value) return '—';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return value;
  return new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(date);
};

export const faRelative = (value) => {
  if (!value) return 'هنوز دیداری ثبت نشده';
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '—';
  const diffMs = Date.now() - date.getTime();
  const days = Math.floor(diffMs / 86400000);
  if (days <= 0) return 'امروز';
  if (days === 1) return 'دیروز';
  if (days < 7) return `${faNumber(days)} روز پیش`;
  if (days < 30) return `${faNumber(Math.floor(days / 7))} هفته پیش`;
  return faDate(value);
};

export const initialsOf = (name) => {
  const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
  if (!parts.length) return 'گ';
  return parts.slice(0, 2).map((part) => part[0]).join('');
};
