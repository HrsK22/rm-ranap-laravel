@props(['name', 'label', 'checked' => false])

<div class="flex items-center">
    <input 
        id="{{ $name }}" 
        name="{{ $name }}" 
        type="checkbox" 
        {{ $checked ? 'checked' : '' }}
        {{ $attributes->merge(['class' => 'h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded cursor-pointer transition-colors']) }}
    >
    @if($label)
        <label for="{{ $name }}" class="ml-2 block text-sm text-gray-600 cursor-pointer select-none">
            {{ $label }}
        </label>
    @endif
</div>