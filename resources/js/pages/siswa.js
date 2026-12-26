import { api } from '../lib/api.js';
import { debounce } from '../lib/format.js';
import {
    clearFormErrors,
    closeDialog,
    createBadge,
    createEmptyState,
    createSkeletonRows,
    el,
    openDialog,
    renderPagination,
    setFieldError,
    showToast,
} from '../lib/ui.js';

export async function initSiswaPage(user) {
    const isAdmin = user.role === 'admin';
    const addBtn = document.getElementById('btn-open-add-student');
    const drawer = document.getElementById('drawer-add-student');
    const form = document.getElementById('form-add-student');
    const formAlert = document.getElementById('student-form-alert');
    const formAlertText = document.getElementById('student-form-alert-text');
    const submitBtn = document.getElementById('btn-submit-student');

    const tableRegion = document.getElementById('siswa-table-region');
    const paginationRegion = document.getElementById('siswa-pagination');
    const searchInput = document.getElementById('siswa-search');
    const chipsContainer = document.getElementById('siswa-status-chips');

    const state = {
        q: '',
        status: '',
        page: 1,
    };

    const updateChipStyles = () => {
        chipsContainer?.querySelectorAll('button[data-status]').forEach((btn) => {
            const active = btn.dataset.status === state.status;
            btn.setAttribute('aria-pressed', String(active));
            btn.className = active
                ? 'min-h-9 rounded-control border border-accent bg-accent-bg px-3 text-xs font-medium text-accent cursor-pointer'
                : 'min-h-9 rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer';
        });
    };

    const clearFilters = () => {
        state.q = '';
        state.status = '';
        state.page = 1;
        if (searchInput) {
            searchInput.value = '';
        }
        updateChipStyles();
        loadStudents();
    };

    const loadStudents = async () => {
        tableRegion.replaceChildren(createSkeletonRows(6));
        paginationRegion.replaceChildren();

        const params = new URLSearchParams({ page: String(state.page) });
        if (state.q) {
            params.set('q', state.q);
        }
        if (state.status) {
            params.set('status', state.status);
        }

        try {
            const data = await api('GET', `students?${params.toString()}`);
            const rows = data.data ?? [];

            if (!rows.length) {
                const hasFilter = Boolean(state.q || state.status);
                const action = hasFilter
                    ? el(
                          'button',
                          {
                              type: 'button',
                              class: 'inline-flex min-h-9 items-center rounded-control border border-line bg-surface px-3 text-sm font-medium text-ink hover:bg-surface-subtle cursor-pointer',
                              onClick: clearFilters,
                          },
                          'Hapus filter & pencarian',
                      )
                    : isAdmin
                      ? el(
                            'button',
                            {
                                type: 'button',
                                class: 'inline-flex min-h-9 items-center rounded-control bg-accent px-3 text-sm font-medium text-white hover:bg-accent-hover cursor-pointer',
                                onClick: () => openAddDrawer(),
                            },
                            'Tambah siswa pertama',
                        )
                      : null;

                tableRegion.replaceChildren(
                    createEmptyState(
                        hasFilter ? 'Pencarian nihil' : 'Belum ada data siswa',
                        hasFilter
                            ? 'Tidak ada siswa yang cocok dengan nama, NIS, atau status yang dipilih.'
                            : 'Data siswa akan tampil di sini setelah ditambahkan oleh admin.',
                        action,
                    ),
                );
                return;
            }

            const table = el(
                'div',
                { class: 'overflow-x-auto', tabindex: '0', 'aria-label': 'Tabel daftar siswa' },
                el(
                    'table',
                    { class: 'w-full min-w-[540px] border-collapse text-left text-sm' },
                    el(
                        'thead',
                        { class: 'border-b border-line bg-bg text-xs font-medium text-ink-muted' },
                        el(
                            'tr',
                            {},
                            el('th', { scope: 'col', class: 'px-4 py-2.5 lg:pl-8 w-32' }, 'NIS'),
                            el('th', { scope: 'col', class: 'px-4 py-2.5' }, 'Nama'),
                            el('th', { scope: 'col', class: 'px-4 py-2.5 w-20 text-center' }, 'L/P'),
                            el('th', { scope: 'col', class: 'px-4 py-2.5 lg:pr-8 w-36' }, 'Status'),
                        ),
                    ),
                    el(
                        'tbody',
                        { class: 'divide-y divide-line' },
                        ...rows.map((student) =>
                            el(
                                'tr',
                                { class: 'hover:bg-bg/70 transition-colors' },
                                el('td', { class: 'px-4 py-3 font-medium text-ink tabular-nums lg:pl-8' }, student.nis),
                                el('td', { class: 'px-4 py-3 text-ink max-w-md break-words' }, student.name),
                                el('td', { class: 'px-4 py-3 text-center text-ink-muted' }, student.gender),
                                el('td', { class: 'px-4 py-3 lg:pr-8' }, createBadge(student.status)),
                            ),
                        ),
                    ),
                ),
            );

            tableRegion.replaceChildren(table);
            renderPagination(paginationRegion, data, (nextPage) => {
                state.page = nextPage;
                loadStudents();
            });
        } catch (error) {
            tableRegion.replaceChildren(
                createEmptyState(
                    'Gagal memuat daftar siswa',
                    error.message || 'Terjadi kesalahan saat menghubungi server.',
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'inline-flex min-h-9 items-center rounded-control border border-line bg-surface px-3 text-sm font-medium text-ink hover:bg-surface-subtle cursor-pointer',
                            onClick: loadStudents,
                        },
                        'Coba lagi',
                    ),
                ),
            );
        }
    };

    const openAddDrawer = () => {
        if (!drawer || !form) {
            return;
        }
        form.reset();
        clearFormErrors(form);
        if (formAlert) {
            formAlert.hidden = true;
        }
        openDialog(drawer, addBtn);
        form.elements.nis?.focus();
    };

    if (isAdmin && addBtn) {
        addBtn.hidden = false;
        addBtn.addEventListener('click', openAddDrawer);
    }

    chipsContainer?.querySelectorAll('button[data-status]').forEach((btn) => {
        btn.addEventListener('click', () => {
            state.status = btn.dataset.status;
            state.page = 1;
            updateChipStyles();
            loadStudents();
        });
    });

    searchInput?.addEventListener(
        'input',
        debounce(() => {
            state.q = searchInput.value.trim();
            state.page = 1;
            loadStudents();
        }, 250),
    );

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearFormErrors(form);
        if (formAlert) {
            formAlert.hidden = true;
        }

        const nis = form.elements.nis.value.trim();
        const nisn = form.elements.nisn.value.trim();
        const name = form.elements.name.value.trim();
        const gender = form.elements.gender.value;
        const birthDate = form.elements.birth_date.value;

        let valid = true;
        if (!nis) {
            setFieldError(form, 'nis', 'NIS wajib diisi.');
            valid = false;
        }
        if (nisn && !/^\d{10}$/.test(nisn)) {
            setFieldError(form, 'nisn', 'NISN harus tepat 10 digit angka.');
            valid = false;
        }
        if (!name) {
            setFieldError(form, 'name', 'Nama lengkap wajib diisi.');
            valid = false;
        }
        if (!gender) {
            setFieldError(form, 'gender', 'Pilih jenis kelamin.');
            valid = false;
        }
        if (!valid) {
            form.querySelector('[aria-invalid="true"]')?.focus();
            return;
        }

        const payload = { nis, name, gender };
        if (nisn) {
            payload.nisn = nisn;
        }
        if (birthDate) {
            payload.birth_date = birthDate;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan…';

        try {
            const student = await api('POST', 'students', payload);
            closeDialog(drawer);
            showToast(`Siswa ${student.name} (NIS ${student.nis}) berhasil ditambahkan.`);
            state.page = 1;
            await loadStudents();
        } catch (error) {
            if (error.status === 422 && error.errors) {
                Object.entries(error.errors).forEach(([field, msgs]) => {
                    setFieldError(form, field, msgs[0]);
                });
                const nisMsg = error.errors.nis?.[0];
                if (nisMsg && /already|sudah|dipakai|taken/i.test(nisMsg)) {
                    setFieldError(form, 'nis', 'NIS sudah dipakai siswa lain. Gunakan NIS yang berbeda.');
                }
                form.querySelector('[aria-invalid="true"]')?.focus();
            } else {
                if (formAlertText) {
                    formAlertText.textContent = error.message || 'Gagal menyimpan siswa.';
                }
                if (formAlert) {
                    formAlert.hidden = false;
                }
            }
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan siswa';
        }
    });

    await loadStudents();
}
