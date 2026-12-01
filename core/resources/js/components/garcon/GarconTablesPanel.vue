<template>
  <section class="g-tables">
    <div class="g-head">
      <h1>میزها</h1>
      <span v-if="tables.length">{{ tables.length }} میز</span>
    </div>

    <div v-if="!tables.length" class="empty">میزی تعریف نشده</div>

    <div v-else class="list">
      <button
        v-for="table in tables"
        :key="table.id"
        type="button"
        class="row"
        :class="[
          statusClass(table),
          { attention: table.needs_attention, inactive: table.is_active === false },
        ]"
        @click="$emit('select-table', table)"
      >
        <div class="top">
          <strong>{{ table.label || table.name }}</strong>
          <span class="badge">{{ statusLabel(table) }}</span>
        </div>
        <div class="meta">
          <span v-if="table.capacity"><i class="bx bx-group"></i> {{ table.capacity }} نفر</span>
          <span v-if="table.open_orders_count"><i class="bx bx-receipt"></i> {{ table.open_orders_count }} سفارش</span>
          <span v-if="table.zone_name"><i class="bx bx-map"></i> {{ table.zone_name }}</span>
          <span v-if="table.needs_attention" class="attn"><i class="bx bx-bell"></i> فراخوان</span>
        </div>
      </button>
    </div>
  </section>
</template>

<script setup>
defineProps({
  tables: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
});
defineEmits(['select-table']);

const statusLabel = (table) => {
  if (table.status === 'always_free' || table.tracks_occupancy === false) return 'همیشه آزاد';
  return ({
    free: 'آزاد',
    occupied: 'اشغال',
    reserved: 'رزرو',
    blocked: 'مسدود',
    partial: 'نیمه‌پر',
    always_free: 'همیشه آزاد',
  })[table.status] || '—';
};

const statusClass = (table) => {
  if (table.status === 'always_free' || table.tracks_occupancy === false) return 'status-always';
  return `status-${table.status || 'free'}`;
};
</script>

<style scoped>
.g-tables {
  width: 100%;
  max-width: 100%;
  padding-top: 0.1rem;
  box-sizing: border-box;
}
.g-head {
  display: flex;
  align-items: baseline;
  gap: 0.55rem;
  margin-bottom: 0.85rem;
}
.g-head h1 {
  margin: 0;
  font-size: 1.25rem;
  color: var(--g-text);
  letter-spacing: -0.02em;
}
.g-head span {
  color: var(--g-muted);
  font-size: 0.84rem;
}
.empty {
  padding: 2.5rem;
  text-align: center;
  color: var(--g-subtle);
  border: 1px dashed var(--g-border);
  border-radius: 10px;
  background: var(--g-card);
}
.list {
  display: flex;
  flex-direction: column;
  align-items: stretch;
  gap: 0.55rem;
  width: 100%;
  max-width: 100%;
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}
.row {
  display: grid;
  gap: 0.45rem;
  width: 100%;
  max-width: 100%;
  margin: 0;
  align-self: stretch;
  box-sizing: border-box;
  -webkit-appearance: none;
  appearance: none;
  border-radius: 10px;
  border: 1px solid var(--g-border-soft);
  padding: 0.9rem 1rem;
  background: var(--g-card);
  color: var(--g-text);
  text-align: right;
  cursor: pointer;
  transition: border-color 0.15s ease, background 0.15s ease, transform 0.12s ease;
}
.row:hover {
  transform: translateY(-1px);
}
.row.status-free {
  border-color: rgba(34, 197, 94, 0.45);
  background: rgba(34, 197, 94, 0.08);
}
.row.status-partial {
  border-color: rgba(124, 58, 237, 0.45);
  background: rgba(124, 58, 237, 0.08);
}
.row.status-occupied {
  border-color: rgba(239, 68, 68, 0.45);
  background: rgba(239, 68, 68, 0.08);
}
.row.status-reserved {
  border-color: rgba(245, 158, 11, 0.45);
  background: rgba(245, 158, 11, 0.08);
}
.row.status-blocked {
  border-color: rgba(148, 163, 184, 0.35);
  opacity: 0.85;
}
.row.status-always {
  border-color: rgba(227, 38, 82, 0.45);
  background: rgba(227, 38, 82, 0.08);
}
.row.attention {
  box-shadow: 0 0 0 2px rgba(227, 38, 82, 0.28);
}
.row.inactive { opacity: 0.55; }

.top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.5rem;
  min-width: 0;
  width: 100%;
}
.top strong {
  font-size: 0.98rem;
  color: var(--g-text);
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.badge {
  font-size: 0.72rem;
  font-weight: 700;
  border-radius: 10px;
  padding: 0.35rem 0.55rem;
  background: var(--g-surface-hover);
  color: var(--g-text);
  white-space: nowrap;
  flex-shrink: 0;
}
.status-free .badge { color: #4ade80; background: rgba(34, 197, 94, 0.14); }
.status-partial .badge { color: #c4b5fd; background: rgba(124, 58, 237, 0.16); }
.status-occupied .badge { color: #fca5a5; background: rgba(239, 68, 68, 0.14); }
.status-reserved .badge { color: #fcd34d; background: rgba(245, 158, 11, 0.14); }
.status-always .badge { color: #f2a3b5; background: rgba(227, 38, 82, 0.14); }
.status-blocked .badge { color: var(--g-muted); }

.meta {
  display: flex;
  flex-wrap: wrap;
  gap: 0.55rem 0.85rem;
  font-size: 0.78rem;
  color: var(--g-muted);
  min-width: 0;
}
.meta i {
  margin-left: 0.2rem;
  vertical-align: -1px;
}
.attn {
  color: var(--g-accent);
  font-weight: 700;
}

@media (max-width: 640px) {
  .row {
    padding: 0.85rem 0.9rem;
  }
  .badge {
    padding: 0.28rem 0.5rem;
  }
}
</style>
