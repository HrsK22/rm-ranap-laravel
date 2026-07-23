@props([
    'name',
    'label' => null,
    'required' => false,
    'disabled' => false
])

<div class="w-full">
    {{-- Label --}}
    @if($label)
        <label
            for="{{ $name }}"
            class="mb-2 block text-sm font-medium leading-5 text-on-surface-variant"
        >
            {{ $label }}

            @if($required)
                <span class="text-error">*</span>
            @endif
        </label>
    @endif

    {{-- Select field --}}
    <div class="relative">
        <select
            id="{{ $name }}"
            name="{{ $name }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            {{ $attributes->merge([
                'class' =>
                    'w-full appearance-none rounded-lg border bg-surface-container-lowest px-4 py-3 pr-11 text-sm text-on-surface outline-none transition-colors duration-200 ' .
                    'focus:border-primary focus:ring-2 focus:ring-primary/20 ' .
                    'disabled:cursor-not-allowed disabled:bg-surface-container disabled:text-outline ' .
                    ($errors->has($name)
                        ? 'border-error bg-error-container/20 focus:border-error focus:ring-error/20'
                        : 'border-outline-variant')
            ]) }}
        >
            {{ $slot }}
        </select>

        {{-- Ikon dropdown --}}
        <span
            class="material-symbols-outlined pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[20px] text-outline"
            aria-hidden="true"
        >
            expand_more
        </span>
    </div>

    {{-- Pesan validasi --}}
    @error($name)
        <p class="mt-1.5 text-sm font-medium leading-5 text-error">
            {{ $message }}
        </p>
    @enderror
</div>