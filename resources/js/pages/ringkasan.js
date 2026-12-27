import { api } from '../lib/api.js';
import { formatRupiah, formatTanggal, hariIniISO } from '../lib/format.js';
import { createIcon, el } from '../lib/ui.js';

export async function initRingkasanPage(user) {
    const subtitle = document.getElementById('ringkasan-subtitle');
    if (subtitle) {
        subtitle.textContent = `Data per ${formatTanggal(hariIniISO())}.`;
    }

    const presensiQuick = document.getElementById('link-presensi-quick');
    if (presensiQuick && user.role === 'admin') {
        presensiQuick.hidden = false;
    }

    const activeEl = document.getElementById('metric-active-students');
    const attendanceEl = document.getElementById('metric-attendance');
    const outstandingEl = document.getElementById('metric-outstanding');
    const receivedEl = document.getElementById('metric-received');
    const errorBox = document.getElementById('ringkasan-error');
    const errorText = document.getElementById('ringkasan-error-text');

    try {
        const data = await api('GET', 'dashboard');

        activeEl.textContent = Number(data.active_students ?? 0).toLocaleString('id-ID');
        outstandingEl.textContent = formatRupiah(data.outstanding ?? 0);
        receivedEl.textContent = formatRupiah(data.received_this_month ?? 0);

        const todayMap = data.attendance_today ?? {};
        const totalRecorded = Object.values(todayMap).reduce((sum, n) => sum + Number(n || 0), 0);

        if (totalRecorded === 0) {
            attendanceEl.replaceChildren(
                el(
                    'div',
                    { class: 'flex items-center gap-2 text-base font-semibold text-warning' },
                    createIcon('clock', 'size-5 shrink-0'),
                    'Presensi belum diisi',
                ),
                el('p', { class: 'mt-1.5 text-sm text-ink-muted' }, 'Belum ada catatan presensi untuk hari ini.'),
            );
        } else {
            const rows = [
                { key: 'hadir', label: 'Hadir', cls: 'text-ink' },
                { key: 'sakit', label: 'Sakit', cls: 'text-warning' },
                { key: 'izin', label: 'Izin', cls: 'text-warning' },
                { key: 'alpa', label: 'Alpa', cls: 'text-danger' },
            ];

            attendanceEl.replaceChildren(
                el(
                    'p',
                    { class: 'text-metric leading-[1.2] font-bold tracking-tight text-ink tabular-nums' },
                    totalRecorded.toLocaleString('id-ID'),
                ),
                el(
                    'dl',
                    { class: 'mt-2 flex flex-wrap gap-x-3 gap-y-1 text-sm tabular-nums' },
                    ...rows.map((row) =>
                        el(
                            'div',
                            { class: 'inline-flex items-center gap-1' },
                            el('dt', { class: 'text-ink-muted' }, row.label),
                            el('dd', { class: `font-bold ${row.cls}` }, String(Number(todayMap[row.key] ?? 0))),
                        ),
                    ),
                ),
            );
        }
    } catch {
        if (errorText) {
            errorText.textContent = 'Gagal memuat ringkasan. Periksa internet, lalu coba muat ulang halaman.';
        }
        if (errorBox) {
            errorBox.hidden = false;
        }
        activeEl.textContent = '–';
        outstandingEl.textContent = '–';
        receivedEl.textContent = '–';
        attendanceEl.textContent = '–';
    }
}
