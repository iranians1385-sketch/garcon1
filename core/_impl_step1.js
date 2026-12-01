const fs = require("fs");
const path = require("path");

const ROOT = "C:/xampp/htdocs/garcon/core/resources/js";

function write(rel, content) {
  const full = path.join(ROOT, rel);
  fs.mkdirSync(path.dirname(full), { recursive: true });
  fs.writeFileSync(full, content, { encoding: "utf8" });
  console.log("wrote", full, Buffer.byteLength(content, "utf8"), "bytes");
}

function patch(rel, mutator) {
  const full = path.join(ROOT, rel);
  const before = fs.readFileSync(full, "utf8");
  const after = mutator(before);
  if (after === before) {
    console.log("no-change", full);
    return false;
  }
  fs.writeFileSync(full, after, { encoding: "utf8" });
  console.log("patched", full);
  return true;
}

// --- 1) jalali.js helpers ---
patch("utils/jalali.js", (s) => {
  if (s.includes("JALALI_WEEKDAYS")) return s;
  return s.trimEnd() + `

export const JALALI_WEEKDAYS = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

export function formatJalaliDisplay(jy, jm, jd) {
  const month = JALALI_MONTHS.find((row) => row.value === jm);
  if (!jm || !jd) return '';
  if (jy) return \`\${jd} \${month?.label || jm} \${jy}\`;
  return \`\${jd} \${month?.label || jm}\`;
}

export function jalaliToIsoDate(jy, jm, jd) {
  if (!jy || !jm || !jd) return '';
  const { gy, gm, gd } = toGregorian(jy, jm, jd);
  return \`\${gy}-\${pad2(gm)}-\${pad2(gd)}\`;
}

/** Saturday=0 .. Friday=6 for Jalali calendar grids */
export function jalaliWeekdayIndex(jy, jm, jd) {
  const { gy, gm, gd } = toGregorian(jy, jm, jd);
  const jsDay = new Date(gy, gm - 1, gd).getDay(); // Sun=0
  return (jsDay + 1) % 7; // Sat=0
}
`;
});

console.log("step1 done");
