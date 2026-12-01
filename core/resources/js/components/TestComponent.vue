<template>
  <div style="padding: 40px; background: yellow; font-size: 24px; text-align: center;">
    <h1>🎉 TEST COMPONENT WORKS! 🎉</h1>
    <p>If you see this, Vue is working!</p>
    <p>API Base: {{ apiBase }}</p>
    <p>Slug: {{ slug }}</p>
  </div>
</template>

<script setup>
import { ref } from 'vue';

console.log('🟡 TestComponent script running!');

const props = defineProps({
  slug: String,
  apiBase: String
});

console.log('✅ Props defined:', props);
</script>
