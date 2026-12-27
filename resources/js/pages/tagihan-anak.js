import { api } from '../lib/api.js';
import { formatPeriode, formatRupiah, formatTanggal, isOverdue } from '../lib/format.js';
import {
    createBadge,
    createEmptyState,
    createIcon,
    createSkeletonRows,
    el,
    resolveInvoiceBadgeStatus,
} from '../lib/ui.js';

function getRemainingAmount(inv) {
    if (inv.status === 'paid') {
        return 0;
    }
    if (typeof inv.remaining === 'number') {
        return Math.max(0, inv.remaining);
    }
    return Math.max(0, Number(inv.amount || 0) - Number(inv.paid_amount || 0));
}

function sortInvoices(list) {
    return [...list].sort((a, b) => {
        const aPaid = a.status === 'paid' ? 1 : 0;
        const bPaid = b.status === 'paid' ? 1 : 0;
        if (aPaid !== bPaid) {
            return aPaid - bPaid;
        }

        const aOverdue = isOverdue(a.due_date, a.status) ? 0 : 1;
        const bOverdue = isOverdue(b.due_date, b.status) ? 0 : 1;
        if (aOverdue !== bOverdue) {
            return aOverdue - bOverdue;
        }

        const aDue = String(a.due_date ?? '9999-12-31').slice(0, 10);
        const bDue = String(b.due_date ?? '9999-12-31').slice(0, 10);
        if (aDue !== bDue) {
            return aDue.localeCompare(bDue);
        }

        return Number(b.id || 0) - Number(a.id || 0);
    });
}

function renderInvoiceRow(inv) {
    const isPaid = inv.status === 'paid';
    const overdue = isOverdue(inv.due_date, inv.status);
    const remaining = getRemainingAmount(inv);
    const feeName = inv.fee_type?.name ?? 'Tagihan sekolah';
    const badgeStatus = resolveInvoiceBadgeStatus(inv, isOverdue);

    return el(
        'li',
        { class: 'flex flex-col gap-2 px-4 py-4 sm:flex-row sm:items-start sm:justify-between lg:px-6' },
        el(
            'div',
            { class: 'min-w-0 grow' },
            el('p', { class: 'text-base leading-snug font-semibold text-ink break-words' }, feeName),
            el('p', { class: 'mt-0.5 text-sm text-ink-muted tabular-nums' }, `Periode ${formatPeriode(inv.period)}`),
            el(
                'p',
                {
                    class: `mt-1 text-sm tabular-nums ${overdue ? 'font-semibold text-danger' : 'text-ink-muted'}`,
                },
                isPaid
                    ? `Total ${formatRupiah(inv.amount)} · Jatuh tempo ${formatTanggal(inv.due_date)}`
                    : `Jatuh tempo ${formatTanggal(inv.due_date)}`,
            ),
        ),
        el(
            'div',
            { class: 'flex shrink-0 flex-wrap items-center justify-between gap-2 sm:flex-col sm:items-end' },
            el(
                'p',
                { class: `text-base font-bold tabular-nums ${isPaid ? 'text-ink-muted' : 'text-ink'}` },
                isPaid ? formatRupiah(inv.amount) : formatRupiah(remaining),
            ),
            createBadge(badgeStatus),
        ),
    );
}

function renderGroupedList(invoices) {
    const activeInvoices = sortInvoices(invoices.filter((inv) => inv.status !== 'paid'));
    const paidInvoices = sortInvoices(invoices.filter((inv) => inv.status === 'paid'));

    const sections = [];

    if (activeInvoices.length) {
        sections.push(
            el(
                'section',
                { class: 'mt-4 border-y border-line bg-surface' },
                el(
                    'ul',
                    { class: 'divide-y divide-line', 'aria-label': 'Tagihan yang perlu dibayar' },
                    ...activeInvoices.map(renderInvoiceRow),
                ),
            ),
        );
    }

    if (paidInvoices.length) {
        sections.push(
            el(
                'section',
                { class: 'mt-6' },
                el(
                    'h3',
                    { class: 'px-4 pb-2 text-sm font-semibold text-ink-muted lg:px-6' },
                    `Sudah lunas (${paidInvoices.length})`,
                ),
                el(
                    'div',
                    { class: 'border-y border-line bg-surface' },
                    el(
                        'ul',
                        { class: 'divide-y divide-line', 'aria-label': 'Tagihan sudah lunas' },
                        ...paidInvoices.map(renderInvoiceRow),
                    ),
                ),
            ),
        );
    }

    return sections;
}

export async function initTagihanAnakPage() {
    const totalEl = document.getElementById('ortu-total-unpaid');
    const nearestDueEl = document.getElementById('ortu-nearest-due');
    const listRegion = document.getElementById('ortu-list-region');

    const load = async () => {
        listRegion.replaceChildren(el('div', { class: 'bg-surface' }, createSkeletonRows(5)));

        try {
            const firstPage = await api('GET', 'invoices?page=1');
            let allRows = firstPage.data ?? [];

            if ((firstPage.last_page ?? 1) > 1) {
                const maxPages = Math.min(firstPage.last_page, 10);
                const extras = [];
                for (let p = 2; p <= maxPages; p += 1) {
                    extras.push(api('GET', `invoices?page=${p}`));
                }
                const results = await Promise.all(extras);
                allRows = [...allRows, ...results.flatMap((r) => r.data ?? [])];
            }

            if (!allRows.length) {
                totalEl.textContent = formatRupiah(0);
                nearestDueEl.textContent = 'Belum ada tagihan yang tercatat.';
                nearestDueEl.className = 'mt-2 text-base font-medium text-ink-muted';
                nearestDueEl.hidden = false;

                listRegion.replaceChildren(
                    el(
                        'div',
                        { class: 'bg-surface border-b border-line' },
                        createEmptyState(
                            'Belum ada tagihan',
                            'Tagihan sekolah anak Anda akan tampil di sini setelah diterbitkan bendahara.',
                        ),
                    ),
                );
                return;
            }

            const unpaidInvoices = sortInvoices(allRows.filter((inv) => inv.status !== 'paid'));
            const totalRemaining = unpaidInvoices.reduce((sum, inv) => sum + getRemainingAmount(inv), 0);

            if (totalRemaining === 0) {
                totalEl.textContent = 'Semua tagihan sudah lunas';
                totalEl.className = 'mt-1 text-title leading-[1.3] font-bold text-success sm:text-metric sm:leading-[1.2]';
                nearestDueEl.textContent = 'Tidak ada sisa tagihan saat ini.';
                nearestDueEl.className = 'mt-2 text-base font-medium text-ink-muted';
                nearestDueEl.hidden = false;
            } else {
                totalEl.textContent = formatRupiah(totalRemaining);
                totalEl.className = 'mt-1 text-metric leading-[1.2] font-bold tracking-tight text-ink tabular-nums';

                const nearest = unpaidInvoices[0];
                const nearestOverdue = isOverdue(nearest.due_date, nearest.status);
                nearestDueEl.replaceChildren(
                    nearestOverdue ? createIcon('alert-circle', 'size-4 shrink-0') : createIcon('clock', 'size-4 shrink-0'),
                    nearestOverdue
                        ? `Lewat jatuh tempo sejak ${formatTanggal(nearest.due_date)}`
                        : `Jatuh tempo terdekat: ${formatTanggal(nearest.due_date)}`,
                );
                nearestDueEl.className = `mt-2 inline-flex items-center gap-1.5 text-base font-semibold tabular-nums ${
                    nearestOverdue ? 'text-danger' : 'text-ink-muted'
                }`;
                nearestDueEl.hidden = false;
            }

            // Kelompokkan berdasarkan anak bila lebih dari satu anak.
            const groupedByStudent = new Map();
            allRows.forEach((inv) => {
                const studentId = inv.enrollment?.student?.id ?? inv.enrollment?.student?.nis ?? 'default';
                const studentName = inv.enrollment?.student?.name ?? 'Siswa';
                const classroomName = inv.enrollment?.classroom?.name ?? '';
                if (!groupedByStudent.has(studentId)) {
                    groupedByStudent.set(studentId, { name: studentName, classroom: classroomName, items: [] });
                }
                groupedByStudent.get(studentId).items.push(inv);
            });

            const multipleChildren = groupedByStudent.size > 1;
            const contentNodes = [];

            if (totalRemaining === 0) {
                contentNodes.push(
                    el(
                        'div',
                        { class: 'flex items-center gap-2.5 border-b border-success-border bg-success-bg px-4 py-3 text-base font-semibold text-success lg:px-6' },
                        createIcon('check-circle', 'size-5 shrink-0'),
                        'Terima kasih, seluruh tagihan sudah lunas.',
                    ),
                );
            }

            if (multipleChildren) {
                groupedByStudent.forEach((group) => {
                    contentNodes.push(
                        el(
                            'div',
                            { class: 'mt-6' },
                            el(
                                'div',
                                { class: 'px-4 pb-1 lg:px-6' },
                                el('h2', { class: 'text-title leading-[1.3] font-semibold text-ink' }, group.name),
                                group.classroom
                                    ? el('p', { class: 'mt-0.5 text-sm text-ink-muted' }, `Kelas ${group.classroom}`)
                                    : null,
                            ),
                            ...renderGroupedList(group.items),
                        ),
                    );
                });
            } else {
                const [onlyGroup] = groupedByStudent.values();
                if (onlyGroup) {
                    contentNodes.push(
                        el(
                            'p',
                            { class: 'px-4 pt-4 text-sm font-medium text-ink-muted lg:px-6' },
                            [onlyGroup.name, onlyGroup.classroom ? `Kelas ${onlyGroup.classroom}` : '']
                                .filter(Boolean)
                                .join(' · '),
                        ),
                        ...renderGroupedList(onlyGroup.items),
                    );
                }
            }

            listRegion.replaceChildren(...contentNodes);
        } catch (error) {
            totalEl.textContent = '–';
            nearestDueEl.hidden = true;
            listRegion.replaceChildren(
                el(
                    'div',
                    { class: 'bg-surface border-b border-line' },
                    createEmptyState(
                        'Gagal memuat tagihan',
                        error.message || 'Gagal memuat. Periksa internet, lalu coba lagi.',
                        el(
                            'button',
                            {
                                type: 'button',
                                class: 'inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-4 text-base font-semibold text-ink hover:bg-surface-subtle cursor-pointer',
                                onClick: load,
                            },
                            'Coba lagi',
                        ),
                    ),
                ),
            );
        }
    };

    await load();
}
