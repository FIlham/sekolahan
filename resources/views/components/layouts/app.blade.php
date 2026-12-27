@props([
    'title',
    'page',
    'school' => [],
    'breadcrumb' => null,
    'roles' => [],
])

@php
    $schoolName = $school['name'] ?? 'Administrasi Sekolah';
    $schoolInitials = collect(preg_split('/\s+/', trim($schoolName)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('') ?: 'AS';
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $schoolName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="bg-bg text-ink"
    data-page="{{ $page }}"
    data-allowed-roles="{{ implode(',', $roles) }}"
    data-school-name="{{ $schoolName }}"
>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-control focus:bg-accent focus:px-4 focus:py-3 focus:text-base focus:font-semibold focus:text-white"
    >
        Loncat ke konten utama
    </a>

    <div id="app-shell" class="min-h-dvh lg:flex" hidden>
        {{-- Mobile sidebar backdrop --}}
        <div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-ink/35 lg:hidden" hidden></div>

        {{-- Sidebar kiri (240px desktop, drawer kiri di HP) --}}
        <aside
            id="app-sidebar"
            aria-label="Navigasi aplikasi"
            class="sidebar-panel fixed inset-y-0 left-0 z-50 flex w-68 -translate-x-full flex-col border-r border-line bg-surface shadow-(--shadow-overlay) lg:static lg:z-auto lg:w-60 lg:translate-x-0 lg:shrink-0 lg:shadow-none"
        >
            <div class="flex min-h-16 items-center justify-between gap-2 border-b border-line px-4 py-2">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-control bg-accent text-sm font-semibold tracking-tight text-white"
                        aria-hidden="true"
                    >{{ $schoolInitials }}</span>
                    <span class="truncate text-base font-semibold text-ink lg:text-sm" title="{{ $schoolName }}">{{ $schoolName }}</span>
                </div>
                <button
                    type="button"
                    id="sidebar-close"
                    aria-label="Tutup menu navigasi"
                    class="inline-flex min-h-12 shrink-0 items-center gap-1.5 rounded-control border border-line-strong bg-surface px-3 text-base font-semibold text-ink hover:bg-surface-subtle lg:hidden cursor-pointer"
                >
                    <x-icon name="x" class="size-4 shrink-0" />
                    <span>Tutup</span>
                </button>
            </div>

            <nav id="sidebar-nav" aria-label="Navigasi utama" class="flex grow flex-col gap-1.5 overflow-y-auto px-3 py-4"></nav>

            <div class="border-t border-line p-3">
                <div class="mb-2 px-2">
                    <p id="sidebar-user-name" class="truncate text-base font-semibold text-ink lg:text-sm">Memuat…</p>
                    <p id="sidebar-user-role" class="text-sm text-ink-muted"></p>
                </div>
                <button
                    type="button"
                    id="btn-logout"
                    class="flex min-h-12 w-full items-center gap-2.5 rounded-control border border-transparent px-3 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer"
                >
                    <x-icon name="log-out" class="size-4 shrink-0" />
                    <span>Keluar</span>
                </button>
            </div>
        </aside>

        {{-- Kolom konten utama --}}
        <div class="flex min-w-0 grow flex-col">
            <header class="flex min-h-16 items-center justify-between gap-3 border-b border-line bg-surface px-4 py-2 lg:min-h-14 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        id="sidebar-open"
                        aria-label="Buka menu navigasi"
                        aria-controls="app-sidebar"
                        aria-expanded="false"
                        class="inline-flex min-h-12 shrink-0 items-center gap-2 rounded-control border border-line-strong bg-surface px-3 text-base font-semibold text-ink hover:bg-surface-subtle lg:hidden cursor-pointer"
                    >
                        <x-icon name="menu" class="size-5 shrink-0" />
                        <span>Menu</span>
                    </button>
                    <nav aria-label="Lokasi halaman" class="flex min-w-0 flex-wrap items-center gap-1.5 text-sm">
                        @if ($breadcrumb)
                            <a href="{{ $breadcrumb['href'] }}" class="shrink-0 font-medium text-accent hover:underline">{{ $breadcrumb['label'] }}</a>
                            <span class="text-ink-muted" aria-hidden="true">/</span>
                        @endif
                        <span class="truncate font-medium text-ink">{{ $title }}</span>
                    </nav>
                </div>
            </header>

            <main id="main-content" class="grow bg-bg" tabindex="-1">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Keadaan saat sesi sedang dicek --}}
    <div id="auth-gate" class="flex min-h-dvh items-center justify-center bg-bg px-4">
        <div class="flex items-center gap-3 text-base text-ink-muted" role="status">
            <span class="skeleton-bar inline-block size-4 rounded-full"></span>
            <span>Memeriksa sesi…</span>
        </div>
    </div>

    {{-- Keadaan akses ditolak berdasarkan peran --}}
    <div id="access-denied" class="flex min-h-dvh items-center justify-center bg-bg px-4" hidden>
        <div class="w-full max-w-md rounded-panel border border-line bg-surface p-6">
            <h1 class="text-title font-semibold text-ink">Akses halaman dibatasi</h1>
            <p class="mt-2 text-base text-ink-muted">Akun Anda tidak punya izin untuk membuka halaman ini.</p>
            <div class="mt-5">
                <a id="access-denied-home" href="/login" class="inline-flex min-h-12 items-center justify-center rounded-control bg-accent px-4 text-base font-semibold text-white hover:bg-accent-hover lg:min-h-10 lg:text-sm">
                    Kembali ke halaman utama
                </a>
            </div>
        </div>
    </div>

    <div id="toast-region" class="fixed right-4 bottom-24 z-50 flex w-[min(calc(100vw-32px),380px)] flex-col gap-2 lg:bottom-4" aria-live="polite" aria-atomic="true"></div>
</body>
</html>
