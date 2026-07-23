@props([
    'title' => '',
    'description' => '',
    'noPadding' => false
])

<div
    {{ $attributes->merge([
        'class' => 'mb-8 overflow-hidden rounded-xl border border-outline-variant/20 bg-surface-container-lowest shadow-clinical-card'
    ]) }}
>
    {{-- Header card --}}
    @if($title || isset($headerActions))
        <div
            class="flex flex-col gap-4 border-b border-outline-variant/20 px-4 py-5 sm:px-6 md:flex-row md:items-center md:justify-between"
        >
            {{-- Judul dan deskripsi --}}
            @if($title)
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold leading-snug text-on-surface sm:text-xl">
                        {{ $title }}
                    </h2>

                    @if($description)
                        <p class="mt-1 text-sm leading-relaxed text-on-surface-variant">
                            {{ $description }}
                        </p>
                    @endif
                </div>
            @endif

            {{-- Aksi pada header --}}
            @if(isset($headerActions))
                <div
                    class="flex w-full flex-col gap-3 sm:flex-row sm:items-center md:w-auto md:shrink-0"
                >
                    {{ $headerActions }}
                </div>
            @endif
        </div>
    @endif

    {{-- Konten utama --}}
    <div class="{{ $noPadding ? '' : 'p-4 sm:p-6' }}">
        {{ $slot }}
    </div>

    {{-- Footer --}}
    @if(isset($footer))
        {{ $footer }}
    @endif
</div>