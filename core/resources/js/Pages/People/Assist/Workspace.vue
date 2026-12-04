<template>
  <div class="workspace">
    <AssistBanner :cafe="cafe" :owner-name="ownerName" :pr-name="prName" :session-expires-at="sessionExpiresAt" @exit="exitAssist" />

    <section class="cafe-head gp-card">
      <div class="cafe-head-main">
        <img v-if="cafe.logo_url" class="cafe-logo" :src="cafe.logo_url" :alt="cafe.title" />
        <span v-else class="avatar big">{{ initialsOf(cafe.title) }}</span>
        <div>
          <div class="workspace-title">
            <h1>{{ cafe.title }}</h1>
            <p>{{ cafe.health.reason }}</p>
          </div>
          <span class="gp-pill limited-mode"><i class="bx bx-shield-quarter" aria-hidden="true"></i> پنل عملیاتی محدود</span>
        </div>
      </div>
      <div class="quick-actions">
        <button v-for="action in quickActions" :key="action.key" type="button" class="gp-chip" @click="activeTab = action.tab">
          <i :class="action.icon" aria-hidden="true"></i> {{ action.label }}
        </button>
      </div>
    </section>

    <nav class="tabs" role="tablist">
      <button v-for="tab in tabs" :key="tab.key" type="button" role="tab"
        :class="{ active: activeTab === tab.key }" @click="activeTab = tab.key">
        <i :class="tab.icon" aria-hidden="true"></i> {{ tab.label }}
      </button>
    </nav>

    <!-- Overview -->
    <section v-if="activeTab === 'overview'" class="tab-panel">
      <div v-if="visibleStats.length" class="stats-grid">
        <div v-for="stat in visibleStats" :key="stat.key" class="gp-card stat">
          <i :class="stat.icon" aria-hidden="true"></i>
          <div><strong>{{ faNumber(stat.value) }}</strong><p>{{ stat.label }}</p></div>
        </div>
      </div>

      <div class="gp-card">
        <h2 class="gp-section-title">دسترسی‌های فعال</h2>
        <p class="gp-section-sub">فقط کارهای عملیاتی این فهرست مجازند؛ مشتریان، مالی و گزارش‌ها بسته‌اند.</p>
        <div class="permissions">
          <span v-for="permission in permissions" :key="permission" class="gp-pill">{{ permissionLabels[permission] || permission }}</span>
        </div>
      </div>

      <div v-if="can('assist.orders.view')" class="gp-card">
        <h2 class="gp-section-title">سفارش‌های تازه</h2>
        <OrderList :orders="orders.slice(0, 5)" :statuses="orderStatuses" :can-update="can('assist.orders.status.update')" :processing-order-id="processingOrderId" @update-status="updateOrderStatus" />
      </div>
    </section>

    <!-- Menu -->
    <section v-if="activeTab === 'menu'" class="tab-panel">
      <div v-if="can('assist.menu.category.manage')" class="gp-card">
        <h2 class="gp-section-title">دسته‌بندی تازه</h2>
        <form class="inline-form" @submit.prevent="submitCategory">
          <input v-model="categoryForm.name" class="gp-input" placeholder="نام دسته‌بندی، مثلاً: نوشیدنی‌های سرد" required />
          <button type="submit" class="gp-btn" :disabled="categoryForm.processing">افزودن دسته</button>
        </form>
        <p v-if="categoryForm.errors.name" class="gp-error">{{ categoryForm.errors.name }}</p>
      </div>

      <div v-for="category in categories" :key="category.id" class="gp-card">
        <div class="category-head">
          <h3>{{ category.name }}</h3>
        </div>

        <ul v-if="category.items.length" class="menu-items">
          <li v-for="item in category.items" :key="item.id">
            <img v-if="item.image_url" :src="item.image_url" :alt="item.name" class="item-image" />
            <span v-else class="item-image fallback"><i class="bx bx-dish"></i></span>
            <div class="item-main">
              <strong>{{ item.name }}</strong>
              <span v-if="item.suggested" class="gp-pill"><i class="bx bx-star"></i> پیشنهاد مجموعه</span>
              <span v-if="!item.active" class="gp-pill muted">غیرفعال</span>
              <p v-if="item.description">{{ item.description }}</p>
            </div>
            <span class="item-price">{{ faMoney(item.price) }}</span>
            <button v-if="can('assist.menu.item.manage')" type="button" class="gp-btn ghost small" @click="editItem(item)">ویرایش</button>
          </li>
        </ul>
        <p v-else class="empty-note">این دسته هنوز آیتمی نداره.</p>

        <form v-if="can('assist.menu.item.manage')" class="item-form" @submit.prevent="submitItem(category)">
          <h4>آیتم تازه در «{{ category.name }}»</h4>
          <PeopleFormStepper
            :steps="itemStepsLabels"
            :current-step="itemSteps[category.id] || 0"
            :processing="itemForms[category.id].processing"
            submit-label="افزودن آیتم"
            @next="nextItemStep(category.id)"
            @previous="previousItemStep(category.id)"
          >
            <section v-if="(itemSteps[category.id] || 0) === 0" class="step-fields">
              <input v-model="itemForms[category.id].name" class="gp-input" placeholder="نام آیتم" required />
              <input v-model.number="itemForms[category.id].price" type="number" min="0" class="gp-input" placeholder="قیمت (تومان)" required />
            </section>
            <section v-else class="step-fields">
              <input v-model="itemForms[category.id].description" class="gp-input" placeholder="توضیح کوتاه (اختیاری)" />
              <input type="file" accept="image/*" class="gp-input" @change="onItemImage(category.id, $event)" />
              <label class="check"><input v-model="itemForms[category.id].suggested" type="checkbox" /> پیشنهاد مجموعه</label>
            </section>
          </PeopleFormStepper>
        </form>
      </div>

      <div v-if="editingItem" class="gp-card edit-card">
        <h2 class="gp-section-title">ویرایش «{{ editingItem.name }}»</h2>
        <form @submit.prevent="submitEditItem">
          <PeopleFormStepper
            :steps="itemStepsLabels"
            :current-step="editStep"
            :processing="editForm.processing"
            submit-label="ذخیره تغییرات"
            @next="editStep++"
            @previous="editStep--"
          >
            <section v-if="editStep === 0" class="step-fields">
              <input v-model="editForm.name" class="gp-input" placeholder="نام" required />
              <input v-model.number="editForm.price" type="number" min="0" class="gp-input" placeholder="قیمت" required />
            </section>
            <section v-else class="step-fields">
              <input v-model="editForm.description" class="gp-input" placeholder="توضیح (اختیاری)" />
              <input type="file" accept="image/*" class="gp-input" @change="onEditImage" />
              <div class="checks">
                <label class="check"><input v-model="editForm.active" type="checkbox" /> فعال</label>
                <label class="check"><input v-model="editForm.suggested" type="checkbox" /> پیشنهاد مجموعه</label>
              </div>
            </section>
          </PeopleFormStepper>
          <button type="button" class="gp-btn plain cancel-edit" @click="editingItem = null">انصراف</button>
        </form>
      </div>
    </section>

    <!-- Tables -->
    <section v-if="activeTab === 'tables'" class="tab-panel">
      <div v-if="can('assist.tables.manage')" class="gp-card">
        <h2 class="gp-section-title">میز یا کانتر تازه</h2>
        <form @submit.prevent="submitTable">
          <PeopleFormStepper
            :steps="tableSteps"
            :current-step="tableStep"
            :processing="tableForm.processing"
            submit-label="افزودن میز"
            @next="tableStep++"
            @previous="tableStep--"
          >
            <section v-if="tableStep === 0" class="step-fields">
              <input v-model="tableForm.code" class="gp-input" maxlength="40" placeholder="کد میز" required />
              <select v-if="zones.length" v-model="tableForm.zone_id" class="gp-select">
                <option :value="null">منطقه پیش‌فرض</option>
                <option v-for="zone in zones" :key="zone.id" :value="zone.id">{{ zone.name }}</option>
              </select>
            </section>
            <section v-else class="step-fields">
              <input v-model.number="tableForm.capacity" type="number" min="1" max="100" class="gp-input" placeholder="ظرفیت" />
              <select v-model="tableForm.occupancy_mode" class="gp-select">
                <option value="exclusive">اختصاصی</option>
                <option value="shared">اشتراکی</option>
                <option value="always_free">کانتر</option>
              </select>
            </section>
          </PeopleFormStepper>
        </form>
      </div>

      <div class="tables-grid">
        <article v-for="table in tables" :key="table.id" class="gp-card table-card">
          <div class="table-head">
            <h3>میز {{ table.code }}</h3>
            <span class="gp-pill" :class="tableStatusTone(table.manual_status)">{{ tableStatusLabel(table.manual_status) }}</span>
          </div>
          <p>ظرفیت: {{ faNumber(table.capacity) }} نفر · {{ occupancyLabel(table.occupancy_mode) }}<span v-if="table.zone_name"> · {{ table.zone_name }}</span></p>
          <div v-if="can('assist.tables.manage')" class="table-actions">
            <button v-for="status in manualStatuses" :key="status.key || 'auto'" type="button"
              class="gp-chip" :class="{ selected: (table.manual_status || null) === status.key }"
              @click="updateTable(table, status.key)">{{ status.label }}</button>
          </div>
        </article>
      </div>
      <div v-if="!tables.length" class="gp-card gp-empty">
        <div class="gp-empty-icon"><i class="bx bx-chair"></i></div>
        <p>هنوز میزی تعریف نشده.</p>
      </div>
    </section>

    <!-- Orders -->
    <section v-if="activeTab === 'orders'" class="tab-panel">
      <div class="gp-card">
        <h2 class="gp-section-title">سفارش‌های عملیاتی</h2>
        <p class="gp-section-sub">نمایش وضعیت سفارش و به‌روزرسانی مراحل آماده‌سازی.</p>
        <OrderList :orders="orders" :statuses="orderStatuses" :can-update="can('assist.orders.status.update')" :processing-order-id="processingOrderId" @update-status="updateOrderStatus" />
      </div>
    </section>

    <!-- Settings -->
    <section v-if="activeTab === 'settings'" class="tab-panel">
      <div class="gp-card">
        <h2 class="gp-section-title">تنظیمات عملیاتی مجموعه</h2>
        <p class="gp-section-sub">فقط تنظیمات غیرمالی: توضیح عمومی، ساعت کاری، نشانی و رنگ منو.</p>
        <form v-if="can('assist.settings.operational')" @submit.prevent="submitSettings">
          <PeopleFormStepper
            :steps="settingsSteps"
            :current-step="settingsStep"
            :processing="settingsForm.processing"
            submit-label="ذخیره تنظیمات"
            @next="settingsStep++"
            @previous="settingsStep--"
          >
            <section v-if="settingsStep === 0" class="step-fields">
              <label class="gp-label">توضیح عمومی</label>
              <textarea v-model="settingsForm.description" class="gp-textarea" rows="3"></textarea>
            </section>
            <section v-else-if="settingsStep === 1" class="step-fields">
              <label class="gp-label">ساعت کاری</label>
              <input v-model="settingsForm.timing" class="gp-input" placeholder="مثلاً: هر روز ۸ تا ۲۳" />
              <label class="gp-label">نشانی</label>
              <input v-model="settingsForm.address" class="gp-input" />
            </section>
            <section v-else class="step-fields">
              <label class="gp-label">رنگ منو</label>
              <input v-model="settingsForm.color" type="color" class="gp-input color-input" />
            </section>
          </PeopleFormStepper>
        </form>
        <p v-else class="empty-note">دسترسی تغییر تنظیمات رو نداری، ولی می‌تونی بقیه بخش‌ها رو ببینی.</p>
      </div>
    </section>

    <section class="gp-card journal-cta">
      <div>
        <h2 class="gp-section-title">ثبت مشاهده یا مشکل</h2>
        <p class="gp-section-sub">تغییر یا موردی را که در این همراهی دیدی ثبت کن؛ اطلاعات شخصی و مالی را وارد نکن.</p>
      </div>
      <button type="button" class="gp-btn ghost" @click="showJournal = !showJournal">ثبت گزارش</button>
      <JournalForm v-if="showJournal" :fixed-cafe="cafe" :assist-mode="true" :journal-types="journalTypes" :journal-moods="journalMoods" @saved="showJournal = false" />
    </section>
  </div>
</template>

<script>
import { computed, reactive, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import AppLayout from '../../../Layouts/AppLayout.vue';
import AssistBanner from '../../../components/people/AssistBanner.vue';
import JournalForm from '../../../components/people/JournalForm.vue';
import PeopleFormStepper from '../../../components/people/PeopleFormStepper.vue';
import { useAppRoute } from '../../../composables/useAppRoute';
import { faMoney, faNumber, faRelative, initialsOf } from '../../../utils/peopleFormat';

const OrderList = {
  props: {
    orders: { type: Array, required: true },
    statuses: { type: Object, required: true },
    canUpdate: { type: Boolean, default: false },
    processingOrderId: { type: Number, default: null },
  },
  emits: ['update-status'],
  setup(props, { emit }) {
    const nextAction = (order) => {
      if (order.status === 'pending') return { status: 'confirmed', label: 'تایید سفارش' };
      if (order.status === 'confirmed') return { status: 'preparing', label: 'شروع آماده‌سازی' };
      if (order.status === 'preparing') return { status: 'ready', label: 'آماده شد' };
      if (order.status === 'ready') return { status: 'completed', label: 'تکمیل سفارش' };
      return null;
    };
    return { nextAction, faNumber, faRelative };
  },
  template: `
    <div>
      <ul v-if="orders.length" class="order-list">
        <li v-for="order in orders" :key="order.id">
          <div class="order-main">
            <strong>سفارش #{{ faNumber(order.id) }}</strong>
            <span class="gp-pill">{{ statuses[order.status] || order.status }}</span>
            <span v-if="order.table_name" class="order-table">{{ order.table_name }}</span>
            <p>{{ order.items.map(i => i.name + ' ×' + faNumber(i.quantity)).join('، ') }}</p>
            <small>{{ faRelative(order.created_at) }}</small>
          </div>
          <button v-if="canUpdate && nextAction(order)" type="button" class="gp-btn small"
            :disabled="processingOrderId === order.id"
            @click="$emit('update-status', order, nextAction(order).status)">
            {{ processingOrderId === order.id ? 'در حال ذخیره…' : nextAction(order).label }}
          </button>
        </li>
      </ul>
      <div v-else class="gp-empty"><div class="gp-empty-icon"><i class="bx bx-receipt"></i></div><p>سفارشی ثبت نشده.</p></div>
    </div>
  `,
};

export default {
  name: 'PeopleAssistWorkspace',
  layout: AppLayout,
  components: { AssistBanner, JournalForm, PeopleFormStepper, OrderList },
  setup() {
    const page = usePage();
    const props = computed(() => page.props.value || {});
    const route = useAppRoute(() => page.props.value);
    const cafe = computed(() => props.value.cafe || {});
    const permissions = computed(() => props.value.permissions || []);
    const can = (permission) => permissions.value.includes(permission);

    const requestedTab = typeof window !== 'undefined'
      ? new URLSearchParams(window.location.search).get('section')
      : null;
    const tabPermissions = {
      menu: 'assist.menu.view',
      tables: 'assist.tables.view',
      orders: 'assist.orders.view',
      settings: 'assist.settings.operational',
    };
    const activeTab = ref(
      ['overview', 'menu', 'tables', 'orders', 'settings'].includes(requestedTab)
        && (!tabPermissions[requestedTab] || can(tabPermissions[requestedTab]))
        ? requestedTab
        : 'overview'
    );
    const showJournal = ref(false);
    const processingOrderId = ref(null);
    const editStep = ref(0);
    const tableStep = ref(0);
    const settingsStep = ref(0);
    const itemSteps = reactive({});
    const itemStepsLabels = ['اطلاعات', 'جزئیات'];
    const tableSteps = ['مشخصات', 'تنظیمات'];
    const settingsSteps = ['توضیح', 'نشانی', 'رنگ منو'];

    const allTabs = [
      { key: 'overview', label: 'داشبورد', icon: 'bx bx-home' },
      { key: 'menu', label: 'منو', icon: 'bx bx-dish', permission: 'assist.menu.view' },
      { key: 'tables', label: 'میزها', icon: 'bx bx-chair', permission: 'assist.tables.view' },
      { key: 'orders', label: 'سفارش‌های عملیاتی', icon: 'bx bx-receipt', permission: 'assist.orders.view' },
      { key: 'settings', label: 'تنظیمات', icon: 'bx bx-cog', permission: 'assist.settings.operational' },
    ];
    const tabs = computed(() => allTabs.filter((tab) => !tab.permission || can(tab.permission)));
    const quickActions = computed(() => tabs.value
      .filter((tab) => tab.key !== 'overview')
      .map((tab) => ({
        ...tab,
        tab: tab.key,
        label: {
          menu: 'مدیریت منو',
          tables: 'مدیریت میزها',
          orders: 'بررسی سفارش‌ها',
          settings: 'تنظیمات عمومی',
        }[tab.key],
      })));
    const operational = computed(() => props.value.operational || {});
    const visibleStats = computed(() => [
      { key: 'today-orders', icon: 'bx bx-receipt', label: 'سفارش امروز', value: operational.value.todayOrders, permission: 'assist.orders.view' },
      { key: 'active-orders', icon: 'bx bx-time-five', label: 'سفارش در جریان', value: operational.value.activeOrders, permission: 'assist.orders.view' },
      { key: 'menu-items', icon: 'bx bx-dish', label: 'آیتم منو', value: operational.value.menuItems, permission: 'assist.menu.view' },
      { key: 'tables', icon: 'bx bx-chair', label: 'میز و کانتر', value: operational.value.tablesCount, permission: 'assist.tables.view' },
    ].filter((stat) => can(stat.permission) && stat.value !== null && stat.value !== undefined));

    const exitAssist = () => Inertia.post(route('people.assist.end', { restaurant: cafe.value.id }));

    const categoryForm = useForm({ name: '' });
    const submitCategory = () => categoryForm.post(
      route('people.assist.menu.categories.store', { restaurant: cafe.value.id }),
      { preserveScroll: true, onSuccess: () => categoryForm.reset() }
    );

    const itemForms = reactive({});
    (props.value.categories || []).forEach((category) => {
      itemForms[category.id] = useForm({ name: '', price: '', description: '', suggested: false, image: null });
      itemSteps[category.id] = 0;
    });
    const nextItemStep = (categoryId) => { itemSteps[categoryId] = 1; };
    const previousItemStep = (categoryId) => { itemSteps[categoryId] = 0; };
    const onItemImage = (categoryId, event) => { itemForms[categoryId].image = event.target.files[0] || null; };
    const submitItem = (category) => {
      const form = itemForms[category.id];
      form.transform((data) => ({ ...data, category_id: category.id }))
        .post(route('people.assist.menu.items.store', { restaurant: cafe.value.id }), {
          forceFormData: true, preserveScroll: true,
          onSuccess: () => { form.reset(); itemSteps[category.id] = 0; },
          onError: (errors) => { itemSteps[category.id] = errors.name || errors.price || errors.category_id ? 0 : 1; },
        });
    };

    const editingItem = ref(null);
    const editForm = useForm({ name: '', price: '', description: '', active: true, suggested: false, image: null });
    const editItem = (item) => {
      editingItem.value = item;
      editStep.value = 0;
      editForm.clearErrors();
      editForm.name = item.name;
      editForm.price = item.price;
      editForm.description = item.description || '';
      editForm.active = item.active;
      editForm.suggested = item.suggested;
      editForm.image = null;
    };
    const onEditImage = (event) => { editForm.image = event.target.files[0] || null; };
    const submitEditItem = () => editForm.put(
      route('people.assist.menu.items.update', { restaurant: cafe.value.id, item: editingItem.value.id }),
      {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => { editingItem.value = null; editStep.value = 0; },
        onError: (errors) => { editStep.value = errors.name || errors.price ? 0 : 1; },
      }
    );

    const zones = computed(() => props.value.zones || []);
    const tableForm = useForm({ code: '', zone_id: null, capacity: 2, occupancy_mode: 'exclusive' });
    const submitTable = () => tableForm.post(
      route('people.assist.tables.store', { restaurant: cafe.value.id }),
      {
        preserveScroll: true,
        onSuccess: () => { tableForm.reset(); tableStep.value = 0; },
        onError: (errors) => { tableStep.value = errors.code || errors.zone_id ? 0 : 1; },
      }
    );
    const manualStatuses = [
      { key: null, label: 'خودکار' },
      { key: 'free', label: 'آزاد' },
      { key: 'occupied', label: 'اشغال' },
      { key: 'reserved', label: 'رزرو' },
      { key: 'blocked', label: 'بسته' },
    ];
    const updateTable = (table, manualStatus) => Inertia.put(
      route('people.assist.tables.update', { restaurant: cafe.value.id, table: table.id }),
      { code: table.code, zone_id: table.zone_id, capacity: table.capacity, manual_status: manualStatus, is_active: table.is_active, occupancy_mode: table.occupancy_mode },
      { preserveScroll: true }
    );
    const tableStatusLabel = (status) => ({ free: 'آزاد', occupied: 'اشغال', reserved: 'رزرو', blocked: 'بسته', partial: 'نیمه‌پر', always_free: 'همیشه آزاد' }[status] || 'خودکار');
    const tableStatusTone = (status) => ({ free: 'healthy', occupied: 'attention', reserved: '', blocked: 'muted' }[status] || 'muted');
    const occupancyLabel = (mode) => ({ exclusive: 'اختصاصی', shared: 'اشتراکی', always_free: 'کانتر همیشه آزاد' }[mode] || mode);

    const updateOrderStatus = (order, status) => Inertia.put(
      route('people.assist.orders.status', { restaurant: cafe.value.id, order: order.id }),
      { status },
      {
        preserveScroll: true,
        onStart: () => { processingOrderId.value = order.id; },
        onFinish: () => { processingOrderId.value = null; },
      }
    );

    const settingsForm = useForm({
      description: props.value.settings?.description || '',
      timing: props.value.settings?.timing || '',
      address: props.value.settings?.address || '',
      color: props.value.settings?.color || '#E32652',
    });
    const submitSettings = () => settingsForm.put(
      route('people.assist.settings.update', { restaurant: cafe.value.id }),
      {
        preserveScroll: true,
        onSuccess: () => { settingsStep.value = 0; },
        onError: (errors) => {
          settingsStep.value = errors.description ? 0 : errors.timing || errors.address ? 1 : 2;
        },
      }
    );

    return {
      cafe, permissions, can, activeTab, tabs, quickActions, showJournal, processingOrderId,
      itemSteps, itemStepsLabels, nextItemStep, previousItemStep,
      editStep, tableStep, settingsStep, tableSteps, settingsSteps,
      ownerName: computed(() => props.value.ownerName || ''),
      prName: computed(() => props.value.prName || ''),
      sessionExpiresAt: computed(() => props.value.sessionExpiresAt || null),
      permissionLabels: computed(() => props.value.permissionLabels || {}),
      categories: computed(() => props.value.categories || []),
      tables: computed(() => props.value.tables || []),
      orders: computed(() => props.value.orders || []),
      orderStatuses: computed(() => props.value.orderStatuses || {}),
      operational: computed(() => props.value.operational || {}),
      visibleStats,
      journalTypes: computed(() => props.value.journalTypes || {}),
      journalMoods: computed(() => props.value.journalMoods || {}),
      exitAssist, categoryForm, submitCategory,
      itemForms, onItemImage, submitItem,
      editingItem, editForm, editItem, onEditImage, submitEditItem,
      zones, tableForm, submitTable, manualStatuses, updateTable, tableStatusLabel, tableStatusTone, occupancyLabel,
      updateOrderStatus, settingsForm, submitSettings,
      faMoney, faNumber, initialsOf,
    };
  },
};
</script>

<style scoped>
.workspace { display: flex; flex-direction: column; gap: 16px; }
.cafe-head { display: flex; flex-direction: column; gap: 16px; }
.cafe-head-main { display: flex; gap: 14px; align-items: center; }
.cafe-head-main h1 { margin: 0; font-size: clamp(22px, 3vw, 28px); letter-spacing: -.03em; }
.cafe-head-main p { margin: 4px 0 0; color: var(--gp-muted); line-height: 1.8; }
.workspace-title { min-width: 0; }
.limited-mode { margin-inline-start: auto; }
.limited-mode i { font-size: 16px; }
.cafe-logo { width: 56px; height: 56px; border-radius: 12px; object-fit: cover; }
.avatar.big { width: 56px; height: 56px; font-size: 19px; }
.quick-actions { display: flex; flex-wrap: wrap; gap: 8px; }
.tabs { display: flex; gap: 6px; flex-wrap: wrap; background: var(--gp-surface); border: 1px solid var(--gp-border); border-radius: 12px; padding: 6px; box-shadow: var(--gp-shadow); }
.tabs button {
  flex: 1 1 auto; border: 0; background: transparent; cursor: pointer; white-space: nowrap;
  padding: 10px 14px; border-radius: 12px; font-weight: 700; color: var(--gp-muted); font: inherit;
}
.tabs button.active { background: var(--gp-primary); color: #fff; }
.tab-panel { display: flex; flex-direction: column; gap: 16px; }
.stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; }
.stat { display: flex; gap: 12px; align-items: center; padding: 17px; }
.stat > i { font-size: 26px; color: var(--gp-primary); }
.stat strong { font-size: 23px; }
.stat p { margin: 2px 0 0; color: var(--gp-muted); font-size: 12px; }
.permissions { display: flex; flex-wrap: wrap; gap: 7px; }
.inline-form { display: flex; gap: 10px; flex-wrap: wrap; }
.inline-form .gp-input, .inline-form .gp-select { flex: 1; min-width: 160px; width: auto; }
.category-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 12px; }
.category-head h3 { margin: 0; }
.category-head p { margin: 3px 0 0; color: var(--gp-muted); font-size: 13px; }
.menu-items { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
.menu-items li { display: flex; gap: 13px; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--gp-border); }
.menu-items li:last-child { border-bottom: 0; }
.item-image { width: 54px; height: 54px; border-radius: 12px; object-fit: cover; flex: 0 0 54px; }
.item-image.fallback { background: var(--gp-soft); display: grid; place-items: center; color: var(--gp-primary); font-size: 22px; }
.item-main { flex: 1; min-width: 0; }
.item-main p { margin: 3px 0 0; color: var(--gp-muted); font-size: 12.5px; }
.item-main .gp-pill { margin-inline-start: 7px; }
.item-price { font-weight: 800; white-space: nowrap; }
.gp-btn.small { padding: 8px 13px; font-size: 12.5px; }
.empty-note { color: var(--gp-muted); font-size: 13px; }
.item-form { margin-top: 14px; border-top: 1px dashed var(--gp-border); padding-top: 14px; display: flex; flex-direction: column; gap: 10px; align-items: flex-start; }
.item-form h4 { margin: 0; font-size: 14px; }
.form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px; width: 100%; }
.step-fields { display: flex; flex-direction: column; gap: 12px; }
.cancel-edit { margin-top: 12px; }
.check { display: inline-flex; gap: 7px; align-items: center; font-size: 13px; font-weight: 600; cursor: pointer; }
.check input { accent-color: var(--gp-primary); width: 16px; height: 16px; }
.checks { display: flex; gap: 16px; margin: 12px 0; }
.form-actions { display: flex; gap: 9px; }
.edit-card { border-color: var(--gp-primary); }
.tables-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
.table-head { display: flex; justify-content: space-between; align-items: center; }
.table-head h3 { margin: 0; }
.table-card p { color: var(--gp-muted); font-size: 13px; }
.table-actions { display: flex; flex-wrap: wrap; gap: 7px; }
.order-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; }
.order-list li { display: flex; gap: 12px; align-items: center; padding: 13px 0; border-bottom: 1px solid var(--gp-border); }
.order-list li:last-child { border-bottom: 0; }
.order-main { flex: 1; }
.order-main .gp-pill { margin-inline-start: 8px; }
.order-table { color: var(--gp-muted); font-size: 12.5px; margin-inline-start: 8px; }
.order-main p { margin: 5px 0 3px; font-size: 13px; color: var(--gp-muted); }
.order-main small { color: var(--gp-muted); }
.color-input { height: 46px; padding: 5px; }
.journal-cta { display: flex; flex-direction: column; gap: 12px; align-items: flex-start; }
@media (max-width: 640px) {
  .cafe-head-main { flex-wrap: wrap; }
  .limited-mode { margin-inline-start: 0; }
  .tabs { border-radius: 12px; }
  .tabs button { flex: 1 1 calc(50% - 6px); }
}
</style>
