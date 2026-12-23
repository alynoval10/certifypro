const closeSidebar = () => {
    const sidebar = document.querySelector('[data-sidebar]');
    const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');

    sidebar?.classList.add('-translate-x-full');
    sidebarOverlay?.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const sidebar = document.querySelector('[data-sidebar]');
    const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');

    if (event.target.closest('[data-sidebar-toggle]')) {
        sidebar?.classList.remove('-translate-x-full');
        sidebarOverlay?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        return;
    }

    if (event.target.closest('[data-sidebar-overlay]') || event.target.closest('[data-sidebar] a')) {
        closeSidebar();
    }
});

document.addEventListener('livewire:navigated', closeSidebar);

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeSidebar();
    }
});

const passwordToggle = document.querySelector('[data-password-toggle]');

passwordToggle?.addEventListener('click', () => {
    const passwordInput = passwordToggle.parentElement?.querySelector('input');

    if (!passwordInput) {
        return;
    }

    const shouldShowPassword = passwordInput.type === 'password';
    passwordInput.type = shouldShowPassword ? 'text' : 'password';
    passwordToggle.setAttribute('aria-label', shouldShowPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
});

const syncThemeControls = () => {
    const isDark = document.documentElement.classList.contains('dark');
    const themeToggles = document.querySelectorAll('[data-theme-toggle]');
    const themeIcons = document.querySelectorAll('[data-theme-icon]');

    themeToggles.forEach((button) => {
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
    });
    themeIcons.forEach((icon) => {
        icon.classList.toggle('hidden', icon.dataset.themeIcon === (isDark ? 'moon' : 'sun'));
    });
};

const applySavedTheme = () => {
    try {
        document.documentElement.classList.toggle('dark', localStorage.getItem('certifypro-theme') === 'dark');
    } catch (_) {
        // Keep the current theme if storage is unavailable.
    }
    syncThemeControls();
};

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) {
        return;
    }

    const isDark = !document.documentElement.classList.contains('dark');
    document.documentElement.classList.toggle('dark', isDark);
    try {
        localStorage.setItem('certifypro-theme', isDark ? 'dark' : 'light');
    } catch (_) {
        // Keep the selected theme for the current page when storage is unavailable.
    }
    syncThemeControls();
});

document.addEventListener('livewire:navigated', applySavedTheme);
applySavedTheme();

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Lanjutkan tindakan ini?')) {
            event.preventDefault();
        }
    });
});

const activeToastKeys = new Map();

const showToast = ({ type = 'info', message = '' } = {}) => {
    const viewport = document.querySelector('[data-toast-viewport]');
    if (!viewport || !message) return;

    const severity = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
    const text = String(message);
    const key = `${severity}:${text}`;
    const now = Date.now();
    if ((activeToastKeys.get(key) || 0) > now) return;
    activeToastKeys.set(key, now + 1200);

    const labels = {
        success: ['Berhasil', '✓'],
        error: ['Tidak berhasil', '×'],
        warning: ['Perlu diperhatikan', '!'],
        info: ['Informasi', 'i'],
    };

    const toast = document.createElement('article');
    toast.className = `toast-card toast-card-${severity}`;
    toast.setAttribute('role', severity === 'error' ? 'alert' : 'status');
    toast.setAttribute('aria-live', severity === 'error' ? 'assertive' : 'polite');

    const icon = document.createElement('span');
    icon.className = `toast-icon toast-icon-${severity}`;
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = labels[severity][1];

    const copy = document.createElement('div');
    copy.className = 'min-w-0 flex-1';
    const heading = document.createElement('p');
    heading.className = 'toast-heading';
    heading.textContent = labels[severity][0];
    const body = document.createElement('p');
    body.className = 'toast-message';
    body.textContent = text;
    copy.append(heading, body);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'toast-close';
    close.setAttribute('aria-label', 'Tutup notifikasi');
    close.textContent = '×';

    let timeout;
    const dismiss = () => {
        window.clearTimeout(timeout);
        toast.classList.add('is-leaving');
        window.setTimeout(() => toast.remove(), 220);
    };
    close.addEventListener('click', dismiss);
    toast.append(icon, copy, close);
    viewport.append(toast);
    requestAnimationFrame(() => toast.classList.add('is-visible'));
    timeout = window.setTimeout(dismiss, severity === 'error' ? 8000 : 5200);
};

window.addEventListener('certifypro-toast', (event) => showToast(event.detail));
(window.certifyProInitialToasts || []).forEach(showToast);
