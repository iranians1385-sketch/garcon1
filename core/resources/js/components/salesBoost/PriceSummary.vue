<template>
  <div class="price-card">
    <div class="price-icon"><i class="bx bx-calculator"></i></div>
    <div>
      <span class="eyebrow">برآورد سرمایه‌گذاری کمپین</span>
      <div class="total">{{ formatNumber(totalPrice) }} <small>تومان</small></div>
      <p>{{ formatNumber(audienceCount) }} مخاطب × {{ formatNumber(unitPrice) }} تومان</p>
    </div>

    <div class="breakdown">
      <div><span>نرخ پایه هر پیامک</span><strong>{{ formatNumber(pricing.base_rate) }}</strong></div>
      <div v-for="item in surchargeRows" :key="item.key">
        <span>{{ item.label }}</span><strong>+{{ formatNumber(item.amount) }}</strong>
      </div>
      <div v-if="includeLink" class="link-fee">
        <span>افزودن لینک به هر پیامک</span><strong>+{{ formatNumber(pricing.link_surcharge) }}</strong>
      </div>
      <div class="unit"><span>نرخ نهایی هر مخاطب</span><strong>{{ formatNumber(unitPrice) }} تومان</strong></div>
    </div>

    <div class="notice">
      <i class="bx bx-info-circle"></i>
      این مبلغ پیش‌فاکتور است؛ پس از بررسی درخواست، کارشناس ما برای هماهنگی نهایی تماس می‌گیرد.
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  pricing: { type: Object, required: true },
  filters: { type: Object, required: true },
  audienceCount: { type: Number, required: true },
  includeLink: { type: Boolean, default: false },
});

const surchargeRows = computed(() => {
  const rows = [];
  if (props.filters.gender) rows.push({ key: 'gender', label: 'فیلتر جنسیت', amount: props.pricing.filter_gender });
  if (props.filters.venue) rows.push({ key: 'venue', label: 'سلیقه مکانی', amount: props.pricing[`filter_venue_${props.filters.venue}`] });
  if (props.filters.grade) rows.push({ key: 'grade', label: 'گرید مشتری', amount: props.pricing.filter_grade });
  if (props.filters.time) rows.push({ key: 'time', label: 'سلیقه زمانی', amount: props.pricing[`filter_time_${props.filters.time}`] });
  if (props.filters.exclude_inactive) rows.push({ key: 'exclude_inactive', label: 'حذف مشتری خاموش', amount: props.pricing.filter_exclude_inactive });
  return rows;
});
const linkSurcharge = computed(() => (props.includeLink ? Number(props.pricing.link_surcharge || 0) : 0));
const unitPrice = computed(() => Number(props.pricing.base_rate || 0)
  + surchargeRows.value.reduce((sum, row) => sum + Number(row.amount || 0), 0)
  + linkSurcharge.value);
const totalPrice = computed(() => Number(props.audienceCount || 0) * unitPrice.value);
const formatNumber = (value) => Number(value || 0).toLocaleString('fa-IR');
</script>

<style scoped>
.price-card {
  position: static;
  top: auto;
  display: grid;
  gap: 1rem;
  padding: 1.25rem;
  border-radius: 10px;
  background: linear-gradient(145deg, #0f172a, #1e3a5f);
  color: #fff;
  box-shadow: 0 18px 40px rgba(15, 23, 42, .18);
}

.price-icon {
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  border-radius: 10px;
  background: rgba(242, 163, 181, .18);
  color: #f2a3b5;
  font-size: 1.35rem;
}

.eyebrow { color: rgba(227, 38, 82, 0.25); font-size: .72rem; }
.total { margin-top: .25rem; font-size: 1.75rem; font-weight: 900; }
.total small { font-size: .72rem; font-weight: 500; }
.price-card p { margin: .15rem 0 0; color: #cbd5e1; font-size: .76rem; }
.breakdown {
  display: grid;
  gap: .55rem;
  padding: .85rem 0;
  border-top: 1px solid rgba(255, 255, 255, .12);
  border-bottom: 1px solid rgba(255, 255, 255, .12);
}
.breakdown > div { display: flex; justify-content: space-between; gap: 1rem; color: #cbd5e1; font-size: .76rem; }
.breakdown strong { color: #fff; }
.breakdown .unit { margin-top: .25rem; padding-top: .65rem; border-top: 1px dashed rgba(255, 255, 255, .12); }
.breakdown .link-fee { color: #f2a3b5; }
.breakdown .unit strong { color: #f2a3b5; }
.notice { display: flex; gap: .45rem; color: #cbd5e1; font-size: .7rem; line-height: 1.8; }
.notice i { flex: 0 0 auto; margin-top: .22rem; color: #f2a3b5; font-size: 1rem; }
</style>
