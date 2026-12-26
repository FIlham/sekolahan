@php
    $schoolName = $school['name'] ?? 'Administrasi Sekolah';
    $schoolInitials = collect(preg_split('/\s+/', trim($schoolName)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('') ?: 'AS';
    $demoAccounts = [
        ['role' => 'admin', 'label' => 'Admin'],
        ['role' => 'bendahara', 'label' => 'Bendahara'],
        ['role' => 'guru', 'label' => 'Guru'],
        ['role' => 'kepsek', 'label' => 'Kepsek'],
        ['role' => 'ortu', 'label' => 'Orang tua'],
    ];
@endphp

<x-layouts.guest title="Masuk" page="login" :school="$school">
    <main id="main-content" class="flex min-h-dvh flex-col items-center justify-center bg-bg px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="mb-6 flex items-center gap-3">
                <span
                    class="inline-flex size-9 shrink-0 items-center justify-center rounded-control bg-accent text-sm font-semibold text-white"
                    aria-hidden="true"
                >{{ $schoolInitials }}</span>
                <div class="min-w-0">
                    <h1 class="truncate text-base font-semibold text-ink">{{ $schoolName }}</h1>
                    <p class="text-xs text-ink-muted">Sistem administrasi sekolah</p>
                </div>
            </div>

            <div class="rounded-panel border border-line bg-surface p-6">
                <h2 class="text-xl font-semibold tracking-tight text-ink">Masuk</h2>
                <p class="mt-1 text-sm text-ink-muted">Gunakan email dan password akun sekolah Anda.</p>

                <div
                    id="login-alert"
                    role="alert"
                    class="mt-4 flex items-start gap-2 rounded-control border border-danger-border bg-danger-bg px-3 py-2.5 text-sm text-danger"
                    hidden
                >
                    <x-icon name="alert-circle" class="mt-0.5 size-4 shrink-0" />
                    <span id="login-alert-text"></span>
                </div>

                <div
                    id="login-expired"
                    role="status"
                    class="mt-4 flex items-start gap-2 rounded-control border border-warning-border bg-warning-bg px-3 py-2.5 text-sm text-warning"
                    hidden
                >
                    <x-icon name="clock" class="mt-0.5 size-4 shrink-0" />
                    <span>Sesi Anda telah berakhir. Silakan masuk kembali.</span>
                </div>

                <form id="login-form" class="mt-5 flex flex-col gap-4" novalidate>
                    <div class="flex flex-col gap-1.5">
                        <label for="login-email" class="text-sm font-medium text-ink">Email</label>
                        <input
                            id="login-email"
                            name="email"
                            type="email"
                            required
                            autocomplete="username"
                            aria-describedby="login-email-error"
                            class="min-h-11 w-full rounded-control border border-line bg-surface px-3 text-sm text-ink placeholder:text-ink-muted/70 focus:border-accent focus:outline-none lg:min-h-10"
                            placeholder="nama@sekolah.sch.id"
                        >
                        <p id="login-email-error" data-error-for="email" class="text-xs text-danger" hidden></p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="login-password" class="text-sm font-medium text-ink">Password</label>
                        <div class="relative">
                            <input
                                id="login-password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                aria-describedby="login-password-error"
                                class="min-h-11 w-full rounded-control border border-line bg-surface py-2 pr-12 pl-3 text-sm text-ink placeholder:text-ink-muted/70 focus:border-accent focus:outline-none lg:min-h-10"
                                placeholder="Masukkan password"
                            >
                            <button
                                type="button"
                                id="toggle-password"
                                aria-label="Tampilkan password"
                                aria-pressed="false"
                                class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-control text-ink-muted hover:text-ink cursor-pointer"
                            >
                                <x-icon name="eye" class="size-4" data-eye-show />
                                <x-icon name="eye-off" class="size-4" data-eye-hide hidden />
                            </button>
                        </div>
                        <p id="login-password-error" data-error-for="password" class="text-xs text-danger" hidden></p>
                    </div>

                    <x-button type="submit" variant="primary" size="touch" id="login-submit" class="mt-1 w-full">
                        Masuk
                    </x-button>
                </form>

                @if (app()->isLocal())
                    <div class="mt-6 border-t border-line pt-4">
                        <p class="text-xs font-medium text-ink-muted">Akun demo (khusus pengembangan)</p>
                        <div class="mt-2.5 flex flex-wrap gap-2">
                            @foreach ($demoAccounts as $account)
                                <button
                                    type="button"
                                    data-demo-email="{{ $account['role'] }}@demo.test"
                                    class="inline-flex min-h-9 items-center rounded-control border border-line bg-surface-subtle px-2.5 text-xs font-medium text-ink hover:bg-surface-hover cursor-pointer"
                                >
                                    {{ $account['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </main>
</x-layouts.guest>
