@props([
    'id',
    'title'
])

<div
    id="{{ $id }}"
    class="fixed inset-0 z-60 hidden items-center justify-center bg-gray-950/50 px-4 backdrop-blur-sm transition-opacity"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}_title"
>
    <div
        class="w-full max-w-md overflow-hidden rounded-2xl border border-outline-variant/20 bg-surface-container-lowest shadow-clinical-modal"
    >
        {{-- Header modal --}}
        <div class="flex items-center justify-between border-b border-outline-variant/20 px-5 py-4 sm:px-6">
            <h3
                id="{{ $id }}_title"
                class="text-lg font-semibold text-on-surface"
            >
                {{ $title }}
            </h3>

            <button
                type="button"
                onclick="document.getElementById('{{ $id }}').classList.replace('flex', 'hidden'); document.body.style.overflow = '';"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-outline transition-colors hover:bg-surface-container-low hover:text-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                aria-label="Tutup modal"
            >
                <span
                    class="material-symbols-outlined text-[22px]"
                    aria-hidden="true"
                >
                    close
                </span>
            </button>
        </div>

        {{-- Isi modal --}}
        <div class="space-y-4 px-5 py-5 sm:px-6">
            {{ $slot }}
        </div>

        {{-- Footer modal --}}
        @if(isset($footer))
            <div
                class="flex flex-col-reverse gap-3 border-t border-outline-variant/20 bg-surface-container-low px-5 py-4 sm:flex-row sm:justify-end sm:px-6"
            >
                {{ $footer }}
            </div>
        @endif
    </div>
</div>