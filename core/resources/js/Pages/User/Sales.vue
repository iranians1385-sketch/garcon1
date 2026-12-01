<template>
  <div class="sales-page">
    <Head :title="labels.title" />

    <header class="sales-hero">
      <div class="hero-copy">
        <h1>{{ labels.title }}</h1>
        <p class="subtitle">{{ labels.subtitle }}</p>
        <div v-if="periodLabel" class="period-chip">
          <i class="bx bx-calendar"></i>
          <span>{{ periodLabel }}</span>
        </div>
      </div>
      <div class="hero-actions">
        <button type="button" class="icon-btn" :title="labels.show" @click="reloadPage">
          <i class="bx bx-refresh"></i>
        </button>
        <a
          :href="exportUrl"
          class="export-btn"
          @click.prevent="downloadReport"
        >
          <i class="bx bx-download"></i>
          {{ labels.export }}
        </a>
      </div>
    </header>

    <section class="filter-bar" aria-label="فیلتر گزارش">
      <div class="filter-bar__main">
        <div class="preset-segment" role="group" :aria-label="labels.dateRange">
          <button
            v-for="preset in presets"
            :key="preset.key"
            type="button"
            :class="['preset-btn', { 'is-active': activePreset === preset.key && !customRangeOpen }]"
            :disabled="isLoading"
            @click="applyPreset(preset.key)"
          >
            {{ preset.label }}
          </button>
          <button
            type="button"
            :class="['preset-btn', 'preset-btn--custom', { 'is-active': customRangeOpen || isCustomRangeActive }]"
            @click="toggleCustomRange"
          >
            <i class="bx bx-calendar-edit"></i>
            سفارشی
          </button>
        </div>

        <div class="filter-bar__side">
          <UiSelect
            v-model="selectedRestaurantId"
            class="restaurant-select"
            @change="onRestaurantChange"
          >
            <option value="">{{ labels.allRestaurants }}</option>
            <option
              v-for="restaurant in restaurants"
              :key="restaurant.id"
              :value="String(restaurant.id)"
            >
              {{ restaurant.title }}
            </option>
          </UiSelect>

          <button
            v-if="hasActiveFilters"
            type="button"
            class="clear-btn"
            :title="labels.clearFilter"
            @click="clearFilters"
          >
            <i class="bx bx-x"></i>
            <span>{{ labels.clearFilter }}</span>
          </button>
        </div>
      </div>

      <transition name="filter-slide">
        <div v-if="customRangeOpen" class="custom-range">
          <div class="custom-range__labels">
            <span>{{ labels.start }}</span>
            <span class="date-sep-spacer" aria-hidden="true"></span>
            <span>{{ labels.end }}</span>
            <span class="apply-spacer" aria-hidden="true"></span>
          </div>
          <div class="custom-range__controls">
            <UiInput
              v-model="startDate"
              class="date-input"
              placeholder="۱۴۰۴/۰۱/۰۱"
              dir="ltr"
              :aria-label="labels.start"
            />
            <span class="date-sep" aria-hidden="true">—</span>
            <UiInput
              v-model="endDate"
              class="date-input"
              placeholder="۱۴۰۴/۰۱/۳۱"
              dir="ltr"
              :aria-label="labels.end"
            />
            <UiButton type="button" class="apply-btn" :disabled="isLoading" @click="applyFilters">
              <i class="bx bx-check"></i>
              {{ labels.show }}
            </UiButton>
          </div>
        </div>
      </transition>
    </section>

    <div class="sales-content" :aria-busy="isLoading ? 'true' : 'false'">
      <section class="kpi-grid" :class="{ 'is-loading': isLoading }">
        <template v-if="isLoading">
          <article v-for="n in 4" :key="`kpi-sk-${n}`" class="kpi-card kpi-skeleton">
            <div class="skel skel-icon"></div>
            <div class="kpi-body">
              <div class="skel skel-line skel-line--sm"></div>
              <div class="skel skel-line skel-line--lg"></div>
            </div>
          </article>
        </template>
        <template v-else>
          <article class="kpi-card kpi-card--brand">
            <div class="kpi-icon"><i class="bx bx-money"></i></div>
            <div class="kpi-body">
              <span>{{ labels.revenueToman }}</span>
              <strong>{{ formatCurrency(summary.totalRevenue) }}</strong>
            </div>
          </article>

          <article class="kpi-card">
            <div class="kpi-icon kpi-icon--sales"><i class="bx bx-cart"></i></div>
            <div class="kpi-body">
              <span>{{ labels.salesCount }}</span>
              <strong>{{ formatNumber(summary.totalSales) }}</strong>
            </div>
          </article>

          <article class="kpi-card">
            <div class="kpi-icon kpi-icon--orders"><i class="bx bx-receipt"></i></div>
            <div class="kpi-body">
              <span>{{ labels.orderCount }}</span>
              <strong>{{ formatNumber(summary.orderCount) }}</strong>
            </div>
          </article>

          <article class="kpi-card">
            <div class="kpi-icon kpi-icon--avg"><i class="bx bx-trending-up"></i></div>
            <div class="kpi-body">
              <span>{{ labels.avgDailyRevenue }}</span>
              <strong>{{ formatCurrency(summary.avgDailyRevenue) }}</strong>
              <small v-if="summary.peakDay">
                {{ labels.peakDay }}: {{ summary.peakDay }}
              </small>
            </div>
          </article>
        </template>
      </section>

      <section class="chart-card chart-main">
        <header class="chart-header">
          <div>
            <span class="chart-eyebrow">{{ labels.salesSummary }}</span>
            <h2>{{ labels.salesTrend }}</h2>
          </div>
          <div v-if="!isLoading" class="chart-legend">
            <span class="legend-item legend-item--sales"><i></i>{{ labels.salesCount }}</span>
            <span class="legend-item legend-item--revenue"><i></i>{{ labels.revenueToman }}</span>
          </div>
        </header>
        <div v-if="isLoading" class="chart-skeleton" :style="{ minHeight: trendChartHeight + 'px' }">
          <div class="skel skel-chart-wave"></div>
          <span class="skel-hint">{{ labels.loading || 'در حال بارگذاری...' }}</span>
        </div>
        <div v-else class="chart-container">
          <ApexChart
            v-if="chartReady"
            :key="`trend-${chartThemeKey}`"
            type="line"
            :height="trendChartHeight"
            :options="trendChartOptions"
            :series="trendChartSeries"
          />
        </div>
      </section>

      <section class="charts-row">
        <article class="chart-card">
          <header class="chart-header compact">
            <h2>{{ labels.categoryShare }}</h2>
          </header>
          <div v-if="isLoading" class="chart-skeleton chart-skeleton--donut" :style="{ minHeight: secondaryChartHeight + 'px' }">
            <div class="skel skel-donut"></div>
            <span class="skel-hint">{{ labels.loading || 'در حال بارگذاری...' }}</span>
          </div>
          <div v-else-if="popularCategories.length" class="chart-container">
            <ApexChart
              v-if="chartReady"
              :key="`category-${chartThemeKey}`"
              type="donut"
              :height="secondaryChartHeight"
              :options="categoryChartOptions"
              :series="categoryChartSeries"
            />
          </div>
          <div v-else class="empty-chart">{{ labels.noData }}</div>
        </article>

        <article class="chart-card">
          <header class="chart-header compact">
            <h2>{{ labels.topItemsChart }}</h2>
          </header>
          <div v-if="isLoading" class="chart-skeleton" :style="{ minHeight: secondaryChartHeight + 'px' }">
            <div class="skel-bars">
              <div v-for="n in 5" :key="`bar-${n}`" class="skel skel-bar" :style="{ width: (90 - n * 12) + '%' }"></div>
            </div>
            <span class="skel-hint">{{ labels.loading || 'در حال بارگذاری...' }}</span>
          </div>
          <div v-else-if="popularItems.length" class="chart-container">
            <ApexChart
              v-if="chartReady"
              :key="`items-${chartThemeKey}`"
              type="bar"
              :height="secondaryChartHeight"
              :options="itemsChartOptions"
              :series="itemsChartSeries"
            />
          </div>
          <div v-else class="empty-chart">{{ labels.noData }}</div>
        </article>
      </section>

      <section class="tables-row">
        <article class="table-card">
          <header class="table-header">
            <div class="table-header__title">
              <i class="bx bx-restaurant"></i>
              <h2>{{ labels.popularItems }}</h2>
            </div>
          </header>
          <div v-if="isLoading" class="table-body">
            <div v-for="n in 5" :key="`item-sk-${n}`" class="table-row table-row--skel">
              <div class="row-main">
                <div class="skel skel-rank"></div>
                <div class="skel skel-thumb"></div>
                <div class="row-text">
                  <div class="skel skel-line skel-line--md"></div>
                  <div class="skel skel-line skel-line--xs"></div>
                </div>
              </div>
              <div class="skel skel-badge"></div>
            </div>
          </div>
          <div v-else-if="popularItems.length" class="table-body">
            <div
              v-for="(item, index) in popularItems"
              :key="item.id || index"
              class="table-row"
              :class="{ 'is-top': index === 0 }"
            >
              <div class="row-main">
                <span class="rank" :class="{ 'rank--brand': index === 0 }">{{ index + 1 }}</span>
                <img
                  v-if="item.image_url && !brokenImages.has(itemKey(item, index))"
                  :src="item.image_url"
                  :alt="item.name"
                  class="item-thumb"
                  @error="markImageBroken(itemKey(item, index))"
                />
                <div v-else class="item-thumb placeholder"><i class="bx bx-dish"></i></div>
                <div class="row-text">
                  <strong>{{ item.name }}</strong>
                  <small>{{ formatCurrency(item.revenue) }}</small>
                </div>
              </div>
              <span class="count-badge" :class="{ 'count-badge--brand': index === 0 }">
                {{ formatNumber(item.count) }}
              </span>
            </div>
          </div>
          <div v-else class="empty-state">{{ labels.noData }}</div>
        </article>

        <article class="table-card">
          <header class="table-header">
            <div class="table-header__title">
              <i class="bx bx-category"></i>
              <h2>{{ labels.popularCategories }}</h2>
            </div>
          </header>
          <div v-if="isLoading" class="table-body">
            <div v-for="n in 5" :key="`cat-sk-${n}`" class="table-row table-row--skel">
              <div class="row-main">
                <div class="skel skel-rank"></div>
                <div class="row-text">
                  <div class="skel skel-line skel-line--md"></div>
                  <div class="skel skel-line skel-line--xs"></div>
                </div>
              </div>
              <div class="skel skel-badge"></div>
            </div>
          </div>
          <div v-else-if="popularCategories.length" class="table-body">
            <div
              v-for="(category, index) in popularCategories"
              :key="category.category + index"
              class="table-row"
              :class="{ 'is-top': index === 0 }"
            >
              <div class="row-main">
                <span class="rank" :class="{ 'rank--brand': index === 0 }">{{ index + 1 }}</span>
                <div class="row-text">
                  <strong>{{ category.category }}</strong>
                  <small>{{ formatCurrency(category.revenue) }}</small>
                </div>
              </div>
              <span class="count-badge" :class="{ 'count-badge--brand': index === 0 }">
                {{ formatNumber(category.count) }}
              </span>
            </div>
          </div>
          <div v-else class="empty-state">{{ labels.noData }}</div>
        </article>
      </section>
    </div>
  </div>
</template>

<script>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import ApexChart from 'vue3-apexcharts';
import UiButton from '../../components/ui/UiButton.vue';
import UiInput from '../../components/ui/UiInput.vue';
import UiSelect from '../../components/ui/UiSelect.vue';
import { useAppRoute } from '../../composables/useAppRoute';

export default {
  name: 'UserSales',
  layout: AppLayout,
  components: {
    Head,
    ApexChart,
    UiButton,
    UiInput,
    UiSelect,
  },
  setup() {
    const page = usePage();
    const routeHelper = useAppRoute(() => page.props.value);
    const getThemeFromDom = () => {
      return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    };
    const themeMode = ref(getThemeFromDom());
    const chartReady = ref(false);
    const isLoading = ref(false);
    const brokenImages = ref(new Set());
    const isCompact = ref(false);
    const compactMediaQuery = typeof window !== 'undefined'
      ? window.matchMedia('(max-width: 768px)')
      : null;
    const props = computed(() => page.props.value || {});

    const labels = computed(() => props.value.labels || {});
    const filters = computed(() => props.value.filters || {});
    const restaurants = computed(() => props.value.restaurants || []);
    const summary = computed(() => props.value.summary || {});
    const chart = computed(() => props.value.chart || {});
    const popularItems = computed(() => props.value.popularItems || []);
    const popularCategories = computed(() => props.value.popularCategories || []);

    const selectedRestaurantId = ref(filters.value.restaurant_id || '');
    const startDate = ref(filters.value.start_date || '');
    const endDate = ref(filters.value.end_date || '');
    const activePreset = ref(filters.value.preset || '');
    const isCustomRangeActive = computed(() => {
      return Boolean(!activePreset.value && startDate.value && endDate.value);
    });
    const customRangeOpen = ref(isCustomRangeActive.value);

    const presets = computed(() => [
      { key: '7d', label: labels.value.last7Days || '۷ روز اخیر' },
      { key: '14d', label: labels.value.last14Days || '۱۴ روز اخیر' },
      { key: 'this_month', label: labels.value.thisMonth || 'ماه جاری' },
    ]);

    const periodLabel = computed(() => {
      if (activePreset.value) {
        const match = presets.value.find((p) => p.key === activePreset.value);
        return match?.label || '';
      }
      if (startDate.value && endDate.value) {
        return `${startDate.value} تا ${endDate.value}`;
      }
      return '';
    });

    const hasActiveFilters = computed(() => {
      return Boolean(
        selectedRestaurantId.value ||
        startDate.value ||
        endDate.value ||
        activePreset.value
      );
    });

    const resolveExportBaseUrl = () => {
      const fromRoute = routeHelper('reports.sales.export');
      if (fromRoute && fromRoute !== '#') {
        return fromRoute;
      }

      const path = String(window.location.pathname || '').replace(/\/+$/g, '');
      if (/\/reports\/sales$/i.test(path)) {
        return `${path}/export`;
      }

      const salesBase = routeHelper('reports.sales');
      if (salesBase && salesBase !== '#') {
        return `${String(salesBase).replace(/\/+$/g, '')}/export`;
      }

      return `${path}/export`;
    };

    const exportUrl = computed(() => {
      const params = buildFilterParams();
      const base = resolveExportBaseUrl();
      if (!base || base === '#') return '#';
      const query = new URLSearchParams(params).toString();
      return query ? `${base}?${query}` : base;
    });

    const formatNumber = (value) => {
      return new Intl.NumberFormat('fa-IR').format(Number(value) || 0);
    };

    const formatCurrency = (value) => {
      return `${formatNumber(value)} تومان`;
    };

    const buildFilterParams = () => {
      const params = {};
      if (selectedRestaurantId.value) {
        params.restaurant_id = selectedRestaurantId.value;
      }
      if (activePreset.value) {
        params.preset = activePreset.value;
      } else {
        if (startDate.value) params.start_date = startDate.value;
        if (endDate.value) params.end_date = endDate.value;
      }
      return params;
    };

    const visitWithFilters = (extra = {}) => {
      isLoading.value = true;
      const url = routeHelper('reports.sales');
      const params = { ...buildFilterParams(), ...extra };
      const visitOptions = {
        preserveScroll: true,
        preserveState: false,
        replace: true,
        onFinish: () => {
          isLoading.value = false;
        },
        onError: () => {
          isLoading.value = false;
        },
        onCancel: () => {
          isLoading.value = false;
        },
      };
      if (url && url !== '#') {
        Inertia.get(url, params, visitOptions);
        return;
      }
      const query = new URLSearchParams(params).toString();
      Inertia.visit(`${window.location.pathname}${query ? `?${query}` : ''}`, visitOptions);
    };

    const toEnglishDigits = (value) => {
      return String(value || '')
        .replace(/[۰-۹]/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit))
        .replace(/[٠-٩]/g, (digit) => '٠١٢٣٤٥٦٧٨٩'.indexOf(digit));
    };

    const downloadReport = () => {
      const url = exportUrl.value;
      if (!url || url === '#') {
        window.alert('آدرس دانلود گزارش در دسترس نیست. صفحه را رفرش کنید و دوباره تلاش کنید.');
        return;
      }
      window.location.assign(url);
    };

    const applyFilters = () => {
      if (!activePreset.value && (!startDate.value || !endDate.value)) {
        window.alert('لطفاً هر دو تاریخ شروع و پایان را وارد کنید یا یک بازه پیش‌فرض انتخاب کنید.');
        return;
      }
      if (!activePreset.value) {
        startDate.value = toEnglishDigits(startDate.value).replace(/-/g, '/');
        endDate.value = toEnglishDigits(endDate.value).replace(/-/g, '/');
        const dateRegex = /^\d{4}\/\d{2}\/\d{2}$/;
        if (!dateRegex.test(startDate.value) || !dateRegex.test(endDate.value)) {
          window.alert('فرمت تاریخ باید به صورت YYYY/MM/DD باشد');
          return;
        }
      }
      visitWithFilters();
    };

    const applyPreset = (presetKey) => {
      activePreset.value = presetKey;
      startDate.value = '';
      endDate.value = '';
      customRangeOpen.value = false;
      visitWithFilters({ preset: presetKey });
    };

    const toggleCustomRange = () => {
      customRangeOpen.value = !customRangeOpen.value;
      if (customRangeOpen.value) {
        activePreset.value = '';
      }
    };

    const onRestaurantChange = () => {
      visitWithFilters();
    };

    const clearFilters = () => {
      selectedRestaurantId.value = '';
      startDate.value = '';
      endDate.value = '';
      activePreset.value = '';
      customRangeOpen.value = false;
      visitWithFilters();
    };

    const reloadPage = () => {
      isLoading.value = true;
      Inertia.reload({
        preserveScroll: true,
        preserveState: true,
        onFinish: () => {
          isLoading.value = false;
        },
        onError: () => {
          isLoading.value = false;
        },
        onCancel: () => {
          isLoading.value = false;
        },
      });
    };

    const chartThemeKey = computed(() => `sales-charts-${themeMode.value}-${isCompact.value ? 'compact' : 'full'}`);
    const trendChartHeight = computed(() => (isCompact.value ? 280 : 360));
    const secondaryChartHeight = computed(() => (isCompact.value ? 260 : 300));

    const brand = '#e32652';
    const chartColors = computed(() => ({
      sales: '#0ea5e9',
      revenue: brand,
      palette: [brand, '#0ea5e9', '#f59e0b', '#10b981', '#8b5cf6', '#64748b'],
    }));

    const trendChartSeries = computed(() => [
      {
        name: labels.value.salesCount || 'تعداد فروش',
        type: 'area',
        data: chart.value.sales || [],
      },
      {
        name: labels.value.revenueToman || 'درآمد',
        type: 'line',
        data: chart.value.revenue || [],
      },
    ]);

    const trendChartOptions = computed(() => ({
      theme: { mode: themeMode.value },
      chart: {
        background: 'transparent',
        toolbar: {
          show: !isCompact.value,
          tools: { download: true, selection: false, zoom: true, zoomin: true, zoomout: true, pan: false, reset: true },
        },
        zoom: { enabled: !isCompact.value },
        foreColor: themeMode.value === 'dark' ? '#94a3b8' : '#64748b',
        fontFamily: 'inherit',
      },
      colors: [chartColors.value.sales, chartColors.value.revenue],
      stroke: { curve: 'smooth', width: [0, 3] },
      fill: {
        type: ['gradient', 'solid'],
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.28,
          opacityTo: 0.02,
          stops: [0, 90, 100],
        },
      },
      dataLabels: { enabled: false },
      markers: { size: 0, hover: { size: 5 } },
      xaxis: {
        categories: chart.value.labels || [],
        labels: {
          rotate: isCompact.value ? 0 : -35,
          hideOverlappingLabels: true,
          trim: true,
          style: { fontSize: isCompact.value ? '10px' : '11px' },
        },
        axisBorder: { show: false },
        axisTicks: { show: false },
      },
      yaxis: [
        {
          title: { text: isCompact.value ? '' : (labels.value.salesCount || 'تعداد فروش') },
          labels: {
            formatter: (value) => formatNumber(Math.round(value)),
            style: { fontSize: isCompact.value ? '10px' : '11px' },
          },
        },
        {
          opposite: true,
          title: { text: isCompact.value ? '' : (labels.value.revenueToman || 'درآمد') },
          labels: {
            formatter: (value) => formatNumber(Math.round(value)),
            style: { fontSize: isCompact.value ? '10px' : '11px' },
          },
        },
      ],
      grid: {
        strokeDashArray: 4,
        borderColor: themeMode.value === 'dark' ? '#2c2f37' : '#eef2f7',
        padding: {
          left: isCompact.value ? 4 : 8,
          right: isCompact.value ? 4 : 12,
        },
      },
      tooltip: {
        theme: themeMode.value,
        shared: true,
        intersect: false,
        y: {
          formatter: (value, { seriesIndex }) => {
            if (seriesIndex === 1) return formatCurrency(value);
            return formatNumber(value);
          },
        },
      },
      legend: { show: false },
    }));

    const categoryChartSeries = computed(() =>
      popularCategories.value.map((item) => Number(item.count) || 0)
    );

    const categoryChartOptions = computed(() => ({
      theme: { mode: themeMode.value },
      chart: {
        background: 'transparent',
        foreColor: themeMode.value === 'dark' ? '#94a3b8' : '#64748b',
        fontFamily: 'inherit',
      },
      labels: popularCategories.value.map((item) => item.category),
      colors: chartColors.value.palette,
      legend: { position: 'bottom', fontSize: isCompact.value ? '11px' : '12px' },
      dataLabels: { enabled: true, formatter: (val) => `${Math.round(val)}%` },
      plotOptions: {
        pie: {
          donut: {
            size: '68%',
            labels: {
              show: true,
              total: {
                show: true,
                label: labels.value.salesCount || 'فروش',
                formatter: () => formatNumber(summary.value.totalSales),
              },
            },
          },
        },
      },
      tooltip: {
        theme: themeMode.value,
        y: {
          formatter: (value) => formatNumber(value),
        },
      },
    }));

    const itemsChartSeries = computed(() => [{
      name: labels.value.salesCount || 'تعداد فروش',
      data: popularItems.value.map((item) => Number(item.count) || 0),
    }]);

    const itemsChartOptions = computed(() => ({
      theme: { mode: themeMode.value },
      chart: {
        background: 'transparent',
        toolbar: { show: false },
        foreColor: themeMode.value === 'dark' ? '#94a3b8' : '#64748b',
        fontFamily: 'inherit',
      },
      colors: [chartColors.value.revenue],
      plotOptions: {
        bar: {
          horizontal: true,
          borderRadius: 8,
          barHeight: '55%',
          distributed: false,
        },
      },
      dataLabels: { enabled: false },
      xaxis: {
        categories: popularItems.value.map((item) => item.name),
        labels: { style: { fontSize: '11px' } },
      },
      yaxis: {
        labels: { maxWidth: isCompact.value ? 90 : 140 },
      },
      grid: {
        strokeDashArray: 4,
        borderColor: themeMode.value === 'dark' ? '#2c2f37' : '#eef2f7',
      },
      tooltip: {
        theme: themeMode.value,
        y: {
          formatter: (value) => formatNumber(value),
        },
      },
    }));

    const applyCompactFromMedia = () => {
      const nextCompact = compactMediaQuery?.matches ?? false;
      if (nextCompact === isCompact.value) {
        return;
      }
      isCompact.value = nextCompact;
      if (chartReady.value) {
        scheduleChartRender();
      }
    };

    const scheduleChartRender = async () => {
      chartReady.value = false;
      await nextTick();
      requestAnimationFrame(() => {
        chartReady.value = true;
      });
    };

    const itemKey = (item, index) => String(item.id ?? `row-${index}`);
    const markImageBroken = (key) => {
      brokenImages.value = new Set([...brokenImages.value, key]);
    };

    const applyThemeFromDom = () => {
      themeMode.value = getThemeFromDom();
    };

    const handleThemeChange = (event) => {
      const nextTheme = event?.detail?.theme;
      if (nextTheme === 'dark' || nextTheme === 'light') {
        themeMode.value = nextTheme;
        if (chartReady.value) {
          scheduleChartRender();
        }
        return;
      }
      applyThemeFromDom();
      if (chartReady.value) {
        scheduleChartRender();
      }
    };

    const handleInertiaStart = (event) => {
      const visit = event?.detail?.visit;
      const visitUrl = String(visit?.url || '');
      if (/\/reports\/sales(\?|$)/i.test(visitUrl) || visitUrl.includes('reports/sales')) {
        isLoading.value = true;
      }
    };

    const handleInertiaFinish = () => {
      isLoading.value = false;
    };

    const inertiaRemovers = [];

    onMounted(async () => {
      applyThemeFromDom();
      applyCompactFromMedia();
      compactMediaQuery?.addEventListener('change', applyCompactFromMedia);
      window.addEventListener('app-theme-change', handleThemeChange);
      inertiaRemovers.push(
        Inertia.on('start', handleInertiaStart),
        Inertia.on('finish', handleInertiaFinish),
        Inertia.on('cancel', handleInertiaFinish),
        Inertia.on('error', handleInertiaFinish),
      );
      await scheduleChartRender();
    });

    onBeforeUnmount(() => {
      chartReady.value = false;
      compactMediaQuery?.removeEventListener('change', applyCompactFromMedia);
      window.removeEventListener('app-theme-change', handleThemeChange);
      inertiaRemovers.forEach((remove) => {
        if (typeof remove === 'function') remove();
      });
    });

    return {
      labels,
      restaurants,
      summary,
      popularItems,
      popularCategories,
      selectedRestaurantId,
      startDate,
      endDate,
      activePreset,
      presets,
      periodLabel,
      customRangeOpen,
      isCustomRangeActive,
      hasActiveFilters,
      exportUrl,
      chartReady,
      isLoading,
      brokenImages,
      itemKey,
      markImageBroken,
      chartThemeKey,
      trendChartHeight,
      secondaryChartHeight,
      trendChartSeries,
      trendChartOptions,
      categoryChartSeries,
      categoryChartOptions,
      itemsChartSeries,
      itemsChartOptions,
      formatNumber,
      formatCurrency,
      applyFilters,
      applyPreset,
      toggleCustomRange,
      onRestaurantChange,
      clearFilters,
      reloadPage,
      downloadReport,
    };
  },
};
</script>

<style scoped>
.sales-page {
  --sales-brand: var(--brand-500, #e32652);
  --sales-brand-soft: var(--brand-soft, rgba(227, 38, 82, 0.12));
  --sales-radius: 14px;
  width: 100%;
  max-width: 1180px;
  min-width: 0;
  margin: 0 auto;
  display: grid;
  gap: 1.1rem;
  box-sizing: border-box;
}

/* ── Hero ── */
.sales-hero {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  flex-wrap: wrap;
}

.hero-copy h1 {
  margin: 0;
  font-size: 1.65rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--text-main, #0f172a);
}

.subtitle {
  margin: 0.35rem 0 0;
  color: var(--text-muted, #64748b);
  font-size: 0.92rem;
}

.period-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  margin-top: 0.65rem;
  padding: 0.3rem 0.7rem;
  border-radius: 999px;
  background: var(--sales-brand-soft);
  color: var(--sales-brand);
  font-size: 0.8rem;
  font-weight: 600;
}

.period-chip i {
  font-size: 0.95rem;
}

.hero-actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
  flex-shrink: 0;
}

.icon-btn {
  width: 2.5rem;
  height: 2.5rem;
  display: grid;
  place-items: center;
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: 12px;
  background: var(--panel-bg, #fff);
  color: var(--text-main, #0f172a);
  font-size: 1.15rem;
  cursor: pointer;
  transition: border-color 0.15s, color 0.15s, background 0.15s;
}

.icon-btn:hover {
  border-color: var(--sales-brand);
  color: var(--sales-brand);
  background: var(--sales-brand-soft);
}

.export-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  text-decoration: none;
  border: none;
  border-radius: 12px;
  color: #fff;
  padding: 0.6rem 1rem;
  font: inherit;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  background: linear-gradient(135deg, var(--brand-500, #e32652) 0%, var(--brand-700, #ef5a7c) 100%);
  box-shadow: 0 6px 16px rgba(227, 38, 82, 0.22);
  transition: transform 0.15s ease, box-shadow 0.2s ease;
  white-space: nowrap;
}

.export-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 10px 22px rgba(227, 38, 82, 0.3);
  color: #fff;
}

/* ── Compact filter bar ── */
.filter-bar {
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: var(--sales-radius);
  padding: 0.65rem 0.85rem;
  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
}

.filter-bar__main {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.preset-segment {
  display: inline-flex;
  align-items: center;
  padding: 0.2rem;
  gap: 0.15rem;
  background: var(--btn-soft-bg, #f1f5f9);
  border-radius: 12px;
  flex-wrap: wrap;
}

.preset-btn {
  border: none;
  background: transparent;
  color: var(--text-muted, #64748b);
  border-radius: 10px;
  padding: 0.45rem 0.85rem;
  font: inherit;
  font-size: 0.85rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.15s, color 0.15s, box-shadow 0.15s;
  white-space: nowrap;
}

.preset-btn:disabled {
  opacity: 0.55;
  cursor: wait;
}

.preset-btn:hover {
  color: var(--text-main, #0f172a);
}

.preset-btn.is-active {
  background: var(--panel-bg, #fff);
  color: var(--sales-brand);
  box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
}

.preset-btn--custom {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}

.preset-btn--custom.is-active {
  background: var(--sales-brand);
  color: #fff;
  box-shadow: 0 4px 12px rgba(227, 38, 82, 0.25);
}

.filter-bar__side {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  flex-wrap: wrap;
  min-width: 0;
}

.restaurant-select {
  min-width: 160px;
  max-width: 220px;
}

.filter-bar :deep(.ui-select__control),
.filter-bar :deep(.ui-input) {
  min-height: 2.4rem;
  border-radius: 10px;
  font-size: 0.88rem;
}

.clear-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.25rem;
  border: 1px solid transparent;
  background: transparent;
  color: var(--text-muted, #64748b);
  border-radius: 10px;
  padding: 0.4rem 0.65rem;
  font: inherit;
  font-size: 0.82rem;
  font-weight: 600;
  cursor: pointer;
  transition: color 0.15s, background 0.15s;
}

.clear-btn:hover {
  color: var(--sales-brand);
  background: var(--sales-brand-soft);
}

.custom-range {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  margin-top: 0.75rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--panel-border, #eef2f7);
}

.custom-range__labels,
.custom-range__controls {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr) auto;
  gap: 0.5rem;
  align-items: center;
}

.custom-range__labels {
  font-size: 0.78rem;
  color: var(--text-muted, #64748b);
  font-weight: 600;
}

.custom-range__labels .apply-spacer {
  min-width: 7rem;
}

.date-sep-spacer {
  width: 1rem;
  visibility: hidden;
}

.date-sep {
  color: var(--text-muted, #94a3b8);
  font-weight: 600;
  text-align: center;
  width: 1rem;
}

.custom-range__controls :deep(.date-input),
.custom-range__controls :deep(.ui-input) {
  width: 100%;
  min-height: 2.45rem;
}

.apply-btn {
  width: auto !important;
  min-width: 7rem;
  height: 2.45rem;
  padding: 0 1rem !important;
  font-size: 0.88rem !important;
  align-self: center;
}

.filter-slide-enter-active,
.filter-slide-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.filter-slide-enter-from,
.filter-slide-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

.sales-content {
  display: grid;
  gap: 1.1rem;
  min-width: 0;
}

/* ── KPI ── */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0.75rem;
}

.kpi-card {
  display: flex;
  align-items: flex-start;
  gap: 0.75rem;
  padding: 1rem 1.05rem;
  border-radius: var(--sales-radius);
  border: 1px solid var(--panel-border, #e2e8f0);
  background: var(--panel-bg, #fff);
  box-shadow: 0 4px 16px rgba(15, 23, 42, 0.03);
  min-width: 0;
  transition: border-color 0.15s, box-shadow 0.2s;
}

.kpi-card:hover {
  border-color: rgba(227, 38, 82, 0.2);
  box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
}

.kpi-card--brand {
  border-color: rgba(227, 38, 82, 0.22);
  background:
    linear-gradient(135deg, rgba(227, 38, 82, 0.06) 0%, transparent 55%),
    var(--panel-bg, #fff);
}

.kpi-card--brand .kpi-icon {
  background: var(--sales-brand);
  color: #fff;
}

.kpi-card--brand strong {
  color: var(--sales-brand);
}

.kpi-body {
  min-width: 0;
}

.kpi-body span {
  display: block;
  color: var(--text-muted, #64748b);
  font-size: 0.8rem;
  font-weight: 500;
  margin-bottom: 0.2rem;
}

.kpi-body strong {
  display: block;
  font-size: 1.2rem;
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--text-main, #0f172a);
  line-height: 1.3;
  word-break: break-word;
}

.kpi-body small {
  display: block;
  margin-top: 0.3rem;
  color: var(--text-muted, #94a3b8);
  font-size: 0.72rem;
}

.kpi-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 11px;
  display: grid;
  place-items: center;
  font-size: 1.15rem;
  flex-shrink: 0;
}

.kpi-icon--sales { background: rgba(14, 165, 233, 0.12); color: #0284c7; }
.kpi-icon--orders { background: rgba(100, 116, 139, 0.12); color: #475569; }
.kpi-icon--avg { background: rgba(16, 185, 129, 0.12); color: #059669; }

/* ── Charts ── */
.chart-card,
.table-card {
  background: var(--panel-bg, #fff);
  border: 1px solid var(--panel-border, #e2e8f0);
  border-radius: var(--sales-radius);
  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
  min-width: 0;
  max-width: 100%;
}

.chart-card {
  padding: 1.15rem 1.2rem;
  overflow: hidden;
}

.chart-container {
  min-width: 0;
  max-width: 100%;
  overflow: hidden;
}

.chart-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 0.65rem;
}

.chart-eyebrow {
  display: block;
  color: var(--sales-brand);
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.chart-header h2 {
  margin: 0.2rem 0 0;
  font-size: 1.1rem;
  font-weight: 750;
  color: var(--text-main, #0f172a);
}

.chart-header.compact h2 {
  margin: 0;
  font-size: 1rem;
}

.chart-legend {
  display: flex;
  gap: 0.85rem;
  flex-wrap: wrap;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 0.35rem;
  font-size: 0.8rem;
  color: var(--text-muted, #64748b);
  font-weight: 500;
}

.legend-item i {
  width: 9px;
  height: 9px;
  border-radius: 999px;
  display: inline-block;
}

.legend-item--sales i { background: #0ea5e9; }
.legend-item--revenue i { background: var(--sales-brand); }

.charts-row,
.tables-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0.85rem;
  min-width: 0;
}

/* ── Tables ── */
.table-card {
  overflow: hidden;
}

.table-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.9rem 1.1rem;
  border-bottom: 1px solid var(--panel-border, #eef2f7);
}

.table-header__title {
  display: flex;
  align-items: center;
  gap: 0.45rem;
}

.table-header__title i {
  color: var(--sales-brand);
  font-size: 1.15rem;
}

.table-header h2 {
  margin: 0;
  font-size: 0.95rem;
  font-weight: 700;
}

.table-body {
  padding: 0.25rem 0;
}

.table-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.7rem 1.1rem;
  border-bottom: 1px solid rgba(148, 163, 184, 0.12);
  transition: background 0.15s;
}

.table-row:last-child {
  border-bottom: none;
}

.table-row.is-top {
  background: linear-gradient(90deg, rgba(227, 38, 82, 0.04), transparent 70%);
}

.row-main {
  display: flex;
  align-items: center;
  gap: 0.65rem;
  min-width: 0;
}

.rank {
  width: 1.55rem;
  height: 1.55rem;
  border-radius: 8px;
  background: rgba(148, 163, 184, 0.14);
  color: #64748b;
  display: grid;
  place-items: center;
  font-size: 0.75rem;
  font-weight: 700;
  flex-shrink: 0;
}

.rank--brand {
  background: var(--sales-brand);
  color: #fff;
}

.item-thumb {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 10px;
  object-fit: cover;
  flex-shrink: 0;
}

.item-thumb.placeholder {
  display: grid;
  place-items: center;
  background: var(--btn-soft-bg, #f1f5f9);
  color: var(--text-muted, #94a3b8);
}

.row-text {
  min-width: 0;
}

.row-text strong {
  display: block;
  color: var(--text-main, #0f172a);
  font-size: 0.9rem;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.row-text small {
  color: var(--text-muted, #94a3b8);
  font-size: 0.75rem;
}

.count-badge {
  background: rgba(14, 165, 233, 0.1);
  color: #0284c7;
  border-radius: 8px;
  padding: 0.2rem 0.6rem;
  font-size: 0.8rem;
  font-weight: 700;
  flex-shrink: 0;
}

.count-badge--brand {
  background: var(--sales-brand-soft);
  color: var(--sales-brand);
}

.empty-state,
.empty-chart {
  padding: 2rem 1rem;
  text-align: center;
  color: var(--text-muted, #64748b);
  font-size: 0.9rem;
}

/* ── Skeletons ── */
.skel {
  background: linear-gradient(
    90deg,
    rgba(148, 163, 184, 0.14) 0%,
    rgba(227, 38, 82, 0.1) 45%,
    rgba(148, 163, 184, 0.14) 90%
  );
  background-size: 200% 100%;
  animation: sales-shimmer 1.25s ease-in-out infinite;
  border-radius: 8px;
}

.skel-icon {
  width: 2.4rem;
  height: 2.4rem;
  border-radius: 11px;
  flex-shrink: 0;
}

.skel-line {
  height: 0.7rem;
  margin-bottom: 0.45rem;
}

.skel-line--xs { width: 45%; height: 0.55rem; margin-bottom: 0; }
.skel-line--sm { width: 55%; }
.skel-line--md { width: 70%; }
.skel-line--lg { width: 85%; height: 1.05rem; margin-bottom: 0; }

.skel-rank {
  width: 1.55rem;
  height: 1.55rem;
  border-radius: 8px;
  flex-shrink: 0;
}

.skel-thumb {
  width: 2.35rem;
  height: 2.35rem;
  border-radius: 10px;
  flex-shrink: 0;
}

.skel-badge {
  width: 2.4rem;
  height: 1.4rem;
  border-radius: 8px;
  flex-shrink: 0;
}

.kpi-skeleton {
  pointer-events: none;
}

.chart-skeleton {
  display: grid;
  place-items: center;
  gap: 0.75rem;
  position: relative;
  padding: 1rem 0.5rem;
}

.skel-chart-wave {
  width: 100%;
  height: 70%;
  min-height: 140px;
  border-radius: 12px;
  mask-image: linear-gradient(180deg, #000 40%, transparent);
}

.skel-donut {
  width: 9.5rem;
  height: 9.5rem;
  border-radius: 50%;
  mask-image: radial-gradient(circle, transparent 42%, #000 43%);
}

.skel-bars {
  width: 100%;
  display: grid;
  gap: 0.65rem;
  padding: 1rem 0.5rem;
}

.skel-bar {
  height: 1.35rem;
  border-radius: 8px;
}

.skel-hint {
  font-size: 0.8rem;
  color: var(--text-muted, #94a3b8);
  font-weight: 600;
}

.table-row--skel {
  pointer-events: none;
}

@keyframes sales-shimmer {
  0% { background-position: 100% 0; }
  100% { background-position: -100% 0; }
}

:deep(.apexcharts-canvas),
:deep(.apexcharts-svg) {
  max-width: 100%;
}

:deep(.apexcharts-theme-dark .apexcharts-toolbar) {
  background: rgba(26, 26, 30, 0.9);
  border: 1px solid var(--panel-border, #2c2f37);
}

:deep(.apexcharts-theme-light .apexcharts-toolbar) {
  background: rgba(255, 255, 255, 0.9);
  border: 1px solid var(--panel-border, #e2e8f0);
}

:deep(.apexcharts-theme-dark .apexcharts-menu) {
  background: var(--panel-bg, rgb(26, 26, 30));
  border-color: var(--panel-border, #2c2f37);
}

@media (max-width: 1024px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .sales-hero {
    flex-direction: column;
    align-items: stretch;
  }

  .hero-actions {
    width: 100%;
  }

  .export-btn {
    flex: 1;
    justify-content: center;
  }

  .filter-bar__main {
    flex-direction: column;
    align-items: stretch;
  }

  .preset-segment {
    width: 100%;
  }

  .preset-btn {
    flex: 1;
    text-align: center;
    justify-content: center;
  }

  .filter-bar__side {
    width: 100%;
  }

  .restaurant-select {
    flex: 1;
    max-width: none;
  }

  .chart-header {
    flex-direction: column;
    align-items: stretch;
  }

  .charts-row,
  .tables-row {
    grid-template-columns: 1fr;
  }

  .hero-copy h1 {
    font-size: 1.4rem;
  }

  .kpi-body strong {
    font-size: 1.05rem;
  }

  .custom-range__labels {
    display: none;
  }

  .custom-range__controls {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 0.55rem;
  }

  .custom-range__controls .date-sep {
    display: none;
  }

  .apply-btn {
    width: 100% !important;
    min-width: 0;
  }
}

@media (max-width: 480px) {
  .sales-page {
    gap: 0.9rem;
  }

  .kpi-grid {
    grid-template-columns: 1fr;
  }

  .kpi-card {
    padding: 0.85rem;
  }

  .preset-btn {
    padding: 0.4rem 0.55rem;
    font-size: 0.78rem;
  }

  .table-row {
    padding: 0.6rem 0.85rem;
  }
}
</style>
