<x-layouts.app title="Ringkasan" page="ringkasan" :school="$school" :roles="['admin', 'kepsek']">
    <div class="border-b border-line bg-surface px-4 py-6 lg:px-8">
        <h1 class="text-title leading-[1.3] font-semibold tracking-tight text-ink">Ringkasan</h1>
        <p id="ringkasan-subtitle" class="mt-1 text-base text-ink-muted lg:text-sm">Pantauan siswa aktif, presensi hari ini, dan tagihan sekolah.</p>
    </div>

    <div id="ringkasan-error" role="alert" class="mx-4 mt-4 flex items-start gap-2.5 rounded-control border border-danger-border bg-danger-bg px-4 py-3 text-base text-danger lg:mx-8 lg:text-sm" hidden>
        <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
        <span id="ringkasan-error-text"></span>
    </div>

    {{-- Pita 4 angka tanpa kartu di dalam kartu --}}
    <section
        id="ringkasan-metrics"
        aria-label="Ringkasan utama"
        class="grid grid-cols-1 divide-y divide-line border-b border-line bg-surface sm:grid-cols-2 sm:divide-y-0 lg:grid-cols-4 lg:divide-x"
    >
        <div class="px-4 py-6 sm:border-b sm:border-r sm:border-line lg:border-b-0 lg:border-r-0 lg:px-8">
            <p class="text-sm font-medium text-ink-muted">Siswa aktif</p>
            <p id="metric-active-students" class="mt-2 text-metric leading-[1.2] font-bold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-8 w-20 align-middle"></span>
            </p>
            <p class="mt-1.5 text-sm text-ink-muted">Terdaftar aktif saat ini</p>
        </div>

        <div class="px-4 py-6 sm:border-b sm:border-line lg:border-b-0 lg:px-8">
            <p class="text-sm font-medium text-ink-muted">Presensi hari ini</p>
            <div id="metric-attendance" class="mt-2">
                <span class="skeleton-bar inline-block h-8 w-28 align-middle"></span>
            </div>
        </div>

        <div class="px-4 py-6 sm:border-r sm:border-line lg:border-r-0 lg:px-8">
            <p class="text-sm font-medium text-ink-muted">Total belum dibayar</p>
            <p id="metric-outstanding" class="mt-2 text-metric leading-[1.2] font-bold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-8 w-40 align-middle"></span>
            </p>
            <p class="mt-1.5 text-sm text-ink-muted">Sisa dari seluruh tagihan</p>
        </div>

        <div class="px-4 py-6 lg:px-8">
            <p class="text-sm font-medium text-ink-muted">Diterima bulan ini</p>
            <p id="metric-received" class="mt-2 text-metric leading-[1.2] font-bold tracking-tight text-ink tabular-nums">
                <span class="skeleton-bar inline-block h-8 w-40 align-middle"></span>
            </p>
            <p class="mt-1.5 text-sm text-ink-muted">Pembayaran sah (tidak dibatalkan)</p>
        </div>
    </section>

    <div class="px-4 py-6 lg:px-8">
        <div class="flex flex-wrap items-center gap-2">
            <x-button href="/tagihan" variant="secondary" size="md">
                <x-icon name="receipt" class="size-4" />
                Lihat daftar tagihan
            </x-button>
            <x-button href="/siswa" variant="secondary" size="md">
                <x-icon name="users" class="size-4" />
                Lihat daftar siswa
            </x-button>
            <x-button href="/presensi" variant="secondary" size="md" id="link-presensi-quick" hidden>
                <x-icon name="clipboard-check" class="size-4" />
                Isi presensi
            </x-button>
        </div>
    </div>
</x-layouts.app>
