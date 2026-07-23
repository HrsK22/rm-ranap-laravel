@props([
    'placeholder' => 'Cari data...',
    'name' => 'search',
    'value' => '',
    'clearUrl' => null,
])

@php
    $hasValue = filled($value);

    /*
     * Jika clearUrl tidak dikirim, hapus hanya parameter pencarian
     * dan halaman pagination. Query lain seperti role tetap dipertahankan.
     */
    if (!$clearUrl) {
        $remainingQuery = request()->except([$name, 'page']);

        $clearUrl = url()->current()
            . (!empty($remainingQuery)
                ? '?' . http_build_query($remainingQuery)
                : '');
    }
@endphp

<div class="relative w-full">
    {{-- Ikon pencarian berubah menjadi tombol X saat pencarian aktif --}}
    @if($hasValue)
        <a
            href="{{ $clearUrl }}"
            class="absolute inset-y-0 left-0 z-10 flex items-center pl-3 text-outline transition-colors hover:text-error focus:outline-none focus-visible:text-error"
            title="Hapus pencarian"
            aria-label="Hapus pencarian"
        >
            <svg
                class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M6 18L18 6M6 6l12 12"
                />
            </svg>
        </a>
    @else
        <span
            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-outline"
            aria-hidden="true"
        >
            <svg
                class="h-5 w-5"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
            </svg>
        </span>
    @endif

    <input
        type="text"
        name="{{ $name }}"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        autocomplete="off"
        enterkeyhint="search"
        {{ $attributes->merge([
            'class' => '
                w-full rounded-lg
                border border-outline-variant
                bg-surface-container-lowest
                py-2.5 pl-10 pr-4
                text-sm text-on-surface
                outline-none
                transition-colors duration-200
                placeholder:text-outline/70
                focus:border-primary
                focus:ring-2
                focus:ring-primary/20
            '
        ]) }}
    >
</div>