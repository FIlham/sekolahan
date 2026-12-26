<x-layouts.app title="Tagihan anak" page="tagihan-anak" :school="$school" :roles="['ortu']">
    <div class="mx-auto w-full max-w-2xl">
        <div class="border-b border-line px-4 py-5 lg:px-6">
            <h1 class="text-xl font-semibold tracking-tight text-ink">Tagihan anak</h1>
            <p class="mt-1 text-sm text-ink-muted">Informasi tagihan dan status pembayaran (hanya baca).</p>
        </div>

        {{-- Hierarki angka tunggal mengikuti finexy.png --}}
        <section aria-label="Total belum dibayar" class="border-b border-line px-4 py-6 lg:px-6">
            <p class="text-xs font-medium text-ink-muted">Total belum dibayar</p>
            <p id="ortu-total-unpaid" class="mt-2 text-metric leading-tight font-semibold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-7 w-36 align-middle"></span>
            </p>
            <p id="ortu-total-note" class="mt-1.5 text-xs text-ink-muted" hidden></p>
        </section>

        <div id="ortu-list-region"></div>
        <div id="ortu-pagination"></div>
    </div>
</x-layouts.app>
