/**
 * Landing toast — glass UI with auto-dismiss progress bar
 */
(function () {
    const DEFAULT_DURATION = 5200;

    function getRoot() {
        let root = document.getElementById('landing-toast-root');
        if (!root) {
            root = document.createElement('div');
            root.id = 'landing-toast-root';
            root.className = 'landing-toast-root';
            root.setAttribute('aria-live', 'polite');
            root.setAttribute('aria-atomic', 'true');
            document.body.appendChild(root);
        }
        return root;
    }

    function iconFor(type) {
        if (type === 'error') {
            return '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.45"/><path d="M10 6v5M10 14h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>';
        }
        if (type === 'info') {
            return '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.45"/><path d="M10 9v5M10 6h.01" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>';
        }
        return '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.45"/><path d="M6.8 10.2 9 12.4 13.5 7.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    function titleFor(type) {
        if (type === 'error') return 'درخواست ثبت نشد';
        if (type === 'info') return 'اطلاع‌رسانی';
        return 'درخواست ثبت شد';
    }

    function dismiss(toast) {
        if (!toast || toast.dataset.closing === '1') return;
        toast.dataset.closing = '1';
        clearTimeout(toast.dismissTimer);
        toast.classList.remove('is-visible');
        toast.classList.add('is-closing');
        setTimeout(() => toast.remove(), 280);
    }

    function show(message, type = 'success', duration = DEFAULT_DURATION) {
        if (!message) return;

        const root = getRoot();
        const existing = root.querySelector('.landing-toast.is-visible');
        if (existing) dismiss(existing);

        const toast = document.createElement('div');
        toast.className = `landing-toast landing-toast--${type}`;
        toast.setAttribute('role', 'status');
        toast.innerHTML = `
            <div class="landing-toast__body">
                <span class="landing-toast__icon">${iconFor(type)}</span>
                <div class="landing-toast__content">
                    <strong class="landing-toast__title">${titleFor(type)}</strong>
                    <p class="landing-toast__message"></p>
                </div>
                <button type="button" class="landing-toast__close" aria-label="بستن">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                        <path d="M3.5 3.5 10.5 10.5M10.5 3.5 3.5 10.5" stroke="currentColor" stroke-width="1.35" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>
            <div class="landing-toast__progress" aria-hidden="true">
                <span style="animation-duration:${duration}ms"></span>
            </div>
        `;

        toast.querySelector('.landing-toast__message').textContent = message;
        toast.querySelector('.landing-toast__close').addEventListener('click', () => dismiss(toast));

        root.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('is-visible'));
        toast.dismissTimer = setTimeout(() => dismiss(toast), duration);
    }

    window.landingToast = { show, dismiss };
})();
