import { createApp } from 'vue';
import RegisterForm from './components/Register.vue';
import { setupSessionRecovery } from './utils/sessionRecovery';

setupSessionRecovery({ inertia: false });

const app = createApp(RegisterForm, {
    routes: window.registerRoutes || {},
    labels: window.registerLabels || {},
    csrfToken: window.csrfToken || '',
    logoUrl: window.registerLogoUrl || '',
    direction: window.registerDirection || document.documentElement.dir || 'ltr',
});

app.mount('#register-app');
