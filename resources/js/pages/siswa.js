import { api } from '../lib/api.js';
import { debounce, formatJam } from '../lib/format.js';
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
    showPersistentBanner,
    showToast,
} from '../lib/ui.js';

export async function initSiswaPage(user) {
    const isAdmin = user.role === 'admin';
    const statusBanner = document.getElementById('siswa-status-banner');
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
                ? 'min-h-12 rounded-control border border-accent bg-accent-bg px-3.5 text-base font-semibold text-accent lg:min-h-10 lg:text-sm cursor-pointer'
                : 'min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer';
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
                              class: 'inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-4 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer',
                              onClick: clearFilters,
                          },
                          'Hapus filter & pencarian',
                      )
                    : isAdmin
                      ? el(
                            'button',
                            {
                                type: 'button',
                                class: 'inline-flex min-h-12 items-center rounded-control bg-accent px-4 text-base font-semibold text-white hover:bg-accent-hover lg:min-h-10 lg:text-sm cursor-pointer',
                                onClick: () => openAddDrawer(),
                            },
                            'Tambah siswa pertama',
                        )
                      : null;

                tableRegion.replaceChildren(
                    createEmptyState(
                        hasFilter ? 'Siswa tidak ditemukan' : 'Belum ada data siswa',
                        hasFilter
                            ? 'Tidak ada siswa yang cocok dengan nama, NIS, atau status yang dipilih.'
                            : 'Data siswa akan tampil di sini setelah ditambahkan oleh admin.',
                        action,
                    ),
                );
                return;
            }

            // Baris bertumpuk untuk HP (< lg), tanpa geser ke samping
            const mobileList = el(
                'ul',
                { class: 'divide-y divide-line lg:hidden', 'aria-label': 'Daftar siswa' },
                ...rows.map((student) =>
                    el(
                        'li',
                        { class: 'flex items-start justify-between gap-3 px-4 py-4' },
                        el(
                            'div',
                            { class: 'min-w-0 grow' },
                            el('p', { class: 'text-base leading-snug font-semibold text-ink break-words' }, student.name),
                            el(
                                'p',
                                { class: 'mt-0.5 text-sm text-ink-muted tabular-nums' },
                                `NIS ${student.nis} · ${student.gender === 'P' ? 'Perempuan' : 'Laki-laki'}`,
                            ),
                        ),
                        el('div', { class: 'shrink-0' }, createBadge(student.status)),
                    ),
                ),
            );

            // Tabel body-dense khusus desktop (>= lg)
            const desktopTable = el(
                'div',
                { class: 'hidden overflow-x-auto lg:block', tabindex: '0', 'aria-label': 'Tabel daftar siswa' },
                el(
                    'table',
                    { class: 'w-full border-collapse text-left text-sm leading-[1.45] tabular-nums' },
                    el(
                        'thead',
                        { class: 'border-b border-line bg-bg text-sm font-medium text-ink-muted' },
                        el(
                            'tr',
                            {},
                            el('th', { scope: 'col', class: 'w-32 py-3 pr-4 pl-8' }, 'NIS'),
                            el('th', { scope: 'col', class: 'px-4 py-3' }, 'Nama'),
                            el('th', { scope: 'col', class: 'w-20 px-4 py-3 text-center' }, 'L/P'),
                            el('th', { scope: 'col', class: 'w-40 py-3 pr-8 pl-4' }, 'Status'),
                        ),
                    ),
                    el(
                        'tbody',
                        { class: 'divide-y divide-line' },
                        ...rows.map((student) =>
                            el(
                                'tr',
                                { class: 'hover:bg-bg/70 transition-colors' },
                                el('td', { class: 'py-3 pr-4 pl-8 font-medium text-ink' }, student.nis),
                                el('td', { class: 'max-w-md px-4 py-3 font-semibold text-ink break-words' }, student.name),
                                el('td', { class: 'px-4 py-3 text-center text-ink-muted' }, student.gender),
                                el('td', { class: 'py-3 pr-8 pl-4' }, createBadge(student.status)),
                            ),
                        ),
                    ),
                ),
            );

            tableRegion.replaceChildren(mobileList, desktopTable);
            renderPagination(paginationRegion, data, (nextPage) => {
                state.page = nextPage;
                loadStudents();
            });
        } catch (error) {
            tableRegion.replaceChildren(
                createEmptyState(
                    'Gagal memuat daftar siswa',
                    error.message || 'Gagal memuat. Periksa internet, lalu coba lagi.',
                    el(
                        'button',
                        {
                            type: 'button',
                            class: 'inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-4 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer',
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
            const savedAt = formatJam(new Date());
            closeDialog(drawer);
            showPersistentBanner(
                statusBanner,
                `Siswa berhasil ditambahkan pukul ${savedAt}`,
                `${student.name} (NIS ${student.nis}) sudah masuk ke daftar siswa.`,
                'success',
            );
            showToast(`Siswa ${student.name} (NIS ${student.nis}) ditambahkan.`);
            state.page = 1;
            await loadStudents();
            statusBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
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
                    formAlertText.textContent = 'Gagal menyimpan. Periksa internet, lalu coba lagi. Isian Anda belum hilang.';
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
