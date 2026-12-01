<template>
  <div class="seating-board">
    <div v-if="summary" class="board-summary">
      <article v-for="item in kpis" :key="item.key" class="kpi" :data-tone="item.key">
        <span class="kpi__icon"><i :class="item.icon"></i></span>
        <div>
          <span>{{ item.label }}</span>
          <strong>{{ item.value }}</strong>
        </div>
      </article>
    </div>

    <div v-if="!flatTables.length" class="board-empty">
      <span><i class="bx bx-restaurant"></i></span>
      <p>{{ labels.emptyTables || 'هنوز میزی تعریف نشده است.' }}</p>
    </div>

    <div v-else class="table-grid">
      <article
        v-for="table in flatTables"
        :key="table.id"
        class="table-card"
        :class="[
          table.occupancy_mode === 'always_free' || table.tracks_occupancy === false
            ? 'status-always'
            : `status-${table.status || 'free'}`,
          { attention: table.needs_attention, inactive: !table.is_active },
        ]"
      >
        <header class="table-top">
          <div class="table-id">
            <strong class="table-code">{{ table.code }}</strong>
            <span class="table-mode">{{ modeLabel(table) }}</span>
          </div>
          <span
            v-if="table.occupancy_mode === 'always_free' || !table.tracks_occupancy"
            class="status-badge always"
          >همیشه آزاد</span>
          <span v-else class="status-badge">{{ statusLabel(table.status) }}</span>
        </header>

        <div class="table-meta">
          <span v-if="table.occupancy_mode === 'shared'">
            <i class="bx bx-group"></i> {{ table.seats_used || 0 }}/{{ table.capacity }} نفر
          </span>
          <span v-else-if="table.capacity"><i class="bx bx-user"></i> {{ table.capacity }} نفر</span>
          <span v-if="table.tracks_occupancy && table.open_orders_count">
            <i class="bx bx-receipt"></i> {{ table.open_orders_count }} سفارش
          </span>
          <span v-if="table.needs_attention" class="attn"><i class="bx bx-bell"></i> فراخوان</span>
          <span v-if="!table.is_active" class="off">غیرفعال</span>
        </div>

        <div v-if="table.occupancy_mode === 'shared'" class="seat-bar" :aria-label="`${table.seats_used || 0} از ${table.capacity}`">
          <span :style="{ width: `${seatPercent(table)}%` }"></span>
        </div>

        <div class="table-actions">
          <a v-if="table.orders_filter_url" :href="table.orders_filter_url" class="action-btn">
            <i class="bx bx-receipt"></i>
            {{ labels.openOrders || 'سفارش‌ها' }}
          </a>
          <label
            v-if="canManage && table.occupancy_mode !== 'always_free' && table.tracks_occupancy !== false"
            class="status-pick"
          >
            <i class="bx bx-slider-alt"></i>
            <select
              :value="table.manual_status || ''"
              @change="$emit('set-status', table, $event.target.value)"
            >
              <option value="">خودکار</option>
              <option value="free">آزاد</option>
              <option value="occupied">اشغال</option>
              <option value="reserved">رزرو</option>
              <option value="blocked">مسدود</option>
            </select>
          </label>
          <button type="button" class="action-btn" @click="$emit('show-qr', table)">
            <i class="bx bx-qr"></i>
            {{ labels.qr || 'QR' }}
          </button>
        </div>
      </article>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue';

export default {
  name: 'SeatingBoard',
  props: {
    tables: { type: Array, default: () => [] },
    zones: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    labels: { type: Object, default: () => ({}) },
    canManage: { type: Boolean, default: false },
  },
  emits: ['set-status', 'show-qr'],
  setup(props) {
    const flatTables = computed(() => {
      if (Array.isArray(props.tables) && props.tables.length) {
        return props.tables;
      }
      return (props.zones || []).flatMap((zone) => zone.tables || []);
    });

    const kpis = computed(() => [
      { key: 'tables', label: 'میزها', value: props.summary?.tables || 0, icon: 'bx bx-grid-alt' },
      { key: 'free', label: props.labels.free || 'آزاد', value: props.summary?.free || 0, icon: 'bx bx-check-circle' },
      { key: 'partial', label: 'نیمه‌پر', value: props.summary?.partial || 0, icon: 'bx bx-group' },
      { key: 'occupied', label: props.labels.occupied || 'اشغال', value: props.summary?.occupied || 0, icon: 'bx bx-user' },
      { key: 'reserved', label: props.labels.reserved || 'رزرو', value: props.summary?.reserved || 0, icon: 'bx bx-calendar' },
      { key: 'blocked', label: props.labels.blocked || 'مسدود', value: props.summary?.blocked || 0, icon: 'bx bx-block' },
      { key: 'attention', label: props.labels.needsAttention || 'نیاز به توجه', value: props.summary?.needs_attention || 0, icon: 'bx bx-bell' },
    ]);

    const statusLabel = (status) => {
      const map = {
        free: props.labels.free || 'آزاد',
        partial: 'نیمه‌پر',
        occupied: props.labels.occupied || 'اشغال',
        reserved: props.labels.reserved || 'رزرو',
        blocked: props.labels.blocked || 'مسدود',
        always_free: 'همیشه آزاد',
      };
      return map[status] || status || '—';
    };

    const modeLabel = (table) => {
      const mode = table.occupancy_mode || (table.tracks_occupancy === false ? 'always_free' : 'exclusive');
      const map = {
        exclusive: 'اختصاصی',
        shared: 'اشتراکی',
        always_free: 'همیشه آزاد',
      };
      return map[mode] || map.exclusive;
    };

    const seatPercent = (table) => {
      const capacity = Math.max(1, Number(table.capacity) || 1);
      const used = Math.min(capacity, Number(table.seats_used) || 0);
      return Math.round((used / capacity) * 100);
    };

    return { flatTables, kpis, statusLabel, modeLabel, seatPercent };
  },
};
</script>

<style scoped>
.seating-board {
  display: grid;
  gap: 1rem;
}

.board-summary {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(132px, 1fr));
  gap: 0.55rem;
}

.kpi {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  border: 1px solid var(--panel-border, rgba(0, 0, 0, 0.06));
  background: var(--panel-bg, #ffffff08);
  border-radius: 10px;
  padding: 0.65rem 0.75rem;
  min-width: 0;
}

.kpi__icon {
  width: 34px;
  height: 34px;
  flex: 0 0 auto;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: var(--btn-soft-bg, #00000008);
  color: var(--text-muted, #585959);
  font-size: 1.1rem;
}

.kpi div {
  display: grid;
  gap: 0.05rem;
  min-width: 0;
}

.kpi span {
  font-size: 0.7rem;
  color: var(--text-muted, #585959);
}

.kpi strong {
  font-size: 1.05rem;
  color: var(--text-main, #1d1d1d);
}

.kpi[data-tone='free'] .kpi__icon { color: #15803d; background: rgba(34, 197, 94, 0.14); }
.kpi[data-tone='partial'] .kpi__icon,
.kpi[data-tone='attention'] .kpi__icon { color: #6d28d9; background: rgba(124, 58, 237, 0.14); }
.kpi[data-tone='occupied'] .kpi__icon { color: #b91c1c; background: rgba(239, 68, 68, 0.14); }
.kpi[data-tone='reserved'] .kpi__icon { color: #b45309; background: rgba(245, 158, 11, 0.16); }
.kpi[data-tone='tables'] .kpi__icon { color: #e32652; background: rgba(227, 38, 82, 0.12); }

.board-empty {
  display: grid;
  justify-items: center;
  gap: 0.45rem;
  padding: 2.4rem 1rem;
  text-align: center;
  color: var(--text-muted, #64748b);
  border: 1px dashed var(--panel-border, #cbd5e1);
  border-radius: 10px;
  background: var(--panel-bg, transparent);
}

.board-empty span {
  width: 52px;
  height: 52px;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: rgba(227, 38, 82, 0.12);
  color: #e32652;
  font-size: 1.5rem;
}

.board-empty p {
  margin: 0;
  font-size: 0.88rem;
}

.table-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 0.7rem;
}

.table-card {
  border-radius: 10px;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-top-width: 3px;
  padding: 0.8rem;
  display: grid;
  gap: 0.65rem;
  background: var(--panel-bg, #f8fafc);
  min-width: 0;
}

.table-card.status-free { border-top-color: #22c55e; }
.table-card.status-partial { border-top-color: #7c3aed; }
.table-card.status-occupied { border-top-color: #ef4444; }
.table-card.status-reserved { border-top-color: #f59e0b; }
.table-card.status-blocked { border-top-color: #94a3b8; }
.table-card.status-always { border-top-color: #e32652; }
.table-card.attention { box-shadow: inset 0 0 0 1px rgba(124, 58, 237, 0.35); }
.table-card.inactive { opacity: 0.55; }

.table-top {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 0.45rem;
}

.table-id {
  display: grid;
  gap: 0.1rem;
  min-width: 0;
}

.table-code {
  font-size: 1rem;
  color: var(--text-main, #0f172a);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.table-mode {
  font-size: 0.7rem;
  color: var(--text-muted, #64748b);
}

.status-badge {
  flex: 0 0 auto;
  font-size: 0.68rem;
  font-weight: 800;
  border-radius: 999px;
  padding: 0.18rem 0.5rem;
  background: rgba(15, 23, 42, 0.06);
  color: var(--text-main, #0f172a);
}

.table-card.status-free .status-badge { color: #15803d; background: rgba(34, 197, 94, 0.14); }
.table-card.status-partial .status-badge { color: #6d28d9; background: rgba(124, 58, 237, 0.14); }
.table-card.status-occupied .status-badge { color: #b91c1c; background: rgba(239, 68, 68, 0.14); }
.table-card.status-reserved .status-badge { color: #b45309; background: rgba(245, 158, 11, 0.16); }
.status-badge.always,
.table-card.status-always .status-badge {
  color: #e83d64;
  background: rgba(227, 38, 82, 0.15);
}

:global(.app-shell[data-theme='dark']) .status-badge {
  background: rgba(255, 255, 255, 0.08);
}

.table-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem 0.7rem;
  font-size: 0.74rem;
  color: var(--text-muted, #64748b);
}

.table-meta span {
  display: inline-flex;
  align-items: center;
  gap: 0.22rem;
}

.table-meta .attn {
  color: #7c3aed;
  font-weight: 700;
}

.table-meta .off {
  color: #b45309;
  font-weight: 700;
}

.seat-bar {
  height: 4px;
  border-radius: 999px;
  background: rgba(124, 58, 237, 0.12);
  overflow: hidden;
}

.seat-bar span {
  display: block;
  height: 100%;
  background: #7c3aed;
  border-radius: inherit;
}

.table-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem;
}

.action-btn,
.status-pick {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  border: 1px solid var(--panel-border, #cbd5e1);
  background: var(--btn-soft-bg, #fff);
  color: var(--text-main, #0f172a);
  border-radius: 10px;
  padding: 0.32rem 0.5rem;
  font-size: 0.72rem;
  font-weight: 700;
  text-decoration: none;
  cursor: pointer;
  font: inherit;
  font-size: 0.72rem;
  font-weight: 700;
}

.status-pick select {
  border: none;
  background: transparent;
  color: inherit;
  font: inherit;
  font-size: 0.72rem;
  font-weight: 700;
  max-width: 5.2rem;
  cursor: pointer;
}

.action-btn {
  font: inherit;
  font-size: 0.72rem;
  font-weight: 700;
}
</style>
