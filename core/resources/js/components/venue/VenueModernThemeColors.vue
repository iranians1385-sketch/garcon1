<template>
  <div class="theme-entry">
    <p>رنگ‌های این قالب را در خود منوی مشتری تنظیم کنید.</p>
    <a v-if="editorUrl" class="theme-entry__go" :href="editorUrl">
      تنظیم رنگ
      <i class="bx bx-left-arrow-alt"></i>
    </a>
    <span v-else class="theme-entry__missing">آدرس منو در دسترس نیست</span>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  menuUrl: { type: String, default: '' },
});

const editorUrl = computed(() => {
  if (!props.menuUrl) return '';
  try {
    const url = new URL(props.menuUrl, window.location.origin);
    url.searchParams.set('palette_editor', '1');
    return url.toString();
  } catch {
    return '';
  }
});
</script>

<style scoped>
.theme-entry {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  margin-top: 0.15rem;
  padding: 0.55rem 0.7rem;
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
}

.theme-entry p,
.theme-entry__missing {
  margin: 0;
  color: var(--text-muted, #64748b);
  font-size: 0.78rem;
  line-height: 1.5;
}

.theme-entry__go {
  flex: 0 0 auto;
  display: inline-flex;
  align-items: center;
  gap: 0.1rem;
  color: #e32652;
  font-size: 0.8rem;
  font-weight: 800;
  text-decoration: none;
}

.theme-entry__go i {
  font-size: 1.15rem;
}
</style>
