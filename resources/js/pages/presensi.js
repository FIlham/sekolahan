import { api } from '../lib/api.js';
import { formatJam, formatTanggal, hariIniISO } from '../lib/format.js';
import {
    closeDialog,
    createEmptyState,
    createIcon,
    createSkeletonRows,
    el,
    openDialog,
    showPersistentBanner,
    showToast,
} from '../lib/ui.js';

const STATUS_OPTIONS = [
    {
        value: 'hadir',
        label: 'Hadir',
        selectedClass: 'bg-selected text-ink border border-line-strong font-semibold',
        summaryClass: 'text-ink',
    },
    {
        value: 'sakit',
        label: 'Sakit',
        selectedClass: 'bg-warning-bg text-warning border-2 border-warning font-semibold',
        summaryClass: 'text-warning',
    },
    {
        value: 'izin',
        label: 'Izin',
        selectedClass: 'bg-warning-bg text-warning border-2 border-warning font-semibold',
        summaryClass: 'text-warning',
    },
    {
        value: 'alpa',
        label: 'Alpa',
        selectedClass: 'bg-danger-bg text-danger border-2 border-danger font-semibold',
        summaryClass: 'text-danger',
    },
];

const UNSELECTED_CLASS = 'bg-surface text-ink border border-line-strong font-medium hover:bg-surface-subtle';

export async function initPresensiPage() {
    const classSelect = document.getElementById('presensi-classroom');
    const dateInput = document.getElementById('presensi-date');
    const searchInput = document.getElementById('presensi-search');
    const savedBanner = document.getElementById('presensi-saved-banner');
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
    let searchQuery = '';
    let editingNoteIndex = null;
    let isExistingSession = false;

    const hideError = () => {
        errorBanner.hidden = true;
    };

    const hideSaved = () => {
        if (savedBanner) {
            savedBanner.hidden = true;
            savedBanner.replaceChildren();
        }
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
                    el('strong', { class: `font-bold ${opt.summaryClass}` }, String(counts[opt.value])),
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

        const visibleRecords = records
            .map((record, index) => ({ record, index }))
            .filter(({ record }) => record.student.name.toLocaleLowerCase('id').includes(searchQuery));

        const list = el(
            'ul',
            { class: 'divide-y divide-line', 'aria-label': 'Daftar presensi siswa' },
            ...(visibleRecords.length
                ? visibleRecords.map(({ record, index }) => {
                const noteLine = record.note
                    ? el(
                          'p',
                          { class: 'mt-1.5 flex items-start gap-1.5 text-sm text-ink-muted break-words' },
                          createIcon('file-text', 'mt-0.5 size-4 shrink-0'),
                          record.note,
                      )
                    : null;

                const noteButton = record.editable
                    ? el(
                          'button',
                          {
                              type: 'button',
                              class: 'inline-flex min-h-12 shrink-0 items-center gap-1.5 rounded-control border border-line-strong bg-surface px-3 text-sm font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 cursor-pointer',
                              onClick: (event) => openNoteModal(index, event.currentTarget),
                          },
                          createIcon('file-text', 'size-4 shrink-0'),
                          record.note ? 'Ubah catatan' : 'Catatan',
                      )
                    : el(
                          'span',
                          { class: 'shrink-0 rounded-control border border-line bg-bg px-2.5 py-1 text-sm font-medium text-ink-muted' },
                          'Pindah',
                      );

                const statusControls = record.editable
                    ? el(
                          'div',
                          {
                              class: 'attendance-options-grid mt-3',
                              role: 'group',
                              'aria-label': `Status presensi ${record.student.name}`,
                          },
                          ...STATUS_OPTIONS.map((opt) => {
                              const isSelected = record.status === opt.value;
                              return el(
                                  'button',
                                  {
                                      type: 'button',
                                      'aria-pressed': String(isSelected),
                                      class: `flex min-h-12 items-center justify-center rounded-control px-2 py-2 text-base leading-tight text-center transition-colors cursor-pointer ${
                                          isSelected ? opt.selectedClass : UNSELECTED_CLASS
                                      }`,
                                      onClick: () => {
                                          records[index].status = opt.value;
                                          hideError();
                                          renderRows();
                                      },
                                  },
                                  opt.label,
                              );
                          }),
                      )
                    : el(
                          'p',
                          { class: 'mt-2 text-sm text-ink-muted' },
                          `Status tersimpan: ${STATUS_OPTIONS.find((o) => o.value === record.status)?.label ?? '–'}`,
                      );

                return el(
                    'li',
                    { class: 'px-4 py-4 lg:px-6' },
                    el(
                        'div',
                        { class: 'flex items-start justify-between gap-3' },
                        el(
                            'div',
                            { class: 'min-w-0 grow' },
                            el('p', { class: 'text-base leading-snug font-semibold text-ink break-words' }, record.student.name),
                            el('p', { class: 'mt-0.5 text-sm text-ink-muted tabular-nums' }, `NIS ${record.student.nis}`),
                            noteLine,
                        ),
                        noteButton,
                    ),
                    statusControls,
                );
                })
                : [
                      el(
                          'li',
                          { class: 'px-4 py-6 text-center text-base text-ink-muted lg:px-6 lg:text-sm' },
                          'Nama siswa tidak ditemukan.',
                      ),
                  ]),
        );

        listRegion.replaceChildren(list);
        renderSummary();
        saveBtn.textContent = isExistingSession ? 'Simpan perubahan presensi' : 'Simpan presensi';
        stickyBar.hidden = false;
    };

    const loadAttendance = async ({ keepSavedBanner = false } = {}) => {
        const classroomId = classSelect.value;
        const date = dateInput.value;

        hideError();
        if (!keepSavedBanner) {
            hideSaved();
        }
        modeBanner.hidden = true;
        stickyBar.hidden = true;
        records = [];
        isExistingSession = false;

        if (!classroomId || !date) {
            listRegion.replaceChildren();
            return;
        }

        listRegion.replaceChildren(createSkeletonRows(6));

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
                modeDetail.textContent = `Diisi pada ${formatTanggal(session.date)} oleh ${session.creator?.name ?? 'petugas'}. Perubahan akan memperbarui data yang ada.`;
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
                    error.message || 'Gagal memuat. Periksa internet, lalu coba lagi.',
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-4 text-base font-semibold text-ink hover:bg-surface-subtle cursor-pointer',
                            onClick: () => loadAttendance(),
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
            const savedAt = formatJam(new Date());
            const message = `Presensi tersimpan pukul ${savedAt}`;
            const detail = `${result.saved} siswa tercatat untuk tanggal ${formatTanggal(date)}.`;

            showPersistentBanner(savedBanner, message, detail, 'success');
            showToast(`${message} (${result.saved} siswa).`);
            await loadAttendance({ keepSavedBanner: true });
            savedBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } catch {
            // Biarkan seluruh pilihan guru tetap utuh agar tidak perlu mengisi ulang.
            showError('Gagal menyimpan. Periksa internet, lalu coba lagi. Pilihan Anda belum hilang.');
            errorBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = isExistingSession ? 'Simpan perubahan presensi' : 'Simpan presensi';
        }
    });

    classSelect?.addEventListener('change', () => loadAttendance());
    dateInput?.addEventListener('change', () => loadAttendance());
    searchInput?.addEventListener('input', () => {
        searchQuery = searchInput.value.trim().toLocaleLowerCase('id');
        renderRows();
    });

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
                error.message || 'Gagal memuat. Periksa internet, lalu coba lagi.',
            ),
        );
    }
}
