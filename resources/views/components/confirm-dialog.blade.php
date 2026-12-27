@props(['id', 'title', 'description' => null])

<dialog
    id="{{ $id }}"
    class="app-dialog app-modal"
    role="alertdialog"
    aria-labelledby="{{ $id }}-title"
    @if ($description) aria-describedby="{{ $id }}-desc" @endif
>
    <div class="flex items-start justify-between gap-4 border-b border-line px-4 py-4 sm:px-6">
        <div class="min-w-0">
            <h2 id="{{ $id }}-title" class="text-title leading-[1.3] font-semibold text-ink">{{ $title }}</h2>
            @if ($description)
                <p id="{{ $id }}-desc" class="mt-1 text-base leading-normal text-ink-muted lg:text-sm">{{ $description }}</p>
            @endif
        </div>
        <button
            type="button"
            data-dialog-close
            aria-label="Tutup dialog {{ $title }}"
            class="inline-flex min-h-12 shrink-0 items-center gap-1.5 rounded-control border border-line-strong bg-surface px-3 text-base font-semibold text-ink hover:bg-surface-subtle lg:min-h-10 lg:text-sm cursor-pointer"
        >
            <x-icon name="x" class="size-4 shrink-0" />
            <span>Tutup</span>
        </button>
    </div>

    <div class="overflow-y-auto px-4 py-5 sm:px-6">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-bg px-4 py-3 sm:px-6">
            {{ $footer }}
        </div>
    @endisset
</dialog>
