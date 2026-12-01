import { createApp } from 'vue';
import GarconMenuApp from './components/menu/GarconMenuApp.vue';
import './styles/menu-app.css';
import { setupSessionRecovery } from './utils/sessionRecovery';
import { applyBrandColor } from './composables/useMenuTheme';
import { readMenuBoot } from './composables/useMenuBootstrap';

setupSessionRecovery({ inertia: false });

const boot = readMenuBoot();
applyBrandColor(boot.themeColor);

const mountTarget = document.getElementById('app');
if (mountTarget) {
  createApp(GarconMenuApp).mount(mountTarget);
}
