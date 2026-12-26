<x-layouts.app
    title="Buat tagihan"
    page="tagihan-buat"
    :school="$school"
    :roles="['bendahara', 'admin']"
    :breadcrumb="['label' => 'Tagihan', 'href' => '/tagihan']"
>
    <div class="mx-auto w-full max-w-xl px-4 py-6 lg:px-8">
        <div class="border-b border-line pb-5">
            <h1 class="text-xl font-semibold tracking-tight text-ink">Buat tagihan massal</h1>
            <p class="mt-1 text-sm text-ink-muted">Tagihan yang sudah ada untuk periode yang sama akan dilewati otomatis (aman diulang).</p>
        </div>

        {{-- Hasil pembuatan tagihan --}}
        <div
            id="generate-result"
            role="status"
            class="mt-5 rounded-panel border px-4 py-4 text-sm"
            hidden
        >
            <p id="generate-result-title" class="font-semibold"></p>
            <p id="generate-result-desc" class="mt-1 text-xs"></p>
            <div class="mt-3">
                <x-button href="/tagihan" variant="secondary" size="sm">Lihat daftar tagihan</x-button>
            </div>
        </div>

        <div
            id="generate-alert"
            role="alert"
            class="mt-5 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3.5 py-2.5 text-sm text-danger"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
            <span id="generate-alert-text"></span>
        </div>

        <form id="form-generate-invoices" class="mt-6 flex flex-col gap-5" novalidate>
            <div class="flex flex-col gap-1.5">
                <label for="gen-fee-type" class="text-sm font-medium text-ink">Jenis tagihan <span class="text-danger" aria-hidden="true">*</span></label>
                <select
                    id="gen-fee-type"
                    name="fee_type_id"
                    required
                    aria-describedby="gen-fee-type-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-accent focus:outline-none lg:min-h-10"
                >
                    <option value="">Memuat jenis tagihan…</option>
                </select>
                <p id="gen-fee-type-hint" class="text-xs text-ink-muted" hidden></p>
                <p id="gen-fee-type-error" data-error-for="fee_type_id" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="gen-year" class="text-sm font-medium text-ink">Tahun ajaran <span class="text-danger" aria-hidden="true">*</span></label>
                <select
                    id="gen-year"
                    name="academic_year_id"
                    required
                    aria-describedby="gen-year-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink focus:border-accent focus:outline-none lg:min-h-10"
                >
                    <option value="">Memuat tahun ajaran…</option>
                </select>
                <p id="gen-year-error" data-error-for="academic_year_id" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="gen-period" class="text-sm font-medium text-ink">Periode <span class="text-danger" aria-hidden="true">*</span></label>
                <input
                    id="gen-period"
                    name="period"
                    type="month"
                    required
                    aria-describedby="gen-period-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink tabular-nums focus:border-accent focus:outline-none lg:min-h-10"
                >
                <p id="gen-period-hint" class="text-xs text-ink-muted" hidden></p>
                <p id="gen-period-error" data-error-for="period" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="gen-due-date" class="text-sm font-medium text-ink">Jatuh tempo <span class="text-danger" aria-hidden="true">*</span></label>
                <input
                    id="gen-due-date"
                    name="due_date"
                    type="date"
                    required
                    aria-describedby="gen-due-date-error"
                    class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink tabular-nums focus:border-accent focus:outline-none lg:min-h-10"
                >
                <p id="gen-due-date-error" data-error-for="due_date" class="text-xs text-danger" hidden></p>
            </div>

            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-5">
                <x-button type="submit" variant="primary" size="touch" class="lg:min-h-9" id="btn-review-generate">
                    Buat tagihan
                </x-button>
                <x-button href="/tagihan" variant="secondary" size="touch" class="lg:min-h-9">
                    Batal
                </x-button>
            </div>
        </form>
    </div>

    {{-- Dialog konfirmasi pembuatan tagihan --}}
    <x-confirm-dialog id="dialog-confirm-generate" title="Konfirmasi pembuatan tagihan" description="Tagihan akan dibuat untuk seluruh siswa aktif pada tahun ajaran yang dipilih.">
        <dl id="confirm-generate-summary" class="grid grid-cols-1 gap-2 rounded-control border border-line bg-bg px-4 py-3 text-sm"></dl>
        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Periksa kembali</x-button>
            <x-button variant="primary" id="btn-confirm-generate">Ya, buat tagihan</x-button>
        </x-slot:footer>
    </x-confirm-dialog>
</x-layouts.app>
