<template>
  <section class="g-calls">
    <h1>درخواست‌ها</h1>
    <div v-if="!calls.length" class="empty">درخواستی نیست</div>
    <div v-else class="list">
      <article v-for="call in calls" :key="call.id" class="card">
        <div>
          <strong>{{ call.table_label || (`میز ${call.table_no}`) }}</strong>
          <p>{{ call.reason_label }}</p>
        </div>
        <button
          type="button"
          :disabled="resolvingId === call.id"
          @click="$emit('resolve', call)"
        >
          رسیدگی
        </button>
      </article>
    </div>
  </section>
</template>

<script setup>
defineProps({
  calls: { type: Array, default: () => [] },
  resolvingId: { type: [Number, String], default: null },
});
defineEmits(['resolve']);
</script>

<style scoped>
.g-calls { padding-top: 0.15rem; }
h1 {
  margin: 0 0 0.85rem;
  font-size: 1.25rem;
  letter-spacing: -0.02em;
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
  gap: 0.6rem;
}
.card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 1rem;
  background: var(--g-card);
  border: 1px solid var(--g-border-soft);
  border-radius: 10px;
  padding: 1rem 1.05rem;
}
.card strong { font-size: 0.98rem; }
.card p {
  margin: 0.2rem 0 0;
  color: var(--g-accent);
  font-size: 0.84rem;
  font-weight: 600;
}
button {
  border: 0;
  background: var(--g-accent);
  color: #fff;
  border-radius: 10px;
  padding: 0.55rem 0.9rem;
  font-weight: 600;
  font-size: 0.84rem;
  cursor: pointer;
}
button:disabled { opacity: 0.6; }
</style>
