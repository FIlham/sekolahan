<x-layouts.app title="Tagihan anak" page="tagihan-anak" :school="$school" :roles="['ortu']">
    <div class="mx-auto w-full max-w-2xl">
        {{-- 1. Total belum dibayar + 2. Jatuh tempo terdekat --}}
        <section aria-label="Ringkasan tagihan" class="border-b border-line bg-surface px-4 py-6 lg:px-6">
            <h1 class="text-title leading-[1.3] font-semibold tracking-tight text-ink">Tagihan anak</h1>
            <p class="mt-4 text-sm font-medium text-ink-muted">Total yang belum dibayar</p>
            <p id="ortu-total-unpaid" class="mt-1 text-metric leading-[1.2] font-bold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-8 w-44 align-middle"></span>
            </p>
            <p id="ortu-nearest-due" class="mt-2 text-base font-medium text-ink-muted tabular-nums" hidden></p>
        </section>

        <div id="ortu-list-region" class="pb-8"></div>
    </div>
</x-layouts.app>
