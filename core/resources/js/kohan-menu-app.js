import { createApp } from 'vue';
import KohanMenuApp from './components/menu/KohanMenuApp.vue';
import './styles/menu-app.css';
import './styles/kohan-menu.css';
import { setupSessionRecovery } from './utils/sessionRecovery';
import { applyBrandColor } from './composables/useMenuTheme';
import { readMenuBoot } from './composables/useMenuBootstrap';

setupSessionRecovery({ inertia: false });

const boot = readMenuBoot();
applyBrandColor(boot.themeColor);

const mountTarget = document.getElementById('app');
if (mountTarget) {
  createApp(KohanMenuApp).mount(mountTarget);
}
