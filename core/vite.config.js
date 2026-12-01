import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/js/capacitor-bridge.js',
                'resources/js/capacitor-splash.js',
                'resources/js/login.js',
                'resources/js/register.js',
                'resources/js/password-reset.js',
                'resources/js/dashboard.js',
                'resources/js/menu-app.js',
                'resources/js/modern-menu-app.js',
                'resources/js/gozar-menu-app.js',
                'resources/js/kaf-menu-app.js',
                'resources/js/dejavu-menu-app.js',
                'resources/js/kohan-menu-app.js',
                'resources/js/hame-menu-app.js',
                'resources/js/qahvechi-menu-app.js',
                'resources/css/landing.css',
                'resources/js/landing-toast.js',
                'resources/js/landing-footer-form.js',
                'resources/js/landing-plan-lead.js',
                'resources/js/landing-hero-rotator.js',
                'resources/js/landing-command-center.js',
                'resources/js/landing-order-flow.js',
                'resources/js/landing-process-merge.js',
                'resources/js/landing-fund-emptying.js',
                'resources/js/landing-video-showcase.js',
            ],
            refresh: true,
        }),
        vue(),
    ],
    server: {
        host: 'localhost',
        port: 5173,
        strictPort: true,
        origin: 'http://localhost:5173',
        hmr: {
            host: 'localhost',
            protocol: 'ws',
        },
        watch: {
            ignored: ['**/node_modules/**', '**/vendor/**', '**/.git/**', '**/storage/**'],
        },
    },
    // Lazy chunks (voice assistant, Vosk) must resolve relative to the importing chunk so they
    // load both at the domain root (production) and under a sub-folder (local XAMPP /garcon).
    experimental: {
        renderBuiltUrl(filename, { hostType }) {
            if (hostType === 'js') return { relative: true };
            return undefined;
        },
    },
    build: {
        outDir: '../build',
        manifest: true,
        emptyOutDir: true,
    },
});
