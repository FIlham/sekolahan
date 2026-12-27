import { api } from '../lib/api.js';
import { ROLE_HOME, fetchMe } from '../lib/auth.js';
import { formatPeriode, formatRupiah, formatTanggal } from '../lib/format.js';
import {
    clearFormErrors,
    closeDialog,
    findSessionReceipt,
    openDialog,
    setFieldError,
    showToast,
    updateSessionReceipt,
} from '../lib/ui.js';

export async function initKuitansiPage() {
    const authGate = document.getElementById('kuitansi-auth-gate');
    const wrapper = document.getElementById('kuitansi-wrapper');
    const missingBox = document.getElementById('kuitansi-missing');
    const sheet = document.getElementById('kuitansi-sheet');
    const printBtn = document.getElementById('btn-kuitansi-print');
    const voidBtn = document.getElementById('btn-kuitansi-void');
    const voidStamp = document.getElementById('kuitansi-void-stamp');
    const voidInfo = document.getElementById('kw-void-info');

    const voidDialog = document.getElementById('dialog-kw-void');
    const voidForm = document.getElementById('form-kw-void');
    const voidReasonInput = document.getElementById('kw-void-reason-input');
    const voidAlert = document.getElementById('kw-void-alert');
    const voidAlertText = document.getElementById('kw-void-alert-text');
    const voidSubmitBtn = document.getElementById('btn-submit-kw-void');

    const user = await fetchMe();
    if (!user) {
        window.location.href = '/login';
        return;
    }
    if (!['bendahara', 'admin'].includes(user.role)) {
        window.location.href = ROLE_HOME[user.role] ?? '/login';
        return;
    }

    authGate.hidden = true;
    wrapper.hidden = false;

    const receiptNumber = wrapper.dataset.receipt;
    let snapshot = findSessionReceipt(receiptNumber);

    const render = () => {
        if (!snapshot) {
            sheet.hidden = true;
            printBtn.hidden = true;
            voidBtn.hidden = true;
            missingBox.hidden = false;
            return;
        }

        missingBox.hidden = true;
        sheet.hidden = false;
        printBtn.hidden = false;

        document.getElementById('kw-number').textContent = snapshot.receipt_number;
        document.getElementById('kw-date').textContent = `Tanggal: ${formatTanggal(snapshot.paid_at)}`;
        document.getElementById('kw-student-name').textContent = snapshot.student_name ?? '–';
        document.getElementById('kw-student-nis').textContent = snapshot.student_nis ?? '–';
        document.getElementById('kw-method').textContent = snapshot.method === 'transfer' ? 'Transfer' : 'Tunai';
        document.getElementById('kw-period').textContent = formatPeriode(snapshot.period);
        document.getElementById('kw-fee-type').textContent = snapshot.fee_type_name ?? 'Tagihan';
        document.getElementById('kw-amount-row').textContent = formatRupiah(snapshot.amount);
        document.getElementById('kw-total').textContent = formatRupiah(snapshot.amount);
        document.getElementById('kw-remaining').textContent = formatRupiah(snapshot.remaining_after ?? 0);
        document.getElementById('kw-receiver').textContent = snapshot.received_by_name ?? user.name;

        const isVoided = Boolean(snapshot.voided_at);
        voidStamp.hidden = !isVoided;
        voidInfo.hidden = !isVoided;
        voidBtn.hidden = isVoided;

        if (isVoided) {
            document.getElementById('kw-void-date').textContent = `Tanggal batal: ${formatTanggal(snapshot.voided_at)}`;
            document.getElementById('kw-void-reason').textContent = `Alasan: ${snapshot.void_reason || '–'}`;
        }
    };

    printBtn?.addEventListener('click', () => window.print());

    voidBtn?.addEventListener('click', () => {
        voidForm.reset();
        clearFormErrors(voidForm);
        voidAlert.hidden = true;
        openDialog(voidDialog, voidBtn);
        voidReasonInput.focus();
    });

    voidForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!snapshot) {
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
            const updated = await api('POST', `payments/${snapshot.payment_id}/void`, { reason });
            const patch = {
                voided_at: updated.voided_at ?? new Date().toISOString(),
                void_reason: updated.void_reason ?? reason,
            };
            updateSessionReceipt(snapshot.payment_id, patch);
            snapshot = { ...snapshot, ...patch };
            closeDialog(voidDialog);
            render();
            showToast(`Kuitansi ${snapshot.receipt_number} ditandai DIBATALKAN.`);
        } catch (error) {
            if (error.status === 422 && error.errors?.payment) {
                const patch = {
                    voided_at: snapshot.voided_at ?? new Date().toISOString(),
                    void_reason: snapshot.void_reason ?? 'Sudah dibatalkan',
                };
                updateSessionReceipt(snapshot.payment_id, patch);
                snapshot = { ...snapshot, ...patch };
                closeDialog(voidDialog);
                render();
                showToast('Pembayaran ini sudah dibatalkan sebelumnya.', 'error');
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

    render();
}
