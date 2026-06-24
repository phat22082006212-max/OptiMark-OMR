import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Chart = Chart;

window.Alpine = Alpine;
Alpine.start();

function applyTheme(theme) {
    const root = document.documentElement;
    const icon = document.getElementById('theme-icon');

    if (theme === 'dark') {
        root.classList.add('dark');
        if (icon) icon.textContent = 'light_mode';
    } else {
        root.classList.remove('dark');
        if (icon) icon.textContent = 'dark_mode';
    }
}

function applySidebarState(state) {
    const shell = document.getElementById('app-shell');
    if (!shell) return;

    if (window.innerWidth >= 768) {
        if (state === 'collapsed') {
            shell.classList.add('sidebar-collapsed');
        } else {
            shell.classList.remove('sidebar-collapsed');
        }
    } else {
        shell.classList.remove('sidebar-collapsed');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('optimark-theme') || 'light';
    const savedSidebar = localStorage.getItem('optimark-sidebar') || 'expanded';

    applyTheme(savedTheme);
    applySidebarState(savedSidebar);

    const btnTheme = document.getElementById('btn-theme-toggle');
    const btnSidebar = document.getElementById('btn-sidebar-collapse');
    const btnMobileSidebar = document.getElementById('btn-mobile-sidebar');
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('mobile-sidebar-backdrop');
    const btnAccountMenu = document.getElementById('btn-account-menu');
    const accountMenu = document.getElementById('account-menu');

    if (btnTheme) {
        btnTheme.addEventListener('click', () => {
            const nextTheme = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
            localStorage.setItem('optimark-theme', nextTheme);
            applyTheme(nextTheme);
        });
    }

    if (btnSidebar) {
        btnSidebar.addEventListener('click', () => {
            const shell = document.getElementById('app-shell');
            const isCollapsed = shell.classList.toggle('sidebar-collapsed');
            localStorage.setItem('optimark-sidebar', isCollapsed ? 'collapsed' : 'expanded');
        });
    }

    if (btnMobileSidebar && sidebar && backdrop) {
        btnMobileSidebar.addEventListener('click', () => {
            sidebar.classList.add('mobile-open');
            backdrop.classList.remove('hidden');
        });

        backdrop.addEventListener('click', () => {
            sidebar.classList.remove('mobile-open');
            backdrop.classList.add('hidden');
        });
    }
    
    if (btnAccountMenu && accountMenu) {
        btnAccountMenu.addEventListener('click', (event) => {
            event.stopPropagation();
            accountMenu.classList.toggle('hidden');
        });

        accountMenu.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        document.addEventListener('click', () => {
            accountMenu.classList.add('hidden');
        });
    }

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const method = (form.getAttribute('method') || 'GET').toUpperCase();

            if (method === 'GET' || form.dataset.disableRepeatSubmit === '0') {
                return;
            }

            window.setTimeout(() => {
                form.querySelectorAll('button[type="submit"]').forEach((button) => {
                    button.disabled = true;
                    button.classList.add('pointer-events-none', 'opacity-60');
                    button.setAttribute('aria-disabled', 'true');
                });
            }, 0);
        });
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 768) {
            if (sidebar) sidebar.classList.remove('mobile-open');
            if (backdrop) backdrop.classList.add('hidden');
            applySidebarState(localStorage.getItem('optimark-sidebar') || 'expanded');
        } else {
            const shell = document.getElementById('app-shell');
            if (shell) shell.classList.remove('sidebar-collapsed');
        }
    });
});

window.showToast = function (
    title = 'Thông báo',
    message = '',
    type = 'info',
    timeout = 3200
) {
    const container = document.getElementById('toast-container');
    const template = document.getElementById('toast-template');

    if (!container || !template) return;

    const toast = template.content.firstElementChild.cloneNode(true);
    const iconBox = toast.querySelector('.toast-icon');
    const icon = toast.querySelector('.toast-icon .material-symbols-outlined');
    const titleEl = toast.querySelector('.toast-title');
    const messageEl = toast.querySelector('.toast-message');
    const closeBtn = toast.querySelector('.toast-close');

    const styles = {
        success: {
            border: 'border-emerald-200 dark:border-emerald-900',
            iconBox: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
            title: 'text-emerald-800 dark:text-emerald-200',
            message: 'text-emerald-700 dark:text-emerald-300',
            icon: 'check_circle',
        },
        danger: {
            border: 'border-red-200 dark:border-red-900',
            iconBox: 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
            title: 'text-red-800 dark:text-red-200',
            message: 'text-red-700 dark:text-red-300',
            icon: 'delete',
        },
        error: {
            border: 'border-red-200 dark:border-red-900',
            iconBox: 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
            title: 'text-red-800 dark:text-red-200',
            message: 'text-red-700 dark:text-red-300',
            icon: 'error',
        },
        warning: {
            border: 'border-amber-200 dark:border-amber-900',
            iconBox: 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
            title: 'text-amber-800 dark:text-amber-200',
            message: 'text-amber-700 dark:text-amber-300',
            icon: 'warning',
        },
        info: {
            border: 'border-blue-200 dark:border-blue-900',
            iconBox: 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
            title: 'text-blue-800 dark:text-blue-200',
            message: 'text-blue-700 dark:text-blue-300',
            icon: 'info',
        },
    };

    const selected = styles[type] || styles.info;

    toast.classList.add(...selected.border.split(' '));
    iconBox.classList.add(...selected.iconBox.split(' '));
    titleEl.classList.add(...selected.title.split(' '));
    messageEl.classList.add(...selected.message.split(' '));

    icon.textContent = selected.icon;
    titleEl.textContent = title;
    messageEl.textContent = message;

    const removeToast = () => {
        toast.classList.add('translate-x-4', 'opacity-0');
        toast.classList.remove('translate-x-0', 'opacity-100');

        setTimeout(() => {
            toast.remove();
        }, 200);
    };

    closeBtn.addEventListener('click', removeToast);

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('translate-x-4', 'opacity-0');
        toast.classList.add('translate-x-0', 'opacity-100');
    });

    if (timeout > 0) {
        setTimeout(removeToast, timeout);
    }
};

window.openConfirmModal = function ({
    title = 'Xác nhận',
    message = 'Bạn có chắc chắn muốn thực hiện thao tác này?',
    confirmText = 'Xác nhận',
    cancelText = 'Hủy',
    type = 'info',
    onConfirm = null,
} = {}) {
    const modal = document.getElementById('confirm-modal');
    const panel = document.getElementById('confirm-modal-panel');
    const titleEl = document.getElementById('confirm-modal-title');
    const messageEl = document.getElementById('confirm-modal-message');
    const iconBox = document.getElementById('confirm-modal-icon');
    const icon = iconBox?.querySelector('.material-symbols-outlined');
    const btnClose = document.getElementById('confirm-modal-close');
    const btnCancel = document.getElementById('confirm-modal-cancel');
    const btnConfirm = document.getElementById('confirm-modal-confirm');

    if (!modal || !panel || !titleEl || !messageEl || !btnConfirm) return;

    const config = {
        info: {
            icon: 'help',
            iconClass: 'bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
            buttonClass: 'bg-blue-700 hover:bg-blue-800 text-white',
        },
        danger: {
            icon: 'delete',
            iconClass: 'bg-red-50 text-red-700 dark:bg-red-950 dark:text-red-300',
            buttonClass: 'bg-red-700 hover:bg-red-800 text-white',
        },
        warning: {
            icon: 'warning',
            iconClass: 'bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300',
            buttonClass: 'bg-amber-600 hover:bg-amber-700 text-white',
        },
        success: {
            icon: 'check_circle',
            iconClass: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
            buttonClass: 'bg-emerald-700 hover:bg-emerald-800 text-white',
        },
    };

    const selected = config[type] || config.info;

    titleEl.textContent = title;
    messageEl.textContent = message;
    btnConfirm.textContent = confirmText;
    btnCancel.textContent = cancelText;

    iconBox.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-[2px]';
    iconBox.classList.add(...selected.iconClass.split(' '));

    if (icon) icon.textContent = selected.icon;

    btnConfirm.className = 'inline-flex h-8 items-center justify-center rounded-[2px] px-3 text-[11px] font-semibold';
    btnConfirm.classList.add(...selected.buttonClass.split(' '));

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    requestAnimationFrame(() => {
        panel.classList.remove('translate-y-2', 'opacity-0');
        panel.classList.add('translate-y-0', 'opacity-100');
    });

    const closeModal = () => {
        panel.classList.add('translate-y-2', 'opacity-0');
        panel.classList.remove('translate-y-0', 'opacity-100');

        setTimeout(() => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }, 180);

        btnConfirm.onclick = null;
    };

    btnClose.onclick = closeModal;
    btnCancel.onclick = closeModal;

    modal.onclick = (event) => {
        if (event.target === modal) {
            closeModal();
        }
    };

    btnConfirm.onclick = () => {
        closeModal();

        if (typeof onConfirm === 'function') {
            onConfirm();
        }
    };
};

function initUiRevealAnimations() {
    const items = document.querySelectorAll(
        '.ui-reveal, .ui-reveal-up, .ui-reveal-left, .ui-reveal-right, .ui-reveal-scale, .ui-row-reveal, .ui-score-ring'
    );

    if (!items.length) {
        return;
    }

    const animationsDisabled = document.documentElement.classList.contains('ui-animations-disabled')
        || document.body?.dataset.uiAnimations === '0';

    if (animationsDisabled || !('IntersectionObserver' in window)) {
        items.forEach((item) => item.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -40px 0px',
    });

    items.forEach((item) => {
        observer.observe(item);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initUiRevealAnimations();
});

window.initUiRevealAnimations = initUiRevealAnimations;