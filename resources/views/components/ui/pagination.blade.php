@if ($paginator->hasPages())
    <div
        class="flex flex-col items-center justify-between gap-4 border-t border-outline-variant/20 bg-surface-container-lowest px-4 py-4 text-sm sm:flex-row sm:px-6"
    >
        {{-- Informasi jumlah data --}}
        <p class="text-center text-on-surface-variant sm:text-left">
            Menampilkan
            <span class="font-semibold text-on-surface">
                {{ $paginator->firstItem() }}
            </span>
            hingga
            <span class="font-semibold text-on-surface">
                {{ $paginator->lastItem() }}
            </span>
            dari
            <span class="font-semibold text-on-surface">
                {{ $paginator->total() }}
            </span>
            data
        </p>

        {{-- Navigasi halaman --}}
        <nav
            class="flex flex-wrap items-center justify-center gap-1"
            aria-label="Navigasi halaman"
        >
            {{-- Tombol sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span
                    class="inline-flex h-9 min-w-9 cursor-not-allowed select-none items-center justify-center rounded-lg border border-outline-variant/30 bg-surface-container-low px-3 text-outline opacity-60"
                    aria-disabled="true"
                >
                    &lsaquo;
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-primary/30 bg-white px-3 text-primary transition-colors hover:bg-primary/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                    rel="prev"
                    aria-label="Halaman sebelumnya"
                >
                    &lsaquo;
                </a>
            @endif

            {{-- Nomor halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex h-9 min-w-9 items-center justify-center px-2 text-outline">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span
                                class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg bg-primary px-3 font-semibold text-on-primary shadow-sm"
                                aria-current="page"
                            >
                                {{ $page }}
                            </span>
                        @else
                            <a
                                href="{{ $url }}"
                                class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-primary/30 bg-white px-3 text-primary transition-colors hover:bg-primary/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                                aria-label="Buka halaman {{ $page }}"
                            >
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Tombol selanjutnya --}}
            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-primary/30 bg-white px-3 text-primary transition-colors hover:bg-primary/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                    rel="next"
                    aria-label="Halaman selanjutnya"
                >
                    &rsaquo;
                </a>
            @else
                <span
                    class="inline-flex h-9 min-w-9 cursor-not-allowed select-none items-center justify-center rounded-lg border border-outline-variant/30 bg-surface-container-low px-3 text-outline opacity-60"
                    aria-disabled="true"
                >
                    &rsaquo;
                </span>
            @endif
        </nav>
    </div>
@endif