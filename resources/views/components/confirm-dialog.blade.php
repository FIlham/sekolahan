@props(['id', 'title', 'description' => null])

<dialog
    id="{{ $id }}"
    class="app-dialog app-modal"
    role="alertdialog"
    aria-labelledby="{{ $id }}-title"
    @if ($description) aria-describedby="{{ $id }}-desc" @endif
>
    <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
        <div class="min-w-0">
            <h2 id="{{ $id }}-title" class="text-base font-semibold text-ink">{{ $title }}</h2>
            @if ($description)
                <p id="{{ $id }}-desc" class="mt-1 text-sm text-ink-muted">{{ $description }}</p>
            @endif
        </div>
        <button
            type="button"
            data-dialog-close
            aria-label="Tutup dialog {{ $title }}"
            class="inline-flex size-9 shrink-0 items-center justify-center rounded-control text-ink-muted hover:bg-surface-subtle hover:text-ink cursor-pointer"
        >
            <x-icon name="x" class="size-4" />
        </button>
    </div>

    <div class="overflow-y-auto px-6 py-5">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line bg-bg px-6 py-3">
            {{ $footer }}
        </div>
    @endisset
</dialog>
