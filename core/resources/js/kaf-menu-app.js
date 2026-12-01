import { createApp } from 'vue';
import KafMenuApp from './components/menu/KafMenuApp.vue';
import './styles/menu-app.css';
import './styles/kaf-menu.css';
import { setupSessionRecovery } from './utils/sessionRecovery';
import { applyBrandColor } from './composables/useMenuTheme';
import { readMenuBoot } from './composables/useMenuBootstrap';

setupSessionRecovery({ inertia: false });

const boot = readMenuBoot();
applyBrandColor(boot.themeColor);

const mountTarget = document.getElementById('app');
if (mountTarget) {
  createApp(KafMenuApp).mount(mountTarget);
}
