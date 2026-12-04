<template>
  <div class="assist-banner" role="status">
    <div class="banner-main">
      <span class="banner-dot"></span>
      <div>
        <strong>پنل همراهی مجموعه · {{ cafe.title }}</strong>
        <p>فضای کاری مالک {{ ownerName }} با دسترسی محدود؛ عامل فعال: {{ prName }}.</p>
        <small>تغییرها به نام همراه ثبت می‌شوند؛ اطلاعات مشتری، مالی، گزارش‌ها و کارکنان در دسترس نیستند.</small>
      </div>
    </div>
    <div class="banner-side">
      <span v-if="expiresLabel" class="banner-expiry"><i class="bx bx-time"></i> تا {{ expiresLabel }}</span>
      <button type="button" class="banner-exit" @click="$emit('exit')">خروج از Assist</button>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { faDateTime } from '../../utils/peopleFormat';

const props = defineProps({
  cafe: { type: Object, required: true },
  ownerName: { type: String, default: '' },
  prName: { type: String, required: true },
  sessionExpiresAt: { type: String, default: null },
});
defineEmits(['exit']);

const expiresLabel = computed(() => props.sessionExpiresAt ? faDateTime(props.sessionExpiresAt) : '');
</script>

<style scoped>
.assist-banner {
  position: relative; z-index: 25;
  display: flex; justify-content: space-between; align-items: center; gap: 14px;
  background: linear-gradient(135deg, #E32652, #C21847);
  color: #fff; border-radius: 12px; padding: 14px 18px; margin-bottom: 20px;
  box-shadow: 0 12px 28px rgba(227, 38, 82, .28);
}
.banner-main { display: flex; gap: 12px; align-items: flex-start; }
.banner-dot {
  width: 11px; height: 11px; border-radius: 50%; background: #7CFFB2; margin-top: 6px;
  box-shadow: 0 0 0 5px rgba(124, 255, 178, .25); animation: pulse 2s infinite;
}
@keyframes pulse { 0%,100% { box-shadow: 0 0 0 3px rgba(124,255,178,.3);} 50% { box-shadow: 0 0 0 7px rgba(124,255,178,.12);} }
.banner-main strong { font-size: 15px; }
.banner-main p { margin: 3px 0 0; font-size: 12.5px; opacity: .92; line-height: 1.7; }
.banner-main small { display: block; margin-top: 4px; font-size: 11px; opacity: .82; line-height: 1.6; }
.banner-side { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }
.banner-expiry { font-size: 12px; opacity: .9; white-space: nowrap; }
.banner-exit {
  border: 1px solid rgba(255,255,255,.65); background: rgba(255,255,255,.14); color: #fff;
  padding: 8px 14px; border-radius: 12px; font-weight: 700; cursor: pointer; white-space: nowrap;
}
.banner-exit:hover { background: rgba(255,255,255,.26); }
@media (max-width: 640px) {
  .assist-banner { flex-direction: column; align-items: stretch; }
  .banner-side { flex-direction: row; justify-content: space-between; align-items: center; }
}
</style>
