import { api } from '../lib/api.js';
import { formatPeriode, formatRupiah, formatTanggal, hariIniISO } from '../lib/format.js';
import { clearFormErrors, closeDialog, el, openDialog, setFieldError } from '../lib/ui.js';

export async function initTagihanBuatPage() {
    const form = document.getElementById('form-generate-invoices');
    const feeSelect = document.getElementById('gen-fee-type');
    const feeHint = document.getElementById('gen-fee-type-hint');
    const yearSelect = document.getElementById('gen-year');
    const periodInput = document.getElementById('gen-period');
    const periodHint = document.getElementById('gen-period-hint');
    const dueInput = document.getElementById('gen-due-date');

    const alertBox = document.getElementById('generate-alert');
    const alertText = document.getElementById('generate-alert-text');
    const resultBox = document.getElementById('generate-result');
    const resultTitle = document.getElementById('generate-result-title');
    const resultDesc = document.getElementById('generate-result-desc');

    const confirmDialog = document.getElementById('dialog-confirm-generate');
    const confirmSummary = document.getElementById('confirm-generate-summary');
    const confirmBtn = document.getElementById('btn-confirm-generate');
    const reviewBtn = document.getElementById('btn-review-generate');

    const today = hariIniISO();
    periodInput.value = today.slice(0, 7);
    dueInput.value = today;

    let feeTypes = [];
    let pendingPayload = null;

    const updateFeeHint = () => {
        const selected = feeTypes.find((ft) => String(ft.id) === feeSelect.value);
        if (!selected) {
            feeHint.hidden = true;
            periodHint.hidden = true;
            return;
        }
        feeHint.textContent = `Nominal dasar ${formatRupiah(selected.amount)} · ${selected.frequency === 'once' ? 'Sekali bayar' : 'Bulanan'}`;
        feeHint.hidden = false;
        if (selected.frequency === 'once') {
            periodHint.textContent = 'Jenis tagihan sekali bayar disimpan sebagai periode "once" di server.';
            periodHint.hidden = false;
        } else {
            periodHint.hidden = true;
        }
    };

    try {
        const [feeRes, yearRes] = await Promise.all([
            api('GET', 'fee-types'),
            api('GET', 'academic-years'),
        ]);

        feeTypes = Array.isArray(feeRes) ? feeRes : (feeRes.data ?? []);
        const years = yearRes.data ?? [];

        if (!feeTypes.length) {
            feeSelect.replaceChildren(el('option', { value: '' }, 'Belum ada jenis tagihan'));
            reviewBtn.disabled = true;
        } else {
            feeSelect.replaceChildren(
                ...feeTypes.map((ft) =>
                    el('option', { value: ft.id }, `${ft.name} — ${formatRupiah(ft.amount)}`),
                ),
            );
            updateFeeHint();
        }

        if (!years.length) {
            yearSelect.replaceChildren(el('option', { value: '' }, 'Belum ada tahun ajaran'));
            reviewBtn.disabled = true;
        } else {
            yearSelect.replaceChildren(
                ...years.map((y) =>
                    el('option', { value: y.id }, `${y.name}${y.is_active ? ' (aktif)' : ''}`),
                ),
            );
            const activeYear = years.find((y) => y.is_active) ?? years[0];
            if (activeYear) {
                yearSelect.value = String(activeYear.id);
            }
        }
    } catch (error) {
        alertText.textContent = error.message || 'Gagal memuat jenis tagihan atau tahun ajaran.';
        alertBox.hidden = false;
        reviewBtn.disabled = true;
    }

    feeSelect?.addEventListener('change', updateFeeHint);

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        clearFormErrors(form);
        alertBox.hidden = true;
        resultBox.hidden = true;

        const feeId = feeSelect.value;
        const yearId = yearSelect.value;
        const period = periodInput.value;
        const dueDate = dueInput.value;

        let valid = true;
        if (!feeId) {
            setFieldError(form, 'fee_type_id', 'Pilih jenis tagihan.');
            valid = false;
        }
        if (!yearId) {
            setFieldError(form, 'academic_year_id', 'Pilih tahun ajaran.');
            valid = false;
        }
        if (!period) {
            setFieldError(form, 'period', 'Periode wajib diisi.');
            valid = false;
        }
        if (!dueDate) {
            setFieldError(form, 'due_date', 'Tanggal jatuh tempo wajib diisi.');
            valid = false;
        }
        if (!valid) {
            form.querySelector('[aria-invalid="true"]')?.focus();
            return;
        }

        const fee = feeTypes.find((ft) => String(ft.id) === feeId);
        const yearLabel = yearSelect.options[yearSelect.selectedIndex]?.textContent ?? yearId;

        pendingPayload = {
            fee_type_id: Number(feeId),
            academic_year_id: Number(yearId),
            period,
            due_date: dueDate,
        };

        const summaryRow = (label, value) =>
            el(
                'div',
                { class: 'flex items-baseline justify-between gap-4' },
                el('dt', { class: 'text-ink-muted' }, label),
                el('dd', { class: 'font-medium text-ink text-right tabular-nums' }, value),
            );

        confirmSummary.replaceChildren(
            summaryRow('Jenis tagihan', fee ? `${fee.name} (${formatRupiah(fee.amount)})` : feeId),
            summaryRow('Tahun ajaran', yearLabel),
            summaryRow('Periode', fee?.frequency === 'once' ? 'Sekali bayar' : formatPeriode(period)),
            summaryRow('Jatuh tempo', formatTanggal(dueDate)),
        );

        openDialog(confirmDialog, reviewBtn);
    });

    confirmBtn?.addEventListener('click', async () => {
        if (!pendingPayload) {
            return;
        }

        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Memproses…';

        try {
            const res = await api('POST', 'invoices/generate', pendingPayload);
            const created = Number(res.created ?? 0);

            closeDialog(confirmDialog);

            if (created === 0) {
                resultBox.className = 'mt-5 rounded-panel border border-warning-border bg-warning-bg px-4 py-4 text-base text-warning lg:text-sm';
                resultTitle.textContent = '0 tagihan baru dibuat';
                resultDesc.textContent = 'Semua tagihan untuk jenis, tahun ajaran, dan periode ini sudah ada sebelumnya.';
            } else {
                resultBox.className = 'mt-5 rounded-panel border border-success-border bg-success-bg px-4 py-4 text-base text-success lg:text-sm';
                resultTitle.textContent = `${created} tagihan baru berhasil dibuat`;
                resultDesc.textContent = 'Tagihan sudah tersedia di halaman Daftar tagihan.';
            }
            resultBox.hidden = false;
            resultBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch (error) {
            closeDialog(confirmDialog);
            if (error.status === 422 && error.errors) {
                Object.entries(error.errors).forEach(([field, msgs]) => {
                    setFieldError(form, field, msgs[0]);
                });
            } else {
                alertText.textContent = 'Gagal membuat tagihan. Periksa internet, lalu coba lagi.';
                alertBox.hidden = false;
            }
        } finally {
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Ya, buat tagihan';
        }
    });
}
