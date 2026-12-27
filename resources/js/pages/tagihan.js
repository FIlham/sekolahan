import { api } from '../lib/api.js';
import {
    formatJam,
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
    resolveInvoiceBadgeStatus,
    saveSessionReceipt,
    setFieldError,
    showPersistentBanner,
    showToast,
    updateSessionReceipt,
} from '../lib/ui.js';

function getRemaining(inv) {
    if (inv.status === 'paid') {
        return 0;
    }
    if (typeof inv.remaining === 'number') {
        return Math.max(0, inv.remaining);
    }
    return Math.max(0, Number(inv.amount || 0) - Number(inv.paid_amount || 0));
}

export async function initTagihanPage(user) {
    const isCashier = ['admin', 'bendahara'].includes(user.role);
    const createBtn = document.getElementById('btn-go-create-invoice');
    if (isCashier && createBtn) {
        createBtn.hidden = false;
    }

    const statusBanner = document.getElementById('tagihan-status-banner');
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
                ? 'min-h-12 rounded-control border border-accent bg-accent-bg px-3.5 text-base font-semibold text-accent lg:min-h-10 lg:text-sm cursor-pointer'
                : 'min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer';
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
                    { class: 'flex flex-col justify-between gap-3 px-4 py-4 sm:flex-row sm:items-center lg:px-8' },
                    el(
                        'div',
                        { class: 'min-w-0' },
                        el(
                            'div',
                            { class: 'flex flex-wrap items-center gap-2' },
                            el('span', { class: 'text-base font-semibold text-ink tabular-nums lg:text-sm' }, item.receipt_number),
                            item.voided_at ? createBadge('voided') : createBadge('paid', 'Tercatat'),
                        ),
                        el(
                            'p',
                            { class: 'mt-1 text-sm text-ink-muted tabular-nums' },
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
                                class: 'inline-flex min-h-12 items-center gap-1.5 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm',
                            },
                            createIcon('printer', 'size-4'),
                            'Kuitansi A5',
                        ),
                        item.voided_at
                            ? null
                            : el(
                                  'button',
                                  {
                                      type: 'button',
                                      class: 'inline-flex min-h-12 items-center gap-1.5 rounded-control border border-danger bg-surface px-3.5 text-base font-semibold text-danger hover:bg-danger-bg lg:min-h-10 lg:text-sm cursor-pointer',
                                      onClick: (event) => openVoidDialog(item, event.currentTarget),
                                  },
                                  'Batalkan pembayaran',
                              ),
                    ),
                ),
            ),
        );
    };

    const resolveRemainingForInvoice = async (invoice) => {
        if (typeof invoice.remaining === 'number') {
            return { remaining: Math.max(0, invoice.remaining), exact: true };
        }
        if (invoice.status === 'unpaid') {
            return { remaining: Number(invoice.amount || 0), exact: true };
        }
        if (invoice.status === 'paid') {
            return { remaining: 0, exact: true };
        }

        try {
            let page = 1;
            const maxPages = 5;
            while (page <= maxPages) {
                const res = await api('GET', `invoices/outstanding?page=${page}`);
                const found = (res.data ?? []).find((item) => item.id === invoice.id);
                if (found && typeof found.remaining === 'number') {
                    return { remaining: Math.max(0, found.remaining), exact: true };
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
            filterNote.textContent = `Penyaringan "${state.query || 'Lewat jatuh tempo'}" berlaku pada halaman ${state.paginator.current_page} dari ${state.paginator.last_page}.`;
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
                                  class: 'inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-4 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer',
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
                                    class: 'inline-flex min-h-12 items-center rounded-control bg-accent px-4 text-base font-semibold text-white hover:bg-accent-hover lg:min-h-10 lg:text-sm',
                                },
                                'Buat tagihan pertama',
                            )
                          : null,
                ),
            );
            return;
        }

        const showRemaining = state.filter !== 'all';

        // Baris bertumpuk untuk HP (< lg), tanpa geser ke samping
        const mobileList = el(
            'ul',
            { class: 'divide-y divide-line lg:hidden', 'aria-label': 'Daftar tagihan' },
            ...filtered.map((inv) => {
                const overdue = isOverdue(inv.due_date, inv.status);
                const studentName = inv.enrollment?.student?.name ?? 'Siswa';
                const feeLabel = inv.fee_type?.name ?? state.feeTypesById.get(inv.fee_type_id);
                const classroomLabel = inv.enrollment?.classroom?.name;
                const badgeStatus = resolveInvoiceBadgeStatus(inv, isOverdue);
                const remaining = getRemaining(inv);

                return el(
                    'li',
                    { class: 'px-4 py-4' },
                    el(
                        'div',
                        { class: 'flex items-start justify-between gap-3' },
                        el(
                            'div',
                            { class: 'min-w-0 grow' },
                            el('p', { class: 'text-base leading-snug font-semibold text-ink break-words' }, studentName),
                            el(
                                'p',
                                { class: 'mt-0.5 text-sm text-ink-muted tabular-nums' },
                                [feeLabel, formatPeriode(inv.period), classroomLabel].filter(Boolean).join(' · '),
                            ),
                            el(
                                'p',
                                { class: `mt-1 text-sm tabular-nums ${overdue ? 'font-semibold text-danger' : 'text-ink-muted'}` },
                                `Jatuh tempo ${formatTanggal(inv.due_date)}`,
                            ),
                        ),
                        el(
                            'div',
                            { class: 'shrink-0 text-right tabular-nums' },
                            el('p', { class: 'text-base font-bold text-ink' }, formatRupiah(inv.status === 'paid' ? inv.amount : remaining)),
                            inv.status === 'partial'
                                ? el('p', { class: 'text-sm text-ink-muted' }, `dari ${formatRupiah(inv.amount)}`)
                                : null,
                        ),
                    ),
                    el(
                        'div',
                        { class: 'mt-3 flex flex-wrap items-center justify-between gap-2' },
                        createBadge(badgeStatus),
                        isCashier && inv.status !== 'paid'
                            ? el(
                                  'button',
                                  {
                                      type: 'button',
                                      class: 'inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-4 text-base font-semibold text-ink hover:bg-surface-subtle cursor-pointer',
                                      onClick: (event) => openPayDrawer(inv, event.currentTarget),
                                  },
                                  'Catat bayar',
                              )
                            : null,
                    ),
                );
            }),
        );

        // Tabel body-dense khusus desktop (>= lg)
        const desktopTable = el(
            'div',
            { class: 'hidden overflow-x-auto lg:block', tabindex: '0', 'aria-label': 'Tabel daftar tagihan' },
            el(
                'table',
                { class: 'w-full border-collapse text-left text-sm leading-[1.45] tabular-nums' },
                el(
                    'thead',
                    { class: 'border-b border-line bg-bg text-sm font-medium text-ink-muted' },
                    el(
                        'tr',
                        {},
                        el('th', { scope: 'col', class: 'py-3 pr-4 pl-8' }, 'Nama siswa'),
                        el('th', { scope: 'col', class: 'w-32 px-4 py-3' }, 'Periode'),
                        el('th', { scope: 'col', class: 'w-36 px-4 py-3 text-right' }, 'Nominal'),
                        showRemaining ? el('th', { scope: 'col', class: 'w-36 px-4 py-3 text-right' }, 'Sisa') : null,
                        el('th', { scope: 'col', class: 'w-40 px-4 py-3' }, 'Jatuh tempo'),
                        el('th', { scope: 'col', class: 'w-48 px-4 py-3' }, 'Status'),
                        isCashier ? el('th', { scope: 'col', class: 'w-36 py-3 pr-8 pl-4 text-right' }, 'Aksi') : null,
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
                        const badgeStatus = resolveInvoiceBadgeStatus(inv, isOverdue);

                        return el(
                            'tr',
                            { class: 'hover:bg-bg/70 transition-colors' },
                            el(
                                'td',
                                { class: 'max-w-xs py-3 pr-4 pl-8' },
                                el('p', { class: 'font-semibold text-ink break-words' }, studentName),
                                feeLabel || classroomLabel
                                    ? el(
                                          'p',
                                          { class: 'mt-0.5 text-sm font-normal text-ink-muted' },
                                          [feeLabel, classroomLabel].filter(Boolean).join(' · '),
                                      )
                                    : null,
                            ),
                            el('td', { class: 'px-4 py-3 text-ink-muted' }, formatPeriode(inv.period)),
                            el('td', { class: 'px-4 py-3 text-right font-medium text-ink' }, formatRupiah(inv.amount)),
                            showRemaining
                                ? el(
                                      'td',
                                      { class: 'px-4 py-3 text-right font-semibold text-ink' },
                                      formatRupiah(getRemaining(inv)),
                                  )
                                : null,
                            el(
                                'td',
                                { class: `px-4 py-3 ${overdue ? 'font-semibold text-danger' : 'text-ink-muted'}` },
                                formatTanggal(inv.due_date),
                            ),
                            el('td', { class: 'px-4 py-3' }, createBadge(badgeStatus)),
                            isCashier
                                ? el(
                                      'td',
                                      { class: 'py-3 pr-8 pl-4 text-right' },
                                      inv.status === 'paid'
                                          ? el('span', { class: 'text-sm text-ink-muted' }, '—')
                                          : el(
                                                'button',
                                                {
                                                    type: 'button',
                                                    class: 'inline-flex min-h-10 items-center rounded-control border border-line-strong bg-surface px-3 text-sm font-semibold text-ink hover:bg-surface-subtle cursor-pointer',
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

        tableRegion.replaceChildren(mobileList, desktopTable);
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
                    error.message || 'Gagal memuat. Periksa internet, lalu coba lagi.',
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-4 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer',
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
                `Nominal melebihi sisa tagihan (${formatRupiah(activeRemaining)}). Kurangi nominal lalu simpan lagi.`,
            );
            payAmountInput.focus();
            return;
        }

        paySubmitBtn.disabled = true;
        paySubmitBtn.textContent = 'Menyimpan…';

        try {
            const payment = await api('POST', `invoices/${activeInvoice.id}/payments`, { amount, method });
            const remainingAfter = Math.max(0, activeRemaining - amount);
            const studentName = activeInvoice.enrollment?.student?.name ?? 'Siswa';

            saveSessionReceipt({
                payment_id: payment.id,
                receipt_number: payment.receipt_number,
                paid_at: payment.paid_at,
                amount: Number(payment.amount),
                method: payment.method,
                remaining_after: remainingAfter,
                received_by_name: user.name,
                student_name: studentName,
                student_nis: activeInvoice.enrollment?.student?.nis ?? '–',
                fee_type_name:
                    activeInvoice.fee_type?.name ??
                    state.feeTypesById.get(activeInvoice.fee_type_id) ??
                    'Tagihan',
                period: activeInvoice.period,
                voided_at: null,
                void_reason: null,
            });

            const savedAt = formatJam(new Date());
            closeDialog(payDrawer);
            renderSessionPayments();
            showPersistentBanner(
                statusBanner,
                `Pembayaran tersimpan pukul ${savedAt}`,
                `${studentName} · ${formatRupiah(amount)} · No. kuitansi ${payment.receipt_number}.`,
                'success',
            );
            showToast(`Pembayaran tersimpan (${payment.receipt_number}).`);
            await loadInvoices();
            statusBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (error) {
            if (error.status === 422 && error.errors?.amount) {
                setFieldError(payForm, 'amount', error.errors.amount[0]);
                payAmountInput.focus();
            } else {
                payAlertText.textContent = 'Gagal menyimpan. Periksa internet, lalu coba lagi. Isian Anda belum hilang.';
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
            const voidedAt = formatJam(new Date());
            closeDialog(voidDialog);
            renderSessionPayments();
            showPersistentBanner(
                statusBanner,
                `Pembayaran ${activeVoidSnapshot.receipt_number} dibatalkan pukul ${voidedAt}`,
                `Alasan: ${reason}. Sisa tagihan siswa sudah diperbarui.`,
                'warning',
            );
            showToast(`Pembayaran ${activeVoidSnapshot.receipt_number} dibatalkan.`);
            await loadInvoices();
            statusBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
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
                voidAlertText.textContent = 'Gagal membatalkan. Periksa internet, lalu coba lagi.';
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
