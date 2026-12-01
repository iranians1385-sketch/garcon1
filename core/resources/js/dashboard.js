import { createApp } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import Dashboard from './components/Dashboard.vue';

const app = createApp(Dashboard, window.dashboardData || {});
app.use(VueApexCharts);
app.mount('#dashboard-app');
