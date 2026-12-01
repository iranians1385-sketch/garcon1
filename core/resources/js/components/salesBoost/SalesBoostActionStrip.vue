<template>
  <FlowStepStrip :steps="steps" />
</template>

<script setup>
import FlowStepStrip from '../ui/FlowStepStrip.vue';

const steps = [
  { icon: 'bx bx-headphone', title: 'نیاز شما را می‌شنویم', text: 'درخواستتان را بررسی می‌کنیم و همان روز تماس می‌گیریم' },
  { icon: 'bx bx-bulb', title: 'استراتژی می‌چینیم', text: 'بر اساس داده و تجربه، بهترین راه را پیشنهاد می‌دهیم' },
  { icon: 'bx bx-rocket', title: 'اجرا می‌کنیم', text: 'کمپین پیامکی یا محتوا را خودمان تولید و ارسال می‌کنیم' },
  { icon: 'bx bx-line-chart', title: 'نتیجه را دنبال می‌کنیم', text: 'بعد از اجرا هم کنار شما هستیم و گزارش می‌دهیم' },
];
</script>
