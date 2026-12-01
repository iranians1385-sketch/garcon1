/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/landing/**/*.blade.php',
        './resources/views/templates/classic/home/index.blade.php',
        './resources/js/**/*.js',
    ],
    safelist: [
        {
            pattern: /^landing-toast/,
        },
        {
            pattern: /^landing-toast__/,
        },
        {
            pattern: /^landing-toast--/,
        },
    ],
    theme: {
        extend: {
            colors: {
                brand: {
                    500: '#2563eb',
                    600: '#1d4ed8',
                    700: '#1e40af',
                    soft: '#dbeafe',
                    DEFAULT: '#2563eb',
                },
                landing: {
                    bg: '#eef2f7',
                    surface: '#f1f5f9',
                    border: '#e2e8f0',
                    text: '#0f172a',
                    muted: '#64748b',
                    subtle: '#94a3b8',
                    nav: '#334155',
                },
            },
            fontFamily: {
                sans: ['vazir', 'system-ui', 'sans-serif'],
                display: ['"BBC Reith Qalam"', 'vazir', 'system-ui', 'sans-serif'],
            },
            maxWidth: {
                landing: '1200px',
            },
        },
    },
    plugins: [],
};
