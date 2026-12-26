<x-layouts.app title="Siswa" page="siswa" :school="$school" :roles="['admin', 'bendahara', 'kepsek']">
    {{-- Header rata kiri (bukan rata tengah) --}}
    <div class="flex flex-col items-start justify-between gap-4 border-b border-line px-4 py-6 sm:flex-row sm:items-center lg:px-8">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-ink">Siswa</h1>
            <p class="mt-1 text-sm text-ink-muted">Daftar induk siswa beserta status keaktifan.</p>
        </div>
        <x-button id="btn-open-add-student" variant="primary" size="touch" class="lg:min-h-9" hidden>
            <x-icon name="plus" class="size-4" />
            Tambah siswa
        </x-button>
    </div>

    {{-- Toolbar filter chip + pencarian kanan --}}
    <div class="flex flex-col gap-3 border-b border-line px-4 py-3 md:flex-row md:items-center md:justify-between lg:px-8">
        <div id="siswa-status-chips" role="group" aria-label="Filter status siswa" class="flex flex-wrap items-center gap-1.5">
            <button type="button" data-status="" aria-pressed="true" class="min-h-9 rounded-control border border-accent bg-accent-bg px-3 text-xs font-medium text-accent cursor-pointer">Semua</button>
            <button type="button" data-status="active" aria-pressed="false" class="min-h-9 rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer">Aktif</button>
            <button type="button" data-status="graduated" aria-pressed="false" class="min-h-9 rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer">Lulus</button>
            <button type="button" data-status="transferred" aria-pressed="false" class="min-h-9 rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer">Pindah</button>
            <button type="button" data-status="dropped_out" aria-pressed="false" class="min-h-9 rounded-control border border-line bg-surface px-3 text-xs font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer">Keluar</button>
        </div>

        <div class="relative w-full md:w-72">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
            <label for="siswa-search" class="sr-only">Cari nama atau NIS siswa</label>
            <input
                id="siswa-search"
                type="search"
                placeholder="Cari nama atau NIS…"
                class="min-h-11 w-full rounded-control border border-line bg-surface py-2 pr-3 pl-9 text-sm text-ink placeholder:text-ink-muted/70 focus:border-accent focus:outline-none lg:min-h-9"
            >
        </div>
    </div>

    <div id="siswa-table-region"></div>
    <div id="siswa-pagination"></div>

    {{-- Panel samping Tambah siswa (admin saja) --}}
    <x-drawer id="drawer-add-student" title="Tambah siswa" description="Tambahkan data induk siswa baru.">
        <div
            id="student-form-alert"
            role="alert"
            class="mb-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3 py-2.5 text-sm text-danger"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
            <span id="student-form-alert-text"></span>
        </div>

        <form id="form-add-student" class="flex flex-col gap-4" novalidate>
            <div class="flex flex-col gap-1.5">
                <label for="student-nis" class="text-sm font-medium text-ink">NIS <span class="text-danger" aria-hidden="true">*</span></label>
                <input
                    id="student-nis"
                    name="nis"
                    type="text"
                    required
                    inputmode="numeric"
                    aria-describedby="student-nis-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink tabular-nums focus:border-accent focus:outline-none lg:min-h-10"
                    placeholder="Contoh: 260021"
                >
                <p id="student-nis-error" data-error-for="nis" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-nisn" class="text-sm font-medium text-ink">NISN <span class="text-xs font-normal text-ink-muted">(10 digit, opsional)</span></label>
                <input
                    id="student-nisn"
                    name="nisn"
                    type="text"
                    maxlength="10"
                    inputmode="numeric"
                    aria-describedby="student-nisn-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink tabular-nums focus:border-accent focus:outline-none lg:min-h-10"
                    placeholder="10 digit angka"
                >
                <p id="student-nisn-error" data-error-for="nisn" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-name" class="text-sm font-medium text-ink">Nama lengkap <span class="text-danger" aria-hidden="true">*</span></label>
                <input
                    id="student-name"
                    name="name"
                    type="text"
                    required
                    aria-describedby="student-name-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-accent focus:outline-none lg:min-h-10"
                    placeholder="Contoh: Budi Santoso"
                >
                <p id="student-name-error" data-error-for="name" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-gender" class="text-sm font-medium text-ink">Jenis kelamin <span class="text-danger" aria-hidden="true">*</span></label>
                <select
                    id="student-gender"
                    name="gender"
                    required
                    aria-describedby="student-gender-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-accent focus:outline-none lg:min-h-10"
                >
                    <option value="">Pilih jenis kelamin</option>
                    <option value="L">Laki-laki (L)</option>
                    <option value="P">Perempuan (P)</option>
                </select>
                <p id="student-gender-error" data-error-for="gender" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="student-birth-date" class="text-sm font-medium text-ink">Tanggal lahir <span class="text-xs font-normal text-ink-muted">(opsional)</span></label>
                <input
                    id="student-birth-date"
                    name="birth_date"
                    type="date"
                    aria-describedby="student-birth-date-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-accent focus:outline-none lg:min-h-10"
                >
                <p id="student-birth-date-error" data-error-for="birth_date" class="text-xs text-danger" hidden></p>
            </div>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button variant="primary" type="submit" form="form-add-student" id="btn-submit-student">Simpan siswa</x-button>
        </x-slot:footer>
    </x-drawer>
</x-layouts.app>
