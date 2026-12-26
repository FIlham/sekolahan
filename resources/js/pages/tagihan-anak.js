import { api } from '../lib/api.js';
import { formatPeriode, formatRupiah, formatTanggal, isOverdue } from '../lib/format.js';
import {
    createBadge,
    createEmptyState,
    createIcon,
    createSkeletonRows,
    el,
    renderPagination,
} from '../lib/ui.js';

export async function initTagihanAnakPage() {
    const totalEl = document.getElementById('ortu-total-unpaid');
    const noteEl = document.getElementById('ortu-total-note');
    const listRegion = document.getElementById('ortu-list-region');
    const paginationRegion = document.getElementById('ortu-pagination');

    let currentPage = 1;

    const load = async () => {
        listRegion.replaceChildren(createSkeletonRows(5));
        paginationRegion.replaceChildren();

        try {
            const firstPage = await api('GET', `invoices?page=${currentPage}`);
            const rows = firstPage.data ?? [];

            // Ambil seluruh halaman hanya jika belum di halaman 1 atau total > 25 untuk akurasi total belum dibayar.
            let allRows = rows;
            if ((firstPage.last_page ?? 1) > 1 && currentPage === 1) {
                const maxPages = Math.min(firstPage.last_page, 10);
                const extras = [];
                for (let p = 2; p <= maxPages; p += 1) {
                    extras.push(api('GET', `invoices?page=${p}`));
                }
                const results = await Promise.all(extras);
                allRows = [...rows, ...results.flatMap((r) => r.data ?? [])];
            }

            if (currentPage === 1) {
                const unpaidSum = allRows
                    .filter((inv) => inv.status === 'unpaid')
                    .reduce((sum, inv) => sum + Number(inv.amount || 0), 0);
                const partialCount = allRows.filter((inv) => inv.status === 'partial').length;
                const allPaid = allRows.length > 0 && unpaidSum === 0 && partialCount === 0;

                totalEl.textContent = formatRupiah(unpaidSum);

                if (allPaid) {
                    noteEl.textContent = 'Seluruh tagihan sudah lunas.';
                    noteEl.hidden = false;
                } else if (partialCount > 0) {
                    noteEl.textContent = `Belum termasuk sisa dari ${partialCount} tagihan berstatus Sebagian (cicilan), karena nominal sisa belum tersedia di API.`;
                    noteEl.hidden = false;
                } else if (!allRows.length) {
                    noteEl.textContent = 'Belum ada tagihan yang tercatat.';
                    noteEl.hidden = false;
                } else {
                    noteEl.textContent = 'Jumlah dari seluruh tagihan berstatus Belum bayar.';
                    noteEl.hidden = false;
                }
            }

            if (!rows.length) {
                listRegion.replaceChildren(
                    createEmptyState(
                        'Belum ada tagihan',
                        'Tagihan sekolah anak Anda akan tampil di sini setelah diterbitkan bendahara.',
                    ),
                );
                return;
            }

            const allPaidOnView = rows.every((inv) => inv.status === 'paid') && currentPage === 1 && (firstPage.last_page ?? 1) === 1;

            const nodes = [];
            if (allPaidOnView) {
                nodes.push(
                    el(
                        'div',
                        { class: 'flex items-center gap-2 border-b border-success-border bg-success-bg px-4 py-3 text-sm font-medium text-success lg:px-6' },
                        createIcon('check-circle', 'size-4 shrink-0'),
                        'Semua tagihan sudah lunas. Terima kasih.',
                    ),
                );
            }

            nodes.push(
                el(
                    'ul',
                    { class: 'divide-y divide-line', 'aria-label': 'Daftar tagihan anak' },
                    ...rows.map((inv) => {
                        const overdue = isOverdue(inv.due_date, inv.status);
                        const studentName = inv.enrollment?.student?.name ?? 'Siswa';

                        return el(
                            'li',
                            { class: 'flex items-start justify-between gap-4 px-4 py-4 lg:px-6' },
                            el(
                                'div',
                                { class: 'min-w-0 grow' },
                                el('p', { class: 'text-sm font-medium text-ink break-words' }, studentName),
                                el('p', { class: 'mt-0.5 text-xs text-ink-muted' }, `Periode ${formatPeriode(inv.period)}`),
                                el(
                                    'p',
                                    { class: `mt-1 flex items-center gap-1 text-xs tabular-nums ${overdue ? 'font-medium text-danger' : 'text-ink-muted'}` },
                                    overdue ? createIcon('alert-circle', 'size-3.5 shrink-0') : null,
                                    `Jatuh tempo ${formatTanggal(inv.due_date)}${overdue ? ' · Lewat jatuh tempo' : ''}`,
                                ),
                            ),
                            el(
                                'div',
                                { class: 'flex shrink-0 flex-col items-end gap-1.5' },
                                el('p', { class: 'text-sm font-semibold text-ink tabular-nums' }, formatRupiah(inv.amount)),
                                createBadge(inv.status),
                            ),
                        );
                    }),
                ),
            );

            listRegion.replaceChildren(...nodes);
            renderPagination(paginationRegion, firstPage, (nextPage) => {
                currentPage = nextPage;
                load();
            });
        } catch (error) {
            totalEl.textContent = '–';
            noteEl.hidden = true;
            listRegion.replaceChildren(
                createEmptyState(
                    'Gagal memuat tagihan',
                    error.message || 'Terjadi kesalahan saat menghubungi server.',
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'inline-flex min-h-11 items-center rounded-control border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-surface-subtle cursor-pointer',
                            onClick: load,
                        },
                        'Coba lagi',
                    ),
                ),
            );
        }
    };

    await load();
}
