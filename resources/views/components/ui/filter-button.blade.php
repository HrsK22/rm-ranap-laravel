@props([
    'targetId',
    'label' => 'Filter',
    'activeCount' => 0,
])

@php
    $hasActiveFilter = (int) $activeCount > 0;
@endphp

<button
    type="button"
    onclick="document.getElementById('{{ $targetId }}').classList.replace('hidden', 'flex'); document.body.style.overflow = 'hidden';"
    class="
        inline-flex items-center justify-center gap-2
        rounded-lg border px-4 py-2.5
        text-sm font-semibold
        transition-colors duration-200
        focus:outline-none
        focus-visible:ring-2
        focus-visible:ring-primary/30
        {{ $hasActiveFilter
            ? 'border-primary bg-primary/10 text-primary hover:bg-primary/15'
            : 'border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:bg-surface-container-low'
        }}
    "
    aria-haspopup="dialog"
    aria-controls="{{ $targetId }}"
>
    <span
        class="material-symbols-outlined text-[18px]"
        aria-hidden="true"
    >
        filter_list
    </span>

    <span>{{ $label }}</span>

    @if($hasActiveFilter)
        <span
            class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-primary px-1.5 text-[11px] font-bold text-on-primary"
            aria-label="{{ $activeCount }} filter aktif"
        >
            {{ $activeCount }}
        </span>
    @endif
</button>