<template>
    <div class="dashboard-app-root">
        <div class="dashboard-summary-grid">
            <article class="dashboard-card card-primary">
                <div>
                    <span>{{ labels.totalRestaurants || labels.totalLabel }}</span>
                    <h3>{{ data.totalRestaurants }}</h3>
                </div>
                <div class="icon-box">
                    <i class="bx bx-restaurant"></i>
                </div>
            </article>
        </div>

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
                <apexchart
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

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps({
    labels: {
        type: Object,
        default: () => ({})
    },
    data: {
        type: Object,
        default: () => ({})
    }
});
const themeMode = ref('light');
const isCompact = ref(false);
const compactMediaQuery = typeof window !== 'undefined'
    ? window.matchMedia('(max-width: 640px)')
    : null;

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
    compactMediaQuery?.addEventListener('change', applyCompactFromMedia);
    window.addEventListener('app-theme-change', handleThemeChange);
});

onBeforeUnmount(() => {
    compactMediaQuery?.removeEventListener('change', applyCompactFromMedia);
    window.removeEventListener('app-theme-change', handleThemeChange);
});

const chartSeries = computed(() => [{
    name: props.labels.chartLabel || 'Scans',
    data: props.data.series || []
}]);
const chartThemeKey = computed(() => `dashboard-chart-${themeMode.value}-${isCompact.value ? 'compact' : 'full'}`);
const chartHeight = computed(() => (isCompact.value ? 220 : 330));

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
    const values = props.data.series || [];
    return values.length ? toWholeNumber(values[values.length - 1]) : 0;
});

const chartOptions = computed(() => ({
    chart: {
        toolbar: { show: false },
        animations: { enabled: true },
        zoom: { enabled: false },
        foreColor: themeMode.value === 'dark' ? '#B3B3B3' : '#585959',
    },
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 3 },
    fill: {
        type: 'gradient',
        gradient: {
            shadeIntensity: 1,
            opacityFrom: 0.35,
            opacityTo: 0.05,
            stops: [0, 90, 100]
        }
    },
    markers: {
        size: isCompact.value ? 0 : 4,
        colors: ['#fff'],
        strokeColors: props.data.themeColor || '#22c55e',
        strokeWidth: isCompact.value ? 0 : 3,
        hover: { size: isCompact.value ? 4 : 6 },
    },
    xaxis: {
        categories: props.data.labels || [],
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: {
            rotate: isCompact.value ? 0 : -45,
            hideOverlappingLabels: true,
            trim: true,
            style: { fontSize: isCompact.value ? '10px' : '12px' },
            formatter: (value) => {
                const categories = props.data.labels || [];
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
            formatter: (value) => String(toWholeNumber(value))
        }
    },
    colors: [props.data.themeColor || '#22c55e']
}));
</script>

<style scoped>
.dashboard-app-root {
    --card-bg: var(--panel-bg, #ffffff);
    --card-border: var(--panel-border, #DFDFDF);
    --card-text: var(--text-main, #102a43);
    --card-muted: var(--text-muted, #64748b);
    --card-shadow: 0 18px 50px rgba(15, 23, 42, 0.04);
    --chart-shadow: 0 24px 80px rgba(15, 23, 42, 0.06);
    --icon-bg: rgba(255, 255, 255, 0.85);
    --icon-text: var(--text-main, #0f172a);
    --primary-soft: rgba(227, 38, 82, 0.14);
    display: grid;
    gap: 1.25rem;
}

.dashboard-summary-grid {
    display: grid;
    gap: 1rem;
}

.dashboard-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.35rem;
    border-radius: 10px;
    min-height: 145px;
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    box-shadow: var(--card-shadow);
}

.card-primary {
    background: linear-gradient(135deg, var(--primary-soft), transparent 70%), var(--card-bg);
}

.dashboard-card span {
    display: block;
    font-size: 0.95rem;
    color: var(--card-muted);
    margin-bottom: 0.5rem;
}

.dashboard-card h3 {
    font-size: 1.85rem;
    margin: 0;
    color: var(--card-text);
}

.icon-box {
    display: grid;
    place-items: center;
    width: 3.2rem;
    height: 3.2rem;
    border-radius: 10px;
    background: var(--icon-bg);
    color: var(--icon-text);
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.04);
}

.icon-box i {
    font-size: 1.35rem;
    color: var(--brand-600, #e83d64);
}

.app-shell[data-theme='dark'] .icon-box i {
    color: #f2a3b5;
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
    margin: 0.35rem 0 0;
    font-size: 1.5rem;
    color: var(--card-text);
}

.chart-meta {
    text-align: right;
}

.chart-meta strong {
    display: block;
    font-size: 1.75rem;
    color: var(--card-text);
}

.chart-meta small {
    color: var(--card-muted);
}

.chart-container {
    min-width: 0;
}

@media (max-width: 640px) {
    .dashboard-app-root {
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
