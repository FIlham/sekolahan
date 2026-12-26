import { openContextMenu } from '../components/context-menu.js';
import { api } from '../lib/api.js';
import { formatTanggal, hariIniISO } from '../lib/format.js';
import {
    closeDialog,
    createBadge,
    createEmptyState,
    createIcon,
    createSkeletonRows,
    el,
    openDialog,
    showToast,
} from '../lib/ui.js';

const STATUS_OPTIONS = [
    { value: 'hadir', label: 'Hadir', icon: 'check-circle', iconClass: 'text-success' },
    { value: 'sakit', label: 'Sakit', icon: 'clock', iconClass: 'text-warning' },
    { value: 'izin', label: 'Izin', icon: 'minus-circle', iconClass: 'text-accent' },
    { value: 'alpa', label: 'Alpa', icon: 'alert-circle', iconClass: 'text-danger' },
];

export async function initPresensiPage() {
    const classSelect = document.getElementById('presensi-classroom');
    const dateInput = document.getElementById('presensi-date');
    const modeBanner = document.getElementById('presensi-mode-banner');
    const modeDetail = document.getElementById('presensi-mode-detail');
    const errorBanner = document.getElementById('presensi-error-banner');
    const errorDetail = document.getElementById('presensi-error-detail');
    const listRegion = document.getElementById('presensi-list-region');
    const stickyBar = document.getElementById('presensi-sticky-bar');
    const summaryEl = document.getElementById('presensi-summary');
    const saveBtn = document.getElementById('btn-save-presensi');

    const noteDialog = document.getElementById('dialog-presensi-note');
    const noteStudentEl = document.getElementById('note-student-name');
    const noteForm = document.getElementById('form-presensi-note');
    const noteInput = document.getElementById('presensi-note-input');

    const today = hariIniISO();
    dateInput.value = today;
    dateInput.max = today;

    let records = [];
    let editingNoteIndex = null;
    let isExistingSession = false;

    const hideError = () => {
        errorBanner.hidden = true;
    };

    const showError = (message) => {
        errorDetail.textContent = message;
        errorBanner.hidden = false;
    };

    const renderSummary = () => {
        const counts = { hadir: 0, sakit: 0, izin: 0, alpa: 0 };
        records.forEach((rec) => {
            if (rec.status && counts[rec.status] !== undefined) {
                counts[rec.status] += 1;
            }
        });

        summaryEl.replaceChildren(
            ...STATUS_OPTIONS.map((opt) =>
                el(
                    'span',
                    { class: 'inline-flex items-center gap-1' },
                    el('span', { class: 'text-ink-muted' }, opt.label),
                    el('strong', { class: `font-semibold ${opt.iconClass}` }, String(counts[opt.value])),
                ),
            ),
        );
    };

    const openNoteModal = (index, trigger) => {
        const record = records[index];
        if (!record) {
            return;
        }
        editingNoteIndex = index;
        noteStudentEl.textContent = `${record.student.name} (${record.student.nis})`;
        noteInput.value = record.note ?? '';
        openDialog(noteDialog, trigger);
        noteInput.focus();
    };

    const renderRows = () => {
        if (!records.length) {
            stickyBar.hidden = true;
            listRegion.replaceChildren(
                createEmptyState(
                    'Belum ada siswa di kelas ini',
                    'Pastikan siswa sudah ditempatkan di kelas ini sebelum mengisi presensi.',
                ),
            );
            return;
        }

        const list = el(
            'ul',
            { class: 'divide-y divide-line', 'aria-label': 'Daftar presensi siswa' },
            ...records.map((record, index) => {
                const statusBadge = record.status
                    ? createBadge(record.status)
                    : el(
                          'span',
                          { class: 'inline-flex items-center gap-1 rounded-control border border-line bg-surface-subtle px-2 py-0.5 text-xs font-medium text-ink-muted' },
                          'Belum diisi',
                      );

                const noteLine = record.note
                    ? el(
                          'p',
                          { class: 'mt-1 flex items-center gap-1 text-xs text-ink-muted break-words' },
                          createIcon('file-text', 'size-3 shrink-0'),
                          record.note,
                      )
                    : null;

                const menuTrigger = record.editable
                    ? el(
                          'button',
                          {
                              type: 'button',
                              'aria-label': `Ubah presensi ${record.student.name}`,
                              'aria-haspopup': 'menu',
                              'aria-expanded': 'false',
                              class: 'inline-flex size-11 shrink-0 items-center justify-center rounded-control text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer',
                              onClick: (event) => {
                                  const trigger = event.currentTarget;
                                  openContextMenu({
                                      trigger,
                                      items: [
                                          ...STATUS_OPTIONS.map((opt) => ({
                                              role: 'menuitemradio',
                                              label: opt.label,
                                              icon: opt.icon,
                                              iconClass: opt.iconClass,
                                              checked: record.status === opt.value,
                                              onSelect: () => {
                                                  records[index].status = opt.value;
                                                  hideError();
                                                  renderRows();
                                              },
                                          })),
                                          { separator: true },
                                          {
                                              role: 'menuitem',
                                              label: record.note ? 'Ubah catatan' : 'Tambah catatan',
                                              icon: 'file-text',
                                              onSelect: () => openNoteModal(index, trigger),
                                          },
                                      ],
                                  });
                              },
                          },
                          createIcon('more-vertical', 'size-5'),
                      )
                    : el(
                          'span',
                          { class: 'shrink-0 px-2 text-xs text-ink-muted' },
                          'Pindah',
                      );

                return el(
                    'li',
                    {
                        class: 'flex items-center justify-between gap-2 px-4 py-3 lg:px-6',
                    },
                    el(
                        'div',
                        { class: 'min-w-0 grow' },
                        el('p', { class: 'text-sm font-medium text-ink break-words' }, record.student.name),
                        el('p', { class: 'mt-0.5 text-xs text-ink-muted tabular-nums' }, record.student.nis),
                        noteLine,
                    ),
                    el(
                        'div',
                        { class: 'flex shrink-0 items-center gap-1.5' },
                        statusBadge,
                        menuTrigger,
                    ),
                );
            }),
        );

        listRegion.replaceChildren(list);
        renderSummary();
        saveBtn.textContent = isExistingSession ? 'Simpan perubahan' : 'Simpan presensi';
        stickyBar.hidden = false;
    };

    const loadAttendance = async () => {
        const classroomId = classSelect.value;
        const date = dateInput.value;

        hideError();
        modeBanner.hidden = true;
        stickyBar.hidden = true;
        records = [];
        isExistingSession = false;

        if (!classroomId || !date) {
            listRegion.replaceChildren();
            return;
        }

        listRegion.replaceChildren(createSkeletonRows(8));

        try {
            const sessionList = await api(
                'GET',
                `classrooms/${classroomId}/attendance-sessions?date=${encodeURIComponent(date)}`,
            );
            const existing = sessionList.data?.[0];

            if (existing) {
                const session = await api('GET', `attendance-sessions/${existing.id}`);
                isExistingSession = true;
                records = (session.records ?? []).map((rec) => ({
                    enrollment_id: rec.enrollment_id,
                    student: rec.student,
                    status: rec.status ?? 'hadir',
                    note: rec.note ?? '',
                    editable: Boolean(rec.editable),
                }));
                modeDetail.textContent = `Presensi ${formatTanggal(session.date)} oleh ${session.creator?.name ?? 'petugas'}. Perubahan akan memperbarui catatan yang ada.`;
                modeBanner.hidden = false;
            } else {
                const enrollments = await api('GET', `classrooms/${classroomId}/enrollments`);
                records = (Array.isArray(enrollments) ? enrollments : []).map((row) => ({
                    enrollment_id: row.id,
                    student: row.student,
                    status: 'hadir',
                    note: '',
                    editable: true,
                }));
            }

            renderRows();
        } catch (error) {
            listRegion.replaceChildren(
                createEmptyState(
                    'Gagal memuat presensi',
                    error.message || 'Periksa koneksi Anda lalu coba lagi.',
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'inline-flex min-h-11 items-center rounded-control border border-line bg-surface px-4 text-sm font-medium text-ink hover:bg-surface-subtle cursor-pointer',
                            onClick: loadAttendance,
                        },
                        'Coba lagi',
                    ),
                ),
            );
        }
    };

    noteForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        if (editingNoteIndex !== null && records[editingNoteIndex]) {
            records[editingNoteIndex].note = noteInput.value.trim();
            renderRows();
        }
        closeDialog(noteDialog);
        editingNoteIndex = null;
    });

    saveBtn?.addEventListener('click', async () => {
        const classroomId = classSelect.value;
        const date = dateInput.value;
        const editableRecords = records.filter((rec) => rec.editable && rec.status);

        if (!classroomId || !date || !editableRecords.length) {
            return;
        }

        hideError();
        saveBtn.disabled = true;
        saveBtn.textContent = 'Menyimpan…';

        try {
            const payload = {
                date,
                records: editableRecords.map((rec) => ({
                    enrollment_id: rec.enrollment_id,
                    status: rec.status,
                    note: rec.note || null,
                })),
            };
            const result = await api('PUT', `classrooms/${classroomId}/attendance`, payload);
            showToast(`Presensi tersimpan untuk ${result.saved} siswa.`);
            await loadAttendance();
        } catch (error) {
            // Biarkan semua perubahan lokal tetap utuh agar guru bisa mencoba simpan ulang.
            showError(error.message || 'Koneksi terputus atau server menolak data. Pilihan Anda belum hilang, silakan coba simpan ulang.');
            errorBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = isExistingSession ? 'Simpan perubahan' : 'Simpan presensi';
        }
    });

    classSelect?.addEventListener('change', loadAttendance);
    dateInput?.addEventListener('change', loadAttendance);

    listRegion.replaceChildren(createSkeletonRows(6));

    try {
        const result = await api('GET', 'classrooms');
        const classrooms = result.data ?? [];

        if (!classrooms.length) {
            classSelect.replaceChildren(el('option', { value: '' }, 'Tidak ada kelas'));
            classSelect.disabled = true;
            listRegion.replaceChildren(
                createEmptyState(
                    'Belum ada kelas yang dapat diisi',
                    'Akun Anda belum ditetapkan sebagai wali kelas pada kelas mana pun.',
                ),
            );
            return;
        }

        classSelect.replaceChildren(
            ...classrooms.map((cls) =>
                el('option', { value: cls.id }, `${cls.name} · ${cls.academic_year?.name ?? ''}`),
            ),
        );

        await loadAttendance();
    } catch (error) {
        classSelect.replaceChildren(el('option', { value: '' }, 'Gagal memuat'));
        listRegion.replaceChildren(
            createEmptyState(
                'Gagal memuat daftar kelas',
                error.message || 'Terjadi kesalahan saat menghubungi server.',
            ),
        );
    }
}
