@props([
    'id' => 'modalLoading',
    'title' => 'Memproses Data',
    'description' => 'Mohon tunggu sebentar...',
    'note' => 'Jangan menutup halaman selama proses berlangsung.',
])

<div
    id="{{ $id }}"
    class="fixed inset-0 z-80 hidden items-center justify-center bg-gray-950/60 px-4 backdrop-blur-sm"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}_title"
    aria-describedby="{{ $id }}_description"
>
    <div
        class="flex w-full max-w-sm flex-col items-center rounded-2xl border border-outline-variant/20 bg-surface-container-lowest p-8 text-center shadow-clinical-modal"
    >
        {{-- Loading indicator --}}
        <div
            class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-primary/10"
            aria-hidden="true"
        >
            <svg
                class="h-10 w-10 animate-spin text-primary"
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
            >
                <circle
                    class="opacity-25"
                    cx="12"
                    cy="12"
                    r="10"
                    stroke="currentColor"
                    stroke-width="4"
                ></circle>

                <path
                    class="opacity-75"
                    fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                ></path>
            </svg>
        </div>

        {{-- Judul --}}
        <h3
            id="{{ $id }}_title"
            class="text-lg font-semibold text-on-surface"
        >
            {{ $title }}
        </h3>

        {{-- Deskripsi --}}
        <p
            id="{{ $id }}_description"
            class="mt-2 text-sm leading-relaxed text-on-surface-variant"
        >
            {{ $description }}
        </p>

        @if($note)
            <div
                class="mt-5 w-full rounded-lg bg-surface-container-low px-4 py-3"
            >
                <p class="text-xs leading-relaxed text-on-surface-variant">
                    {{ $note }}
                </p>
            </div>
        @endif
    </div>
</div>