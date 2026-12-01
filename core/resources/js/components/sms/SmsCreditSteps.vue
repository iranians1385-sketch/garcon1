<template>
  <FlowStepStrip :steps="steps" />
</template>

<script setup>
import FlowStepStrip from '../ui/FlowStepStrip.vue';

const steps = [
  { label: '۱', title: 'پلن مناسب را انتخاب کنید', text: 'ماهانه یا سالانه، متناسب با مصرف شما' },
  { label: '۲', title: 'جزئیات را بررسی کنید', text: 'هزینه، ظرفیت و موجودی نهایی را ببینید' },
  { label: '۳', title: 'منتظر تأیید بمانید', text: 'پشتیبانی درخواست را بررسی و اعتبار را فعال می‌کند' },
];
</script>
