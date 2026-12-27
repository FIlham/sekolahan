<x-layouts.app title="Presensi" page="presensi" :school="$school" :roles="['guru', 'admin']">
    <div class="mx-auto flex min-h-[calc(100dvh-4rem)] w-full max-w-2xl flex-col lg:min-h-[calc(100dvh-3.5rem)]">
        {{-- Header rata kiri --}}
        <div class="border-b border-line bg-surface px-4 py-5 lg:px-6">
            <h1 class="text-title leading-[1.3] font-semibold tracking-tight text-ink">Presensi harian</h1>
            <p class="mt-1 text-base text-ink-muted lg:text-sm">Bawaan semua siswa Hadir. Ketuk Sakit, Izin, atau Alpa bila berhalangan.</p>
        </div>

        {{-- Pemilih kelas & tanggal --}}
        <div class="grid grid-cols-1 gap-3 border-b border-line bg-bg px-4 py-4 sm:grid-cols-2 lg:px-6">
            <div class="flex flex-col gap-1.5">
                <label for="presensi-classroom" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Kelas</label>
                <select
                    id="presensi-classroom"
                    class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink lg:min-h-10 lg:text-sm"
                >
                    <option value="">Memuat kelas…</option>
                </select>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="presensi-date" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Tanggal</label>
                <input
                    id="presensi-date"
                    type="date"
                    class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink tabular-nums lg:min-h-10 lg:text-sm"
                >
            </div>
        </div>

        <div class="border-b border-line bg-surface px-4 py-3 lg:px-6">
            <label for="presensi-search" class="mb-1.5 block text-base font-semibold text-ink lg:text-sm">Cari nama siswa</label>
            <input
                id="presensi-search"
                type="search"
                autocomplete="off"
                placeholder="Ketik nama siswa"
                class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink placeholder:text-ink-muted/75 lg:min-h-10 lg:text-sm"
            >
        </div>

        {{-- Pesan sukses menetap beserta jamnya --}}
        <div id="presensi-saved-banner" hidden></div>

        {{-- Banner mode ubah / sudah diisi --}}
        <div
            id="presensi-mode-banner"
            role="status"
            class="flex items-start gap-2.5 border-b border-accent-border bg-accent-bg px-4 py-3 text-base text-ink lg:px-6 lg:text-sm"
            hidden
        >
            <x-icon name="clock" class="mt-0.5 size-5 shrink-0 text-accent" />
            <div class="min-w-0">
                <p class="font-semibold text-ink">Presensi sudah diisi — mode ubah</p>
                <p id="presensi-mode-detail" class="mt-0.5 text-sm text-ink-muted"></p>
            </div>
        </div>

        {{-- Banner gagal simpan --}}
        <div
            id="presensi-error-banner"
            role="alert"
            class="flex items-start gap-2.5 border-b border-danger-border bg-danger-bg px-4 py-3 text-base text-danger lg:px-6 lg:text-sm"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
            <div class="min-w-0">
                <p class="font-semibold">Gagal menyimpan presensi</p>
                <p id="presensi-error-detail" class="mt-0.5 text-sm"></p>
            </div>
        </div>

        {{-- Daftar siswa --}}
        <div id="presensi-list-region" class="grow bg-surface"></div>

        {{-- Footer Simpan menempel di bawah dengan bayangan --}}
        <div
            id="presensi-sticky-bar"
            class="sticky-save-bar sticky bottom-0 z-30 border-t border-line bg-surface px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:px-6"
            hidden
        >
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm tabular-nums">
                <span class="font-medium text-ink-muted">Ringkasan:</span>
                <div id="presensi-summary" class="flex flex-wrap items-center gap-x-3 gap-y-1 text-ink"></div>
            </div>
            <x-button id="btn-save-presensi" variant="primary" size="touch" class="w-full">
                Simpan presensi
            </x-button>
        </div>
    </div>

    {{-- Dialog catatan siswa --}}
    <x-confirm-dialog id="dialog-presensi-note" title="Catatan presensi">
        <p id="note-student-name" class="mb-3 text-base font-semibold text-ink"></p>
        <form id="form-presensi-note" class="flex flex-col gap-2">
            <label for="presensi-note-input" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">
                Catatan <span class="text-sm font-normal text-ink-muted">(opsional, maks. 255 karakter)</span>
            </label>
            <textarea
                id="presensi-note-input"
                name="note"
                rows="3"
                maxlength="255"
                class="w-full rounded-control border border-line-strong bg-surface px-3 py-2.5 text-base text-ink placeholder:text-ink-muted/75 lg:text-sm"
                placeholder="Contoh: Surat izin dari orang tua"
            ></textarea>
        </form>
        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button variant="primary" type="submit" form="form-presensi-note">Simpan catatan</x-button>
        </x-slot:footer>
    </x-confirm-dialog>
</x-layouts.app>
