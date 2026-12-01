<template>
  <article class="ui-card">
    <slot />
  </article>
</template>

<style scoped>
.ui-card {
  border: 1px solid var(--panel-border, rgba(255, 255, 255, 0.55));
  background: var(--panel-bg, #00000008);
  border-radius: 10px;
  padding: 1rem;
  backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  -webkit-backdrop-filter: var(--glass-filter, blur(18px) saturate(1.28));
  box-shadow: none;
}
</style>
