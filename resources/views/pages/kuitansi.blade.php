<x-layouts.guest title="Kuitansi {{ $receipt }}" page="kuitansi" :school="$school">
    <div
        id="kuitansi-auth-gate"
        class="no-print flex min-h-dvh items-center justify-center bg-bg px-4 text-sm text-ink-muted"
        role="status"
    >
        Memuat kuitansi…
    </div>

    <div
        id="kuitansi-wrapper"
        class="receipt-page-wrapper flex min-h-dvh flex-col items-center bg-bg px-4 py-6"
        data-receipt="{{ $receipt }}"
        hidden
    >
        {{-- Toolbar layar saja (disembunyikan saat cetak) --}}
        <div class="no-print mb-4 flex w-full max-w-[148mm] flex-wrap items-center justify-between gap-2">
            <x-button href="/tagihan" variant="secondary" size="touch" class="lg:min-h-9">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke Tagihan
            </x-button>

            <div class="flex flex-wrap items-center gap-2">
                <x-button id="btn-kuitansi-void" variant="danger-outline" size="touch" class="lg:min-h-9" hidden>
                    Batalkan pembayaran
                </x-button>
                <x-button id="btn-kuitansi-print" variant="primary" size="touch" class="lg:min-h-9">
                    <x-icon name="printer" class="size-4" />
                    Cetak A5
                </x-button>
            </div>
        </div>

        {{-- Keadaan jika data kuitansi tidak tersedia di sesi browser --}}
        <div id="kuitansi-missing" class="no-print w-full max-w-[148mm] rounded-panel border border-line bg-surface p-6 text-center" hidden>
            <p class="text-sm font-semibold text-ink">Data kuitansi tidak tersedia di sesi ini</p>
            <p class="mt-1 text-sm text-ink-muted">
                Nomor <span class="font-medium text-ink tabular-nums">{{ $receipt }}</span> tidak ditemukan pada penyimpanan sesi browser ini. API saat ini belum menyediakan endpoint riwayat kuitansi terpisah.
            </p>
            <div class="mt-4">
                <x-button href="/tagihan" variant="secondary">Kembali ke Tagihan</x-button>
            </div>
        </div>

        {{-- Lembar cetak A5 (acuan visual: receipt.png — hitam-putih, garis tegas, tanpa pajak/kuantitas/alamat klien) --}}
        <article id="kuitansi-sheet" class="receipt-sheet" aria-label="Kuitansi pembayaran {{ $receipt }}" hidden>
            <div id="kuitansi-void-stamp" class="receipt-void-stamp" hidden>DIBATALKAN</div>

            <header class="flex items-start justify-between gap-4 border-b-2 border-black pb-4">
                <div class="min-w-0 text-xs leading-relaxed">
                    <p id="kw-date" class="tabular-nums"></p>
                    <p class="mt-0.5">No. Kuitansi: <strong id="kw-number" class="tabular-nums">{{ $receipt }}</strong></p>
                    @if (!empty($school['npsn']))
                        <p class="mt-0.5 tabular-nums">NPSN: {{ $school['npsn'] }}</p>
                    @endif
                </div>
                <div class="text-right">
                    <h1 class="text-2xl font-bold tracking-tight text-black">KUITANSI</h1>
                    <p class="mt-0.5 text-sm font-semibold text-black">{{ $school['name'] ?? 'Administrasi Sekolah' }}</p>
                    @if (!empty($school['address']))
                        <p class="mt-0.5 max-w-56 text-[11px] leading-snug text-black">{{ $school['address'] }}</p>
                    @endif
                    @if (!empty($school['phone']))
                        <p class="text-[11px] tabular-nums text-black">{{ $school['phone'] }}</p>
                    @endif
                </div>
            </header>

            <section aria-label="Identitas siswa" class="grid grid-cols-2 gap-x-6 gap-y-2 border-b border-black py-4 text-xs">
                <div>
                    <p class="uppercase tracking-wider text-black/70">Siswa</p>
                    <p id="kw-student-name" class="mt-0.5 text-sm font-semibold text-black break-words"></p>
                </div>
                <div>
                    <p class="uppercase tracking-wider text-black/70">NIS</p>
                    <p id="kw-student-nis" class="mt-0.5 text-sm font-medium text-black tabular-nums"></p>
                </div>
                <div>
                    <p class="uppercase tracking-wider text-black/70">Metode pembayaran</p>
                    <p id="kw-method" class="mt-0.5 text-sm font-medium text-black"></p>
                </div>
                <div>
                    <p class="uppercase tracking-wider text-black/70">Periode</p>
                    <p id="kw-period" class="mt-0.5 text-sm font-medium text-black tabular-nums"></p>
                </div>
            </section>

            <section aria-label="Rincian pembayaran" class="border-b-2 border-black py-4">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-black text-left text-xs uppercase tracking-wider">
                            <th scope="col" class="pb-2 font-semibold">Jenis tagihan</th>
                            <th scope="col" class="pb-2 text-right font-semibold">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td id="kw-fee-type" class="py-3 font-medium text-black"></td>
                            <td id="kw-amount-row" class="py-3 text-right font-medium text-black tabular-nums"></td>
                        </tr>
                    </tbody>
                </table>

                <div class="mt-4 flex justify-end border-t border-black pt-3">
                    <dl class="w-60 space-y-1.5 text-sm tabular-nums">
                        <div class="flex items-baseline justify-between gap-4 font-bold">
                            <dt>Total dibayar</dt>
                            <dd id="kw-total"></dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 text-xs">
                            <dt>Sisa tagihan</dt>
                            <dd id="kw-remaining" class="font-medium"></dd>
                        </div>
                    </dl>
                </div>
            </section>

            <div id="kw-void-info" class="mt-4 border border-black px-3 py-2 text-xs leading-relaxed" hidden>
                <p class="font-bold uppercase tracking-wider">Pembayaran dibatalkan</p>
                <p id="kw-void-date" class="mt-0.5 tabular-nums"></p>
                <p id="kw-void-reason" class="mt-0.5"></p>
            </div>

            <footer class="mt-10 flex items-end justify-between gap-6 text-xs">
                <p class="max-w-52 leading-snug">Simpan kuitansi ini sebagai bukti pembayaran sah.</p>
                <div class="w-44 text-center">
                    <p>Penerima,</p>
                    <div class="h-14"></div>
                    <p id="kw-receiver" class="border-t border-black pt-1 font-semibold"></p>
                </div>
            </footer>
        </article>
    </div>

    <x-confirm-dialog id="dialog-kw-void" title="Batalkan pembayaran" description="Kuitansi ini akan diberi cap DIBATALKAN beserta alasan pembatalan.">
        <div
            id="kw-void-alert"
            role="alert"
            class="mb-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3 py-2.5 text-sm text-danger"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
            <span id="kw-void-alert-text"></span>
        </div>

        <form id="form-kw-void" class="flex flex-col gap-1.5" novalidate>
            <label for="kw-void-reason-input" class="text-sm font-medium text-ink">Alasan pembatalan <span class="text-danger" aria-hidden="true">*</span></label>
            <textarea
                id="kw-void-reason-input"
                name="reason"
                rows="3"
                required
                maxlength="255"
                aria-describedby="kw-void-reason-error"
                class="w-full rounded-control border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none"
                placeholder="Contoh: Salah input nominal pembayaran"
            ></textarea>
            <p id="kw-void-reason-error" data-error-for="reason" class="text-xs text-danger" hidden></p>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Tutup</x-button>
            <x-button variant="danger" type="submit" form="form-kw-void" id="btn-submit-kw-void">Batalkan pembayaran</x-button>
        </x-slot:footer>
    </x-confirm-dialog>
</x-layouts.guest>
