@props([
    'name', 
    'label' => null, 
    'placeholder' => '', 
    'value' => '', 
    'rows' => 4, 
    'required' => false, 
    'disabled' => false
])

<div class="w-full">
    <!-- Render Label jika prop 'label' dikirim -->
    @if($label)
        <label for="{{ $name }}" class="block text-sm font-medium text-gray-700 mb-2">
            {{ $label }} 
            @if($required) <span class="text-red-500">*</span> @endif
        </label>
    @endif
    
    <!-- Render Textarea Field -->
    <textarea 
        id="{{ $name }}" 
        name="{{ $name }}" 
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        {{ $required ? 'required' : '' }}
        {{ $disabled ? 'disabled' : '' }}
        {{ $attributes->merge([
            'class' => 'w-full px-4 py-2 border rounded-lg outline-none transition-colors focus:ring-2 focus:ring-blue-500 focus:border-blue-500 ' . 
                       ($errors->has($name) ? 'border-red-500 bg-red-50' : 'border-gray-300')
        ]) }}
    >{{ old($name, $value) }}</textarea>
    
    <!-- Render Pesan Error Validasi Laravel Otomatis -->
    @error($name)
        <p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>