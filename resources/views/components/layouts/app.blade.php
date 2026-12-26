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
        class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-control focus:bg-accent focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white"
    >
        Loncat ke konten utama
    </a>

    <div id="app-shell" class="min-h-dvh lg:flex" hidden>
        {{-- Mobile sidebar backdrop --}}
        <div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-ink/35 lg:hidden" hidden></div>

        {{-- Sidebar kiri (240px desktop, drawer di mobile) --}}
        <aside
            id="app-sidebar"
            aria-label="Navigasi aplikasi"
            class="sidebar-panel fixed inset-y-0 left-0 z-50 flex w-60 -translate-x-full flex-col border-r border-line bg-surface lg:static lg:z-auto lg:translate-x-0 lg:shrink-0"
        >
            <div class="flex h-14 items-center justify-between gap-2 border-b border-line px-4">
                <div class="flex min-w-0 items-center gap-2.5">
                    <span
                        class="inline-flex size-7 shrink-0 items-center justify-center rounded-control bg-accent text-xs font-semibold tracking-tight text-white"
                        aria-hidden="true"
                    >{{ $schoolInitials }}</span>
                    <span class="truncate text-sm font-semibold text-ink" title="{{ $schoolName }}">{{ $schoolName }}</span>
                </div>
                <button
                    type="button"
                    id="sidebar-close"
                    aria-label="Tutup menu navigasi"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-control text-ink-muted hover:bg-surface-subtle hover:text-ink lg:hidden cursor-pointer"
                >
                    <x-icon name="x" class="size-5" />
                </button>
            </div>

            <nav id="sidebar-nav" aria-label="Navigasi utama" class="flex grow flex-col gap-1 overflow-y-auto px-3 py-4"></nav>

            <div class="border-t border-line p-3">
                <div class="mb-2 px-2">
                    <p id="sidebar-user-name" class="truncate text-sm font-medium text-ink">Memuat…</p>
                    <p id="sidebar-user-role" class="text-xs text-ink-muted"></p>
                </div>
                <button
                    type="button"
                    id="btn-logout"
                    class="flex min-h-11 w-full items-center gap-2.5 rounded-control px-2.5 text-sm font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink lg:min-h-9 cursor-pointer"
                >
                    <x-icon name="log-out" class="size-4 shrink-0" />
                    <span>Keluar</span>
                </button>
            </div>
        </aside>

        {{-- Kolom konten utama --}}
        <div class="flex min-w-0 grow flex-col">
            <header class="flex h-14 items-center justify-between gap-3 border-b border-line bg-surface px-4 lg:px-8">
                <div class="flex min-w-0 items-center gap-2">
                    <button
                        type="button"
                        id="sidebar-open"
                        aria-label="Buka menu navigasi"
                        aria-controls="app-sidebar"
                        aria-expanded="false"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-control text-ink-muted hover:bg-surface-subtle hover:text-ink lg:hidden cursor-pointer"
                    >
                        <x-icon name="menu" class="size-5" />
                    </button>
                    <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-1.5 text-sm">
                        @if ($breadcrumb)
                            <a href="{{ $breadcrumb['href'] }}" class="shrink-0 text-ink-muted hover:text-ink">{{ $breadcrumb['label'] }}</a>
                            <span class="text-ink-muted" aria-hidden="true">/</span>
                        @endif
                        <span class="truncate font-medium text-ink">{{ $title }}</span>
                    </nav>
                </div>
            </header>

            <main id="main-content" class="grow bg-surface" tabindex="-1">
                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Keadaan saat sesi sedang dicek --}}
    <div id="auth-gate" class="flex min-h-dvh items-center justify-center bg-bg px-4">
        <div class="flex items-center gap-3 text-sm text-ink-muted" role="status">
            <span class="skeleton-bar inline-block size-4 rounded-full"></span>
            <span>Memeriksa sesi…</span>
        </div>
    </div>

    {{-- Keadaan akses ditolak berdasarkan peran --}}
    <div id="access-denied" class="flex min-h-dvh items-center justify-center bg-bg px-4" hidden>
        <div class="w-full max-w-md rounded-panel border border-line bg-surface p-6">
            <h1 class="text-base font-semibold text-ink">Akses halaman dibatasi</h1>
            <p class="mt-2 text-sm text-ink-muted">Akun Anda tidak memiliki izin untuk membuka halaman ini.</p>
            <div class="mt-5">
                <a id="access-denied-home" href="/login" class="inline-flex min-h-11 items-center justify-center rounded-control bg-accent px-4 text-sm font-medium text-white hover:bg-accent-hover lg:min-h-9">
                    Kembali ke halaman utama
                </a>
            </div>
        </div>
    </div>

    <div id="toast-region" class="fixed right-4 bottom-20 z-50 flex w-[min(calc(100vw-32px),360px)] flex-col gap-2 lg:bottom-4" aria-live="polite" aria-atomic="true"></div>
</body>
</html>
