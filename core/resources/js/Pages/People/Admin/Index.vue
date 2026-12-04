<template>
  <div class="people-admin" dir="rtl">
    <header class="adm-head">
      <div>
        <h1>مدیریت Garcon People</h1>
        <p>همراهان، دسترسی‌ها و فعالیت‌های Assist.</p>
      </div>
      <div class="adm-head-side">
        <div class="adm-head-actions">
          <button type="button" class="adm-btn" @click="openPartnerCreate"><i class="bx bx-user-plus"></i> افزودن همراه</button>
          <button type="button" class="adm-btn secondary" @click="openGrantCreate"><i class="bx bx-link-alt"></i> سپردن مجموعه</button>
        </div>
        <div class="adm-stats">
          <span><strong>{{ faNumber(partners.length) }}</strong> همراه جامعه</span>
          <span><strong>{{ faNumber(activeGrants.length) }}</strong> دسترسی فعال</span>
          <span><strong>{{ faNumber(openHelp.length) }}</strong> کمک ناتمام</span>
        </div>
      </div>
    </header>

    <div v-if="flashSuccess" class="adm-flash">{{ flashSuccess }}</div>
    <div v-if="flashError" class="adm-flash error">{{ flashError }}</div>

    <section class="adm-card">
      <div class="adm-card-head">
        <div><h2>همراهان جامعه</h2><p>مشخصات و فعالیت همراهان را مدیریت کن.</p></div>
        <span class="adm-count">{{ faNumber(partners.length) }} همراه</span>
      </div>
      <div class="adm-table-wrap">
        <table>
          <thead>
            <tr><th>نام</th><th>ایمیل</th><th>شماره موبایل</th><th>فعالیت</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="partner in partners" :key="partner.id">
              <td><span class="partner-name"><span class="adm-avatar">{{ initialsOf(partner.name) }}</span>{{ partner.name }}</span></td>
              <td>{{ partner.email }}</td>
              <td dir="ltr">{{ partner.phone_number || '—' }}</td>
              <td>{{ faNumber(partner.active_grants) }} مجموعه · {{ faNumber(partner.problems_solved) }} مسئله</td>
              <td><button type="button" class="adm-btn secondary small" @click="editPartner(partner)">ویرایش</button></td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="!partners.length" class="adm-empty">هنوز همراهی ثبت نشده.</p>
    </section>

    <section class="adm-card">
      <div class="adm-card-head">
        <div><h2>دسترسی‌ها و سلامت رابطه‌ها</h2><p class="security-note">دسترسی مالی، امنیتی و اطلاعات مشتری قابل واگذاری نیست.</p></div>
        <button type="button" class="adm-btn" @click="openGrantCreate"><i class="bx bx-plus"></i> صدور دسترسی</button>
      </div>
      <div class="adm-table-wrap">
        <table>
          <thead>
            <tr><th>همراه</th><th>مجموعه</th><th>سلامت رابطه</th><th>قالب</th><th>وضعیت</th><th>آخرین دیدار</th><th></th></tr>
          </thead>
          <tbody>
            <tr v-for="grant in grants" :key="grant.id">
              <td>{{ grant.pr_name }}</td>
              <td>{{ grant.restaurant_title }}</td>
              <td><span class="adm-pill" :class="grant.health.tone">{{ grant.health.label }}</span></td>
              <td>
                <strong>{{ templateLabel(grant.permission_template) }}</strong>
                <div class="grant-permissions">
                  <span v-for="permission in grant.permissions.slice(0, 3)" :key="permission">{{ allowedPermissions[permission] || permission }}</span>
                  <small v-if="grant.permissions.length > 3">+{{ faNumber(grant.permissions.length - 3) }}</small>
                </div>
              </td>
              <td>{{ grant.status === 'active' ? 'فعال' : 'لغوشده' }}</td>
              <td>{{ faRelative(grant.last_interaction_at) }}</td>
              <td>
                <div class="grant-actions">
                  <button v-if="grant.status === 'active'" type="button" class="adm-btn secondary small" @click="editGrant(grant)">ویرایش</button>
                  <button v-if="grant.status === 'active'" type="button" class="adm-btn danger small" @click="revoke(grant)">لغو فوری</button>
                </div>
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
        <p v-if="!openHelp.length" class="adm-empty">کمک ناتمامی نیست.</p>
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

    <UiModalOverlay v-model="partnerModalOpen" layout="center">
      <section class="adm-modal" role="dialog" aria-modal="true" :aria-labelledby="'partner-modal-title'">
        <header class="adm-modal-head">
          <div>
            <h2 id="partner-modal-title">{{ editingPartner ? 'ویرایش همراه' : 'افزودن همراه' }}</h2>
            <p>{{ editingPartner ? 'مشخصات حساب همراه جامعه را به‌روز کن.' : 'حساب تازه‌ای برای همراه جامعه بساز.' }}</p>
          </div>
          <button type="button" class="adm-modal-close" aria-label="بستن" @click="closePartnerModal"><i class="bx bx-x"></i></button>
        </header>
        <form class="adm-modal-form" @submit.prevent="submitPartner">
          <PeopleFormStepper
            :steps="partnerSteps"
            :current-step="partnerStep"
            :processing="partnerForm.processing"
            :submit-label="editingPartner ? 'ذخیره تغییرات' : 'افزودن به تیم'"
            @next="partnerStep++"
            @previous="partnerStep--"
          >
            <section v-if="partnerStep === 0" class="admin-step-fields">
              <label>نام<input v-model="partnerForm.name" required autocomplete="name" /></label>
              <label>ایمیل<input v-model="partnerForm.email" type="email" required autocomplete="email" /></label>
            </section>
            <section v-else class="admin-step-fields">
              <label>شماره موبایل<input v-model="partnerForm.phone_number" type="tel" inputmode="tel" autocomplete="tel" :required="!editingPartner" /></label>
              <label>{{ editingPartner ? 'گذرواژه جدید (اختیاری)' : 'گذرواژه موقت' }}
                <input v-model="partnerForm.password" type="password" :required="!editingPartner" minlength="8" autocomplete="new-password" />
              </label>
              <small v-if="editingPartner" class="adm-note">برای حفظ گذرواژه فعلی، این قسمت را خالی بگذار.</small>
            </section>
          </PeopleFormStepper>
          <div v-for="field in partnerErrorFields" :key="field">
            <p v-if="partnerForm.errors[field]" class="adm-error">{{ partnerForm.errors[field] }}</p>
          </div>
        </form>
      </section>
    </UiModalOverlay>

    <UiModalOverlay v-model="grantModalOpen" layout="center">
      <section class="adm-modal" role="dialog" aria-modal="true" :aria-labelledby="'grant-modal-title'">
        <header class="adm-modal-head">
          <div>
            <h2 id="grant-modal-title">{{ editingGrant ? 'ویرایش دسترسی' : 'سپردن مجموعه به همراه' }}</h2>
            <p>دسترسی‌ها را فقط از میان مجوزهای عملیاتی انتخاب کن.</p>
          </div>
          <button type="button" class="adm-modal-close" aria-label="بستن" @click="closeGrantModal"><i class="bx bx-x"></i></button>
        </header>
        <form class="adm-modal-form" @submit.prevent="submitGrant">
          <PeopleFormStepper
            :steps="grantSteps"
            :current-step="grantStep"
            :processing="grantForm.processing"
            :submit-label="editingGrant ? 'ذخیره دسترسی' : 'صدور دسترسی'"
            @next="grantStep++"
            @previous="grantStep--"
          >
            <section v-if="grantStep === 0" class="admin-step-fields">
              <label>همراه جامعه
                <select v-model="grantForm.pr_user_id" required>
                  <option value="" disabled>انتخاب همراه</option>
                  <option v-for="partner in partners" :key="partner.id" :value="partner.id">{{ partner.name }}</option>
                </select>
              </label>
              <label>مجموعه
                <select v-model="grantForm.restaurant_id" required>
                  <option value="" disabled>انتخاب مجموعه</option>
                  <option v-for="cafe in cafes" :key="cafe.id" :value="cafe.id">{{ cafe.title }}</option>
                </select>
              </label>
            </section>
            <section v-else-if="grantStep === 1" class="admin-step-fields">
              <label>قالب دسترسی
                <select v-model="grantForm.permission_template" @change="handleTemplateChange">
                  <option v-for="template in templates" :key="template.key" :value="template.key">{{ template.label }}</option>
                </select>
              </label>
              <p v-if="selectedTemplate" class="adm-note">{{ selectedTemplate.description }}</p>
              <label>وضعیت رابطه
                <select v-model="grantForm.relationship_status">
                  <option v-for="(label, key) in relationshipStatuses" :key="key" :value="key">{{ label }}</option>
                </select>
              </label>
            </section>
            <section v-else class="admin-step-fields">
              <fieldset v-if="grantForm.permission_template === 'custom'">
                <legend>دسترسی‌های مجاز</legend>
                <p class="adm-note">اطلاعات پایهٔ مجموعه همیشه در دسترس است.</p>
                <label v-for="(label, key) in allowedPermissions" :key="key" class="adm-check">
                  <input
                    v-if="key !== 'assist.cafe.profile.view'"
                    v-model="grantForm.permissions"
                    type="checkbox"
                    :value="key"
                  />
                  <span v-else class="locked-check" aria-label="همیشه فعال"><i class="bx bx-check"></i></span>
                  <span><strong>{{ label }}</strong><small>{{ permissionHints[key] }}</small></span>
                </label>
              </fieldset>
            </section>
          </PeopleFormStepper>
          <p v-if="grantForm.errors.pr_user_id || grantForm.errors.restaurant_id" class="adm-error">{{ grantForm.errors.pr_user_id || grantForm.errors.restaurant_id }}</p>
          <p v-if="grantForm.errors.permission_template || grantForm.errors.relationship_status" class="adm-error">{{ grantForm.errors.permission_template || grantForm.errors.relationship_status }}</p>
          <p v-if="grantForm.errors.permissions" class="adm-error">{{ grantForm.errors.permissions }}</p>
        </form>
      </section>
    </UiModalOverlay>
  </div>
</template>

<script>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import AdminInertiaLayout from '../../../Layouts/AdminInertiaLayout.vue';
import PeopleFormStepper from '../../../components/people/PeopleFormStepper.vue';
import UiModalOverlay from '../../../components/ui/UiModalOverlay.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { faDateTime, faNumber, faRelative, initialsOf } from '../../../utils/peopleFormat';

export default {
  name: 'PeopleAdmin',
  layout: AdminInertiaLayout,
  components: { PeopleFormStepper, UiModalOverlay },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);

    const partnerForm = useForm({ name: '', email: '', phone_number: '', password: '' });
    const partnerStep = ref(0);
    const partnerSteps = ['اطلاعات', 'ورود'];
    const partnerModalOpen = ref(false);
    const editingPartner = ref(null);
    const partnerErrorFields = ['name', 'email', 'phone_number', 'password'];
    const closePartnerModal = () => {
      partnerModalOpen.value = false;
      partnerForm.reset();
      partnerForm.clearErrors();
      editingPartner.value = null;
      partnerStep.value = 0;
    };
    const openPartnerCreate = () => {
      closePartnerModal();
      partnerModalOpen.value = true;
    };
    const editPartner = (partner) => {
      editingPartner.value = partner;
      partnerForm.name = partner.name;
      partnerForm.email = partner.email;
      partnerForm.phone_number = partner.phone_number || '';
      partnerForm.password = '';
      partnerForm.clearErrors();
      partnerStep.value = 0;
      partnerModalOpen.value = true;
    };
    const submitPartner = () => {
      const options = {
        preserveScroll: true,
        onSuccess: closePartnerModal,
        onError: (errors) => {
          partnerStep.value = errors.name || errors.email ? 0 : 1;
        },
      };
      if (editingPartner.value) {
        partnerForm.put(route('people.admin.partners.update', { partner: editingPartner.value.id }), options);
      } else {
        partnerForm.post(route('people.admin.partners.store'), options);
      }
    };

    const grantForm = useForm({
      pr_user_id: '', restaurant_id: '', permission_template: 'basic_support',
      permissions: [], relationship_status: 'new',
    });
    const editingGrant = ref(null);
    const grantModalOpen = ref(false);
    const grantStep = ref(0);
    const closeGrantModal = () => {
      grantModalOpen.value = false;
      grantForm.reset();
      grantForm.clearErrors();
      editingGrant.value = null;
      grantStep.value = 0;
    };
    const openGrantCreate = () => {
      closeGrantModal();
      grantModalOpen.value = true;
    };
    const grantSteps = computed(() => grantForm.permission_template === 'custom'
      ? ['مجموعه', 'دسترسی', 'مجوزها']
      : ['مجموعه', 'دسترسی']);
    const submitGrant = () => {
      grantForm.transform((data) => ({
        ...data,
        permissions: data.permission_template === 'custom' ? data.permissions : [],
      }));
      const options = {
        preserveScroll: true,
        onSuccess: closeGrantModal,
        onError: (errors) => {
          grantStep.value = errors.pr_user_id || errors.restaurant_id
            ? 0
            : errors.permission_template || errors.relationship_status
              ? 1
              : 2;
        },
      };
      if (editingGrant.value) {
        grantForm.put(route('people.admin.grants.update', { grant: editingGrant.value.id }), options);
      } else {
        grantForm.post(route('people.admin.grants.store'), options);
      }
    };
    const handleTemplateChange = () => {
      grantForm.permissions = [];
    };
    const editGrant = (grant) => {
      editingGrant.value = grant;
      grantStep.value = 0;
      grantForm.clearErrors();
      grantForm.pr_user_id = grant.pr_user_id;
      grantForm.restaurant_id = grant.restaurant_id;
      grantForm.permission_template = grant.permission_template;
      grantForm.permissions = grant.permission_template === 'custom'
        ? grant.permissions.filter((permission) => permission !== 'assist.cafe.profile.view')
        : [];
      grantForm.relationship_status = grant.relationship_status;
      grantModalOpen.value = true;
    };

    const revoke = (grant) => {
      if (!window.confirm(`دسترسی ${grant.pr_name} به «${grant.restaurant_title}» فوراً لغو بشه؟ نشست‌های فعال هم بسته می‌شن.`)) return;
      Inertia.post(route('people.admin.grants.revoke', { grant: grant.id }), {}, { preserveScroll: true });
    };

    const templateLabel = (key) => (props.value.templates || []).find((t) => t.key === key)?.label || key;
    const permissionHints = {
      'assist.cafe.profile.view': 'نام و اطلاعات عمومی مجموعه',
      'assist.menu.view': 'دیدن دسته‌ها و آیتم‌های منو',
      'assist.menu.category.manage': 'افزودن و ویرایش دسته‌ها',
      'assist.menu.item.manage': 'افزودن و ویرایش آیتم و تصویر',
      'assist.tables.view': 'دیدن میزها و وضعیت سالن',
      'assist.tables.manage': 'افزودن میز و تغییر وضعیت سالن',
      'assist.orders.view': 'شماره، اقلام، میز، زمان و وضعیت؛ بدون مشتری یا مبلغ',
      'assist.orders.status.update': 'تأیید، آماده‌سازی و تکمیل؛ بدون لغو',
      'assist.settings.operational': 'توضیح، ساعت کاری، نشانی و رنگ منو',
    };

    return {
      partners: computed(() => props.value.partners || []),
      cafes: computed(() => props.value.cafes || []),
      grants: computed(() => props.value.grants || []),
      activeGrants: computed(() => (props.value.grants || []).filter((g) => g.status === 'active')),
      auditLogs: computed(() => props.value.auditLogs || []),
      openHelp: computed(() => props.value.openHelp || []),
      templates: computed(() => props.value.templates || []),
      allowedPermissions: computed(() => props.value.allowedPermissions || {}),
      selectedTemplate: computed(() => (props.value.templates || []).find((template) => template.key === grantForm.permission_template)),
      relationshipStatuses: computed(() => props.value.relationshipStatuses || {}),
      flashSuccess: computed(() => props.value.flash?.success || ''),
      flashError: computed(() => props.value.flash?.error || ''),
      partnerForm, submitPartner, partnerStep, partnerSteps, partnerModalOpen, editingPartner,
      partnerErrorFields, openPartnerCreate, editPartner, closePartnerModal,
      grantForm, submitGrant, grantModalOpen, openGrantCreate, closeGrantModal,
      revoke, templateLabel, grantStep, grantSteps,
      editingGrant, editGrant, handleTemplateChange, permissionHints,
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
.adm-head-side { display: grid; justify-items: end; gap: 12px; }
.adm-head-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.adm-stats { display: flex; gap: 16px; flex-wrap: wrap; }
.adm-stats span { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 8px 14px; font-size: 13px; }
.adm-flash { background: #E7F6EE; color: #1E7A4C; border-radius: 12px; padding: 12px 16px; font-weight: 700; }
.adm-flash.error { background: #FDECEA; color: #B3261E; }
.adm-grid { display: grid; grid-template-columns: 1fr; gap: 18px; align-items: start; }
.adm-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; padding: 20px; }
.adm-card h2 { margin: 0; font-size: 18px; }
.adm-card-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 14px; }
.adm-card-head p { margin: 5px 0 0; color: var(--muted); font-size: 12.5px; line-height: 1.7; }
.adm-count { color: var(--muted); font-size: 12px; white-space: nowrap; }
.partner-name { display: inline-flex; align-items: center; gap: 9px; font-weight: 700; white-space: nowrap; }
.adm-card-head .security-note { margin: 6px 0 0; }
.adm-modal {
  width: min(620px, calc(100vw - 32px));
  max-height: calc(100vh - 32px);
  overflow: auto;
  padding: 22px;
  color: var(--text-main, #2B2126);
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 12px;
  box-shadow: 0 24px 70px rgba(0, 0, 0, .28);
}
.adm-modal-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 18px; }
.adm-modal-head h2 { margin: 0; font-size: 20px; }
.adm-modal-head p { margin: 5px 0 0; color: var(--muted); font-size: 13px; line-height: 1.7; }
.adm-modal-close { display: grid; place-items: center; width: 36px; height: 36px; flex: 0 0 36px; border: 1px solid var(--panel-border, #e2e8f0); border-radius: 12px; background: transparent; color: inherit; cursor: pointer; font-size: 20px; }
.adm-modal-close:hover { background: #F1ECEE; }
.adm-modal-form { display: flex; flex-direction: column; gap: 12px; }
.admin-step-fields { display: flex; flex-direction: column; gap: 12px; }
.adm-form-actions, .grant-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.security-note { border-inline-start: 3px solid #D98A16; padding-inline-start: 10px; }
.adm-card label { display: flex; flex-direction: column; gap: 5px; font-size: 13px; font-weight: 700; }
.adm-card input, .adm-card select { border: 1px solid var(--border); border-radius: 12px; padding: 10px 12px; font-size: 14px; }
.adm-modal label { display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 700; }
.adm-modal input:not([type='checkbox']), .adm-modal select { width: 100%; box-sizing: border-box; border: 1px solid var(--panel-border, #e2e8f0); border-radius: 12px; padding: 11px 12px; color: inherit; background: var(--panel-bg, #fff); font: inherit; }
.adm-modal input:focus, .adm-modal select:focus { outline: 2px solid rgba(227, 38, 82, .22); border-color: var(--primary); }
.adm-modal fieldset { margin: 0; padding: 12px; border: 1px dashed var(--panel-border, #e2e8f0); border-radius: 12px; }
.adm-modal fieldset legend { padding-inline: 5px; font-size: 13px; font-weight: 800; }
.adm-card fieldset { border: 1px dashed var(--border); border-radius: 12px; display: flex; flex-direction: column; gap: 8px; }
.adm-check { flex-direction: row !important; align-items: center; font-weight: 600 !important; }
.adm-check input { accent-color: var(--primary); width: 16px; height: 16px; }
.adm-check span:last-child { display: flex; flex-direction: column; gap: 2px; }
.adm-check small { color: var(--muted); font-weight: 400; }
.locked-check { width: 16px; height: 16px; display: inline-grid; place-items: center; color: #1E7A4C; background: #E7F6EE; border-radius: 12px; flex: 0 0 16px; }
.adm-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; border: 0; background: var(--primary); color: #fff; font-weight: 700; padding: 11px 18px; border-radius: 12px; cursor: pointer; align-self: flex-start; }
.adm-btn.danger { background: #B3261E; }
.adm-btn.secondary { background: #F1ECEE; color: #44373D; }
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
.adm-table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
th, td { text-align: right; padding: 10px 8px; border-bottom: 1px solid var(--border); }
th { color: var(--muted); font-size: 12px; }
.adm-pill { padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 700; background: #FFF0F3; color: #C21847; }
.adm-pill.healthy, .adm-pill.growing { background: #E7F6EE; color: #2E9E6B; }
.adm-pill.attention { background: #FFF3E0; color: #D98A16; }
.adm-pill.muted { background: #F1ECEE; color: var(--muted); }
.grant-permissions { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 5px; max-width: 290px; }
.grant-permissions span, .grant-permissions small { background: #F8F3F5; color: #6D5E65; border-radius: 12px; padding: 2px 6px; font-size: 10px; }
.adm-audit { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; max-height: 420px; overflow-y: auto; }
.adm-audit li { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--border); }
.adm-audit p { margin: 3px 0 0; color: var(--muted); font-size: 12px; }
.adm-audit small { color: var(--muted); white-space: nowrap; }
@media (max-width: 900px) {
  .adm-grid { grid-template-columns: 1fr; }
  .adm-head-side { justify-items: start; }
}
@media (max-width: 600px) {
  .adm-head-actions { width: 100%; }
  .adm-head-actions .adm-btn { flex: 1; justify-content: center; }
  .adm-modal { padding: 18px; }
  .adm-card-head { align-items: flex-start; flex-direction: column; }
}
</style>
