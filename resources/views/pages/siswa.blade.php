<x-layouts.app title="Siswa" page="siswa" :school="$school" :roles="['admin', 'bendahara', 'kepsek']">
    {{-- Header rata kiri + tombol primer kanan --}}
    <div class="flex flex-col items-start justify-between gap-4 border-b border-line bg-surface px-4 py-6 sm:flex-row sm:items-center lg:px-8">
        <div>
            <h1 class="text-title leading-[1.3] font-semibold tracking-tight text-ink">Siswa</h1>
            <p class="mt-1 text-base text-ink-muted lg:text-sm">Daftar induk siswa beserta status keaktifan.</p>
        </div>
        <x-button id="btn-open-add-student" variant="primary" size="md" hidden>
            <x-icon name="plus" class="size-4" />
            Tambah siswa
        </x-button>
    </div>

    {{-- Pesan sukses menetap setelah menambah siswa --}}
    <div id="siswa-status-banner" hidden></div>

    {{-- Toolbar filter chip + pencarian kanan --}}
    <div class="flex flex-col gap-3 border-b border-line bg-surface px-4 py-3 md:flex-row md:items-center md:justify-between lg:px-8">
        <div id="siswa-status-chips" role="group" aria-label="Filter status siswa" class="flex flex-wrap items-center gap-2">
            <button type="button" data-status="" aria-pressed="true" class="min-h-12 rounded-control border border-accent bg-accent-bg px-3.5 text-base font-semibold text-accent lg:min-h-10 lg:text-sm cursor-pointer">Semua</button>
            <button type="button" data-status="active" aria-pressed="false" class="min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer">Aktif</button>
            <button type="button" data-status="graduated" aria-pressed="false" class="min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer">Lulus</button>
            <button type="button" data-status="transferred" aria-pressed="false" class="min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer">Pindah</button>
            <button type="button" data-status="dropped_out" aria-pressed="false" class="min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer">Keluar</button>
        </div>

        <div class="relative w-full md:w-72">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
            <label for="siswa-search" class="sr-only">Cari nama atau NIS siswa</label>
            <input
                id="siswa-search"
                type="search"
                placeholder="Cari nama atau NIS…"
                class="min-h-12 w-full rounded-control border border-line-strong bg-surface py-2 pr-3 pl-9 text-base text-ink placeholder:text-ink-muted/75 lg:min-h-10 lg:text-sm"
            >
        </div>
    </div>

    <div id="siswa-table-region" class="bg-surface"></div>
    <div id="siswa-pagination"></div>

    {{-- Panel samping Tambah siswa (admin saja) --}}
    <x-drawer id="drawer-add-student" title="Tambah siswa" description="Tambahkan data induk siswa baru.">
        <div
            id="student-form-alert"
            role="alert"
            class="mb-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3.5 py-3 text-base text-danger lg:text-sm"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
            <span id="student-form-alert-text"></span>
        </div>

        <form id="form-add-student" class="flex flex-col gap-5" novalidate>
            <div class="flex flex-col gap-1.5">
                <label for="student-nis" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">NIS <span class="text-danger" aria-hidden="true">*</span></label>
                <input
                    id="student-nis"
                    name="nis"
                    type="text"
                    required
                    inputmode="numeric"
                    aria-describedby="student-nis-error"
                    class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink tabular-nums lg:min-h-10 lg:text-sm"
                    placeholder="Contoh: 260021"
                >
                <p id="student-nis-error" data-error-for="nis" class="text-sm font-medium text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-nisn" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">
                    NISN <span class="text-sm font-normal text-ink-muted">(10 digit, opsional)</span>
                </label>
                <input
                    id="student-nisn"
                    name="nisn"
                    type="text"
                    maxlength="10"
                    inputmode="numeric"
                    aria-describedby="student-nisn-error"
                    class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink tabular-nums lg:min-h-10 lg:text-sm"
                    placeholder="10 digit angka"
                >
                <p id="student-nisn-error" data-error-for="nisn" class="text-sm font-medium text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-name" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Nama lengkap <span class="text-danger" aria-hidden="true">*</span></label>
                <input
                    id="student-name"
                    name="name"
                    type="text"
                    required
                    aria-describedby="student-name-error"
                    class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink lg:min-h-10 lg:text-sm"
                    placeholder="Contoh: Budi Santoso"
                >
                <p id="student-name-error" data-error-for="name" class="text-sm font-medium text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-gender" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Jenis kelamin <span class="text-danger" aria-hidden="true">*</span></label>
                <select
                    id="student-gender"
                    name="gender"
                    required
                    aria-describedby="student-gender-error"
                    class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink lg:min-h-10 lg:text-sm"
                >
                    <option value="">Pilih jenis kelamin</option>
                    <option value="L">Laki-laki (L)</option>
                    <option value="P">Perempuan (P)</option>
                </select>
                <p id="student-gender-error" data-error-for="gender" class="text-sm font-medium text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-birth-date" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">
                    Tanggal lahir <span class="text-sm font-normal text-ink-muted">(opsional)</span>
                </label>
                <input
                    id="student-birth-date"
                    name="birth_date"
                    type="date"
                    aria-describedby="student-birth-date-error"
                    class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink lg:min-h-10 lg:text-sm"
                >
                <p id="student-birth-date-error" data-error-for="birth_date" class="text-sm font-medium text-danger" hidden></p>
            </div>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button variant="primary" type="submit" form="form-add-student" id="btn-submit-student">Simpan siswa</x-button>
        </x-slot:footer>
    </x-drawer>
</x-layouts.app>
