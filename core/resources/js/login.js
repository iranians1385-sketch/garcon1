import axios from 'axios';
import { createApp } from 'vue';
import LoginForm from './components/Login.vue';
import { setupSessionRecovery } from './utils/sessionRecovery';

axios.defaults.withCredentials = true;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
setupSessionRecovery({ inertia: false });

const app = createApp(LoginForm, {
    routes: window.loginRoutes || {},
    labels: window.loginLabels || {},
    csrfToken: window.csrfToken || '',
    logoUrl: window.loginLogoUrl || '',
    direction: window.loginDirection || document.documentElement.dir || 'ltr',
    serverErrors: window.loginServerErrors || {},
    old: window.loginOld || {},
});

app.mount('#login-app');
