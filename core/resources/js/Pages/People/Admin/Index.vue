<template>
  <div class="people-admin" dir="rtl">
    <header class="adm-head">
      <div>
        <h1>مدیریت Garcon People</h1>
        <p>همراهان جامعه، سپردن کافه‌ها، دسترسی‌های Assist و ردّ همه کارها — جدا از فضای کاری PRها.</p>
      </div>
      <div class="adm-stats">
        <span><strong>{{ faNumber(partners.length) }}</strong> همراه جامعه</span>
        <span><strong>{{ faNumber(activeGrants.length) }}</strong> دسترسی فعال</span>
        <span><strong>{{ faNumber(openHelp.length) }}</strong> کمک ناتمام</span>
      </div>
    </header>

    <div v-if="flashSuccess" class="adm-flash">{{ flashSuccess }}</div>
    <div v-if="flashError" class="adm-flash error">{{ flashError }}</div>

    <div class="adm-grid">
      <section class="adm-card">
        <h2>همراه تازه</h2>
        <form @submit.prevent="submitPartner">
          <label>نام<input v-model="partnerForm.name" required /></label>
          <label>ایمیل<input v-model="partnerForm.email" type="email" required /></label>
          <label>گذرواژه موقت<input v-model="partnerForm.password" type="password" required minlength="8" /></label>
          <p v-if="partnerForm.errors.email" class="adm-error">{{ partnerForm.errors.email }}</p>
          <button type="submit" class="adm-btn" :disabled="partnerForm.processing">افزودن به تیم</button>
        </form>

        <h3 class="adm-subhead">تیم همراهان</h3>
        <ul class="adm-list">
          <li v-for="partner in partners" :key="partner.id">
            <span class="adm-avatar">{{ initialsOf(partner.name) }}</span>
            <div>
              <strong>{{ partner.name }}</strong>
              <small>{{ partner.email }}</small>
            </div>
            <span class="adm-meta">{{ faNumber(partner.active_grants) }} کافه · {{ faNumber(partner.problems_solved) }} مسئله حل‌شده</span>
          </li>
        </ul>
        <p v-if="!partners.length" class="adm-empty">هنوز همراهی ثبت نشده.</p>
      </section>

      <section class="adm-card">
        <h2>سپردن کافه و صدور دسترسی Assist</h2>
        <form @submit.prevent="submitGrant">
          <label>همراه جامعه
            <select v-model="grantForm.pr_user_id" required>
              <option value="" disabled>انتخاب کن…</option>
              <option v-for="partner in partners" :key="partner.id" :value="partner.id">{{ partner.name }}</option>
            </select>
          </label>
          <label>کافه
            <select v-model="grantForm.restaurant_id" required>
              <option value="" disabled>انتخاب کن…</option>
              <option v-for="cafe in cafes" :key="cafe.id" :value="cafe.id">{{ cafe.title }}</option>
            </select>
          </label>
          <label>قالب دسترسی
            <select v-model="grantForm.permission_template">
              <option v-for="template in templates" :key="template.key" :value="template.key">{{ template.label }}</option>
            </select>
          </label>
          <label>وضعیت رابطه
            <select v-model="grantForm.relationship_status">
              <option v-for="(label, key) in relationshipStatuses" :key="key" :value="key">{{ label }}</option>
            </select>
          </label>
          <fieldset>
            <legend>دسترسی‌های محدود اضافی (پیش‌فرض خاموش)</legend>
            <label v-for="(label, key) in restrictedPermissions" :key="key" class="adm-check">
              <input type="checkbox" :value="key" v-model="grantForm.permissions" /> {{ label }}
            </label>
          </fieldset>
          <button type="submit" class="adm-btn" :disabled="grantForm.processing">صدور دسترسی</button>
        </form>
        <p class="adm-note">دسترسی‌های مالی، تراکنش، تسویه، امنیت و مالکیت هیچ‌وقت قابل صدور نیستن و در سرور رد می‌شن.</p>
      </section>
    </div>

    <section class="adm-card">
      <h2>دسترسی‌ها و سلامت رابطه‌ها</h2>
      <div class="adm-table-wrap">
        <table>
          <thead>
            <tr><th>همراه</th><th>کافه</th><th>سلامت رابطه</th><th>قالب</th><th>وضعیت</th><th>آخرین دیدار</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="grant in grants" :key="grant.id">
              <td>{{ grant.pr_name }}</td>
              <td>{{ grant.restaurant_title }}</td>
              <td><span class="adm-pill" :class="grant.health.tone">{{ grant.health.label }}</span></td>
              <td>{{ templateLabel(grant.permission_template) }}</td>
              <td>{{ grant.status === 'active' ? 'فعال' : 'لغوشده' }}</td>
              <td>{{ faRelative(grant.last_interaction_at) }}</td>
              <td>
                <button v-if="grant.status === 'active'" type="button" class="adm-btn danger small" @click="revoke(grant)">لغو فوری</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="!grants.length" class="adm-empty">هنوز دسترسی‌ای صادر نشده.</p>
    </section>

    <div class="adm-grid">
      <section class="adm-card">
        <h2>کمک‌های ناتمام</h2>
        <ul class="adm-list">
          <li v-for="entry in openHelp" :key="entry.id">
            <div>
              <strong>{{ entry.restaurant_title }}</strong>
              <p>{{ entry.happened }}</p>
              <small>{{ entry.author_name }} · {{ faRelative(entry.created_at) }}</small>
            </div>
          </li>
        </ul>
        <p v-if="!openHelp.length" class="adm-empty">کمک ناتمامی نیست. 🎉</p>
      </section>

      <section class="adm-card">
        <h2>ردّ کارهای Assist</h2>
        <ul class="adm-audit">
          <li v-for="log in auditLogs" :key="log.id">
            <div>
              <strong>{{ log.action }}</strong>
              <p>{{ log.pr_name }} · {{ log.restaurant_title }}<template v-if="log.permission"> · {{ log.permission }}</template></p>
            </div>
            <small>{{ faDateTime(log.created_at) }}</small>
          </li>
        </ul>
        <p v-if="!auditLogs.length" class="adm-empty">هنوز کاری در Assist ثبت نشده.</p>
      </section>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import AdminInertiaLayout from '../../../Layouts/AdminInertiaLayout.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { faDateTime, faNumber, faRelative, initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleAdmin',
  layout: AdminInertiaLayout,
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);

    const partnerForm = useForm({ name: '', email: '', password: '' });
    const submitPartner = () => partnerForm.post(route('people.admin.partners.store'), {
      preserveScroll: true, onSuccess: () => partnerForm.reset(),
    });

    const grantForm = useForm({
      pr_user_id: '', restaurant_id: '', permission_template: 'standard',
      permissions: [], relationship_status: 'new',
    });
    const submitGrant = () => grantForm.post(route('people.admin.grants.store'), {
      preserveScroll: true, onSuccess: () => grantForm.reset(),
    });

    const revoke = (grant) => {
      if (!window.confirm(`دسترسی ${grant.pr_name} به «${grant.restaurant_title}» فوراً لغو بشه؟ نشست‌های فعال هم بسته می‌شن.`)) return;
      Inertia.post(route('people.admin.grants.revoke', { grant: grant.id }), {}, { preserveScroll: true });
    };

    const templateLabel = (key) => (props.value.templates || []).find((t) => t.key === key)?.label || key;

    return {
      partners: computed(() => props.value.partners || []),
      cafes: computed(() => props.value.cafes || []),
      grants: computed(() => props.value.grants || []),
      activeGrants: computed(() => (props.value.grants || []).filter((g) => g.status === 'active')),
      auditLogs: computed(() => props.value.auditLogs || []),
      openHelp: computed(() => props.value.openHelp || []),
      templates: computed(() => props.value.templates || []),
      restrictedPermissions: computed(() => props.value.restrictedPermissions || {}),
      relationshipStatuses: computed(() => props.value.relationshipStatuses || {}),
      flashSuccess: computed(() => props.value.flash?.success || ''),
      flashError: computed(() => props.value.flash?.error || ''),
      partnerForm, submitPartner, grantForm, submitGrant, revoke, templateLabel,
      faNumber, faRelative, faDateTime, initialsOf,
    };
  },
};
</script>

<style scoped>
.people-admin { --primary: #E32652; --border: #F3E2E8; --muted: #8A7B82; display: flex; flex-direction: column; gap: 18px; padding: 8px 4px 40px; }
.adm-head { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; align-items: flex-end; }
.adm-head h1 { margin: 0 0 6px; font-size: 26px; }
.adm-head p { margin: 0; color: var(--muted); max-width: 640px; line-height: 1.85; }
.adm-stats { display: flex; gap: 16px; flex-wrap: wrap; }
.adm-stats span { background: #fff; border: 1px solid var(--border); border-radius: 999px; padding: 8px 14px; font-size: 13px; }
.adm-flash { background: #E7F6EE; color: #1E7A4C; border-radius: 14px; padding: 12px 16px; font-weight: 700; }
.adm-flash.error { background: #FDECEA; color: #B3261E; }
.adm-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; align-items: start; }
.adm-card { background: #fff; border: 1px solid var(--border); border-radius: 20px; padding: 20px; }
.adm-card h2 { margin: 0 0 14px; font-size: 18px; }
.adm-subhead { margin: 20px 0 10px; font-size: 15px; }
.adm-card form { display: flex; flex-direction: column; gap: 12px; }
.adm-card label { display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 700; }
.adm-card input, .adm-card select { border: 1px solid var(--border); border-radius: 12px; padding: 10px 12px; font-size: 14px; }
.adm-card fieldset { border: 1px dashed var(--border); border-radius: 12px; display: flex; flex-direction: column; gap: 8px; }
.adm-check { flex-direction: row !important; align-items: center; font-weight: 600 !important; }
.adm-check input { accent-color: var(--primary); width: 16px; height: 16px; }
.adm-btn { border: 0; background: var(--primary); color: #fff; font-weight: 700; padding: 11px 18px; border-radius: 999px; cursor: pointer; align-self: flex-start; }
.adm-btn.danger { background: #B3261E; }
.adm-btn.small { padding: 7px 12px; font-size: 12.5px; }
.adm-btn:disabled { opacity: .55; }
.adm-error { color: #B3261E; font-size: 12px; margin: 0; }
.adm-note { color: var(--muted); font-size: 12.5px; line-height: 1.8; }
.adm-empty { color: var(--muted); font-size: 13px; }
.adm-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 12px; }
.adm-list li { display: flex; gap: 11px; align-items: flex-start; }
.adm-list small { display: block; color: var(--muted); }
.adm-list p { margin: 4px 0; font-size: 13px; line-height: 1.8; }
.adm-avatar { width: 36px; height: 36px; border-radius: 50%; background: #FFF0F3; color: #C21847; display: grid; place-items: center; font-weight: 800; flex: 0 0 36px; }
.adm-meta { margin-inline-start: auto; color: var(--muted); font-size: 12px; white-space: nowrap; }
.adm-table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
th, td { text-align: right; padding: 10px 8px; border-bottom: 1px solid var(--border); }
th { color: var(--muted); font-size: 12px; }
.adm-pill { padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #FFF0F3; color: #C21847; }
.adm-pill.healthy, .adm-pill.growing { background: #E7F6EE; color: #2E9E6B; }
.adm-pill.attention { background: #FFF3E0; color: #D98A16; }
.adm-pill.muted { background: #F1ECEE; color: var(--muted); }
.adm-audit { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; max-height: 420px; overflow-y: auto; }
.adm-audit li { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--border); }
.adm-audit p { margin: 3px 0 0; color: var(--muted); font-size: 12px; }
.adm-audit small { color: var(--muted); white-space: nowrap; }
@media (max-width: 900px) { .adm-grid { grid-template-columns: 1fr; } }
</style>
