<template>
  <div
    ref="rootRef"
    class="profile-hub"
    :class="{
      open: isOpen,
      'is-dark': theme === 'dark',
      'has-sms': showSmsCredit && smsCredit,
      low: showSmsCredit && smsCredit?.low,
      empty: showSmsCredit && smsCredit?.depleted,
    }"
  >
    <Link
      v-if="showSmsCredit && smsCredit"
      :href="smsCreditUrl"
      class="profile-hub-sms"
      :title="smsCredit.depleted ? 'اعتبار پیامکی تمام شده' : (smsCredit.low ? 'موجودی پیامک کم است' : 'اعتبار پیامکی')"
    >
      <span class="profile-hub-sms-icon" aria-hidden="true">
        <i class="bx bx-message-detail"></i>
      </span>
      <span class="profile-hub-sms-copy">
        <strong>{{ formatSmsBalance(smsCredit.balance) }}</strong>
        <small>پیامک</small>
      </span>
    </Link>

    <button
      type="button"
      class="profile-hub-trigger"
      :class="{ open: isOpen }"
      :aria-expanded="isOpen"
      aria-haspopup="true"
      aria-label="منوی حساب کاربری"
      @click.stop="isOpen = !isOpen"
    >
      <i class="bx bx-chevron-down profile-hub-chevron"></i>
      <span class="profile-hub-avatar-wrap">
        <img
          v-if="!profileImageFailed"
          class="profile-hub-avatar profile-hub-avatar-image"
          :src="profileImageUrl"
          :alt="userName"
          @error="onProfileImageError"
        />
        <span v-else class="profile-hub-avatar">{{ userInitials }}</span>
        <span
          v-if="showSmsCredit && smsCredit && (smsCredit.low || smsCredit.depleted)"
          class="profile-hub-status-dot"
          aria-hidden="true"
        ></span>
      </span>
    </button>

    <Transition name="profile-drop">
      <div v-if="isOpen" class="profile-dropdown">
        <div class="profile-dropdown-head">
          <span class="profile-avatar-wrap">
            <img
              v-if="!profileImageFailed"
              class="profile-avatar small profile-avatar-image"
              :src="profileImageUrl"
              :alt="userName"
              @error="onProfileImageError"
            />
            <span v-else class="profile-avatar small">{{ userInitials }}</span>
          </span>
          <div class="profile-dropdown-identity">
            <strong>{{ userName }}</strong>
          </div>
        </div>

        <div class="profile-dropdown-widgets">
          <Link
            v-if="showSmsCredit && smsCredit"
            :href="smsCreditUrl"
            class="profile-widget profile-widget--sms"
            :class="{ empty: smsCredit.depleted, low: smsCredit.low }"
            @click="isOpen = false"
          >
            <span class="profile-widget-icon"><i class="bx bx-message-detail"></i></span>
            <span class="profile-widget-copy">
              <span class="profile-widget-label">اعتبار پیامکی</span>
              <strong>{{ formatSmsBalance(smsCredit.balance) }}</strong>
            </span>
          </Link>

          <div class="profile-theme-row">
            <span class="profile-theme-label">تم نمایش</span>
            <div class="theme-segment" role="group" aria-label="انتخاب تم">
              <button
                type="button"
                class="theme-segment-btn"
                :class="{ active: theme === 'light' }"
                aria-label="لایت مود"
                title="روشن"
                @click="emitSetTheme('light')"
              >
                <i class="bx bx-sun"></i>
              </button>
              <button
                type="button"
                class="theme-segment-btn"
                :class="{ active: theme === 'dark' }"
                aria-label="دارک مود"
                title="تاریک"
                @click="emitSetTheme('dark')"
              >
                <i class="bx bx-moon"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="profile-dropdown-divider"></div>

        <nav class="profile-dropdown-menu" aria-label="منوی پروفایل">
          <Link v-if="showSettings" :href="settingsUrl" @click="isOpen = false">
            <span class="profile-menu-icon"><i class="bx bx-cog"></i></span>
            <span>تنظیمات</span>
          </Link>
          <Link v-if="showDashboard" :href="dashboardUrl" @click="isOpen = false">
            <span class="profile-menu-icon"><i class="bx bx-home-alt"></i></span>
            <span>داشبورد</span>
          </Link>
          <Link v-if="showAppDownload" :href="appDownloadUrl" @click="isOpen = false">
            <span class="profile-menu-icon"><i class="bx bx-mobile-alt"></i></span>
            <span>دانلود اپ موبایل</span>
          </Link>
          <button type="button" class="profile-menu-logout" @click="handleLogout">
            <span class="profile-menu-icon"><i class="bx bx-log-out"></i></span>
            <span>خروج از حساب</span>
          </button>
        </nav>
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import { resolveAssetUrl } from '../../composables/useAssetUrl';
import { useAppRoute } from '../../composables/useAppRoute';

const props = defineProps({
  theme: { type: String, default: 'light' },
  showSmsCredit: { type: Boolean, default: false },
  showSettings: { type: Boolean, default: false },
  showDashboard: { type: Boolean, default: false },
  showAppDownload: { type: Boolean, default: false },
});

const emit = defineEmits(['logout', 'set-theme']);

const page = usePage();
const isOpen = ref(false);
const rootRef = ref(null);
const profileImageFailed = ref(false);
const profileImageCandidateIndex = ref(0);

const sharedProps = computed(() => {
  const propsValue = page?.props;
  if (propsValue && typeof propsValue === 'object' && 'value' in propsValue) {
    return propsValue.value || {};
  }
  return propsValue || {};
});

const route = useAppRoute(() => sharedProps.value);

const userName = computed(() => sharedProps.value?.auth?.user?.name || 'کاربر');
const smsCredit = computed(() => sharedProps.value?.smsCredit || null);
const smsCreditUrl = computed(() => smsCredit.value?.rechargeUrl || route('sms-credit.index'));
const settingsUrl = computed(() => route('settings'));
const dashboardUrl = computed(() => route('dashboard'));
const appDownloadUrl = computed(() => route('app.download'));

const userInitials = computed(() => {
  const normalized = userName.value.trim();
  if (!normalized) return 'G';
  return normalized.slice(0, 1).toUpperCase();
});

const profileImageCandidates = computed(() => {
  const imageUrl = sharedProps.value?.auth?.user?.image_url || '';
  const defaultImageUrl = sharedProps.value?.auth?.user?.default_image_url
    || resolveAssetUrl('storage/profile/default_user.png');
  const image = sharedProps.value?.auth?.user?.image || '';
  const candidates = [];

  if (imageUrl) candidates.push(imageUrl);
  if (image) {
    if (image.startsWith('http://') || image.startsWith('https://') || image.startsWith('/')) {
      candidates.push(image.startsWith('/') ? resolveAssetUrl(image.replace(/^\//, '')) : image);
    } else {
      candidates.push(resolveAssetUrl(`storage/profile/${image}`));
    }
  }
  candidates.push(defaultImageUrl);
  return candidates;
});

const profileImageUrl = computed(() => profileImageCandidates.value[profileImageCandidateIndex.value] || '');

const formatSmsBalance = (value) => Number(value || 0).toLocaleString('fa-IR');

const onProfileImageError = () => {
  const next = profileImageCandidateIndex.value + 1;
  if (next < profileImageCandidates.value.length) {
    profileImageCandidateIndex.value = next;
    return;
  }
  profileImageFailed.value = true;
};

const emitSetTheme = (nextTheme) => {
  emit('set-theme', nextTheme);
};

const handleLogout = () => {
  isOpen.value = false;
  emit('logout');
};

const handleDocumentClick = (event) => {
  if (!isOpen.value) return;
  const root = rootRef.value;
  if (root && !root.contains(event.target)) {
    isOpen.value = false;
  }
};

onMounted(() => {
  document.addEventListener('click', handleDocumentClick);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick);
});
</script>

<style scoped>
.profile-hub {
  position: relative;
  direction: ltr;
  display: inline-flex;
  align-items: stretch;
  border-radius: 10px;
  border: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
  background: var(--glass-frost, var(--g-card, #f4f4f5));
  backdrop-filter: var(--glass-filter, none);
  -webkit-backdrop-filter: var(--glass-filter, none);
  box-shadow: none;
  overflow: visible;
  transition: border-color 0.2s ease;
  flex-shrink: 0;
}

.profile-hub.open {
  border-color: var(--brand-500, var(--g-accent, #e32652));
}

.profile-hub.low {
  border-color: rgba(227, 38, 82, 0.35);
}

.profile-hub.empty {
  border-color: rgba(227, 38, 82, 0.5);
}

.profile-hub-sms {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.42rem 0.85rem 0.42rem 0.72rem;
  text-decoration: none;
  color: inherit;
  border-right: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
  border-radius: 10px 0 0 10px;
  transition: background 0.18s ease;
}

.profile-hub-sms:hover {
  background: rgba(227, 38, 82, 0.06);
}

.profile-hub-sms-icon {
  width: 30px;
  height: 30px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft, var(--g-accent-soft, rgba(227, 38, 82, 0.12)));
  color: var(--brand-500, var(--g-accent, #e32652));
  font-size: 1rem;
}

.profile-hub-sms-copy {
  display: grid;
  gap: 0.08rem;
  line-height: 1.05;
  min-width: 0;
}

.profile-hub-sms-copy strong {
  font-size: 0.88rem;
  font-weight: 800;
  font-variant-numeric: tabular-nums;
}

.profile-hub-sms-copy small {
  font-size: 0.64rem;
  font-weight: 600;
  color: var(--text-muted, var(--g-muted, #585959));
}

.profile-hub-trigger {
  border: 0;
  background: transparent;
  color: var(--text-main, var(--g-text, #1d1d1d));
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  padding: 0.35rem 0.55rem 0.35rem 0.45rem;
  cursor: pointer;
  font-family: inherit;
  border-radius: 0 10px 10px 0;
  transition: background 0.18s ease;
}

.profile-hub:not(.has-sms) .profile-hub-trigger {
  padding: 0.4rem 0.62rem 0.4rem 0.55rem;
  border-radius: 10px;
}

.profile-hub-trigger:hover {
  background: var(--nav-hover, var(--g-surface-hover, rgba(0, 0, 0, 0.04)));
}

.profile-hub-trigger.open .profile-hub-chevron {
  transform: rotate(180deg);
  color: var(--brand-600, #e83d64);
}

.profile-hub-avatar-wrap {
  position: relative;
  flex-shrink: 0;
}

.profile-hub-avatar {
  width: 34px;
  height: 34px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
  background: linear-gradient(145deg, var(--brand-500, #e32652) 0%, var(--brand-700, #ef5a7c) 100%);
  border: 2px solid var(--bg-main, var(--g-bg, #fefefe));
}

.profile-hub-avatar-image {
  object-fit: cover;
  background: var(--nav-hover, var(--g-card-hover, #ececee));
}

.profile-hub-status-dot {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: var(--brand-500, #e32652);
  border: 2px solid var(--bg-main, var(--g-bg, #fefefe));
}

.profile-hub-chevron {
  color: var(--text-muted, var(--g-muted, #585959));
  font-size: 0.92rem;
  transition: transform 0.18s ease, color 0.18s ease;
}

.profile-avatar-wrap {
  position: relative;
  flex-shrink: 0;
}

.profile-avatar {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  color: var(--text-muted, var(--g-muted, #585959));
  font-size: 0.72rem;
  font-weight: 700;
  background: var(--nav-hover, var(--g-card-hover, #ececee));
  border: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
}

.profile-avatar-image {
  object-fit: cover;
}

.profile-avatar.small {
  width: 38px;
  height: 38px;
}

.profile-drop-enter-active,
.profile-drop-leave-active {
  transition: opacity 0.18s ease, transform 0.22s cubic-bezier(0.2, 0.8, 0.2, 1);
}

.profile-drop-enter-from,
.profile-drop-leave-to {
  opacity: 0;
  transform: translateY(-6px) scale(0.98);
}

.profile-dropdown {
  position: absolute;
  right: 0;
  left: auto;
  top: calc(100% + 0.55rem);
  width: min(300px, calc(100vw - 2rem));
  border-radius: 10px;
  background: var(--dropdown-bg, var(--g-card, #fff));
  border: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
  box-shadow: 0 8px 24px var(--g-shadow, rgba(0, 0, 0, 0.12));
  overflow: hidden;
  z-index: 120;
}

.profile-dropdown-head {
  display: flex;
  flex-direction: row;
  align-items: center;
  justify-content: flex-start;
  gap: 0.65rem;
  padding: 0.8rem 0.85rem;
  background: var(--dropdown-head, var(--g-bg-elevated, #f5f5f5));
  border-bottom: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
}

.profile-dropdown-identity {
  min-width: 0;
  flex: 1;
  text-align: right;
}

.profile-dropdown-head strong {
  display: block;
  font-size: 0.92rem;
  color: var(--text-main, var(--g-text, #1d1d1d));
}

.profile-dropdown-widgets {
  display: grid;
  gap: 0.45rem;
  padding: 0.65rem 0.75rem 0.55rem;
}

.profile-theme-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  padding: 0.45rem 0.55rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
  background: var(--btn-soft-bg, var(--g-accent-soft, rgba(227, 38, 82, 0.08)));
}

.profile-theme-label {
  color: var(--text-muted, var(--g-muted, #585959));
  font-size: 0.74rem;
  font-weight: 600;
  white-space: nowrap;
}

.theme-segment {
  display: inline-flex;
  align-items: center;
  gap: 0.15rem;
  padding: 0.12rem;
  border-radius: 10px;
  background: var(--panel-bg, var(--g-card, #f4f4f5));
  border: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
  flex-shrink: 0;
}

.theme-segment-btn {
  border: none;
  background: transparent;
  color: var(--text-muted, var(--g-muted, #585959));
  font-family: inherit;
  border-radius: 10px;
  width: 28px;
  height: 26px;
  display: inline-grid;
  place-items: center;
  cursor: pointer;
  transition: background 0.15s ease, color 0.15s ease;
}

.theme-segment-btn i {
  font-size: 0.9rem;
  line-height: 1;
}

.theme-segment-btn.active {
  background: var(--nav-hover, var(--g-surface-hover, rgba(0, 0, 0, 0.04)));
  color: var(--text-main, var(--g-text, #1d1d1d));
  border: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
}

.profile-widget {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  padding: 0.58rem 0.62rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
  background: var(--btn-soft-bg, var(--g-accent-soft, rgba(227, 38, 82, 0.08)));
  text-decoration: none;
  color: inherit;
}

.profile-widget-icon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft, var(--g-accent-soft, rgba(227, 38, 82, 0.12)));
  color: var(--brand-500, var(--g-accent, #e32652));
  font-size: 1rem;
}

.profile-widget-copy {
  flex: 1;
  min-width: 0;
  display: grid;
  gap: 0.12rem;
}

.profile-widget-label {
  color: var(--text-muted, var(--g-muted, #585959));
  font-size: 0.7rem;
  font-weight: 600;
}

.profile-widget-copy strong {
  font-size: 0.88rem;
  font-weight: 700;
}

.profile-dropdown-divider {
  height: 1px;
  margin: 0 0.85rem;
  background: var(--panel-border, var(--g-border-soft, rgba(0, 0, 0, 0.08)));
}

.profile-dropdown-menu {
  display: grid;
  padding: 0.45rem;
}

.profile-dropdown-menu a,
.profile-dropdown-menu button {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  width: 100%;
  padding: 0.62rem 0.7rem;
  border: 0;
  border-radius: 10px;
  background: transparent;
  color: var(--text-main, var(--g-text, #1d1d1d));
  text-decoration: none;
  font-size: 0.86rem;
  font-weight: 600;
  font-family: inherit;
  cursor: pointer;
  text-align: right;
  transition: background 0.16s ease;
}

.profile-dropdown-menu a:hover,
.profile-dropdown-menu button:hover {
  background: var(--nav-hover, var(--g-surface-hover, rgba(0, 0, 0, 0.04)));
}

.profile-menu-icon {
  width: 32px;
  height: 32px;
  border-radius: 10px;
  display: grid;
  place-items: center;
  background: var(--btn-soft-bg, var(--g-accent-soft, rgba(227, 38, 82, 0.08)));
  color: var(--brand-600, #e83d64);
  font-size: 1.05rem;
}

.profile-menu-logout {
  color: #dc2626 !important;
}

.profile-menu-logout .profile-menu-icon {
  color: #dc2626;
  background: rgba(220, 38, 38, 0.08);
}

.profile-hub.is-dark .profile-menu-logout {
  color: #f87171 !important;
}

.profile-hub.is-dark .profile-menu-logout .profile-menu-icon {
  color: #f87171;
  background: rgba(248, 113, 113, 0.12);
}

@media (max-width: 640px) {
  .profile-hub-sms-copy small {
    display: none;
  }

  .profile-hub-avatar {
    width: 30px;
    height: 30px;
  }

  .profile-dropdown {
    width: min(280px, calc(100vw - 1.5rem));
  }
}
</style>
