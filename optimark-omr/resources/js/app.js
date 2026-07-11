import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';
import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

window.Chart = Chart;
window.TomSelect = TomSelect;

window.Alpine = Alpine;
Alpine.start();

window.renderIcons = () => {
    createIcons({ icons });
};

const BUTTON_SPINNER_SVG =
    '<svg class="animate-spin h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">' +
    '<circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>' +
    '<path class="opacity-90" d="M12 2a10 10 0 0 1 10 10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>' +
    '</svg>';

function applyTheme(theme) {
    const root = document.documentElement;
    const name = theme === 'dark' ? 'sun' : 'moon';

    root.classList.toggle('dark', theme === 'dark');

    document.querySelectorAll('#theme-icon, #mobile-theme-icon').forEach((el) => {
        el.innerHTML = `<i data-lucide="${name}" class="h-3.5 w-3.5"></i>`;
    });

    if (window.renderIcons) {
        window.renderIcons();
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
    window.renderIcons();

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

    // Chống double-click/spam nút submit: vô hiệu hoá nút ngay khi form bắt đầu gửi.
    // Dùng delegation để phủ cả form được nạp động bằng AJAX.
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const method = (form.getAttribute('method') || 'GET').toUpperCase();

        if (method === 'GET' || form.dataset.disableRepeatSubmit === '0') {
            return;
        }

        // setTimeout(0) để form kịp submit rồi mới khoá nút (tránh huỷ submit ở một số trình duyệt).
        window.setTimeout(() => {
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
                if (button.dataset.busy === '1') {
                    return;
                }

                button.dataset.busy = '1';

                const width = button.offsetWidth;
                button.classList.add('pointer-events-none', 'cursor-wait', 'opacity-80');
                button.setAttribute('aria-disabled', 'true');

                if (button.tagName === 'BUTTON') {
                    if (width) {
                        button.style.minWidth = `${width}px`;
                    }

                    button.dataset.originalHtml = button.innerHTML;
                    const label = width >= 96 ? '<span>Đang xử lý...</span>' : '';
                    button.innerHTML =
                        '<span class="inline-flex items-center justify-center gap-1.5">' +
                        BUTTON_SPINNER_SVG + label + '</span>';
                } else {
                    button.dataset.originalValue = button.value;
                    button.value = 'Đang xử lý...';
                }

                button.disabled = true;
            });
        }, 0);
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
            border: 'border-sky-200 dark:border-sky-900',
            iconBox: 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
            title: 'text-sky-800 dark:text-sky-200',
            message: 'text-sky-700 dark:text-sky-300',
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
            iconClass: 'bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300',
            buttonClass: 'bg-sky-600 hover:bg-sky-700 text-white',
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

    iconBox.className = 'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg';
    iconBox.classList.add(...selected.iconClass.split(' '));

    if (icon) icon.textContent = selected.icon;

    btnConfirm.className = 'inline-flex h-8 items-center justify-center rounded-lg px-3 text-[13px] font-semibold';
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

/**
 * Overlay tiến trình % dùng chung cho các tác vụ AI (quét đáp án, chấm bài).
 *
 * Do request gọi AI là đồng bộ (không có progress thật từ server), thanh %
 * sẽ "bò" mượt tới một ngưỡng trần trong lúc chờ, rồi nhảy 100% khi xong.
 *
 *   window.aiProgress.start({ title, subtitle, status, icon, cap });
 *   window.aiProgress.set(40, 'Đang gửi ảnh...');   // ghi đè thủ công (tuỳ chọn)
 *   window.aiProgress.finish('Hoàn tất!');          // -> 100% rồi tự đóng
 *   window.aiProgress.fail('AI Server lỗi.');       // -> trạng thái đỏ + nút Đóng
 */
window.aiProgress = (function () {
    let timer = null;
    let current = 0;
    let cap = 90;

    const el = (id) => document.getElementById(id);

    function render(percent, status) {
        const ring = el('ai-progress-ring');
        const percentEl = el('ai-progress-percent');
        const statusEl = el('ai-progress-status');

        const safe = Math.max(0, Math.min(100, Math.round(percent)));

        if (ring) {
            const r = Number(ring.getAttribute('r')) || 52;
            const circumference = 2 * Math.PI * r;
            ring.style.strokeDasharray = `${circumference}`;
            ring.style.strokeDashoffset = `${circumference * (1 - safe / 100)}`;
        }
        if (percentEl) percentEl.textContent = `${safe}%`;
        if (status != null && statusEl) statusEl.textContent = status;
    }

    function clearTimer() {
        if (timer) {
            clearInterval(timer);
            timer = null;
        }
    }

    function setTheme(failed) {
        const iconBox = el('ai-progress-icon-box');
        const ring = el('ai-progress-ring');
        const percentEl = el('ai-progress-percent');

        const skyBox = ['bg-sky-50', 'text-sky-600', 'dark:bg-sky-950', 'dark:text-sky-300'];
        const redBox = ['bg-red-50', 'text-red-600', 'dark:bg-red-950', 'dark:text-red-300'];

        if (iconBox) {
            iconBox.classList.remove(...(failed ? skyBox : redBox));
            iconBox.classList.add(...(failed ? redBox : skyBox));
        }
        if (ring) {
            ring.setAttribute('stroke', failed ? '#dc2626' : 'url(#aiRingGrad)');
        }
        if (percentEl) {
            percentEl.classList.toggle('text-sky-600', !failed);
            percentEl.classList.toggle('dark:text-sky-300', !failed);
            percentEl.classList.toggle('text-red-600', failed);
            percentEl.classList.toggle('dark:text-red-300', failed);
        }
    }

    function show() {
        const overlay = el('ai-progress-overlay');
        const panel = el('ai-progress-panel');
        if (!overlay || !panel) return;

        overlay.classList.remove('hidden');
        overlay.classList.add('flex');

        requestAnimationFrame(() => {
            panel.classList.remove('translate-y-2', 'opacity-0');
            panel.classList.add('translate-y-0', 'opacity-100');
        });
    }

    function hide() {
        const overlay = el('ai-progress-overlay');
        const panel = el('ai-progress-panel');
        if (!overlay || !panel) return;

        panel.classList.add('translate-y-2', 'opacity-0');
        panel.classList.remove('translate-y-0', 'opacity-100');

        setTimeout(() => {
            overlay.classList.add('hidden');
            overlay.classList.remove('flex');
        }, 180);
    }

    function start(options = {}) {
        const {
            title = 'Đang xử lý AI',
            subtitle = 'Vui lòng chờ trong giây lát...',
            status = 'Đang khởi tạo...',
            icon = 'document_scanner',
            cap: capOption = 90,
        } = options;

        clearTimer();
        current = 0;
        cap = Math.max(10, Math.min(99, capOption));

        const titleEl = el('ai-progress-title');
        const subtitleEl = el('ai-progress-subtitle');
        const iconEl = el('ai-progress-icon');
        const actions = el('ai-progress-actions');

        if (titleEl) titleEl.textContent = title;
        if (subtitleEl) subtitleEl.textContent = subtitle;
        if (iconEl) iconEl.textContent = icon;
        if (actions) actions.classList.add('hidden');

        setTheme(false);
        render(0, status);
        show();

        // Bò dần tới ngưỡng trần, chậm lại khi gần tới (easing).
        timer = setInterval(() => {
            const step = (cap - current) * 0.06;
            current = Math.min(cap, current + Math.max(0.4, step));
            render(current);
        }, 320);
    }

    function set(percent, status) {
        clearTimer();
        current = percent;
        render(percent, status);
    }

    function finish(status = 'Hoàn tất!', autoCloseMs = 700) {
        clearTimer();
        current = 100;
        render(100, status);
        setTimeout(hide, autoCloseMs);
    }

    function fail(status = 'Đã xảy ra lỗi.') {
        clearTimer();
        setTheme(true);

        const iconEl = el('ai-progress-icon');
        const actions = el('ai-progress-actions');
        const closeBtn = el('ai-progress-close');

        if (iconEl) iconEl.textContent = 'error';
        if (actions) actions.classList.remove('hidden');
        render(Math.max(current, 0), status);

        if (closeBtn) closeBtn.onclick = hide;
    }

    return { start, set, finish, fail, close: hide };
})();

/**
 * Đọc phản hồi fetch và parse JSON an toàn.
 * Nếu server trả về không phải JSON (HTML lỗi, phiên hết hạn, body rỗng...),
 * ném lỗi với thông điệp dễ hiểu kèm mã HTTP thay vì để JSON.parse chết âm thầm.
 */
window.readJsonResponse = async function (response) {
    const text = await response.text();

    try {
        return JSON.parse(text);
    } catch (e) {
        let hint = `Máy chủ trả về phản hồi không hợp lệ (HTTP ${response.status}).`;

        if (response.status === 419) {
            hint = 'Phiên làm việc đã hết hạn (419). Vui lòng tải lại trang rồi thử lại.';
        } else if (response.status === 413) {
            hint = 'Ảnh tải lên vượt quá dung lượng cho phép của máy chủ (413).';
        } else if (response.status === 429) {
            hint = 'Bạn thao tác quá nhanh (429). Vui lòng chờ vài giây rồi thử lại.';
        } else if (response.status >= 500) {
            hint = `Máy chủ gặp lỗi nội bộ (HTTP ${response.status}). Kiểm tra log Laravel.`;
        } else if (text.trim() === '') {
            hint = `Máy chủ không trả về dữ liệu (HTTP ${response.status}). Có thể request bị ngắt giữa chừng.`;
        }

        const error = new Error(hint);
        error.isParseError = true;
        throw error;
    }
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

function sameOriginUrl(url) {
    try {
        const parsed = new URL(url, window.location.href);
        // Ép về đúng scheme + host của trang hiện tại (tránh Mixed Content khi đứng sau proxy HTTPS như ngrok)
        return window.location.origin + parsed.pathname + parsed.search + parsed.hash;
    } catch (error) {
        return url;
    }
}

// Cho phép các script inline trong blade dùng chung (fetch AI, ...).
window.sameOriginUrl = sameOriginUrl;

function initAutoFilter() {
    const forms = document.querySelectorAll('form[data-auto-filter]');

    if (!forms.length) {
        return;
    }

    forms.forEach((form) => {
        const targetSelector = form.getAttribute('data-results-target');
        const target = targetSelector ? document.querySelector(targetSelector) : null;

        // Không có vùng kết quả để thay -> fallback submit thường (hiếm khi xảy ra)
        const fallbackSubmit = () => {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        };

        let timer = null;
        let controller = null;

        const buildUrl = () => {
            const action = (form.getAttribute('action') || window.location.pathname).split('?')[0];
            const cleaned = new URLSearchParams();

            for (const [key, value] of new FormData(form).entries()) {
                if (value !== '' && value !== null) {
                    cleaned.set(key, value);
                }
            }

            const qs = cleaned.toString();
            return qs ? `${action}?${qs}` : action;
        };

        const bindPagination = () => {
            let formPath;
            try {
                formPath = new URL(
                    form.getAttribute('action') || window.location.pathname,
                    window.location.href
                ).pathname;
            } catch (error) {
                formPath = window.location.pathname;
            }

            target.querySelectorAll('a[href]').forEach((link) => {
                const href = link.getAttribute('href');

                if (!href || !/[?&]page=/.test(href)) {
                    return;
                }

                // Chỉ chặn link phân trang (cùng đường dẫn với form lọc). Tránh chặn nhầm
                // link "Xem chi tiết" — link này mang theo ?page=2 khi đang xem trang 2.
                let linkPath;
                try {
                    linkPath = new URL(href, window.location.href).pathname;
                } catch (error) {
                    return;
                }

                if (linkPath !== formPath) {
                    return;
                }

                link.addEventListener('click', (event) => {
                    event.preventDefault();
                    load(href);
                });
            });
        };

        const load = async (rawUrl) => {
            const url = sameOriginUrl(rawUrl);

            if (controller) {
                controller.abort();
            }

            controller = new AbortController();
            target.classList.add('is-filtering');

            try {
                const response = await fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                });

                if (!response.ok) {
                    return;
                }

                const html = await response.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.querySelector(targetSelector);

                if (fresh) {
                    target.innerHTML = fresh.innerHTML;
                    window.history.replaceState({}, '', url);

                    if (window.renderIcons) {
                        window.renderIcons();
                    }

                    if (window.initUiRevealAnimations) {
                        window.initUiRevealAnimations();
                    }

                    if (window.initTomSelect) {
                        window.initTomSelect(target);
                    }

                    bindPagination();
                }
            } catch (error) {
                // abort hoặc lỗi mạng -> bỏ qua
            } finally {
                target.classList.remove('is-filtering');
            }
        };

        const runFilter = () => {
            if (!target) {
                fallbackSubmit();
                return;
            }

            load(buildUrl());
        };

        form.querySelectorAll('select, input[type="date"], input[type="number"]').forEach((el) => {
            el.addEventListener('change', runFilter);
        });

        form.querySelectorAll('input[type="text"], input[type="search"]').forEach((el) => {
            el.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(runFilter, 400);
            });

            el.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    clearTimeout(timer);
                    runFilter();
                }
            });
        });

        if (target) {
            bindPagination();
        }
    });
}

document.addEventListener('DOMContentLoaded', initAutoFilter);

window.initAutoFilter = initAutoFilter;

/**
 * Biến tất cả <select> thành TomSelect (có ô tìm kiếm, gọn gàng).
 * - Bỏ qua select đã khởi tạo, select rỗng, select [multiple] hoặc [data-no-tomselect].
 * - Giữ nguyên thứ tự option ($order) để "Tất cả..." luôn đứng đầu.
 * - TomSelect vẫn đồng bộ giá trị vào <select> gốc và bắn sự kiện change
 *   nên tương thích với bộ lọc tức thì (initAutoFilter).
 */
// Đồng bộ lại option của TomSelect từ <select> gốc (dùng cho select bị JS dựng lại động).
function syncTomSelectFromDom(el) {
    const ts = el.tomselect;

    if (!ts) {
        return;
    }

    // Tạm ngắt observer để tránh vòng lặp khi TomSelect tự chỉnh DOM.
    if (el._tsObserver) {
        el._tsObserver.disconnect();
    }

    const value = el.value;

    ts.clearOptions();

    Array.from(el.options).forEach((opt) => {
        ts.addOption({ value: opt.value, text: opt.textContent.trim() });
    });

    ts.refreshOptions(false);
    ts.setValue(value, true); // true = im lặng, không bắn change

    if (el._tsObserver) {
        el._tsObserver.observe(el, { childList: true });
    }
}

function initTomSelect(root = document) {
    if (!window.TomSelect || !root || typeof root.querySelectorAll !== 'function') {
        return;
    }

    const selects = root.querySelectorAll(
        'select:not([data-no-tomselect]):not([multiple])'
    );

    selects.forEach((el) => {
        if (el.tomselect || el.options.length === 0) {
            return;
        }

        try {
            new window.TomSelect(el, {
                create: false,
                allowEmptyOption: true,
                maxOptions: 5000,
                sortField: { field: '$order' },
                // Gắn dropdown vào body để không bị bảng/khung overflow đè lên hoặc cắt mất.
                dropdownParent: 'body',
            });

            // Nhiều select (kỳ thi -> mã đề -> nhóm thi) được JS thay đổi <option> động.
            // Theo dõi thay đổi để TomSelect luôn hiển thị đúng danh sách hiện tại.
            const observer = new MutationObserver(() => syncTomSelectFromDom(el));
            el._tsObserver = observer;
            observer.observe(el, { childList: true });
        } catch (error) {
            // Bỏ qua select không khởi tạo được, giữ nguyên select gốc.
        }
    });
}

window.syncTomSelectFromDom = syncTomSelectFromDom;

document.addEventListener('DOMContentLoaded', () => initTomSelect(document));

window.initTomSelect = initTomSelect;

function bulkRefresh(group) {
    const items = Array.from(document.querySelectorAll(`[data-bulk-item="${group}"]`));
    const count = items.filter((i) => i.checked).length;

    document.querySelectorAll(`[data-bulk-count="${group}"]`).forEach((el) => {
        el.textContent = count;
    });

    document.querySelectorAll(`[data-bulk-bar="${group}"]`).forEach((bar) => {
        bar.classList.toggle('hidden', count === 0);
        bar.classList.toggle('flex', count > 0);
    });

    document.querySelectorAll(`[data-bulk-all="${group}"]`).forEach((all) => {
        all.checked = count > 0 && count === items.length;
        all.indeterminate = count > 0 && count < items.length;
    });
}

function initBulkSelect() {
    document.addEventListener('change', (event) => {
        const target = event.target;

        if (target.matches('[data-bulk-all]')) {
            const group = target.getAttribute('data-bulk-all');
            document.querySelectorAll(`[data-bulk-item="${group}"]`).forEach((cb) => {
                cb.checked = target.checked;
            });
            bulkRefresh(group);
        } else if (target.matches('[data-bulk-item]')) {
            bulkRefresh(target.getAttribute('data-bulk-item'));
        }
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-bulk-submit]');

        if (!button) {
            return;
        }

        const group = button.getAttribute('data-bulk-submit');
        const ids = Array.from(document.querySelectorAll(`[data-bulk-item="${group}"]`))
            .filter((i) => i.checked)
            .map((i) => i.value);

        if (!ids.length) {
            return;
        }

        const form = document.querySelector(`[data-bulk-form="${group}"]`);
        const inputs = document.querySelector(`[data-bulk-inputs="${group}"]`);

        if (!form || !inputs) {
            return;
        }

        const submitNow = () => {
            inputs.innerHTML = '';
            ids.forEach((id) => {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'ids[]';
                hidden.value = id;
                inputs.appendChild(hidden);
            });
            form.submit();
        };

        if (typeof window.openConfirmModal === 'function') {
            window.openConfirmModal({
                title: button.dataset.confirmTitle || 'Xóa các mục đã chọn?',
                message: (button.dataset.confirmMessage || 'Sẽ chuyển {n} mục đã chọn vào thùng rác.')
                    .replace('{n}', String(ids.length)),
                confirmText: 'Xóa đã chọn',
                cancelText: 'Hủy',
                type: 'danger',
                onConfirm: submitNow,
            });
        } else {
            submitNow();
        }
    });
}

document.addEventListener('DOMContentLoaded', initBulkSelect);

window.bulkRefresh = bulkRefresh;