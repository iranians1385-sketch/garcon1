import { createApp, h } from 'vue';
import { createInertiaApp, Link, Head } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';
import NProgress from 'nprogress';
import 'nprogress/nprogress.css';
import './styles/admin-progress.css';
import './styles/scrollbars.css';
import './styles/panel-modal.css';
import VueApexCharts from 'vue3-apexcharts';
import { setupSessionRecovery } from './utils/sessionRecovery';

setupSessionRecovery();

// Expose global libraries that might be needed by legacy scripts
// These are loaded from CDN/assets and need to be available globally
window.globalExposures = {
    ensureLibrariesAvailable: () => {
        // Ensure tippy is available (loaded by user-scripts)
        if (typeof window.tippy === 'undefined' && typeof window.Popper !== 'undefined') {
            console.warn('Tippy library not found. Make sure tippy.all.min.js is loaded.');
        }
    }
};

// Call on app startup
window.globalExposures.ensureLibrariesAvailable();

createInertiaApp({
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`]?.default;
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        app.use(plugin);
        app.use(VueApexCharts);
        app.component('Link', Link);
        app.component('Head', Head);
        app.mount(el);
    },
});

NProgress.configure({
    showSpinner: false,
    trickleSpeed: 120,
    minimum: 0.08,
});

let progressTimeout = null;
let progressStarted = false;

const clearProgressTimeout = () => {
    if (!progressTimeout) return;
    window.clearTimeout(progressTimeout);
    progressTimeout = null;
};

const startProgress = () => {
    clearProgressTimeout();
    progressTimeout = window.setTimeout(() => {
        progressStarted = true;
        NProgress.start();
    }, 220);
};

const finishProgress = () => {
    clearProgressTimeout();
    if (!progressStarted) return;
    progressStarted = false;
    NProgress.done();
};

Inertia.on('start', startProgress);
Inertia.on('progress', (event) => {
    const percentage = event.detail?.progress?.percentage;
    if (!progressStarted || typeof percentage !== 'number') return;
    NProgress.set(Math.max(0.08, Math.min(0.95, percentage / 100)));
});
Inertia.on('finish', finishProgress);
Inertia.on('cancel', finishProgress);
Inertia.on('error', finishProgress);
