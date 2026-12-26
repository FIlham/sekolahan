<x-layouts.app title="Presensi" page="presensi" :school="$school" :roles="['guru', 'admin']">
    <div class="mx-auto flex min-h-[calc(100dvh-3.5rem)] w-full max-w-2xl flex-col">
        {{-- Header rata kiri --}}
        <div class="border-b border-line px-4 py-5 lg:px-6">
            <h1 class="text-xl font-semibold tracking-tight text-ink">Presensi harian</h1>
            <p class="mt-1 text-sm text-ink-muted">Ketuk tombol titik tiga pada baris siswa untuk mengubah status atau catatan.</p>
        </div>

        {{-- Pemilih kelas & tanggal --}}
        <div class="grid grid-cols-1 gap-3 border-b border-line bg-bg px-4 py-4 sm:grid-cols-2 lg:px-6">
            <div class="flex flex-col gap-1.5">
                <label for="presensi-classroom" class="text-xs font-medium text-ink-muted">Kelas</label>
                <select
                    id="presensi-classroom"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-accent focus:outline-none"
                >
                    <option value="">Memuat kelas…</option>
                </select>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="presensi-date" class="text-xs font-medium text-ink-muted">Tanggal</label>
                <input
                    id="presensi-date"
                    type="date"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink tabular-nums focus:border-accent focus:outline-none"
                >
            </div>
        </div>

        {{-- Banner mode ubah / sudah diisi --}}
        <div
            id="presensi-mode-banner"
            role="status"
            class="flex items-start gap-2 border-b border-accent-border bg-accent-bg px-4 py-3 text-sm text-ink lg:px-6"
            hidden
        >
            <x-icon name="clock" class="mt-0.5 size-4 shrink-0 text-accent" />
            <div class="min-w-0">
                <p class="font-medium text-ink">Sudah diisi — mode ubah</p>
                <p id="presensi-mode-detail" class="text-xs text-ink-muted"></p>
            </div>
        </div>

        {{-- Banner gagal simpan --}}
        <div
            id="presensi-error-banner"
            role="alert"
            class="flex items-start gap-2 border-b border-danger-border bg-danger-bg px-4 py-3 text-sm text-danger lg:px-6"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
            <div class="min-w-0">
                <p class="font-medium">Gagal menyimpan presensi</p>
                <p id="presensi-error-detail" class="text-xs"></p>
            </div>
        </div>

        {{-- Daftar siswa --}}
        <div id="presensi-list-region" class="grow"></div>

        {{-- Footer Simpan menempel di bawah --}}
        <div
            id="presensi-sticky-bar"
            class="sticky bottom-0 z-30 border-t border-line bg-surface px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:px-6"
            hidden
        >
            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2 text-xs tabular-nums">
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
        <p id="note-student-name" class="mb-3 text-sm font-medium text-ink"></p>
        <form id="form-presensi-note" class="flex flex-col gap-2">
            <label for="presensi-note-input" class="text-sm font-medium text-ink">Catatan <span class="text-xs font-normal text-ink-muted">(opsional, maks. 255 karakter)</span></label>
            <textarea
                id="presensi-note-input"
                name="note"
                rows="3"
                maxlength="255"
                class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted/70 focus:border-accent focus:outline-none"
                placeholder="Contoh: Surat izin dari orang tua"
            ></textarea>
        </form>
        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button variant="primary" type="submit" form="form-presensi-note">Simpan catatan</x-button>
        </x-slot:footer>
    </x-confirm-dialog>
</x-layouts.app>
