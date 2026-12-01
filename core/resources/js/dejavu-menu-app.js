import { createApp } from 'vue';
import DejavuMenuApp from './components/menu/DejavuMenuApp.vue';
import './styles/menu-app.css';
import './styles/dejavu-menu.css';
import { setupSessionRecovery } from './utils/sessionRecovery';
import { applyBrandColor } from './composables/useMenuTheme';
import { readMenuBoot } from './composables/useMenuBootstrap';

setupSessionRecovery({ inertia: false });

const boot = readMenuBoot();
applyBrandColor(boot.themeColor);

const mountTarget = document.getElementById('app');
if (mountTarget) {
  createApp(DejavuMenuApp).mount(mountTarget);
}
