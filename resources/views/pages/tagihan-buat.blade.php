<x-layouts.app
    title="Buat tagihan"
    page="tagihan-buat"
    :school="$school"
    :roles="['bendahara', 'admin']"
    :breadcrumb="['label' => 'Tagihan', 'href' => '/tagihan']"
>
    <div class="mx-auto w-full max-w-xl px-4 py-6 lg:px-8">
        <div class="rounded-panel border border-line bg-surface p-5 sm:p-6">
            <div class="border-b border-line pb-5">
                <h1 class="text-title leading-[1.3] font-semibold tracking-tight text-ink">Buat tagihan massal</h1>
                <p class="mt-1 text-base text-ink-muted lg:text-sm">Tagihan yang sudah ada untuk periode yang sama otomatis dilewati (aman diulang).</p>
            </div>

            {{-- Hasil pembuatan tagihan --}}
            <div
                id="generate-result"
                role="status"
                class="mt-5 rounded-panel border px-4 py-4 text-base lg:text-sm"
                hidden
            >
                <p id="generate-result-title" class="font-semibold"></p>
                <p id="generate-result-desc" class="mt-1 text-sm"></p>
                <div class="mt-4">
                    <x-button href="/tagihan" variant="secondary" size="md">Lihat daftar tagihan</x-button>
                </div>
            </div>

            <div
                id="generate-alert"
                role="alert"
                class="mt-5 flex items-start gap-2.5 rounded-control border border-danger-border bg-danger-bg px-3.5 py-3 text-base text-danger lg:text-sm"
                hidden
            >
                <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
                <span id="generate-alert-text"></span>
            </div>

            <form id="form-generate-invoices" class="mt-6 flex flex-col gap-5" novalidate>
                <div class="flex flex-col gap-1.5">
                    <label for="gen-fee-type" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Jenis tagihan <span class="text-danger" aria-hidden="true">*</span></label>
                    <select
                        id="gen-fee-type"
                        name="fee_type_id"
                        required
                        aria-describedby="gen-fee-type-error"
                        class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink lg:min-h-10 lg:text-sm"
                    >
                        <option value="">Memuat jenis tagihan…</option>
                    </select>
                    <p id="gen-fee-type-hint" class="text-sm text-ink-muted" hidden></p>
                    <p id="gen-fee-type-error" data-error-for="fee_type_id" class="text-sm font-medium text-danger" hidden></p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="gen-year" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Tahun ajaran <span class="text-danger" aria-hidden="true">*</span></label>
                    <select
                        id="gen-year"
                        name="academic_year_id"
                        required
                        aria-describedby="gen-year-error"
                        class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink lg:min-h-10 lg:text-sm"
                    >
                        <option value="">Memuat tahun ajaran…</option>
                    </select>
                    <p id="gen-year-error" data-error-for="academic_year_id" class="text-sm font-medium text-danger" hidden></p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="gen-period" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Periode <span class="text-danger" aria-hidden="true">*</span></label>
                    <input
                        id="gen-period"
                        name="period"
                        type="month"
                        required
                        aria-describedby="gen-period-error"
                        class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink tabular-nums lg:min-h-10 lg:text-sm"
                    >
                    <p id="gen-period-hint" class="text-sm text-ink-muted" hidden></p>
                    <p id="gen-period-error" data-error-for="period" class="text-sm font-medium text-danger" hidden></p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="gen-due-date" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Jatuh tempo <span class="text-danger" aria-hidden="true">*</span></label>
                    <input
                        id="gen-due-date"
                        name="due_date"
                        type="date"
                        required
                        aria-describedby="gen-due-date-error"
                        class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3 text-base text-ink tabular-nums lg:min-h-10 lg:text-sm"
                    >
                    <p id="gen-due-date-error" data-error-for="due_date" class="text-sm font-medium text-danger" hidden></p>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-line pt-5">
                    <x-button type="submit" variant="primary" size="md" id="btn-review-generate">
                        Buat tagihan
                    </x-button>
                    <x-button href="/tagihan" variant="secondary" size="md">
                        Batal
                    </x-button>
                </div>
            </form>
        </div>
    </div>

    {{-- Dialog konfirmasi pembuatan tagihan --}}
    <x-confirm-dialog id="dialog-confirm-generate" title="Konfirmasi pembuatan tagihan" description="Tagihan akan dibuat untuk seluruh siswa aktif pada tahun ajaran yang dipilih. Siswa yang sudah memiliki tagihan untuk periode yang sama otomatis dilewati.">
        <dl id="confirm-generate-summary" class="grid grid-cols-1 gap-2 rounded-control border border-line bg-bg px-4 py-3 text-base lg:text-sm"></dl>
        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Periksa kembali</x-button>
            <x-button variant="primary" id="btn-confirm-generate">Ya, buat tagihan</x-button>
        </x-slot:footer>
    </x-confirm-dialog>
</x-layouts.app>
