const fs = require("fs");
const path = "C:/xampp/htdocs/garcon/core/resources/js/styles/menu-app.css";
let s = fs.readFileSync(path, "utf8");

if (s.includes(".mm-jcal")) {
  console.log("mm-jcal styles already present");
  process.exit(0);
}

const css = `

/* ---- Guest login (MenuNavSheet) + Jalali birth calendar ---- */
.mm-nav-profile__birth {
  margin-top: 0.2rem;
  font-size: 0.88rem;
  font-weight: 700;
  color: var(--mm-text-muted);
}
.mm-nav-profile__badge {
  margin-top: 0.55rem;
  display: inline-flex;
  align-items: center;
  width: fit-content;
  padding: 0.2rem 0.55rem;
  border-radius: 999px;
  font-size: 0.72rem;
  font-weight: 800;
  color: #0f7a4c;
  background: color-mix(in srgb, #22c55e 18%, transparent);
  border: 1px solid color-mix(in srgb, #22c55e 35%, transparent);
}
.mm-nav-otp-input {
  letter-spacing: 0.35em;
  text-align: center;
  font-weight: 800;
  font-size: 1.15rem;
}
.mm-nav-otp-meta {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  margin: 0.55rem 0 0.15rem;
}

.mm-jcal {
  margin: 0.85rem 0 0.35rem;
  padding: 0.9rem;
  border-radius: 1rem;
  border: 1px solid var(--mm-border);
  background: color-mix(in srgb, var(--mm-bg) 92%, var(--mm-accent));
}
.mm-jcal__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.65rem;
  margin-bottom: 0.75rem;
}
.mm-jcal__label {
  font-size: 0.82rem;
  font-weight: 800;
  color: var(--mm-text);
}
.mm-jcal__summary {
  font-size: 0.9rem;
  font-weight: 800;
  color: var(--mm-accent);
  white-space: nowrap;
}
.mm-jcal__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.65rem;
}
.mm-jcal__nav {
  width: 2.2rem;
  height: 2.2rem;
  border-radius: 999px;
  border: 1px solid var(--mm-border);
  background: var(--mm-surface);
  color: var(--mm-text);
  font-size: 1.2rem;
  line-height: 1;
  cursor: pointer;
}
.mm-jcal__title {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  font-weight: 900;
}
.mm-jcal__pill {
  appearance: none;
  border: 1px solid var(--mm-border);
  background: var(--mm-surface);
  color: var(--mm-accent);
  font: inherit;
  font-weight: 800;
  font-size: 0.85rem;
  padding: 0.25rem 0.55rem;
  border-radius: 999px;
  cursor: pointer;
}
.mm-jcal__weekdays,
.mm-jcal__grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 0.28rem;
}
.mm-jcal__weekdays {
  margin-bottom: 0.35rem;
}
.mm-jcal__weekdays span {
  text-align: center;
  font-size: 0.72rem;
  font-weight: 800;
  color: var(--mm-text-muted);
  padding: 0.2rem 0;
}
.mm-jcal__day,
.mm-jcal__year {
  appearance: none;
  border: 1px solid transparent;
  background: var(--mm-surface);
  color: var(--mm-text);
  font: inherit;
  font-weight: 700;
  border-radius: 0.7rem;
  cursor: pointer;
  min-height: 2.35rem;
  transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease, transform 0.12s ease;
}
.mm-jcal__day.is-empty {
  background: transparent;
  cursor: default;
}
.mm-jcal__day.is-today {
  border-color: color-mix(in srgb, var(--mm-accent) 45%, var(--mm-border));
}
.mm-jcal__day.is-active,
.mm-jcal__year.is-active {
  background: var(--mm-accent);
  color: #fff;
  border-color: var(--mm-accent);
}
.mm-jcal__day:not(.is-empty):active,
.mm-jcal__year:active,
.mm-jcal__nav:active,
.mm-jcal__pill:active {
  transform: scale(0.96);
}
.mm-jcal__years {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.35rem;
  max-height: 14rem;
  overflow: auto;
  padding: 0.15rem;
}
`;

fs.writeFileSync(path, s.trimEnd() + "\n" + css, "utf8");
console.log("appended mm-jcal styles");
