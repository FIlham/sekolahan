import { api } from '../lib/api.js';
import {
    formatPeriode,
    formatRupiah,
    formatRupiahInput,
    formatTanggal,
    isOverdue,
    parseRupiahDigits,
} from '../lib/format.js';
import {
    clearFormErrors,
    closeDialog,
    createBadge,
    createEmptyState,
    createIcon,
    createSkeletonRows,
    el,
    getSessionReceipts,
    openDialog,
    renderPagination,
    saveSessionReceipt,
    setFieldError,
    showToast,
    updateSessionReceipt,
} from '../lib/ui.js';

export async function initTagihanPage(user) {
    const isCashier = ['admin', 'bendahara'].includes(user.role);
    const createBtn = document.getElementById('btn-go-create-invoice');
    if (isCashier && createBtn) {
        createBtn.hidden = false;
    }

    const chipsContainer = document.getElementById('tagihan-filter-chips');
    const searchInput = document.getElementById('tagihan-search');
    const filterNote = document.getElementById('tagihan-filter-note');
    const tableRegion = document.getElementById('tagihan-table-region');
    const paginationRegion = document.getElementById('tagihan-pagination');

    const sessionSection = document.getElementById('session-payments-section');
    const sessionList = document.getElementById('session-payments-list');

    const payDrawer = document.getElementById('drawer-pay-invoice');
    const payForm = document.getElementById('form-pay-invoice');
    const payStudentEl = document.getElementById('pay-student-name');
    const payMetaEl = document.getElementById('pay-invoice-meta');
    const payRemainingEl = document.getElementById('pay-remaining');
    const payRemainingNote = document.getElementById('pay-remaining-note');
    const payAmountInput = document.getElementById('pay-amount');
    const payFillBtn = document.getElementById('btn-fill-remaining');
    const payAlert = document.getElementById('pay-form-alert');
    const payAlertText = document.getElementById('pay-form-alert-text');
    const paySubmitBtn = document.getElementById('btn-submit-pay');

    const voidDialog = document.getElementById('dialog-void-payment');
    const voidForm = document.getElementById('form-void-payment');
    const voidLabelEl = document.getElementById('void-receipt-label');
    const voidMetaEl = document.getElementById('void-receipt-meta');
    const voidReasonInput = document.getElementById('void-reason');
    const voidAlert = document.getElementById('void-form-alert');
    const voidAlertText = document.getElementById('void-form-alert-text');
    const voidSubmitBtn = document.getElementById('btn-submit-void');

    const state = {
        filter: 'all', // 'all' | 'outstanding' | 'overdue'
        page: 1,
        query: '',
        rows: [],
        paginator: null,
        feeTypesById: new Map(),
    };

    let activeInvoice = null;
    let activeRemaining = 0;
    let activeVoidSnapshot = null;

    const loadFeeTypes = async () => {
        try {
            const list = await api('GET', 'fee-types');
            const items = Array.isArray(list) ? list : (list.data ?? []);
            state.feeTypesById = new Map(items.map((ft) => [ft.id, ft.name]));
        } catch {
            // Biarkan kosong jika tidak tersedia.
        }
    };

    const updateChipStyles = () => {
        chipsContainer?.querySelectorAll('button[data-filter]').forEach((btn) => {
            const active = btn.dataset.filter === state.filter;
            btn.setAttribute('aria-pressed', String(active));
            btn.className = active
                ? 'min-h-9 rounded-control border border-accent bg-accent-bg px-3 text-xs font-medium text-accent cursor-pointer'
                : 'min-h-9 rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer';
        });
    };

    const renderSessionPayments = () => {
        if (!isCashier) {
            return;
        }
        const receipts = getSessionReceipts();
        if (!receipts.length) {
            sessionSection.hidden = true;
            return;
        }

        sessionSection.hidden = false;
        sessionList.replaceChildren(
            ...receipts.map((item) =>
                el(
                    'div',
                    { class: 'flex flex-col justify-between gap-3 px-4 py-3 sm:flex-row sm:items-center lg:px-8' },
                    el(
                        'div',
                        { class: 'min-w-0' },
                        el(
                            'div',
                            { class: 'flex flex-wrap items-center gap-2' },
                            el('span', { class: 'text-sm font-semibold text-ink tabular-nums' }, item.receipt_number),
                            item.voided_at ? createBadge('voided') : createBadge('paid', 'Tercatat'),
                        ),
                        el(
                            'p',
                            { class: 'mt-0.5 text-xs text-ink-muted tabular-nums' },
                            `${item.student_name} · ${formatPeriode(item.period)} · ${formatRupiah(item.amount)} (${item.method === 'transfer' ? 'Transfer' : 'Tunai'})`,
                        ),
                    ),
                    el(
                        'div',
                        { class: 'flex shrink-0 flex-wrap items-center gap-2' },
                        el(
                            'a',
                            {
                                href: `/kuitansi/${encodeURIComponent(item.receipt_number)}`,
                                class: 'inline-flex min-h-9 items-center gap-1.5 rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink hover:bg-surface-subtle',
                            },
                            createIcon('printer', 'size-3.5'),
                            'Kuitansi A5',
                        ),
                        item.voided_at
                            ? null
                            : el(
                                  'button',
                                  {
                                      type: 'button',
                                      class: 'inline-flex min-h-9 items-center gap-1.5 rounded-control border border-danger-border bg-surface px-3 text-xs font-medium text-danger hover:bg-danger-bg cursor-pointer',
                                      onClick: (event) => openVoidDialog(item, event.currentTarget),
                                  },
                                  'Batalkan',
                              ),
                    ),
                ),
            ),
        );
    };

    const resolveRemainingForInvoice = async (invoice) => {
        if (typeof invoice.remaining === 'number') {
            return { remaining: invoice.remaining, exact: true };
        }
        if (invoice.status === 'unpaid') {
            return { remaining: Number(invoice.amount || 0), exact: true };
        }
        if (invoice.status === 'paid') {
            return { remaining: 0, exact: true };
        }

        // Cari sisa akurat dari endpoint tunggakan bila tagihan berstatus partial.
        try {
            let page = 1;
            const maxPages = 5;
            while (page <= maxPages) {
                const res = await api('GET', `invoices/outstanding?page=${page}`);
                const found = (res.data ?? []).find((item) => item.id === invoice.id);
                if (found && typeof found.remaining === 'number') {
                    return { remaining: found.remaining, exact: true };
                }
                if (page >= (res.last_page ?? 1)) {
                    break;
                }
                page += 1;
            }
        } catch {
            // Jatuh ke peringatan jujur di bawah.
        }

        return { remaining: Number(invoice.amount || 0), exact: false };
    };

    const openPayDrawer = async (invoice, trigger) => {
        activeInvoice = invoice;
        payForm.reset();
        clearFormErrors(payForm);
        payAlert.hidden = true;
        payRemainingNote.hidden = true;

        const studentName = invoice.enrollment?.student?.name ?? 'Siswa';
        const studentNis = invoice.enrollment?.student?.nis ?? '';
        const feeName = invoice.fee_type?.name ?? state.feeTypesById.get(invoice.fee_type_id) ?? 'Tagihan';

        payStudentEl.textContent = `${studentName}${studentNis ? ` (${studentNis})` : ''}`;
        payMetaEl.textContent = `${feeName} · Periode ${formatPeriode(invoice.period)} · Nominal ${formatRupiah(invoice.amount)}`;
        payRemainingEl.textContent = 'Menghitung…';
        paySubmitBtn.disabled = true;

        openDialog(payDrawer, trigger);

        const resolved = await resolveRemainingForInvoice(invoice);
        activeRemaining = resolved.remaining;
        payRemainingEl.textContent = formatRupiah(activeRemaining);
        paySubmitBtn.disabled = false;

        if (!resolved.exact) {
            payRemainingNote.textContent = 'Sisa cicilan belum dapat dipastikan. Buka filter "Belum lunas" untuk melihat sisa akurat sebelum mencatat.';
            payRemainingNote.hidden = false;
        }

        payAmountInput.focus();
    };

    const openVoidDialog = (snapshot, trigger) => {
        activeVoidSnapshot = snapshot;
        voidForm.reset();
        clearFormErrors(voidForm);
        voidAlert.hidden = true;
        voidLabelEl.textContent = `${snapshot.receipt_number} · ${formatRupiah(snapshot.amount)}`;
        voidMetaEl.textContent = `${snapshot.student_name} · Periode ${formatPeriode(snapshot.period)}`;
        openDialog(voidDialog, trigger);
        voidReasonInput.focus();
    };

    const renderTable = () => {
        let filtered = state.rows;

        if (state.filter === 'overdue') {
            filtered = filtered.filter((inv) => isOverdue(inv.due_date, inv.status));
        }

        if (state.query) {
            const needle = state.query.toLowerCase();
            filtered = filtered.filter((inv) => {
                const name = String(inv.enrollment?.student?.name ?? '').toLowerCase();
                const nis = String(inv.enrollment?.student?.nis ?? '').toLowerCase();
                const period = `${inv.period ?? ''} ${formatPeriode(inv.period)}`.toLowerCase();
                return name.includes(needle) || nis.includes(needle) || period.includes(needle);
            });
        }

        const showLocalNote = state.filter === 'overdue' || Boolean(state.query);
        if (showLocalNote && state.paginator && (state.paginator.last_page ?? 1) > 1) {
            filterNote.textContent = `Penyaringan "${state.query || 'Lewat jatuh tempo'}" berlaku pada halaman ${state.paginator.current_page} dari ${state.paginator.last_page} (API belum menyediakan filter server-side).`;
            filterNote.hidden = false;
        } else {
            filterNote.hidden = true;
        }

        if (!filtered.length) {
            const isFiltered = state.filter !== 'all' || Boolean(state.query);
            tableRegion.replaceChildren(
                createEmptyState(
                    isFiltered ? 'Tidak ada tagihan yang cocok' : 'Belum ada tagihan',
                    isFiltered
                        ? 'Coba ubah filter status atau kata kunci pencarian.'
                        : 'Tagihan siswa akan tampil di sini setelah dibuat oleh bendahara atau admin.',
                    isFiltered
                        ? el(
                              'button',
                              {
                                  type: 'button',
                                  class: 'inline-flex min-h-9 items-center rounded-control border border-line bg-surface px-3 text-sm font-medium text-ink hover:bg-surface-subtle cursor-pointer',
                                  onClick: () => {
                                      state.filter = 'all';
                                      state.query = '';
                                      state.page = 1;
                                      searchInput.value = '';
                                      updateChipStyles();
                                      loadInvoices();
                                  },
                              },
                              'Tampilkan semua tagihan',
                          )
                        : isCashier
                          ? el(
                                'a',
                                {
                                    href: '/tagihan/buat',
                                    class: 'inline-flex min-h-9 items-center rounded-control bg-accent px-3 text-sm font-medium text-white hover:bg-accent-hover',
                                },
                                'Buat tagihan pertama',
                            )
                          : null,
                ),
            );
            return;
        }

        const showRemaining = state.filter !== 'all';

        const table = el(
            'div',
            { class: 'overflow-x-auto', tabindex: '0', 'aria-label': 'Tabel daftar tagihan' },
            el(
                'table',
                { class: 'w-full min-w-[700px] border-collapse text-left text-sm' },
                el(
                    'thead',
                    { class: 'border-b border-line bg-bg text-xs font-medium text-ink-muted' },
                    el(
                        'tr',
                        {},
                        el('th', { scope: 'col', class: 'px-4 py-2.5 lg:pl-8' }, 'Nama siswa'),
                        el('th', { scope: 'col', class: 'px-4 py-2.5 w-32' }, 'Periode'),
                        el('th', { scope: 'col', class: 'px-4 py-2.5 w-32 text-right' }, 'Nominal'),
                        showRemaining ? el('th', { scope: 'col', class: 'px-4 py-2.5 w-32 text-right' }, 'Sisa') : null,
                        el('th', { scope: 'col', class: 'px-4 py-2.5 w-40' }, 'Jatuh tempo'),
                        el('th', { scope: 'col', class: 'px-4 py-2.5 w-36' }, 'Status'),
                        isCashier ? el('th', { scope: 'col', class: 'px-4 py-2.5 w-28 text-right lg:pr-8' }, 'Aksi') : null,
                    ),
                ),
                el(
                    'tbody',
                    { class: 'divide-y divide-line' },
                    ...filtered.map((inv) => {
                        const overdue = isOverdue(inv.due_date, inv.status);
                        const studentName = inv.enrollment?.student?.name ?? 'Siswa';
                        const feeLabel = inv.fee_type?.name ?? state.feeTypesById.get(inv.fee_type_id);
                        const classroomLabel = inv.enrollment?.classroom?.name;

                        return el(
                            'tr',
                            { class: 'hover:bg-bg/70 transition-colors' },
                            el(
                                'td',
                                { class: 'max-w-xs px-4 py-3 lg:pl-8' },
                                el('p', { class: 'font-medium text-ink break-words' }, studentName),
                                feeLabel || classroomLabel
                                    ? el(
                                          'p',
                                          { class: 'mt-0.5 text-xs text-ink-muted' },
                                          [feeLabel, classroomLabel].filter(Boolean).join(' · '),
                                      )
                                    : null,
                            ),
                            el('td', { class: 'px-4 py-3 text-ink-muted tabular-nums' }, formatPeriode(inv.period)),
                            el('td', { class: 'px-4 py-3 text-right font-medium text-ink tabular-nums' }, formatRupiah(inv.amount)),
                            showRemaining
                                ? el(
                                      'td',
                                      { class: 'px-4 py-3 text-right font-semibold text-ink tabular-nums' },
                                      formatRupiah(inv.remaining ?? inv.amount),
                                  )
                                : null,
                            el(
                                'td',
                                { class: `px-4 py-3 tabular-nums ${overdue ? 'font-medium text-danger' : 'text-ink-muted'}` },
                                el(
                                    'span',
                                    { class: 'inline-flex items-center gap-1 whitespace-nowrap' },
                                    overdue ? createIcon('alert-circle', 'size-3.5 shrink-0') : null,
                                    formatTanggal(inv.due_date),
                                ),
                                overdue ? el('span', { class: 'block text-xs font-medium text-danger' }, 'Lewat jatuh tempo') : null,
                            ),
                            el('td', { class: 'px-4 py-3' }, createBadge(inv.status)),
                            isCashier
                                ? el(
                                      'td',
                                      { class: 'px-4 py-3 text-right lg:pr-8' },
                                      inv.status === 'paid'
                                          ? el('span', { class: 'text-xs text-ink-muted' }, '—')
                                          : el(
                                                'button',
                                                {
                                                    type: 'button',
                                                    class: 'inline-flex min-h-9 items-center rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink hover:border-accent hover:text-accent cursor-pointer',
                                                    onClick: (event) => openPayDrawer(inv, event.currentTarget),
                                                },
                                                'Bayar',
                                            ),
                                  )
                                : null,
                        );
                    }),
                ),
            ),
        );

        tableRegion.replaceChildren(table);
    };

    const loadInvoices = async () => {
        tableRegion.replaceChildren(createSkeletonRows(6));
        paginationRegion.replaceChildren();

        const endpoint = state.filter === 'all' ? 'invoices' : 'invoices/outstanding';
        try {
            const data = await api('GET', `${endpoint}?page=${state.page}`);
            state.paginator = data;
            state.rows = data.data ?? [];
            renderTable();
            renderPagination(paginationRegion, data, (nextPage) => {
                state.page = nextPage;
                loadInvoices();
            });
        } catch (error) {
            tableRegion.replaceChildren(
                createEmptyState(
                    'Gagal memuat daftar tagihan',
                    error.message || 'Terjadi kesalahan saat menghubungi server.',
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'inline-flex min-h-9 items-center rounded-control border border-line bg-surface px-3 text-sm font-medium text-ink hover:bg-surface-subtle cursor-pointer',
                            onClick: loadInvoices,
                        },
                        'Coba lagi',
                    ),
                ),
            );
        }
    };

    chipsContainer?.querySelectorAll('button[data-filter]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextFilter = btn.dataset.filter;
            const prevEndpoint = state.filter === 'all' ? 'invoices' : 'invoices/outstanding';
            const nextEndpoint = nextFilter === 'all' ? 'invoices' : 'invoices/outstanding';
            state.filter = nextFilter;
            updateChipStyles();
            if (prevEndpoint !== nextEndpoint) {
                state.page = 1;
                loadInvoices();
            } else {
                renderTable();
            }
        });
    });

    searchInput?.addEventListener('input', () => {
        state.query = searchInput.value.trim();
        renderTable();
    });

    payAmountInput?.addEventListener('input', () => {
        payAmountInput.value = formatRupiahInput(payAmountInput.value);
        setFieldError(payForm, 'amount', '');
    });

    payFillBtn?.addEventListener('click', () => {
        payAmountInput.value = formatRupiahInput(String(activeRemaining));
        setFieldError(payForm, 'amount', '');
        payAmountInput.focus();
    });

    payForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!activeInvoice) {
            return;
        }
        clearFormErrors(payForm);
        payAlert.hidden = true;

        const amount = parseRupiahDigits(payAmountInput.value);
        const method = payForm.elements.method.value;

        if (amount <= 0) {
            setFieldError(payForm, 'amount', 'Nominal pembayaran harus lebih dari Rp0.');
            payAmountInput.focus();
            return;
        }

        if (amount > activeRemaining) {
            setFieldError(
                payForm,
                'amount',
                `Nominal melebihi sisa tagihan (${formatRupiah(activeRemaining)}).`,
            );
            payAmountInput.focus();
            return;
        }

        paySubmitBtn.disabled = true;
        paySubmitBtn.textContent = 'Menyimpan…';

        try {
            const payment = await api('POST', `invoices/${activeInvoice.id}/payments`, { amount, method });
            const remainingAfter = Math.max(0, activeRemaining - amount);

            saveSessionReceipt({
                payment_id: payment.id,
                receipt_number: payment.receipt_number,
                paid_at: payment.paid_at,
                amount: Number(payment.amount),
                method: payment.method,
                remaining_after: remainingAfter,
                received_by_name: user.name,
                student_name: activeInvoice.enrollment?.student?.name ?? 'Siswa',
                student_nis: activeInvoice.enrollment?.student?.nis ?? '–',
                fee_type_name:
                    activeInvoice.fee_type?.name ??
                    state.feeTypesById.get(activeInvoice.fee_type_id) ??
                    'Tagihan',
                period: activeInvoice.period,
                voided_at: null,
                void_reason: null,
            });

            closeDialog(payDrawer);
            renderSessionPayments();
            showToast(`Pembayaran tersimpan. Nomor kuitansi: ${payment.receipt_number}.`);
            await loadInvoices();
        } catch (error) {
            if (error.status === 422 && error.errors?.amount) {
                setFieldError(payForm, 'amount', error.errors.amount[0]);
                payAmountInput.focus();
            } else {
                payAlertText.textContent = error.message || 'Gagal mencatat pembayaran.';
                payAlert.hidden = false;
            }
        } finally {
            paySubmitBtn.disabled = false;
            paySubmitBtn.textContent = 'Simpan pembayaran';
        }
    });

    voidForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!activeVoidSnapshot) {
            return;
        }
        clearFormErrors(voidForm);
        voidAlert.hidden = true;

        const reason = voidReasonInput.value.trim();
        if (!reason) {
            setFieldError(voidForm, 'reason', 'Alasan pembatalan wajib diisi.');
            voidReasonInput.focus();
            return;
        }

        voidSubmitBtn.disabled = true;
        voidSubmitBtn.textContent = 'Membatalkan…';

        try {
            const updated = await api('POST', `payments/${activeVoidSnapshot.payment_id}/void`, { reason });
            updateSessionReceipt(activeVoidSnapshot.payment_id, {
                voided_at: updated.voided_at ?? new Date().toISOString(),
                void_reason: updated.void_reason ?? reason,
            });
            closeDialog(voidDialog);
            renderSessionPayments();
            showToast(`Pembayaran ${activeVoidSnapshot.receipt_number} dibatalkan.`);
            await loadInvoices();
        } catch (error) {
            if (error.status === 422 && error.errors?.payment) {
                voidAlertText.textContent = 'Pembayaran ini sudah dibatalkan sebelumnya.';
                voidAlert.hidden = false;
                updateSessionReceipt(activeVoidSnapshot.payment_id, {
                    voided_at: activeVoidSnapshot.voided_at ?? new Date().toISOString(),
                    void_reason: activeVoidSnapshot.void_reason ?? 'Sudah dibatalkan',
                });
                renderSessionPayments();
            } else if (error.status === 422 && error.errors?.reason) {
                setFieldError(voidForm, 'reason', error.errors.reason[0]);
            } else {
                voidAlertText.textContent = error.message || 'Gagal membatalkan pembayaran.';
                voidAlert.hidden = false;
            }
        } finally {
            voidSubmitBtn.disabled = false;
            voidSubmitBtn.textContent = 'Batalkan pembayaran';
        }
    });

    await loadFeeTypes();
    renderSessionPayments();
    await loadInvoices();
}
