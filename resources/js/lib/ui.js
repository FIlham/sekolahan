const SVG_NS = 'http://www.w3.org/2000/svg';

const ICON_PATHS = {
    home: '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'clipboard-check': '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 2h6v4H9z"/><path d="m9 14 2 2 4-4"/>',
    receipt: '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2V3z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/>',
    'check-circle': '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>',
    check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'alert-circle': '<circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/>',
    'minus-circle': '<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>',
    ban: '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
    'more-vertical': '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
    'file-text': '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>',
    printer: '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M6 14h12v7H6z"/>',
    'chevron-left': '<path d="m15 18-6-6 6-6"/>',
    'chevron-right': '<path d="m9 18 6-6-6-6"/>',
    x: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
};

/**
 * Buat elemen DOM aman tanpa menyisipkan HTML mentah dari data API.
 */
export function el(tag, attrs = {}, ...children) {
    const node = document.createElement(tag);

    for (const [key, value] of Object.entries(attrs || {})) {
        if (value === null || value === undefined || value === false) {
            continue;
        }
        if (key === 'class') {
            node.className = value;
        } else if (key === 'dataset' && typeof value === 'object') {
            Object.entries(value).forEach(([dKey, dVal]) => {
                if (dVal !== null && dVal !== undefined) {
                    node.dataset[dKey] = String(dVal);
                }
            });
        } else if (key.startsWith('on') && typeof value === 'function') {
            node.addEventListener(key.slice(2).toLowerCase(), value);
        } else if (value === true) {
            node.setAttribute(key, '');
        } else {
            node.setAttribute(key, String(value));
        }
    }

    for (const child of children.flat()) {
        if (child === null || child === undefined || child === false) {
            continue;
        }
        node.append(child instanceof Node ? child : document.createTextNode(String(child)));
    }

    return node;
}

export function createIcon(name, className = 'size-4 shrink-0') {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.75');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('class', className);
    svg.innerHTML = ICON_PATHS[name] ?? '';
    return svg;
}

const BADGE_STYLES = {
    paid: { label: 'Lunas', icon: 'check-circle', cls: 'bg-success-bg text-success border-success-border' },
    partial: { label: 'Dibayar sebagian', icon: 'clock', cls: 'bg-warning-bg text-warning border-warning-border' },
    unpaid: { label: 'Belum dibayar', icon: 'alert-circle', cls: 'bg-selected text-ink border-line-strong' },
    overdue: { label: 'Lewat jatuh tempo', icon: 'alert-circle', cls: 'bg-danger-bg text-danger border-danger-border' },
    voided: { label: 'Dibatalkan', icon: 'ban', cls: 'bg-danger-bg text-danger border-danger-border' },
    active: { label: 'Aktif', icon: 'check-circle', cls: 'bg-success-bg text-success border-success-border' },
    graduated: { label: 'Lulus', icon: 'check', cls: 'bg-selected text-ink border-line-strong' },
    transferred: { label: 'Pindah', icon: 'minus-circle', cls: 'bg-warning-bg text-warning border-warning-border' },
    dropped_out: { label: 'Keluar', icon: 'ban', cls: 'bg-danger-bg text-danger border-danger-border' },
    hadir: { label: 'Hadir', icon: 'check-circle', cls: 'bg-selected text-ink border-line-strong' },
    sakit: { label: 'Sakit', icon: 'clock', cls: 'bg-warning-bg text-warning border-warning-border' },
    izin: { label: 'Izin', icon: 'minus-circle', cls: 'bg-warning-bg text-warning border-warning-border' },
    alpa: { label: 'Alpa', icon: 'alert-circle', cls: 'bg-danger-bg text-danger border-danger-border' },
};

export function resolveInvoiceBadgeStatus(invoice, isOverdueFn) {
    if (invoice?.status === 'paid') {
        return 'paid';
    }
    if (isOverdueFn && isOverdueFn(invoice?.due_date, invoice?.status)) {
        return 'overdue';
    }
    return invoice?.status ?? 'unpaid';
}

export function createBadge(status, labelOverride = null) {
    const config = BADGE_STYLES[status] ?? {
        label: labelOverride ?? String(status ?? '–'),
        icon: 'minus-circle',
        cls: 'bg-selected text-ink border-line-strong',
    };

    return el(
        'span',
        {
            class: `inline-flex items-center gap-1.5 rounded-control border px-2.5 py-1 text-sm leading-[1.4] font-medium whitespace-nowrap ${config.cls}`,
        },
        createIcon(config.icon, 'size-4 shrink-0'),
        labelOverride ?? config.label,
    );
}

/**
 * Tampilkan pesan status menetap (tidak hilang otomatis) di dalam wadah yang sudah disiapkan.
 */
export function showPersistentBanner(container, title, detail = '', variant = 'success') {
    if (!container) {
        return;
    }

    const styles = {
        success: 'border-success-border bg-success-bg text-success',
        warning: 'border-warning-border bg-warning-bg text-warning',
        error: 'border-danger-border bg-danger-bg text-danger',
        info: 'border-accent-border bg-accent-bg text-ink',
    };
    const icons = {
        success: 'check-circle',
        warning: 'clock',
        error: 'alert-circle',
        info: 'clock',
    };

    const closeBtn = el(
        'button',
        {
            type: 'button',
            'aria-label': 'Tutup pesan',
            class: 'inline-flex min-h-10 shrink-0 items-center gap-1 rounded-control border border-line-strong bg-surface px-2.5 text-sm font-semibold text-ink hover:bg-surface-subtle cursor-pointer',
            onClick: () => {
                container.hidden = true;
                container.replaceChildren();
            },
        },
        createIcon('x', 'size-4 shrink-0'),
        'Tutup',
    );

    container.className = `flex flex-wrap items-start justify-between gap-3 border-b px-4 py-3 text-base lg:px-8 lg:text-sm ${styles[variant] ?? styles.info}`;
    container.setAttribute('role', variant === 'error' ? 'alert' : 'status');
    container.replaceChildren(
        el(
            'div',
            { class: 'flex min-w-0 grow items-start gap-2.5' },
            createIcon(icons[variant] ?? icons.info, 'mt-0.5 size-5 shrink-0'),
            el(
                'div',
                { class: 'min-w-0' },
                el('p', { class: 'font-semibold leading-snug' }, title),
                detail ? el('p', { class: 'mt-0.5 text-sm leading-snug opacity-95' }, detail) : null,
            ),
        ),
        closeBtn,
    );
    container.hidden = false;
}

export function showToast(message, variant = 'success') {
    const region = document.getElementById('toast-region');
    if (!region) {
        return;
    }

    const styles = {
        success: 'border-success-border bg-surface text-ink',
        error: 'border-danger-border bg-danger-bg text-danger',
        info: 'border-line bg-surface text-ink',
    };
    const icons = {
        success: { name: 'check-circle', cls: 'text-success' },
        error: { name: 'alert-circle', cls: 'text-danger' },
        info: { name: 'clock', cls: 'text-accent' },
    };

    const iconCfg = icons[variant] ?? icons.info;
    const toast = el(
        'div',
        {
            role: variant === 'error' ? 'alert' : 'status',
            class: `flex items-start gap-2.5 rounded-panel border px-3.5 py-3 text-base lg:text-sm shadow-(--shadow-overlay) ${styles[variant] ?? styles.info}`,
        },
        createIcon(iconCfg.name, `mt-0.5 size-5 shrink-0 ${iconCfg.cls}`),
        el('p', { class: 'grow leading-snug' }, message),
        el(
            'button',
            {
                type: 'button',
                'aria-label': 'Tutup pemberitahuan',
                class: 'inline-flex min-h-9 shrink-0 items-center gap-1 rounded-control border border-line-strong bg-surface px-2 text-sm font-semibold text-ink hover:bg-surface-subtle cursor-pointer',
                onClick: () => toast.remove(),
            },
            'Tutup',
        ),
    );

    region.append(toast);
    window.setTimeout(() => toast.remove(), variant === 'error' ? 7000 : 4500);
}

export function createSkeletonRows(count = 6) {
    const rows = [];
    for (let i = 0; i < count; i += 1) {
        rows.push(
            el(
                'div',
                { class: 'flex items-center justify-between gap-4 px-4 py-3.5 lg:px-8' },
                el('div', { class: 'skeleton-bar h-3.5 w-20' }),
                el('div', { class: 'skeleton-bar h-3.5 grow max-w-64' }),
                el('div', { class: 'skeleton-bar hidden h-3.5 w-24 sm:block' }),
                el('div', { class: 'skeleton-bar h-5 w-20' }),
            ),
        );
    }
    return el(
        'div',
        { role: 'status', 'aria-label': 'Memuat data', class: 'divide-y divide-line' },
        ...rows,
        el('span', { class: 'sr-only' }, 'Memuat data…'),
    );
}

export function createEmptyState(title, description = null, action = null) {
    return el(
        'div',
        { class: 'flex flex-col items-center justify-center px-6 py-14 text-center' },
        el('p', { class: 'text-base font-semibold text-ink' }, title),
        description ? el('p', { class: 'mt-1 max-w-md text-base text-ink-muted lg:text-sm' }, description) : null,
        action ? el('div', { class: 'mt-4 flex flex-wrap justify-center gap-2' }, action) : null,
    );
}

/**
 * Render paginasi yang nyaman di HP (48 px) dan desktop (40 px).
 */
export function renderPagination(container, paginator, onPageChange) {
    if (!paginator || !paginator.total) {
        container.replaceChildren();
        return;
    }

    const { current_page: page, last_page: lastPage, from, to, total } = paginator;

    const prevBtn = el(
        'button',
        {
            type: 'button',
            disabled: page <= 1,
            class: 'inline-flex min-h-12 items-center gap-1 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle disabled:cursor-not-allowed disabled:opacity-45 lg:min-h-10 lg:text-sm cursor-pointer',
            onClick: () => onPageChange(page - 1),
        },
        createIcon('chevron-left', 'size-4'),
        'Sebelumnya',
    );

    const nextBtn = el(
        'button',
        {
            type: 'button',
            disabled: page >= lastPage,
            class: 'inline-flex min-h-12 items-center gap-1 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle disabled:cursor-not-allowed disabled:opacity-45 lg:min-h-10 lg:text-sm cursor-pointer',
            onClick: () => onPageChange(page + 1),
        },
        'Berikutnya',
        createIcon('chevron-right', 'size-4'),
    );

    container.replaceChildren(
        el(
            'div',
            { class: 'flex flex-col items-start justify-between gap-3 border-t border-line bg-surface px-4 py-4 text-sm sm:flex-row sm:items-center lg:px-8' },
            el(
                'p',
                { class: 'text-ink-muted tabular-nums' },
                `Menampilkan ${from ?? 0}–${to ?? 0} dari ${total} data`,
            ),
            el(
                'div',
                { class: 'flex flex-wrap items-center gap-2' },
                el('span', { class: 'mr-1 text-sm text-ink-muted tabular-nums' }, `Halaman ${page} dari ${lastPage}`),
                prevBtn,
                nextBtn,
            ),
        ),
    );
}

/**
 * Manajemen `<dialog>` aksesibel: ingat pemicu, tutup lewat `[data-dialog-close]` / backdrop, pulihkan fokus.
 */
const dialogTriggers = new WeakMap();

export function bindDialogDismiss(dialog) {
    if (!dialog || dialog.dataset.dismissBound) {
        return;
    }
    dialog.dataset.dismissBound = '1';

    dialog.querySelectorAll('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeDialog(dialog));
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog(dialog);
        }
    });

    dialog.addEventListener('close', () => {
        const trigger = dialogTriggers.get(dialog);
        if (trigger && typeof trigger.focus === 'function') {
            trigger.focus();
        }
    });
}

export function openDialog(dialog, trigger = document.activeElement) {
    if (!dialog) {
        return;
    }
    bindDialogDismiss(dialog);
    if (trigger) {
        dialogTriggers.set(dialog, trigger);
    }
    if (!dialog.open) {
        dialog.showModal();
    }
}

export function closeDialog(dialog) {
    if (dialog && dialog.open) {
        dialog.close();
    }
}

export function setFieldError(form, fieldName, message) {
    const input = form.querySelector(`[name="${fieldName}"]`);
    const errorEl = form.querySelector(`[data-error-for="${fieldName}"]`);
    if (input) {
        if (message) {
            input.setAttribute('aria-invalid', 'true');
            input.classList.add('border-danger');
        } else {
            input.removeAttribute('aria-invalid');
            input.classList.remove('border-danger');
        }
    }
    if (errorEl) {
        errorEl.textContent = message || '';
        errorEl.hidden = !message;
    }
}

export function clearFormErrors(form) {
    form.querySelectorAll('[aria-invalid="true"]').forEach((node) => {
        node.removeAttribute('aria-invalid');
        node.classList.remove('border-danger');
    });
    form.querySelectorAll('[data-error-for]').forEach((node) => {
        node.textContent = '';
        node.hidden = true;
    });
}

/**
 * Penyimpanan snapshot pembayaran pada sesi browser ini (dibutuhkan untuk
 * kuitansi cetak A5 dan dialog pembatalan selama API detail payment belum ada).
 */
const RECEIPTS_KEY = 'sekolah_session_receipts';

export function getSessionReceipts() {
    try {
        const raw = sessionStorage.getItem(RECEIPTS_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed : [];
    } catch {
        return [];
    }
}

export function saveSessionReceipt(snapshot) {
    const list = getSessionReceipts().filter((item) => item.receipt_number !== snapshot.receipt_number);
    list.unshift(snapshot);
    sessionStorage.setItem(RECEIPTS_KEY, JSON.stringify(list.slice(0, 50)));
}

export function findSessionReceipt(receiptNumber) {
    return getSessionReceipts().find((item) => item.receipt_number === receiptNumber) ?? null;
}

export function updateSessionReceipt(paymentId, patch) {
    const list = getSessionReceipts().map((item) =>
        item.payment_id === paymentId ? { ...item, ...patch } : item,
    );
    sessionStorage.setItem(RECEIPTS_KEY, JSON.stringify(list));
}
