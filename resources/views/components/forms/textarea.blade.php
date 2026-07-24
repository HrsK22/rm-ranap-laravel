@props([
    'name',
    'label' => null,
    'placeholder' => '',
    'value' => '',
    'rows' => 4,
    'required' => false,
    'disabled' => false,
])

<div class="w-full">
    {{-- Label textarea --}}
    @if($label)
        <div class="mb-2 flex items-center justify-between gap-3">
            <label
                for="{{ $name }}"
                class="block text-sm font-medium leading-5 text-on-surface-variant"
            >
                {{ $label }}

                @if($required)
                    <span class="text-error">*</span>
                @endif
            </label>

            {{-- Slot tambahan di samping label --}}
            @if(isset($labelExtra))
                {{ $labelExtra }}
            @endif
        </div>
    @endif

    <div class="relative rounded-lg">
        {{-- Textarea field --}}
        <textarea
            id="{{ $name }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}

            {{ $attributes->merge([
                'class' =>
                    'w-full rounded-lg border bg-surface-container-lowest px-4 py-3 text-sm text-on-surface outline-none transition duration-200 placeholder:text-outline/60 ' .
                    'focus:border-primary focus:ring-2 focus:ring-primary/20 ' .
                    'disabled:cursor-not-allowed disabled:bg-surface-container disabled:text-outline ' .
                    ($errors->has($name)
                        ? 'border-error bg-error-container/20 focus:border-error focus:ring-error/20'
                        : 'border-outline-variant')
            ]) }}
        >{{ old($name, $value) }}</textarea>
    </div>

    {{-- Pesan error validasi --}}
    @error($name)
        <p class="mt-1.5 text-sm font-medium leading-5 text-error">
            {{ $message }}
        </p>
    @enderror
</div>