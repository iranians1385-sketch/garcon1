<template>
  <div class="seating-page">
    <header class="page-header">
      <div>
        <Link :href="route('venues.index')" class="back-link">
          <i class="bx bx-arrow-back"></i>
          {{ labels.back || 'بازگشت به مجموعه‌ها' }}
        </Link>
        <h1>{{ labels.title || 'کنترل میز' }}</h1>
        <p class="subtitle">{{ restaurant.title }}</p>
      </div>
      <div v-if="enabled" class="tabs" role="tablist">
        <button type="button" class="tab" :class="{ active: activeTab === 'board' }" @click="activeTab = 'board'">
          <i class="bx bx-layout"></i>
          {{ labels.board || 'وضعیت میزها' }}
        </button>
        <button
          v-if="canManage"
          type="button"
          class="tab"
          :class="{ active: activeTab === 'manage' }"
          @click="activeTab = 'manage'"
        >
          <i class="bx bx-slider-alt"></i>
          {{ labels.manage || 'مدیریت میزها' }}
        </button>
      </div>
    </header>

    <div v-if="!enabled" class="enable-panel">
      <i class="bx bx-grid-alt"></i>
      <h2>{{ labels.enableTitle || 'سرویس هنوز فعال نیست' }}</h2>
      <p>{{ labels.enableBody || 'میزها را تعریف کنید و وضعیت اشغال را ببینید.' }}</p>
      <button
        v-if="canManage"
        type="button"
        class="enable-btn"
        :disabled="enabling"
        @click="enableService"
      >
        {{ enabling ? 'در حال فعال‌سازی…' : (labels.enableAction || 'فعال‌سازی سرویس') }}
      </button>
      <Link v-else :href="routes.edit" class="enable-btn">رفتن به تنظیمات مجموعه</Link>
    </div>

    <template v-else>
      <SeatingBoard
        v-if="activeTab === 'board'"
        :tables="tables"
        :zones="zones"
        :summary="summary"
        :labels="labels"
        :can-manage="canManage"
        @set-status="setStatus"
        @show-qr="showQr"
      />

      <TableManager
        v-else
        :tables="tables"
        :zones="zones"
        :labels="labels"
        :store-url="routes.storeTable"
        @changed="refresh"
        @show-qr="showQr"
      />
    </template>

    <UiModalOverlay v-model="qrModal.open" layout="center">
      <div class="qr-card">
        <header>
          <div>
            <p class="qr-kicker">QR میز</p>
            <h3>{{ qrModal.table?.code }}</h3>
          </div>
          <button type="button" class="close-btn" aria-label="بستن" @click="qrModal.open = false">
            <i class="bx bx-x"></i>
          </button>
        </header>
        <div ref="qrHost" class="qr-host"></div>
        <p class="qr-url">{{ qrModal.table?.qr_url }}</p>
        <div class="qr-actions">
          <button type="button" class="qr-ghost" @click="copyQrLink">
            <i class="bx bx-copy"></i>
            {{ qrCopied ? 'کپی شد' : 'کپی لینک' }}
          </button>
          <a :href="qrModal.table?.qr_url" target="_blank" rel="noopener" class="primary-link">باز کردن منو</a>
        </div>
      </div>
    </UiModalOverlay>
  </div>
</template>

<script>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/inertia-vue3';
import axios from 'axios';
import AppLayout from '../../../Layouts/AppLayout.vue';
import SeatingBoard from '../../../components/seating/SeatingBoard.vue';
import UiModalOverlay from '../../../components/ui/UiModalOverlay.vue';
import TableManager from '../../../components/seating/TableManager.vue';
import { useSeatingBoard } from '../../../composables/useSeatingBoard';
import { useAppRoute } from '../../../composables/useAppRoute';

export default {
  name: 'SeatingIndex',
  layout: AppLayout,
  components: {
    Link,
    SeatingBoard,
    TableManager,
    UiModalOverlay,
  },
  setup() {
    const page = usePage();
    const sharedProps = computed(() => page.props.value || {});
    const route = useAppRoute(() => sharedProps.value);

    const restaurant = computed(() => sharedProps.value.restaurant || {});
    const labels = computed(() => sharedProps.value.labels || {});
    const routes = computed(() => sharedProps.value.routes || {});
    const canManage = computed(() => Boolean(sharedProps.value.can_manage));
    const enabled = ref(Boolean(sharedProps.value.enabled));
    const enabling = ref(false);

    const activeTab = ref('board');
    const qrHost = ref(null);
    const qrCopied = ref(false);
    const qrModal = reactive({ open: false, table: null });

    const { zones, tables, summary, refresh, applyBoard, startPolling } = useSeatingBoard(
      () => (enabled.value ? routes.value.boardData : null),
      sharedProps.value.zones || [],
      sharedProps.value.summary || {},
      sharedProps.value.tables || [],
    );

    watch(() => sharedProps.value.enabled, (value) => {
      enabled.value = Boolean(value);
    });

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

    const enableService = async () => {
      if (!canManage.value || enabling.value || !routes.value.enable) return;
      enabling.value = true;
      try {
        const response = await axios.post(routes.value.enable, {}, {
          headers: {
            'X-CSRF-TOKEN': csrf(),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });
        if (response.data?.success) {
          window.location.reload();
        }
      } catch (error) {
        window.location.href = routes.value.enable;
      } finally {
        enabling.value = false;
      }
    };

    const setStatus = async (table, manualStatus) => {
      if (!canManage.value || !table?.id) return;
      const url = route('venues.seating.tables.status', {
        restaurant: restaurant.value.id,
        table: table.id,
      });
      try {
        const response = await axios.patch(url, {
          manual_status: manualStatus || '',
        }, {
          headers: {
            'X-CSRF-TOKEN': csrf(),
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
        });
        if (response.data?.success) {
          await refresh();
        }
      } catch (error) {
        // ignore
      }
    };

    const renderQr = async () => {
      await nextTick();
      if (!qrHost.value || !qrModal.table?.qr_url) return;
      qrHost.value.innerHTML = '';
      if (window.jQuery && typeof window.jQuery.fn.qrcode === 'function') {
        window.jQuery(qrHost.value).qrcode({
          text: qrModal.table.qr_url,
          width: 200,
          height: 200,
        });
        return;
      }
      const img = document.createElement('img');
      img.alt = `QR ${qrModal.table.code}`;
      img.width = 200;
      img.height = 200;
      img.src = `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(qrModal.table.qr_url)}`;
      qrHost.value.appendChild(img);
    };

    const showQr = (table) => {
      qrCopied.value = false;
      qrModal.table = table;
      qrModal.open = true;
      void renderQr();
    };

    const copyQrLink = async () => {
      const url = qrModal.table?.qr_url;
      if (!url) return;
      try {
        await navigator.clipboard.writeText(url);
        qrCopied.value = true;
      } catch (error) {
        qrCopied.value = false;
      }
    };

    watch(() => qrModal.open, (open) => {
      if (open) void renderQr();
    });

    onMounted(() => {
      applyBoard({
        zones: sharedProps.value.zones || [],
        tables: sharedProps.value.tables || [],
        summary: sharedProps.value.summary || {},
      });
      if (enabled.value) {
        startPolling();
      }
    });

    return {
      restaurant,
      labels,
      routes,
      canManage,
      enabled,
      enabling,
      enableService,
      activeTab,
      zones,
      tables,
      summary,
      refresh,
      setStatus,
      showQr,
      qrModal,
      qrHost,
      qrCopied,
      copyQrLink,
      route,
    };
  },
};
</script>

<style scoped>
.seating-page {
  display: grid;
  gap: 1.25rem;
  padding: 0.25rem 0 1.5rem;
}

.page-header {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  align-items: flex-end;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
  color: var(--text-muted, #64748b);
  text-decoration: none;
  font-size: 0.82rem;
  margin-bottom: 0.35rem;
}

.page-header h1 {
  margin: 0;
  font-size: 1.25rem;
  color: var(--text-main, #0f172a);
}

.subtitle {
  margin: 0.25rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.88rem;
}

.enable-panel {
  border: 1px dashed var(--panel-border, #94a3b8);
  border-radius: 10px;
  padding: 2rem 1.25rem;
  text-align: center;
  background: var(--panel-bg, #f8fafc);
  display: grid;
  gap: 0.65rem;
  justify-items: center;
}

.enable-panel i {
  font-size: 2rem;
  color: #e32652;
}

.enable-panel h2 {
  margin: 0;
  font-size: 1.1rem;
  color: var(--text-main, #0f172a);
}

.enable-panel p {
  margin: 0;
  color: var(--text-muted, #64748b);
  font-size: 0.9rem;
  max-width: 28rem;
}

.enable-btn {
  margin-top: 0.5rem;
  border: none;
  background: #e32652;
  color: #fff;
  border-radius: 10px;
  padding: 0.65rem 1.1rem;
  font-size: 0.9rem;
  cursor: pointer;
  text-decoration: none;
  display: inline-flex;
}

.enable-btn:disabled {
  opacity: 0.7;
  cursor: wait;
}

.tabs {
  display: inline-flex;
  gap: 0.35rem;
  background: var(--btn-soft-bg, #f1f5f9);
  border: 1px solid var(--panel-border, transparent);
  border-radius: 10px;
  padding: 0.25rem;
}

.tab {
  border: none;
  background: transparent;
  border-radius: 10px;
  padding: 0.45rem 0.85rem;
  cursor: pointer;
  color: var(--text-muted, #475569);
  font-size: 0.85rem;
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-weight: 700;
}

.tab.active {
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
}

.panel {
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 10px;
  padding: 1rem;
  background: var(--panel-bg, #fff);
}

.panel h2 {
  margin: 0 0 0.85rem;
  font-size: 1rem;
  color: var(--text-main, #0f172a);
}

.qr-card {
  width: min(360px, 100%);
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, transparent);
  border-radius: 10px;
  padding: 1rem;
  display: grid;
  gap: 0.75rem;
  color: var(--text-main, #0f172a);
}

.qr-card header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.qr-kicker {
  margin: 0;
  font-size: 0.72rem;
  font-weight: 700;
  color: #e32652;
}

.qr-card h3 {
  margin: 0.1rem 0 0;
  font-size: 1.05rem;
}

.qr-actions {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.45rem;
}

.qr-ghost {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.3rem;
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--btn-soft-bg, #f8fafc);
  color: var(--text-main, #0f172a);
  border-radius: 10px;
  padding: 0.55rem;
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.close-btn {
  border: none;
  background: transparent;
  font-size: 1.4rem;
  cursor: pointer;
  color: var(--text-muted, #64748b);
}

.qr-host {
  display: grid;
  place-items: center;
  min-height: 200px;
}

.qr-url {
  font-size: 0.72rem;
  word-break: break-all;
  color: var(--text-muted, #64748b);
  margin: 0;
}

.primary-link {
  text-align: center;
  text-decoration: none;
  background: #e32652;
  color: #fff;
  border-radius: 10px;
  padding: 0.55rem;
}
</style>
