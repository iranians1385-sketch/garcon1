import axios from 'axios';
import { createApp } from 'vue';
import ForgotPassword from './components/ForgotPassword.vue';
import { setupSessionRecovery } from './utils/sessionRecovery';

axios.defaults.withCredentials = true;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
setupSessionRecovery({ inertia: false });

const config = window.passwordResetConfig || {};

const app = createApp(ForgotPassword, {
    step: config.step || 'request',
    routes: config.routes || {},
    labels: config.labels || {},
    csrfToken: config.csrfToken || window.csrfToken || '',
    logoUrl: config.logoUrl || '',
    direction: config.direction || document.documentElement.dir || 'ltr',
    phone: config.phone || '',
    statusMessage: config.statusMessage || '',
    captchaHtml: config.captchaHtml || '',
    old: config.old || {},
    serverErrors: config.serverErrors || {},
});

app.mount('#password-reset-app');
