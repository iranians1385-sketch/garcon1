<template>
  <div class="dashboard-page">
    <DashboardWelcomeCard />

    <section class="dashboard-chart-card">
      <header class="chart-card-header">
        <div>
          <span>{{ labels.monthLabel }}</span>
          <h2>{{ labels.chartLabel }}</h2>
        </div>
        <div class="chart-meta">
          <strong>{{ totalScans }}</strong>
        </div>
      </header>

      <div class="chart-container">
        <ApexChart
          v-if="chartReady"
          :key="chartThemeKey"
          type="area"
          :height="chartHeight"
          :options="chartOptions"
          :series="chartSeries"
        />
      </div>
    </section>
  </div>
</template>

<script>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { usePage } from '@inertiajs/inertia-vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import ApexChart from 'vue3-apexcharts';
import DashboardWelcomeCard from '../../components/dashboard/DashboardWelcomeCard.vue';

export default {
  name: 'UserDashboard',
  layout: AppLayout,
  components: {
    ApexChart,
    DashboardWelcomeCard,
  },
  setup() {
    const page = usePage();
    const themeMode = ref('light');
    const chartReady = ref(false);
    const isCompact = ref(false);
    const compactMediaQuery = typeof window !== 'undefined'
      ? window.matchMedia('(max-width: 640px)')
      : null;
    // In Inertia Vue 3, page.props is a ref, so values are under page.props.value
    const labels = computed(() => page.props.value?.labels || {});
    const data = computed(() => page.props.value?.data || {});

    const chartSeries = computed(() => [{
      name: labels.value.chartLabel || 'Scans',
      data: data.value.series || []
    }]);
    const chartThemeKey = computed(() => `user-dashboard-chart-${themeMode.value}-${isCompact.value ? 'compact' : 'full'}`);
    const chartHeight = computed(() => (isCompact.value ? 220 : 320));

    const getXAxisLabelStep = (total) => {
      if (!isCompact.value) {
        return 1;
      }
      if (total <= 10) {
        return 1;
      }
      if (total <= 15) {
        return 2;
      }
      return Math.ceil(total / 5);
    };

    const toWholeNumber = (value) => Math.round(Number(value || 0));

    const totalScans = computed(() => {
      return (data.value.series || []).reduce((sum, value) => sum + toWholeNumber(value), 0);
    });

    const chartOptions = computed(() => ({
      chart: {
        toolbar: { show: false },
        zoom: { enabled: false },
        foreColor: themeMode.value === 'dark' ? '#B3B3B3' : '#303030',
      },
      dataLabels: { enabled: false },
      stroke: { curve: 'smooth', width: 3 },
      fill: {
        type: 'gradient',
        gradient: {
          shadeIntensity: 1,
          opacityFrom: 0.35,
          opacityTo: 0.05,
          stops: [0, 90, 100],
        },
      },
      markers: {
        size: isCompact.value ? 0 : 4,
        colors: ['#fff'],
        strokeColors: data.value.themeColor || '#22c55e',
        strokeWidth: isCompact.value ? 0 : 3,
        hover: { size: isCompact.value ? 4 : 6 },
      },
      xaxis: {
        categories: data.value.labels || [],
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: {
          rotate: isCompact.value ? 0 : -45,
          hideOverlappingLabels: true,
          trim: true,
          style: { fontSize: isCompact.value ? '10px' : '12px' },
          formatter: (value) => {
            const categories = data.value.labels || [];
            const index = categories.indexOf(value);
            const step = getXAxisLabelStep(categories.length);

            if (index === -1) {
              return value;
            }

            if (!isCompact.value || index === 0 || index === categories.length - 1 || index % step === 0) {
              return value;
            }

            return '';
          },
        },
      },
      yaxis: {
        forceNiceScale: true,
        decimalsInFloat: 0,
        labels: {
          formatter: (value) => String(toWholeNumber(value)),
          style: { fontSize: '12px' }
        }
      },
      grid: {
        strokeDashArray: 4,
        borderColor: themeMode.value === 'dark' ? '#2D2D2D' : '#DFDFDF',
        padding: {
          left: isCompact.value ? 4 : 8,
          right: isCompact.value ? 8 : 12,
        },
      },
      tooltip: {
        theme: themeMode.value,
        x: { show: true },
        y: {
          formatter: (value) => String(toWholeNumber(value)),
        },
      },
      colors: [data.value.themeColor || '#22c55e'],
    }));

    const applyCompactFromMedia = () => {
      isCompact.value = compactMediaQuery?.matches ?? false;
    };

    const applyThemeFromDom = () => {
      themeMode.value = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    };

    const handleThemeChange = (event) => {
      const nextTheme = event?.detail?.theme;
      if (nextTheme === 'dark' || nextTheme === 'light') {
        themeMode.value = nextTheme;
        return;
      }
      applyThemeFromDom();
    };

    onMounted(() => {
      applyThemeFromDom();
      applyCompactFromMedia();
      chartReady.value = true;
      compactMediaQuery?.addEventListener('change', applyCompactFromMedia);
      window.addEventListener('app-theme-change', handleThemeChange);
    });

    onBeforeUnmount(() => {
      chartReady.value = false;
      compactMediaQuery?.removeEventListener('change', applyCompactFromMedia);
      window.removeEventListener('app-theme-change', handleThemeChange);
    });

    return {
      labels,
      data,
      chartSeries,
      chartOptions,
      chartThemeKey,
      chartHeight,
      chartReady,
      totalScans,
    };
  }
};
</script>

<style scoped>
.dashboard-page {
  --card-bg: var(--panel-bg, #ffffff);
  --card-border: var(--panel-border, #DFDFDF);
  --card-text: var(--text-main, #1D1D1D);
  --card-muted: var(--text-muted, #585959);
  --card-shadow: 0 16px 40px rgba(15, 23, 42, 0.06);
  --chart-shadow: 0 24px 80px rgba(15, 23, 42, 0.06);
  display: grid;
  gap: 1.5rem;
}

.dashboard-chart-card {
  padding: 1.5rem;
  border-radius: 10px;
  background: var(--card-bg);
  border: 1px solid var(--card-border);
  box-shadow: var(--chart-shadow);
}

.chart-card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
  margin-bottom: 1rem;
}

.chart-card-header span {
  color: var(--card-muted);
  font-size: 0.95rem;
}

.chart-card-header h2 {
  margin: 0.4rem 0 0;
  font-size: 1.4rem;
  color: var(--card-text);
}

.chart-meta {
  text-align: right;
}

.chart-meta strong {
  display: block;
  font-size: 1.7rem;
  color: var(--card-text);
}

.chart-meta small {
  color: var(--card-muted);
}

.chart-container {
  min-width: 0;
}

@media (max-width: 640px) {
  .dashboard-page {
    gap: 1rem;
  }

  .dashboard-chart-card {
    padding: 1rem;
    border-radius: 10px;
    overflow: hidden;
  }

  .chart-card-header {
    flex-direction: column;
    align-items: stretch;
    gap: 0.35rem;
    margin-bottom: 0.65rem;
  }

  .chart-card-header h2 {
    font-size: 1.15rem;
  }

  .chart-meta {
    text-align: start;
  }

  .chart-meta strong {
    font-size: 1.35rem;
  }

  .chart-container {
    margin-inline: -0.35rem;
  }
}
</style>
