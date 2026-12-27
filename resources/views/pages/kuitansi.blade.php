<x-layouts.guest title="Kuitansi {{ $receipt }}" page="kuitansi" :school="$school">
    <div
        id="kuitansi-auth-gate"
        class="no-print flex min-h-dvh items-center justify-center bg-bg px-4 text-base text-ink-muted"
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
            <x-button href="/tagihan" variant="secondary" size="md">
                <x-icon name="arrow-left" class="size-4" />
                Kembali ke Tagihan
            </x-button>

            <div class="flex flex-wrap items-center gap-2">
                <x-button id="btn-kuitansi-void" variant="danger-outline" size="md" hidden>
                    Batalkan pembayaran
                </x-button>
                <x-button id="btn-kuitansi-print" variant="primary" size="md">
                    <x-icon name="printer" class="size-4" />
                    Cetak A5
                </x-button>
            </div>
        </div>

        {{-- Keadaan jika data kuitansi tidak tersedia di sesi browser --}}
        <div id="kuitansi-missing" class="no-print w-full max-w-[148mm] rounded-panel border border-line bg-surface p-6 text-center" hidden>
            <p class="text-base font-semibold text-ink">Data kuitansi tidak tersedia di sesi ini</p>
            <p class="mt-2 text-base text-ink-muted lg:text-sm">
                Nomor <span class="font-semibold text-ink tabular-nums">{{ $receipt }}</span> tidak ditemukan pada penyimpanan sesi browser ini. Server saat ini belum menyediakan riwayat kuitansi terpisah.
            </p>
            <div class="mt-5">
                <x-button href="/tagihan" variant="secondary" size="md">Kembali ke Tagihan</x-button>
            </div>
        </div>

        {{-- Lembar cetak A5 (hitam-putih, garis tegas, mudah dibaca minimal 14px) --}}
        <article id="kuitansi-sheet" class="receipt-sheet" aria-label="Kuitansi pembayaran {{ $receipt }}" hidden>
            <div id="kuitansi-void-stamp" class="receipt-void-stamp" hidden>DIBATALKAN</div>

            <header class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-black pb-4">
                <div class="min-w-0 text-sm leading-relaxed">
                    <p id="kw-date" class="tabular-nums"></p>
                    <p class="mt-0.5">No. Kuitansi: <strong id="kw-number" class="tabular-nums">{{ $receipt }}</strong></p>
                    @if (!empty($school['npsn']))
                        <p class="mt-0.5 tabular-nums">NPSN: {{ $school['npsn'] }}</p>
                    @endif
                </div>
                <div class="text-right">
                    <h1 class="text-2xl font-bold tracking-tight text-black">KUITANSI</h1>
                    <p class="mt-0.5 text-base font-semibold text-black">{{ $school['name'] ?? 'Administrasi Sekolah' }}</p>
                    @if (!empty($school['address']))
                        <p class="mt-0.5 max-w-60 text-sm leading-snug text-black">{{ $school['address'] }}</p>
                    @endif
                    @if (!empty($school['phone']))
                        <p class="text-sm tabular-nums text-black">{{ $school['phone'] }}</p>
                    @endif
                </div>
            </header>

            <section aria-label="Identitas siswa" class="grid grid-cols-1 gap-x-6 gap-y-3 border-b border-black py-4 text-sm sm:grid-cols-2">
                <div>
                    <p class="font-medium text-black">Siswa</p>
                    <p id="kw-student-name" class="mt-0.5 text-base font-semibold text-black break-words"></p>
                </div>
                <div>
                    <p class="font-medium text-black">NIS</p>
                    <p id="kw-student-nis" class="mt-0.5 text-base font-medium text-black tabular-nums"></p>
                </div>
                <div>
                    <p class="font-medium text-black">Metode pembayaran</p>
                    <p id="kw-method" class="mt-0.5 text-base font-medium text-black"></p>
                </div>
                <div>
                    <p class="font-medium text-black">Periode</p>
                    <p id="kw-period" class="mt-0.5 text-base font-medium text-black tabular-nums"></p>
                </div>
            </section>

            <section aria-label="Rincian pembayaran" class="border-b-2 border-black py-4">
                <table class="w-full border-collapse text-base">
                    <thead>
                        <tr class="border-b border-black text-left text-sm font-semibold">
                            <th scope="col" class="pb-2">Jenis tagihan</th>
                            <th scope="col" class="pb-2 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td id="kw-fee-type" class="py-3 font-medium text-black"></td>
                            <td id="kw-amount-row" class="py-3 text-right font-semibold text-black tabular-nums"></td>
                        </tr>
                    </tbody>
                </table>

                <div class="mt-4 flex justify-end border-t border-black pt-3">
                    <dl class="w-68 space-y-1.5 text-base tabular-nums">
                        <div class="flex items-baseline justify-between gap-4 font-bold">
                            <dt>Total dibayar</dt>
                            <dd id="kw-total"></dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-4 text-sm">
                            <dt>Sisa tagihan</dt>
                            <dd id="kw-remaining" class="font-semibold"></dd>
                        </div>
                    </dl>
                </div>
            </section>

            <div id="kw-void-info" class="mt-4 border border-black px-3.5 py-2.5 text-sm leading-relaxed" hidden>
                <p class="font-bold">PEMBAYARAN DIBATALKAN</p>
                <p id="kw-void-date" class="mt-0.5 tabular-nums"></p>
                <p id="kw-void-reason" class="mt-0.5"></p>
            </div>

            <footer class="mt-8 flex items-end justify-between gap-6 text-sm">
                <p class="max-w-56 leading-snug">Simpan kuitansi ini sebagai bukti pembayaran sah.</p>
                <div class="w-48 text-center">
                    <p>Penerima,</p>
                    <div class="h-14"></div>
                    <p id="kw-receiver" class="border-t border-black pt-1 font-semibold"></p>
                </div>
            </footer>
        </article>
    </div>

    <x-confirm-dialog id="dialog-kw-void" title="Batalkan pembayaran" description="Kuitansi ini akan diberi cap DIBATALKAN beserta alasan pembatalan. Sisa tagihan siswa akan kembali bertambah.">
        <div
            id="kw-void-alert"
            role="alert"
            class="mb-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3.5 py-3 text-base text-danger lg:text-sm"
            hidden
        >
            <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
            <span id="kw-void-alert-text"></span>
        </div>

        <form id="form-kw-void" class="flex flex-col gap-2" novalidate>
            <label for="kw-void-reason-input" class="text-base leading-[1.25] font-semibold text-ink lg:text-sm">Alasan pembatalan <span class="text-danger" aria-hidden="true">*</span></label>
            <textarea
                id="kw-void-reason-input"
                name="reason"
                rows="3"
                required
                maxlength="255"
                aria-describedby="kw-void-reason-error"
                class="w-full rounded-control border border-line-strong bg-surface px-3 py-2.5 text-base text-ink lg:text-sm"
                placeholder="Contoh: Salah input nominal pembayaran"
            ></textarea>
            <p id="kw-void-reason-error" data-error-for="reason" class="text-sm font-medium text-danger" hidden></p>
        </form>

        <x-slot:footer>
            <x-button variant="secondary" data-dialog-close>Batal</x-button>
            <x-button variant="danger" type="submit" form="form-kw-void" id="btn-submit-kw-void">Batalkan pembayaran</x-button>
        </x-slot:footer>
    </x-confirm-dialog>
</x-layouts.guest>
