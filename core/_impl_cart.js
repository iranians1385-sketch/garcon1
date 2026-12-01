const fs = require("fs");
const path = "C:/xampp/htdocs/garcon/core/resources/js/components/menu/CartDrawer.vue";
let s = fs.readFileSync(path, "utf8");

const oldApply = `const applyGuestIdentity = () => {
  try {
    const guest = readGuestIdentity(menuBoot.restaurantId);
    if (!String(form.value.name || '').trim() && guest.name) {
      form.value.name = guest.name;
    }
    if (!String(form.value.phoneNumber || '').trim() && guest.phone) {
      form.value.phoneNumber = guest.phone;
    }
  } catch {
    // ignore storage errors
  }
};`;

const newApply = `const applyGuestIdentity = () => {
  try {
    const guest = readGuestIdentity(menuBoot.restaurantId);
    if (!String(form.value.name || '').trim() && guest.name) {
      form.value.name = guest.name;
    }
    if (!String(form.value.phoneNumber || '').trim() && guest.phone) {
      form.value.phoneNumber = guest.phone;
    }
    if (!Number(form.value.birthDay || 0) && guest.birthDay) {
      form.value.birthDay = Number(guest.birthDay) || 0;
    }
    if (!Number(form.value.birthMonth || 0) && guest.birthMonth) {
      form.value.birthMonth = Number(guest.birthMonth) || 0;
    }
  } catch {
    // ignore storage errors
  }
};`;

const oldPersist = `const persistGuestIdentity = () => {
  try {
    const name = String(form.value.name || '').trim();
    const phone = normalizePhone(form.value.phoneNumber);
    if (!name && !phone) return;
    saveGuestIdentity({ name, phone }, menuBoot.restaurantId);
  } catch {
    // ignore
  }
};`;

const newPersist = `const persistGuestIdentity = () => {
  try {
    const name = String(form.value.name || '').trim();
    const phone = normalizePhone(form.value.phoneNumber);
    const birthDay = Number(form.value.birthDay || 0) || 0;
    const birthMonth = Number(form.value.birthMonth || 0) || 0;
    if (!name && !phone && !birthDay && !birthMonth) return;
    const prev = readGuestIdentity(menuBoot.restaurantId);
    saveGuestIdentity({
      name: name || prev.name || '',
      phone: phone || prev.phone || '',
      birthDay: birthDay || prev.birthDay || 0,
      birthMonth: birthMonth || prev.birthMonth || 0,
      birthYear: prev.birthYear || 0,
      birthdateJalali: prev.birthdateJalali || '',
      birthdateIso: prev.birthdateIso || '',
    }, menuBoot.restaurantId);
  } catch {
    // ignore
  }
};`;

if (!s.includes(oldApply)) {
  console.error("applyGuestIdentity block not found exact match");
  process.exit(1);
}
if (!s.includes(oldPersist)) {
  console.error("persistGuestIdentity block not found exact match");
  process.exit(1);
}

s = s.replace(oldApply, newApply).replace(oldPersist, newPersist);
fs.writeFileSync(path, s, "utf8");
console.log("patched CartDrawer guest identity wiring");
