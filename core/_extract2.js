const fs = require("fs");
const s = fs.readFileSync("C:/xampp/htdocs/garcon/core/resources/js/components/menu/CartDrawer.vue", "utf8");
const keys = ["birthDay", "birthMonth", "birthYear", "birthdate", "birth_date", "daysInJalaliMonth", "formatNumber"];
for (const k of keys) {
  let idx = 0, n = 0;
  while ((idx = s.indexOf(k, idx)) !== -1 && n < 8) {
    console.log(k, "@", idx, ":", JSON.stringify(s.slice(Math.max(0,idx-40), idx+80)));
    idx += k.length; n++;
  }
}
