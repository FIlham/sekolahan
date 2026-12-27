@props(['title', 'page', 'school' => []])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $school['name'] ?? 'Administrasi Sekolah' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-bg text-ink" data-page="{{ $page }}" data-school-name="{{ $school['name'] ?? 'Administrasi Sekolah' }}">
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-control focus:bg-accent focus:px-4 focus:py-3 focus:text-base focus:font-semibold focus:text-white"
    >
        Loncat ke konten utama
    </a>

    {{ $slot }}

    <div id="toast-region" class="no-print fixed right-4 bottom-4 z-50 flex w-[min(calc(100vw-32px),380px)] flex-col gap-2" aria-live="polite" aria-atomic="true"></div>
</body>
</html>
