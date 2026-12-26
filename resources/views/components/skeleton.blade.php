@props(['rows' => 5])

<div role="status" aria-label="Memuat data" class="divide-y divide-line">
    @for ($i = 0; $i < $rows; $i++)
        <div class="flex items-center justify-between gap-4 px-4 py-3.5">
            <div class="skeleton-bar h-3.5 w-24"></div>
            <div class="skeleton-bar h-3.5 grow max-w-56"></div>
            <div class="skeleton-bar hidden h-3.5 w-20 sm:block"></div>
            <div class="skeleton-bar h-5 w-20"></div>
        </div>
    @endfor
    <span class="sr-only">Memuat data…</span>
</div>
