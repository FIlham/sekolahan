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
        <div class="w-full max-w-md">
            <div class="mb-6 flex items-center gap-3">
                <span
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-control bg-accent text-base font-bold text-white"
                    aria-hidden="true"
                >{{ $schoolInitials }}</span>
                <div class="min-w-0">
                    <h1 class="truncate text-title leading-[1.3] font-semibold text-ink">{{ $schoolName }}</h1>
                    <p class="text-sm text-ink-muted">Sistem administrasi sekolah</p>
                </div>
            </div>

            <div class="rounded-panel border border-line bg-surface p-6">
                <h2 class="text-title leading-[1.3] font-semibold tracking-tight text-ink">Masuk</h2>
                <p class="mt-1 text-base text-ink-muted lg:text-sm">Gunakan email dan password akun sekolah Anda.</p>

                <div
                    id="login-alert"
                    role="alert"
                    class="mt-4 flex items-start gap-2.5 rounded-control border border-danger-border bg-danger-bg px-3.5 py-3 text-base text-danger lg:text-sm"
                    hidden
                >
                    <x-icon name="alert-circle" class="mt-0.5 size-5 shrink-0" />
                    <span id="login-alert-text"></span>
                </div>

                <div
                    id="login-expired"
                    role="status"
                    class="mt-4 flex items-start gap-2.5 rounded-control border border-warning-border bg-warning-bg px-3.5 py-3 text-base text-warning lg:text-sm"
                    hidden
                >
                    <x-icon name="clock" class="mt-0.5 size-5 shrink-0" />
                    <span>Sesi Anda sudah berakhir. Silakan masuk kembali.</span>
                </div>

                <form id="login-form" class="mt-5 flex flex-col gap-5" novalidate>
                    <div class="flex flex-col gap-1.5">
                        <label for="login-email" class="text-base leading-[1.25] font-semibold text-ink">Email</label>
                        <input
                            id="login-email"
                            name="email"
                            type="email"
                            required
                            autocomplete="username"
                            aria-describedby="login-email-error"
                            class="min-h-12 w-full rounded-control border border-line-strong bg-surface px-3.5 text-base text-ink placeholder:text-ink-muted/75"
                            placeholder="nama@sekolah.sch.id"
                        >
                        <p id="login-email-error" data-error-for="email" class="text-sm font-medium text-danger" hidden></p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="login-password" class="text-base leading-[1.25] font-semibold text-ink">Password</label>
                        <div class="flex items-stretch gap-2">
                            <input
                                id="login-password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                aria-describedby="login-password-error"
                                class="min-h-12 min-w-0 grow rounded-control border border-line-strong bg-surface px-3.5 text-base text-ink placeholder:text-ink-muted/75"
                                placeholder="Masukkan password"
                            >
                            <button
                                type="button"
                                id="toggle-password"
                                aria-label="Tampilkan password"
                                aria-pressed="false"
                                class="inline-flex min-h-12 shrink-0 items-center gap-1.5 rounded-control border border-line-strong bg-surface px-3 text-sm font-semibold text-ink hover:bg-surface-subtle cursor-pointer"
                            >
                                <x-icon name="eye" class="size-4 shrink-0" data-eye-show />
                                <x-icon name="eye-off" class="size-4 shrink-0" data-eye-hide hidden />
                                <span data-toggle-label>Lihat</span>
                            </button>
                        </div>
                        <p id="login-password-error" data-error-for="password" class="text-sm font-medium text-danger" hidden></p>
                    </div>

                    <x-button type="submit" variant="primary" size="touch" id="login-submit" class="mt-1 w-full">
                        Masuk
                    </x-button>
                </form>

                @if (app()->isLocal())
                    <div class="mt-6 border-t border-line pt-4">
                        <p class="text-sm font-medium text-ink-muted">Akun demo (khusus pengembangan)</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($demoAccounts as $account)
                                <button
                                    type="button"
                                    data-demo-email="{{ $account['role'] }}@demo.test"
                                    class="inline-flex min-h-12 items-center rounded-control border border-line-strong bg-surface px-3.5 text-sm font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 cursor-pointer"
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
