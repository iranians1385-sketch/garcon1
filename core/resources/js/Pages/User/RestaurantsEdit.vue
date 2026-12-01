<template>
  <div class="edit-page">
    <UiToastStack :toasts="toasts" @close="closeToast" />

    <header class="page-head">
      <div class="page-head__copy">
        <Link :href="route('venues.index')" class="back-link">
          <i class="bx bx-right-arrow-alt"></i>
          مجموعه‌ها
        </Link>
        <h1>{{ labels.title || 'ویرایش مجموعه' }}</h1>
        <p>هویت، ظاهر و خدمات مجموعه را از بخش‌های جداگانه مدیریت کنید.</p>
      </div>
      <div class="page-head__meta" v-if="form.isDirty">
        <span class="dirty-pill">
          <i class="bx bx-edit-alt"></i>
          تغییرات ذخیره‌نشده
        </span>
      </div>
    </header>

    <section class="brand-preview" :style="{ '--brand-color': form.color || '#22c55e' }">
      <div class="brand-preview__cover">
        <img v-if="previewCover" :src="previewCover" alt="" />
        <div v-else class="brand-preview__cover-fallback"></div>
        <div class="brand-preview__shade"></div>
      </div>
      <div class="brand-preview__body">
        <div class="brand-preview__logo">
          <img v-if="previewLogo" :src="previewLogo" alt="" />
          <i v-else class="bx bx-store"></i>
        </div>
        <div class="brand-preview__text">
          <h2>{{ form.title || 'نام مجموعه' }}</h2>
        </div>
      </div>
    </section>

    <nav class="section-nav" aria-label="بخش‌های ویرایش">
      <button
        v-for="item in sections"
        :key="item.key"
        type="button"
        class="section-nav__btn"
        :class="{ 'is-active': activeSection === item.key }"
        @click="activeSection = item.key"
      >
        <i :class="item.icon"></i>
        <span>{{ item.label }}</span>
      </button>
    </nav>

    <form class="edit-body" @submit.prevent="submit">
      <Transition name="section-fade" mode="out-in">
        <section v-if="activeSection === 'identity'" key="identity" class="panel">
          <div class="panel__head">
            <span class="panel__icon"><i class="bx bx-store"></i></span>
            <div>
              <h3>هویت مجموعه</h3>
              <p>نام، آدرس اینترنتی و نوع کسب‌وکار</p>
            </div>
          </div>

          <div class="fields">
            <label>
              <span>نام مجموعه <em>*</em></span>
              <UiInput v-model="form.title" :invalid="!!form.errors.title" placeholder="مثلاً کافه دژاوو" />
              <small v-if="form.errors.title" class="error">{{ form.errors.title }}</small>
            </label>

            <label>
              <span>آدرس اینترنتی (Slug)</span>
              <UiInput v-model="form.slug" :invalid="!!form.errors.slug" dir="ltr" placeholder="مثلاً cafe-dejavu" />
              <small v-if="form.errors.slug" class="error">{{ form.errors.slug }}</small>
            </label>

            <label>
              <span>زیرعنوان <small>اختیاری</small></span>
              <UiInput v-model="form.sub_title" placeholder="مثلاً بهترین قهوه شهر" />
            </label>

            <div>
              <span class="field-label">نوع کسب‌وکار</span>
              <VenueBusinessTypeCards
                v-model="form.venue_business_type"
                :business-types="businessTypes"
              />
              <p v-if="!isVenueClassified" class="hint-banner hint-banner--warn">
                <i class="bx bx-info-circle"></i>
                برای فعال‌سازی مدیریت منوی جدید، نوع مجموعه را انتخاب کنید.
              </p>
              <p v-if="typeChangeWarning" class="hint-banner hint-banner--danger">
                {{ typeChangeWarning }}
              </p>
            </div>

            <div v-if="form.venue_business_type" class="menu-v2-card">
              <div class="menu-v2-card__copy">
                <strong>مدیریت منوی جدید</strong>
                <p>رابط سریع‌تر برای دسته‌ها، آیتم‌ها و افزودنی‌ها</p>
              </div>
              <UiToggle v-model="form.menu_management_v2" />
            </div>
          </div>
        </section>

        <section v-else-if="activeSection === 'contact'" key="contact" class="panel">
          <div class="panel__head">
            <span class="panel__icon"><i class="bx bx-map"></i></span>
            <div>
              <h3>تماس و موقعیت</h3>
              <p>اطلاعاتی که مشتری در منو می‌بیند</p>
            </div>
          </div>

          <div class="fields">
            <div class="field-row">
              <label>
                <span>تلفن <small>اختیاری</small></span>
                <UiInput v-model="form.phone" dir="ltr" placeholder="مثلاً 021-12345678" />
              </label>
              <label>
                <span>ساعت کاری <small>اختیاری</small></span>
                <UiInput v-model="form.timing" placeholder="مثلاً ۹ صبح تا ۱۱ شب" />
              </label>
            </div>

            <label>
              <span>آدرس <em>*</em></span>
              <UiInput v-model="form.address" :invalid="!!form.errors.address" placeholder="مثلاً تهران، خیابان ولیعصر، پلاک ۱۲" />
              <small v-if="form.errors.address" class="error">{{ form.errors.address }}</small>
            </label>

            <label>
              <span>توضیحات</span>
              <textarea
                v-model="form.description"
                class="textarea"
                rows="5"
                placeholder="مثلاً کافه دنج با فضای آرام و منوی قهوه تخصصی..."
              ></textarea>
            </label>
          </div>
        </section>

        <section v-else-if="activeSection === 'branding'" key="branding" class="panel">
          <div class="panel__head">
            <span class="panel__icon"><i class="bx bx-palette"></i></span>
            <div>
              <h3>هویت بصری</h3>
              <p>لوگو، کاور، رنگ و قالب منو</p>
            </div>
          </div>

          <div class="fields">
            <label v-if="!isModernTheme">
              <span>رنگ برند</span>
              <div class="color-row">
                <UiInput v-model="form.color" type="color" class="color-input" />
                <span class="color-value" dir="ltr">{{ form.color }}</span>
                <div class="color-swatches">
                  <button
                    v-for="swatch in colorSwatches"
                    :key="swatch"
                    type="button"
                    class="swatch"
                    :class="{ 'is-active': form.color?.toLowerCase() === swatch }"
                    :style="{ background: swatch }"
                    :aria-label="swatch"
                    @click="form.color = swatch"
                  />
                </div>
              </div>
            </label>

            <div class="template-field">
              <span class="field-label">قالب منوی دیجیتال</span>
              <VenueTemplatePicker v-model="form.restaurant_template" :templates="templates" />
              <VenueModernThemeColors
                v-if="isModernTheme"
                :menu-url="menuUrl"
              />
            </div>

            <VenueBrandMediaUpload
              :key="`brand-media-${restaurant.id}-${restaurant.main_image || 'default'}-${restaurant.cover_image || 'default'}`"
              :brand-color="form.color"
              :default-logo-url="defaults.logo_url"
              :default-cover-url="defaults.cover_url"
              :existing-logo-url="restaurant.main_image_url || defaults.logo_url"
              :existing-cover-url="restaurant.cover_image_url || defaults.cover_url"
              :initially-custom-logo="Boolean(restaurant.has_custom_logo)"
              :initially-custom-cover="Boolean(restaurant.has_custom_cover)"
              light-logo-label="لوگوی لایت مود"
              :logo-error="form.errors.main_image || ''"
              :cover-error="form.errors.cover_image || ''"
              @update:logo="onLogoUpdate"
              @update:cover="onCoverUpdate"
              @update:clearLogo="onClearLogo"
              @update:clearCover="onClearCover"
              @preview-change="onPreviewChange"
            />

            <div class="brand-option brand-option--dark-logo">
              <div class="brand-option__preview brand-option__preview--dark">
                <img v-if="darkLogoPreview" :src="darkLogoPreview" alt="پیش‌نمایش لوگوی دارک مود" />
                <i v-else class="bx bx-moon"></i>
              </div>
              <div class="brand-option__copy">
                <strong>لوگوی دارک مود</strong>
                <small>اختیاری · در نبود آن، لوگوی اصلی استفاده می‌شود</small>
                <small v-if="form.errors.dark_logo_image" class="error">{{ form.errors.dark_logo_image }}</small>
              </div>
              <div class="brand-option__actions">
                <button type="button" class="brand-option__button" @click="darkLogoInput?.click()">
                  <i class="bx bx-upload"></i>
                  {{ darkLogoPreview ? 'تغییر' : 'آپلود' }}
                </button>
                <button
                  v-if="darkLogoPreview"
                  type="button"
                  class="brand-option__button brand-option__button--muted"
                  @click="clearDarkLogo"
                >
                  حذف
                </button>
              </div>
              <input
                ref="darkLogoInput"
                type="file"
                class="hidden-input"
                accept="image/png,image/jpeg,image/jpg"
                @change="onDarkLogoFile"
              />
            </div>

            <div class="brand-option brand-option--favicon">
              <div class="brand-option__preview">
                <img v-if="faviconPreview" :src="faviconPreview" alt="پیش‌نمایش favicon" />
                <i v-else class="bx bx-world"></i>
              </div>
              <div class="brand-option__copy">
                <strong>فاوآیکون سایت</strong>
                <small>آیکن مرورگر · PNG یا JPG تا ۲ مگابایت</small>
                <small v-if="form.errors.favicon_image" class="error">{{ form.errors.favicon_image }}</small>
              </div>
              <div class="brand-option__actions">
                <button type="button" class="brand-option__button" @click="faviconInput?.click()">
                  <i class="bx bx-upload"></i>
                  {{ faviconPreview ? 'تغییر' : 'آپلود' }}
                </button>
                <button
                  v-if="faviconPreview"
                  type="button"
                  class="brand-option__button brand-option__button--muted"
                  @click="clearFavicon"
                >
                  حذف
                </button>
              </div>
              <input
                ref="faviconInput"
                type="file"
                class="hidden-input"
                accept="image/png,image/jpeg,image/jpg"
                @change="onFaviconFile"
              />
            </div>
          </div>
        </section>

        <section v-else key="services" class="panel">
          <div class="panel__head">
            <span class="panel__icon"><i class="bx bx-cog"></i></span>
            <div>
              <h3>خدمات و سفارش</h3>
              <p>نحوه سفارش‌گیری، اعلان و پرداخت</p>
            </div>
          </div>

          <div class="settings-stack">
            <article class="settings-group">
              <h4>خدمات سالن</h4>
              <div class="settings-item">
                <div>
                  <strong>فراخوان پیشخدمت</strong>
                  <p>مشتری می‌تواند از منو پیشخدمت را صدا بزند</p>
                </div>
                <UiToggle v-model="form.allow_call_waiter" />
              </div>
              <div class="settings-item">
                <div>
                  <strong>کنترل میز</strong>
                  <p>تعریف میز، وضعیت اشغال و QR اختصاصی</p>
                </div>
                <UiToggle v-model="form.allow_seating_control" />
              </div>
            </article>

            <article class="settings-group">
              <h4>گزینه‌های سفارش</h4>
              <div class="settings-item">
                <div>
                  <strong>سفارش روی میز</strong>
                  <p>ثبت سفارش از طریق QR روی میز</p>
                </div>
                <UiToggle v-model="form.restaurant_on_table_order" />
              </div>
              <div class="settings-item">
                <div>
                  <strong>سفارش بیرون‌بر</strong>
                  <p>امکان سفارش takeaway برای مشتری</p>
                </div>
                <UiToggle v-model="form.restaurant_takeaway_order" />
              </div>
              <div class="settings-item">
                <div>
                  <strong>ارسال به منزل</strong>
                  <p>سفارش‌های تحویل درب منزل</p>
                </div>
                <UiToggle v-model="form.restaurant_delivery_order" />
              </div>
              <div v-if="form.restaurant_delivery_order" class="settings-item settings-item--stack">
                <div>
                  <strong>هزینه ارسال</strong>
                  <p>مبلغ ثابت اضافه‌شده به سفارش‌های منزلی (تومان)</p>
                </div>
                <UiInput v-model="form.restaurant_delivery_charge" type="number" min="0" step="1000" />
              </div>
              <div v-if="form.restaurant_delivery_order && deliveryLink" class="settings-item settings-item--stack delivery-link-box">
                <div>
                  <strong>لینک سفارش منزلی</strong>
                  <p>مشتری مستقیم به مرحله آدرس می‌رود — بدون سوال داخل سالن یا بیرون‌بر</p>
                </div>
                <div class="delivery-link-row" dir="ltr">
                  <code>{{ deliveryLink }}</code>
                  <button type="button" class="copy-link-btn" @click="copyDeliveryLink">
                    {{ deliveryCopied ? 'کپی شد' : 'کپی' }}
                  </button>
                </div>
              </div>
            </article>

            <article class="settings-group">
              <h4>اطلاع‌رسانی و پرداخت</h4>
              <div class="settings-item">
                <div>
                  <strong>اعلان سفارش جدید</strong>
                  <p>دریافت نوتیفیکیشن هنگام ثبت سفارش</p>
                </div>
                <UiToggle v-model="form.restaurant_send_order_notification" />
              </div>
              <VenueAlertSoundField
                v-model="form.alert_sound_order"
                kind="order"
                title="صدای سفارش جدید"
                description="اعلان نیتیو و صدای پیشخوان برای سفارش جدید. پیش‌فرض همان صدای فعلی است."
                :sounds="alertSounds"
                :custom-url="form.clear_alert_sound_order ? '' : (options.alert_sound_order_url || '')"
                :custom-name="form.clear_alert_sound_order ? '' : (options.alert_sound_order_name || '')"
                :pending-file="form.alert_sound_order_upload"
                :error="form.errors.alert_sound_order || form.errors.alert_sound_order_upload || ''"
                @file="onAlertSoundFile('order', $event)"
                @clear-custom="clearAlertSound('order')"
              />
              <VenueAlertSoundField
                v-model="form.alert_sound_counter"
                kind="counter"
                title="صدای فراخوان پیشخوان"
                description="فراخوان میز و پیشخوان. پیش‌فرض همان صدای فعلی است."
                :sounds="alertSounds"
                :custom-url="form.clear_alert_sound_counter ? '' : (options.alert_sound_counter_url || '')"
                :custom-name="form.clear_alert_sound_counter ? '' : (options.alert_sound_counter_name || '')"
                :pending-file="form.alert_sound_counter_upload"
                :error="form.errors.alert_sound_counter || form.errors.alert_sound_counter_upload || ''"
                @file="onAlertSoundFile('counter', $event)"
                @clear-custom="clearAlertSound('counter')"
              />
              <div class="settings-item">
                <div>
                  <strong>پرداخت آنلاین</strong>
                  <p>فعال‌سازی درگاه پرداخت برای مشتری</p>
                </div>
                <UiToggle v-model="form.restaurant_online_payment" />
              </div>
            </article>
          </div>
        </section>
      </Transition>

      <footer class="save-bar">
        <UiButton type="submit" :disabled="form.processing || !form.isDirty" class="save-btn">
          {{ form.processing ? 'در حال ذخیره...' : (labels.save || 'ذخیره تغییرات') }}
        </UiButton>
      </footer>
    </form>
  </div>
</template>

<script>
import AppLayout from '../../Layouts/AppLayout.vue';
export default { layout: AppLayout };
</script>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/inertia-vue3';
import { useAppRoute } from '../../composables/useAppRoute';
import { useToast } from '../../composables/useToast';
import VenueAlertSoundField from '../../components/venue/VenueAlertSoundField.vue';
import VenueBrandMediaUpload from '../../components/venue/VenueBrandMediaUpload.vue';
import VenueModernThemeColors from '../../components/venue/VenueModernThemeColors.vue';
import VenueBusinessTypeCards from '../../components/venue/VenueBusinessTypeCards.vue';
import VenueTemplatePicker from '../../components/venue/VenueTemplatePicker.vue';
import { ALERT_SOUNDS, normalizeAlertSound } from '../../data/alertSounds';
import UiButton from '../../components/ui/UiButton.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiToggle from '../../components/ui/UiToggle.vue';
import UiToastStack from '../../components/ui/UiToastStack.vue';

const page = usePage();
const route = useAppRoute(() => page.props.value);
const { toasts, showToast, closeToast } = useToast();

const labels = computed(() => page.props.value?.labels || {});
const templates = computed(() => page.props.value?.templates || []);
const restaurant = computed(() => page.props.value?.restaurant || {});
const defaults = computed(() => page.props.value?.defaults || {});
const options = computed(() => page.props.value?.options || {});
const alertSounds = computed(() => page.props.value?.alert_sounds?.length
  ? page.props.value.alert_sounds
  : ALERT_SOUNDS);
const businessTypes = computed(() => page.props.value?.businessTypes || []);
const isVenueClassified = computed(() => Boolean(page.props.value?.isVenueClassified));
const initialBusinessType = ref(page.props.value?.venueBusinessType || '');

const activeSection = ref('identity');
const previewLogo = ref(restaurant.value.main_image_url || defaults.value.logo_url || '');
const previewCover = ref(restaurant.value.cover_image_url || defaults.value.cover_url || '');
const darkLogoPreview = ref(options.value.dark_logo_url || '');
const darkLogoObjectUrl = ref('');
const darkLogoInput = ref(null);
const faviconPreview = ref(options.value.favicon_url || '');
const faviconObjectUrl = ref('');
const faviconInput = ref(null);
const deliveryCopied = ref(false);

const deliveryLink = computed(() => {
  const url = page.props.value?.menu_url || '';
  if (!url) return '';
  const separator = url.includes('?') ? '&' : '?';
  return `${url}${separator}delivery=1`;
});

const colorSwatches = ['#e32652', '#22c55e', '#0ea5e9', '#f59e0b', '#8b5cf6', '#0f172a'];

const sections = [
  { key: 'identity', label: 'هویت', icon: 'bx bx-store' },
  { key: 'contact', label: 'تماس', icon: 'bx bx-map' },
  { key: 'branding', label: 'ظاهر', icon: 'bx bx-palette' },
  { key: 'services', label: 'خدمات', icon: 'bx bx-cog' },
];

const form = useForm({
  _method: 'put',
  title: restaurant.value.title || '',
  slug: restaurant.value.slug || '',
  color: restaurant.value.color || '#22c55e',
  sub_title: restaurant.value.sub_title || '',
  timing: restaurant.value.timing || '',
  phone: restaurant.value.phone || '',
  description: restaurant.value.description || '',
  address: restaurant.value.address || '',
  main_image: null,
  cover_image: null,
  clear_main_image: 0,
  clear_cover_image: 0,
  dark_logo_image: null,
  clear_dark_logo: 0,
  favicon_image: null,
  clear_favicon: 0,
  restaurant_template: options.value.restaurant_template || templates.value[0]?.folder || 'classic',
  allow_call_waiter: Boolean(Number(options.value.allow_call_waiter ?? 1)),
  allow_seating_control: Boolean(Number(options.value.allow_seating_control ?? 0)),
  restaurant_on_table_order: Boolean(Number(options.value.restaurant_on_table_order ?? 1)),
  restaurant_takeaway_order: Boolean(Number(options.value.restaurant_takeaway_order ?? 1)),
  restaurant_delivery_order: Boolean(Number(options.value.restaurant_delivery_order ?? 0)),
  restaurant_delivery_charge: Number(options.value.restaurant_delivery_charge ?? 0),
  restaurant_send_order_notification: Boolean(Number(options.value.restaurant_send_order_notification ?? 1)),
  restaurant_online_payment: Boolean(Number(options.value.restaurant_online_payment ?? 0)),
  alert_sound_order: normalizeAlertSound(options.value.alert_sound_order),
  alert_sound_counter: normalizeAlertSound(options.value.alert_sound_counter),
  alert_sound_order_upload: null,
  alert_sound_counter_upload: null,
  clear_alert_sound_order: 0,
  clear_alert_sound_counter: 0,
  venue_business_type: page.props.value?.venueBusinessType || '',
  menu_management_v2: Boolean(page.props.value?.menuManagementV2),
});

const isModernTheme = computed(() => (
  form.restaurant_template === 'modern-theme'
  || form.restaurant_template === 'private-qahvechi'
));
const menuUrl = computed(() => page.props.value?.menu_url || '');

const typeChangeWarning = computed(() => {
  if (initialBusinessType.value === 'food_court' && form.venue_business_type && form.venue_business_type !== 'food_court') {
    return 'تغییر از فودکورت به کافه/رستوران باعث می‌شود سفارش‌های چند پیشخوانی در یک فاکتور ثبت شوند.';
  }
  return '';
});

watch(() => options.value, (newOptions) => {
  if (newOptions && Object.keys(newOptions).length > 0) {
    form.restaurant_template = newOptions.restaurant_template || templates.value[0]?.folder || 'classic';
    form.allow_call_waiter = Boolean(Number(newOptions.allow_call_waiter ?? 1));
    form.allow_seating_control = Boolean(Number(newOptions.allow_seating_control ?? 0));
    form.restaurant_on_table_order = Boolean(Number(newOptions.restaurant_on_table_order ?? 1));
    form.restaurant_takeaway_order = Boolean(Number(newOptions.restaurant_takeaway_order ?? 1));
    form.restaurant_delivery_order = Boolean(Number(newOptions.restaurant_delivery_order ?? 0));
    form.restaurant_delivery_charge = Number(newOptions.restaurant_delivery_charge ?? 0);
    form.restaurant_send_order_notification = Boolean(Number(newOptions.restaurant_send_order_notification ?? 1));
    form.restaurant_online_payment = Boolean(Number(newOptions.restaurant_online_payment ?? 0));
    form.alert_sound_order = normalizeAlertSound(newOptions.alert_sound_order);
    form.alert_sound_counter = normalizeAlertSound(newOptions.alert_sound_counter);
    form.alert_sound_order_upload = null;
    form.alert_sound_counter_upload = null;
    form.clear_alert_sound_order = 0;
    form.clear_alert_sound_counter = 0;
    if (darkLogoObjectUrl.value) {
      URL.revokeObjectURL(darkLogoObjectUrl.value);
      darkLogoObjectUrl.value = '';
    }
    form.dark_logo_image = null;
    form.clear_dark_logo = 0;
    darkLogoPreview.value = newOptions.dark_logo_url || '';
    if (faviconObjectUrl.value) {
      URL.revokeObjectURL(faviconObjectUrl.value);
      faviconObjectUrl.value = '';
    }
    form.favicon_image = null;
    form.clear_favicon = 0;
    faviconPreview.value = newOptions.favicon_url || '';
    form.defaults();
  }
}, { deep: true });

watch(() => restaurant.value, (newRestaurant) => {
  if (newRestaurant && newRestaurant.title) {
    form.title = newRestaurant.title || '';
    form.slug = newRestaurant.slug || '';
    form.color = newRestaurant.color || '#22c55e';
    form.sub_title = newRestaurant.sub_title || '';
    form.timing = newRestaurant.timing || '';
    form.phone = newRestaurant.phone || '';
    form.description = newRestaurant.description || '';
    form.address = newRestaurant.address || '';
    previewLogo.value = newRestaurant.main_image_url || defaults.value.logo_url || '';
    previewCover.value = newRestaurant.cover_image_url || defaults.value.cover_url || '';
    form.main_image = null;
    form.cover_image = null;
    form.clear_main_image = 0;
    form.clear_cover_image = 0;
    form.dark_logo_image = null;
    form.clear_dark_logo = 0;
    darkLogoPreview.value = options.value.dark_logo_url || '';
    form.favicon_image = null;
    form.clear_favicon = 0;
    faviconPreview.value = options.value.favicon_url || '';
    form.defaults();
  }
}, { deep: true });

watch(() => page.props.value?.venueBusinessType, (value) => {
  if (value !== undefined) {
    form.venue_business_type = value || '';
    initialBusinessType.value = value || '';
    form.defaults();
  }
});

watch(() => page.props.value?.menuManagementV2, (value) => {
  if (value !== undefined) {
    form.menu_management_v2 = Boolean(value);
    form.defaults();
  }
});

const onLogoUpdate = (file) => {
  form.main_image = file;
  if (file) form.clear_main_image = 0;
};

const onCoverUpdate = (file) => {
  form.cover_image = file;
  if (file) form.clear_cover_image = 0;
};

const onClearLogo = (value) => {
  form.clear_main_image = value ? 1 : 0;
  if (value) form.main_image = null;
};

const onClearCover = (value) => {
  form.clear_cover_image = value ? 1 : 0;
  if (value) form.cover_image = null;
};

const onPreviewChange = ({ logo, cover }) => {
  previewLogo.value = logo || defaults.value.logo_url || '';
  previewCover.value = cover || defaults.value.cover_url || '';
};

const onDarkLogoFile = (event) => {
  const file = event?.target?.files?.[0] || null;
  if (!file) return;
  if (!['image/png', 'image/jpeg', 'image/jpg'].includes(file.type) || file.size > 2 * 1024 * 1024) {
    form.setError('dark_logo_image', 'فقط فایل PNG یا JPG تا حداکثر ۲ مگابایت مجاز است.');
    event.target.value = '';
    return;
  }

  if (darkLogoObjectUrl.value) URL.revokeObjectURL(darkLogoObjectUrl.value);
  darkLogoObjectUrl.value = URL.createObjectURL(file);
  darkLogoPreview.value = darkLogoObjectUrl.value;
  form.clearErrors('dark_logo_image');
  form.dark_logo_image = file;
  form.clear_dark_logo = 0;
  event.target.value = '';
};

const clearDarkLogo = () => {
  if (darkLogoObjectUrl.value) {
    URL.revokeObjectURL(darkLogoObjectUrl.value);
    darkLogoObjectUrl.value = '';
  }
  darkLogoPreview.value = '';
  form.dark_logo_image = null;
  form.clear_dark_logo = 1;
  form.clearErrors('dark_logo_image');
};

onBeforeUnmount(() => {
  if (darkLogoObjectUrl.value) URL.revokeObjectURL(darkLogoObjectUrl.value);
  if (faviconObjectUrl.value) URL.revokeObjectURL(faviconObjectUrl.value);
});

const onFaviconFile = (event) => {
  const file = event?.target?.files?.[0] || null;
  if (!file) return;
  if (!['image/png', 'image/jpeg', 'image/jpg'].includes(file.type) || file.size > 2 * 1024 * 1024) {
    form.setError('favicon_image', 'فقط فایل PNG یا JPG تا حداکثر ۲ مگابایت مجاز است.');
    event.target.value = '';
    return;
  }

  if (faviconObjectUrl.value) URL.revokeObjectURL(faviconObjectUrl.value);
  faviconObjectUrl.value = URL.createObjectURL(file);
  faviconPreview.value = faviconObjectUrl.value;
  form.clearErrors('favicon_image');
  form.favicon_image = file;
  form.clear_favicon = 0;
  event.target.value = '';
};

const clearFavicon = () => {
  if (faviconObjectUrl.value) {
    URL.revokeObjectURL(faviconObjectUrl.value);
    faviconObjectUrl.value = '';
  }
  faviconPreview.value = '';
  form.favicon_image = null;
  form.clear_favicon = 1;
  form.clearErrors('favicon_image');
};

const onAlertSoundFile = (kind, file) => {
  if (kind === 'counter') {
    form.alert_sound_counter_upload = file;
    form.clear_alert_sound_counter = 0;
    if (file) form.alert_sound_counter = 'custom';
    return;
  }
  form.alert_sound_order_upload = file;
  form.clear_alert_sound_order = 0;
  if (file) form.alert_sound_order = 'custom';
};

const clearAlertSound = (kind) => {
  if (kind === 'counter') {
    form.alert_sound_counter = 'default';
    form.alert_sound_counter_upload = null;
    form.clear_alert_sound_counter = 1;
    return;
  }
  form.alert_sound_order = 'default';
  form.alert_sound_order_upload = null;
  form.clear_alert_sound_order = 1;
};

const copyDeliveryLink = async () => {
  if (!deliveryLink.value) return;
  try {
    await navigator.clipboard.writeText(deliveryLink.value);
    deliveryCopied.value = true;
    showToast('success', 'لینک سفارش منزلی کپی شد.');
    setTimeout(() => { deliveryCopied.value = false; }, 2000);
  } catch {
    showToast('error', 'کپی لینک ناموفق بود.');
  }
};

const submit = () => {
  const resolved = route('venues.update', restaurant.value.id);
  const action = resolved && resolved !== '#'
    ? resolved
    : String(window.location.pathname || '').replace(/\/edit\/?$/, '');

  form
    .transform((data) => ({
      ...data,
      allow_call_waiter: data.allow_call_waiter ? 1 : 0,
      allow_seating_control: data.allow_seating_control ? 1 : 0,
      restaurant_on_table_order: data.restaurant_on_table_order ? 1 : 0,
      restaurant_takeaway_order: data.restaurant_takeaway_order ? 1 : 0,
      restaurant_delivery_order: data.restaurant_delivery_order ? 1 : 0,
      restaurant_delivery_charge: Number(data.restaurant_delivery_charge || 0),
      restaurant_send_order_notification: data.restaurant_send_order_notification ? 1 : 0,
      restaurant_online_payment: data.restaurant_online_payment ? 1 : 0,
      alert_sound_order_upload: data.alert_sound_order === 'custom' ? data.alert_sound_order_upload : null,
      alert_sound_counter_upload: data.alert_sound_counter === 'custom' ? data.alert_sound_counter_upload : null,
      menu_management_v2: data.menu_management_v2 ? 1 : 0,
    }))
    .post(action, {
      forceFormData: true,
      preserveScroll: true,
      onSuccess: () => {
        initialBusinessType.value = form.venue_business_type;
        showToast('success', 'تغییرات مجموعه با موفقیت ذخیره شد.');
      },
      onError: () => {
        showToast('error', 'ذخیره‌سازی ناموفق بود. خطاها را بررسی کنید.');
        if (form.errors.title || form.errors.slug || form.errors.venue_business_type) {
          activeSection.value = 'identity';
        } else if (form.errors.address || form.errors.description) {
          activeSection.value = 'contact';
        } else if (
          form.errors.main_image
          || form.errors.cover_image
          || form.errors.dark_logo_image
          || form.errors.favicon_image
          || form.errors.restaurant_template
        ) {
          activeSection.value = 'branding';
        } else if (
          form.errors.alert_sound_order
          || form.errors.alert_sound_counter
          || form.errors.alert_sound_order_upload
          || form.errors.alert_sound_counter_upload
        ) {
          activeSection.value = 'services';
        }
      },
    });
};
</script>

<style scoped>
.edit-page {
  display: grid;
  gap: 1rem;
  max-width: 860px;
  margin: 0 auto;
  padding-bottom: 6.5rem;
}

.page-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
}

.page-head h1 {
  margin: 0.25rem 0 0;
  font-size: 1.35rem;
  color: var(--text-main, #0f172a);
}

.page-head p {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.85rem;
  line-height: 1.55;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-muted, #64748b);
  text-decoration: none;
  font-size: 0.82rem;
  font-weight: 700;
}

.dirty-pill {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.45rem 0.75rem;
  border-radius: 999px;
  background: #fff7ed;
  color: #c2410c;
  border: 1px solid #fed7aa;
  font-size: 0.75rem;
  font-weight: 800;
  white-space: nowrap;
}

.brand-preview {
  position: relative;
  overflow: hidden;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
}

.brand-preview__cover {
  position: relative;
  height: 140px;
  background: linear-gradient(
    135deg,
    var(--brand-color, #22c55e),
    color-mix(in srgb, var(--brand-color, #22c55e) 55%, #0f172a)
  );
}

.brand-preview__cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.brand-preview__shade {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, transparent 35%, rgba(15, 23, 42, 0.45));
  pointer-events: none;
}

.brand-preview__body {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 0.85rem 1rem;
  padding: 0 1rem 1.15rem;
  margin-top: -36px;
  position: relative;
}

.brand-preview__logo {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  border: 3px solid #fff;
  background: #fff;
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.18);
  overflow: hidden;
  display: grid;
  place-items: center;
  color: var(--brand-color, #22c55e);
  font-size: 1.8rem;
}

.brand-preview__logo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.brand-preview__text {
  padding-top: 56px;
  min-width: 0;
  align-self: end;
}

.brand-preview__text h2 {
  margin: 0.85rem 0 0;
  font-size: 1.15rem;
  color: var(--text-main, #0f172a);
}

.section-nav {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.5rem;
  position: sticky;
  top: 0.5rem;
  z-index: 20;
  padding: 0.35rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: color-mix(in srgb, var(--panel-bg, #fff) 92%, transparent);
  backdrop-filter: blur(12px);
}

.section-nav__btn {
  display: grid;
  justify-items: center;
  gap: 0.2rem;
  min-height: 58px;
  padding: 0.55rem 0.35rem;
  border: none;
  border-radius: 10px;
  background: transparent;
  color: var(--text-muted, #64748b);
  font: inherit;
  font-size: 0.78rem;
  font-weight: 800;
  cursor: pointer;
  transition: background 0.18s ease, color 0.18s ease, transform 0.15s ease;
}

.section-nav__btn i {
  font-size: 1.25rem;
}

.section-nav__btn:hover {
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
}

.section-nav__btn.is-active {
  background: linear-gradient(135deg, rgba(232, 61, 100, 0.12), rgba(227, 38, 82, 0.08));
  color: #e32652;
  box-shadow: inset 0 0 0 1px rgba(227, 38, 82, 0.2);
}

.panel {
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  padding: 1.1rem;
  display: grid;
  gap: 1rem;
}

.panel__head {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
}

.panel__icon {
  width: 42px;
  height: 42px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: linear-gradient(135deg, rgba(201, 31, 71, 0.12), rgba(168, 26, 60, 0.08));
  color: #e83d64;
  font-size: 1.3rem;
}

.panel__head h3 {
  margin: 0;
  font-size: 1rem;
  color: var(--text-main, #0f172a);
}

.panel__head p {
  margin: 0.2rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.82rem;
  line-height: 1.55;
}

.fields {
  display: grid;
  gap: 0.85rem;
}

.fields label,
.fields > div {
  display: grid;
  gap: 0.35rem;
}

.fields > .template-field {
  gap: 0.5rem;
}

.fields span,
.field-label {
  font-weight: 700;
  font-size: 0.88rem;
  color: var(--text-main, #0f172a);
}

.fields em {
  color: #dc2626;
  font-style: normal;
}

.fields small {
  color: var(--text-muted, #64748b);
  font-size: 0.75rem;
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.75rem;
}

.textarea {
  min-height: 120px;
  border: 1px solid var(--panel-border, #cbd5e1);
  border-radius: 10px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  padding: 0.65rem 0.75rem;
  font: inherit;
  resize: vertical;
}

.color-row {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.65rem;
}

.color-input {
  width: 56px;
  height: 44px;
  padding: 0.2rem;
}

.color-value {
  font-size: 0.85rem;
  color: var(--text-muted, #64748b);
}

.color-swatches {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.fields > .brand-option {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  min-height: 54px;
  padding: 0.55rem 0.65rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 9px;
  background: var(--btn-soft-bg, #f8fafc);
}

.brand-option__preview {
  width: 40px;
  height: 40px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  overflow: hidden;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 8px;
  background: var(--panel-bg, #fff);
  color: var(--text-muted, #64748b);
  font-size: 1.1rem;
}

.brand-option__preview--dark {
  border-color: #334155;
  background: #111827;
  color: #fff;
}

.brand-option__preview img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.brand-option__copy strong {
  display: block;
  color: var(--text-main, #0f172a);
  font-size: 0.82rem;
}

.brand-option__copy small {
  display: block;
  color: var(--text-muted, #64748b);
  font-size: 0.7rem;
  line-height: 1.4;
}

.brand-option__actions {
  display: flex;
  flex: 0 0 auto;
  gap: 0.35rem;
}

.brand-option__button {
  border: 0;
  border-radius: 7px;
  background: #e32652;
  color: #fff;
  padding: 0.38rem 0.55rem;
  font: inherit;
  font-size: 0.7rem;
  font-weight: 700;
  cursor: pointer;
}

.brand-option__button--muted {
  background: var(--panel-border, #e2e8f0);
  color: var(--text-main, #0f172a);
}

.brand-option__copy {
  flex: 1;
  min-width: 0;
}

.hidden-input {
  display: none;
}

.swatch {
  width: 28px;
  height: 28px;
  border-radius: 50%;
  border: 2px solid #fff;
  box-shadow: 0 0 0 1px rgba(15, 23, 42, 0.15);
  cursor: pointer;
  padding: 0;
}

.swatch.is-active {
  box-shadow: 0 0 0 2px #e32652;
}

.error {
  color: #dc2626;
  font-size: 0.78rem;
}

.hint-banner {
  margin: 0.35rem 0 0;
  padding: 0.65rem 0.75rem;
  border-radius: 10px;
  font-size: 0.82rem;
  line-height: 1.55;
  display: flex;
  align-items: flex-start;
  gap: 0.4rem;
}

.hint-banner--warn {
  background: #fffbeb;
  color: #92400e;
  border: 1px solid #fde68a;
}

.hint-banner--danger {
  background: #fef2f2;
  color: #b91c1c;
  border: 1px solid #fecaca;
}

.menu-v2-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.9rem 1rem;
  border-radius: 10px;
  border: 1px solid rgba(227, 38, 82, 0.2);
  background: linear-gradient(135deg, rgba(227, 38, 82, 0.06), rgba(227, 38, 82, 0.03));
}

.menu-v2-card strong {
  display: block;
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
}

.menu-v2-card p {
  margin: 0.2rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.78rem;
  line-height: 1.5;
}

.settings-stack {
  display: grid;
  gap: 1rem;
}

.settings-group {
  display: grid;
  gap: 0.65rem;
}

.settings-group h4 {
  margin: 0;
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 0.02em;
  color: var(--text-muted, #64748b);
}

.settings-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  padding: 0.9rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--btn-soft-bg, #f8fafc);
}

.settings-item strong {
  display: block;
  font-size: 0.9rem;
  color: var(--text-main, #0f172a);
}

.settings-item p {
  margin: 0.2rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.78rem;
  line-height: 1.5;
}

.save-bar {
  position: fixed;
  z-index: 50;
  left: max(1rem, env(safe-area-inset-left));
  right: max(1rem, env(safe-area-inset-right));
  bottom: max(1rem, env(safe-area-inset-bottom));
  max-width: 860px;
  margin: 0 auto;
  padding: 0.7rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  background: color-mix(in srgb, var(--panel-bg, #fff) 92%, transparent);
  backdrop-filter: blur(12px);
  box-shadow: 0 -8px 30px rgba(15, 23, 42, 0.08);
}

.save-btn {
  width: 100%;
  min-height: 48px;
  font-weight: 800;
}

.settings-item--stack {
  flex-direction: column;
  align-items: stretch;
  gap: 0.65rem;
}

.delivery-link-row {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  padding: 0.55rem 0.65rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
}

.delivery-link-row code {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 0.76rem;
}

.copy-link-btn {
  flex-shrink: 0;
  border: 0;
  background: var(--accent, #22c55e);
  color: #fff;
  border-radius: 8px;
  padding: 0.4rem 0.75rem;
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
}

.section-fade-enter-active,
.section-fade-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.section-fade-enter-from {
  opacity: 0;
  transform: translateY(8px);
}

.section-fade-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

@media (max-width: 768px) {
  .page-head {
    flex-direction: column;
  }

  .field-row {
    grid-template-columns: 1fr 1fr;
  }

  .section-nav__btn span {
    font-size: 0.72rem;
  }

  .settings-item {
    flex-direction: column;
    align-items: flex-start;
  }

  .fields > .brand-option {
    gap: 0.5rem;
    padding: 0.5rem;
  }

  .brand-option__button {
    padding: 0.38rem 0.45rem;
  }
}

@media (max-width: 520px) {
  .brand-preview__cover {
    height: 120px;
  }

  .fields > .brand-option {
    gap: 0.4rem;
    padding: 0.45rem;
  }

  .brand-option__preview {
    width: 36px;
    height: 36px;
  }

  .brand-option__button {
    padding-inline: 0.4rem;
  }
}
</style>
