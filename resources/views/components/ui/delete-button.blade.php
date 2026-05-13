@props(['action', 'targetModal' => 'modalDelete'])

<!-- Tombol Hapus yang memicu Javascript untuk membuka Modal -->
<button type="button"
    onclick="openDeleteModal('{{ $action }}', '{{ $targetModal }}')"
    {{ $attributes->merge(['class' => 'w-8 h-8 rounded-md bg-red-50 text-red-600 hover:bg-red-100 flex items-center justify-center transition focus:outline-none focus:ring-2 focus:ring-red-500']) }}
    title="Hapus Data">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
    </svg>
</button>