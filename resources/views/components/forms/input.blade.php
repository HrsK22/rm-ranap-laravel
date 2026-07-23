@props([
    'name',
    'label' => null,
    'type' => 'text',
    'placeholder' => '',
    'value' => '',
    'required' => false,
    'disabled' => false,
    'icon' => null
])

<div class="w-full">
    {{-- Label input --}}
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

    <div class="clinical-focus-ring relative rounded-lg">
        {{-- Ikon sebelah kiri --}}
        @if($icon)
            <div
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-outline"
                aria-hidden="true"
            >
                @if($icon === 'email')
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"
                        />
                    </svg>
                @elseif($icon === 'lock')
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                        />
                    </svg>
                @endif
            </div>
        @endif

        {{-- Input field --}}
        <input
            type="{{ $type }}"
            id="{{ $name }}"
            name="{{ $name }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}

            {{ $attributes->merge([
                'class' =>
                    'w-full rounded-lg border bg-surface-container-lowest py-3 text-sm text-on-surface outline-none transition duration-200 placeholder:text-outline/60 ' .
                    'focus:border-primary focus:ring-2 focus:ring-primary/20 ' .
                    'disabled:cursor-not-allowed disabled:bg-surface-container disabled:text-outline ' .
                    ($icon ? 'pl-11 ' : 'pl-4 ') .
                    ($type === 'password' ? 'pr-12 ' : 'pr-4 ') .
                    ($errors->has($name)
                        ? 'border-error bg-error-container/20 focus:border-error focus:ring-error/20'
                        : 'border-outline-variant')
            ]) }}
        >

        {{-- Tombol tampilkan/sembunyikan password --}}
        @if($type === 'password')
            <div class="absolute inset-y-0 right-0 flex items-center pr-4">
                <button
                    type="button"
                    onclick="const input = document.getElementById('{{ $name }}'); input.type = input.type === 'password' ? 'text' : 'password';"
                    class="rounded-md text-outline transition-colors duration-200 hover:text-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                    title="Tampilkan/Sembunyikan sandi"
                >
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                        />

                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                        />
                    </svg>
                </button>
            </div>
        @endif
    </div>

    {{-- Pesan error validasi --}}
    @error($name)
        <p class="mt-1.5 text-sm font-medium leading-5 text-error">
            {{ $message }}
        </p>
    @enderror
</div>