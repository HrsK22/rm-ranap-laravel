@props([
    'name', 
    'label' => null, 
    'type' => 'text', 
    'placeholder' => '', 
    'value' => '', 
    'required' => false, 
    'disabled' => false,
    'icon' => null // Tambahan: Parameter ikon opsional ('email', 'lock', dll)
])

<div class="w-full">
    <!-- Render Label jika prop 'label' dikirim -->
    @if($label)
        <div class="flex items-center justify-between mb-2">
            <label for="{{ $name }}" class="block text-sm font-medium text-gray-700">
                {{ $label }} 
                @if($required) <span class="text-red-500">*</span> @endif
            </label>
            <!-- Slot khusus tambahan di sebelah label (seperti "Lupa Sandi?") -->
            @if(isset($labelExtra))
                {{ $labelExtra }}
            @endif
        </div>
    @endif
    
    <div class="relative">
        <!-- Render Icon Sebelah Kiri jika dikirim -->
        @if($icon)
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                @if($icon === 'email')
                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207" />
                    </svg>
                @elseif($icon === 'lock')
                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                @endif
            </div>
        @endif

        <!-- Render Input Field -->
        <input 
            type="{{ $type }}" 
            id="{{ $name }}" 
            name="{{ $name }}" 
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            {{ $required ? 'required' : '' }}
            {{ $disabled ? 'disabled' : '' }}
            {{ $attributes->merge([
                'class' => 'w-full py-2 border rounded-lg outline-none transition-colors focus:ring-2 focus:ring-blue-500 focus:border-blue-500 ' . 
                           ($icon ? 'pl-10 ' : 'px-4 ') . 
                           ($type === 'password' ? 'pr-10 ' : 'pr-4 ') .
                           ($errors->has($name) ? 'border-red-500 bg-red-50' : 'border-gray-300')
            ]) }}
        >

        <!-- Render Tombol Show/Hide jika typenya Password -->
        @if($type === 'password')
            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                <button type="button" 
                        onclick="const input = document.getElementById('{{ $name }}'); input.type = input.type === 'password' ? 'text' : 'password';" 
                        class="text-gray-400 hover:text-gray-600 focus:outline-none transition-colors" 
                        title="Tampilkan/Sembunyikan sandi">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </button>
            </div>
        @endif
    </div>
    
    <!-- Render Pesan Error Validasi -->
    @error($name)
        <p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>