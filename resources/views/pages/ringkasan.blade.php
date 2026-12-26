<x-layouts.app title="Ringkasan" page="ringkasan" :school="$school" :roles="['admin', 'kepsek']">
    <div class="border-b border-line px-4 py-6 lg:px-8">
        <h1 class="text-xl font-semibold tracking-tight text-ink">Ringkasan</h1>
        <p id="ringkasan-subtitle" class="mt-1 text-sm text-ink-muted">Pantauan siswa aktif, presensi hari ini, dan tagihan sekolah.</p>
    </div>

    <div id="ringkasan-error" role="alert" class="mx-4 mt-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3.5 py-2.5 text-sm text-danger lg:mx-8" hidden>
        <x-icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
        <span id="ringkasan-error-text"></span>
    </div>

    {{-- Pita 4 angka tanpa kartu (pola invoices.png + hierarki angka finexy.png) --}}
    <section
        id="ringkasan-metrics"
        aria-label="Ringkasan utama"
        class="grid grid-cols-1 divide-y divide-line border-b border-line sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x"
    >
        <div class="px-4 py-6 sm:border-b sm:border-r sm:border-line lg:border-b-0 lg:border-r-0 lg:px-8">
            <p class="text-xs font-medium text-ink-muted">Siswa aktif</p>
            <p id="metric-active-students" class="mt-2 text-metric leading-tight font-semibold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-7 w-16 align-middle"></span>
            </p>
            <p class="mt-1.5 text-xs text-ink-muted">Terdaftar aktif saat ini</p>
        </div>

        <div class="px-4 py-6 sm:border-b sm:border-line lg:border-b-0 lg:px-8">
            <p class="text-xs font-medium text-ink-muted">Presensi hari ini</p>
            <div id="metric-attendance" class="mt-2">
                <span class="skeleton-bar inline-block h-7 w-24 align-middle"></span>
            </div>
        </div>

        <div class="px-4 py-6 sm:border-r sm:border-line lg:border-r-0 lg:px-8">
            <p class="text-xs font-medium text-ink-muted">Total tunggakan</p>
            <p id="metric-outstanding" class="mt-2 text-metric leading-tight font-semibold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-7 w-36 align-middle"></span>
            </p>
            <p class="mt-1.5 text-xs text-ink-muted">Belum dibayar dari seluruh tagihan</p>
        </div>

        <div class="px-4 py-6 lg:px-8">
            <p class="text-xs font-medium text-ink-muted">Diterima bulan ini</p>
            <p id="metric-received" class="mt-2 text-metric leading-tight font-semibold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-7 w-36 align-middle"></span>
            </p>
            <p class="mt-1.5 text-xs text-ink-muted">Pembayaran sah (tidak dibatalkan)</p>
        </div>
    </section>

    <div class="px-4 py-6 lg:px-8">
        <div class="flex flex-wrap items-center gap-3">
            <x-button href="/tagihan" variant="secondary">
                <x-icon name="receipt" class="size-4" />
                Lihat daftar tagihan
            </x-button>
            <x-button href="/siswa" variant="secondary">
                <x-icon name="users" class="size-4" />
                Lihat daftar siswa
            </x-button>
            <x-button href="/presensi" variant="secondary" id="link-presensi-quick" hidden>
                <x-icon name="clipboard-check" class="size-4" />
                Isi presensi
            </x-button>
        </div>
    </div>
</x-layouts.app>
