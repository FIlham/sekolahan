<x-layouts.app title="Tagihan" page="tagihan" :school="$school" :roles="['bendahara', 'admin', 'kepsek']">
    {{-- Header rata kiri + satu tombol primer di kanan --}}
    <div class="flex flex-col items-start justify-between gap-4 border-b border-line bg-surface px-4 py-6 sm:flex-row sm:items-center lg:px-8">
        <div>
            <h1 class="text-title leading-[1.3] font-semibold tracking-tight text-ink">Tagihan</h1>
            <p class="mt-1 text-base text-ink-muted lg:text-sm">Daftar tagihan siswa, pencatatan pembayaran, dan status jatuh tempo.</p>
        </div>
        <x-button href="/tagihan/buat" id="btn-go-create-invoice" variant="primary" size="md" hidden>
            <x-icon name="plus" class="size-4" />
            Buat tagihan
        </x-button>
    </div>

    {{-- Pesan sukses menetap setelah catat / batal pembayaran --}}
    <div id="tagihan-status-banner" hidden></div>

    {{-- Toolbar pencarian dan filter status --}}
    <div class="flex flex-col gap-3 border-b border-line bg-surface px-4 py-3 md:flex-row md:items-center md:justify-between lg:px-8">
        <div id="tagihan-filter-chips" role="group" aria-label="Filter tagihan" class="flex flex-wrap items-center gap-2">
            <button type="button" data-filter="all" aria-pressed="true" class="min-h-12 rounded-control border border-accent bg-accent-bg px-3.5 text-base font-semibold text-accent lg:min-h-10 lg:text-sm cursor-pointer">Semua</button>
            <button type="button" data-filter="outstanding" aria-pressed="false" class="min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer">Belum lunas</button>
            <button type="button" data-filter="overdue" aria-pressed="false" class="min-h-12 rounded-control border border-line-strong bg-surface px-3.5 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer">Lewat jatuh tempo</button>
        </div>

        <div class="relative w-full md:w-72">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-muted" />
            <label for="tagihan-search" class="sr-only">Cari siswa atau periode pada halaman ini</label>
            <input
                id="tagihan-search"
                type="search"
                placeholder="Cari siswa atau periode…"
                class="min-h-12 w-full rounded-control border border-line-strong bg-surface py-2 pr-3 pl-9 text-base text-ink placeholder:text-ink-muted/75 lg:min-h-10 lg:text-sm"
            >
        </div>
    </div>

    <div id="tagihan-filter-note" class="border-b border-line bg-bg px-4 py-2.5 text-sm text-ink-muted lg:px-8" hidden></div>

    <div id="tagihan-table-region" class="bg-surface"></div>
    <div id="tagihan-pagination"></div>

    {{-- Riwayat pembayaran yang dicatat selama sesi ini (untuk cetak kuitansi & pembatalan) --}}
    <section id="session-payments-section" class="mt-4 border-y border-line bg-surface" hidden>
        <div class="border-b border-line bg-bg px-4 py-3 lg:px-8">
            <h2 class="text-base font-semibold text-ink">Pembayaran sesi ini</h2>
            <p class="mt-0.5 text-sm text-ink-muted">Gunakan daftar ini untuk mencetak kuitansi A5 atau membatalkan pembayaran yang baru dicatat pada sesi browser ini.</p>
        </div>
        <div id="session-payments-list" class="divide-y divide-line"></div>
    </section>

    {{-- Panel samping Bayar --}}
    <x-drawer id="drawer-pay-invoice" title="Catat pembayaran" description="Masukkan nominal pembayaran tunai atau transfer.">
        <div class="mb-5 border-b border-line pb-4">
            <p id="pay-student-name" class="text-base font-semibold text-ink"></p>
            <p id="pay-invoice-meta" class="mt-0.5 text-sm text-ink-muted"></p>

            <div class="mt-4">
                <p class="text-sm font-medium text-ink-muted">Sisa tagihan</p>
                <p id="pay-remaining" class="mt-1 text-metric leading-[1.2] font-bold tracking-tight text-ink tabular-nums">Rp0</p>
                <p id="pay-remaining-note" class="mt-1 text-sm text-warning" hidden></p>
            </div>
        </div>

        <div
            id="pay-form-alert"
            role="alert"
            class="mb-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3.5 py-3 text-base text-danger lg:text-sm"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
            <span id="pay-form-alert-text"></span>
        </div>

        <form id="form-pay-invoice" class="flex flex-col gap-5" novalidate>
            <div class="flex flex-col gap-1.5">
                <label for="pay-amount" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Nominal pembayaran <span class="text-danger" aria-hidden="true">*</span></label>
                <div class="relative">
                    <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-base font-semibold text-ink-muted lg:text-sm">Rp</span>
                    <input
                        id="pay-amount"
                        name="amount"
                        type="text"
                        inputmode="numeric"
                        required
                        aria-describedby="pay-amount-error"
                        class="min-h-12 w-full rounded-control border border-line-strong bg-surface py-2 pr-3 pl-10 text-base font-semibold text-ink tabular-nums lg:min-h-10 lg:text-sm"
                        placeholder="0"
                    >
                </div>
                <p id="pay-amount-error" data-error-for="amount" class="text-sm font-medium text-danger" hidden></p>
                <button
                    type="button"
                    id="btn-fill-remaining"
                    class="min-h-10 self-start text-sm font-semibold text-accent hover:underline cursor-pointer"
                >
                    Isi sesuai sisa tagihan
                </button>
            </div>

            <fieldset class="flex flex-col gap-2">
                <legend class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Metode pembayaran <span class="text-danger" aria-hidden="true">*</span></legend>
                <div class="grid grid-cols-2 gap-2">
                    <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-control border border-line-strong bg-surface px-3 text-base font-semibold text-ink has-[:checked]:border-accent has-[:checked]:bg-accent-bg has-[:checked]:text-accent lg:min-h-10 lg:text-sm">
                        <input type="radio" name="method" value="cash" checked class="accent-accent size-4">
                        Tunai
                    </label>
                    <label class="flex min-h-12 cursor-pointer items-center gap-2 rounded-control border border-line-strong bg-surface px-3 text-base font-semibold text-ink has-[:checked]:border-accent has-[:checked]:bg-accent-bg has-[:checked]:text-accent lg:min-h-10 lg:text-sm">
                        <input type="radio" name="method" value="transfer" class="accent-accent size-4">
                        Transfer
                    </label>
                </div>
            </fieldset>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button variant="primary" type="submit" form="form-pay-invoice" id="btn-submit-pay">Simpan pembayaran</x-button>
        </x-slot:footer>
    </x-drawer>

    {{-- Dialog konfirmasi Batalkan pembayaran --}}
    <x-confirm-dialog id="dialog-void-payment" title="Batalkan pembayaran" description="Pembayaran tidak dihapus dan tetap tercatat dengan cap DIBATALKAN. Sisa tagihan siswa akan kembali bertambah.">
        <div class="mb-4 rounded-control border border-line bg-bg px-3.5 py-3 text-base lg:text-sm">
            <p id="void-receipt-label" class="font-semibold text-ink tabular-nums"></p>
            <p id="void-receipt-meta" class="mt-0.5 text-sm text-ink-muted"></p>
        </div>

        <div
            id="void-form-alert"
            role="alert"
            class="mb-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3.5 py-3 text-base text-danger lg:text-sm"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
            <span id="void-form-alert-text"></span>
        </div>

        <form id="form-void-payment" class="flex flex-col gap-2" novalidate>
            <label for="void-reason" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Alasan pembatalan <span class="text-danger" aria-hidden="true">*</span></label>
            <textarea
                id="void-reason"
                name="reason"
                rows="3"
                required
                maxlength="255"
                aria-describedby="void-reason-error"
                class="w-full rounded-control border border-line-strong bg-surface px-3 py-2.5 text-base text-ink placeholder:text-ink-muted/75 lg:text-sm"
                placeholder="Contoh: Salah input nominal pembayaran"
            ></textarea>
            <p id="void-reason-error" data-error-for="reason" class="text-sm font-medium text-danger" hidden></p>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button variant="danger" type="submit" form="form-void-payment" id="btn-submit-void">Batalkan pembayaran</x-button>
        </x-slot:footer>
    </x-confirm-dialog>
</x-layouts.app>
