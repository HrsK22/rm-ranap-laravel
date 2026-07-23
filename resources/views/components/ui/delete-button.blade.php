@props([
    'action',
    'targetModal' => 'modalDelete'
])

<button
    type="button"
    onclick="openDeleteModal('{{ $action }}', '{{ $targetModal }}')"
    title="Hapus Data"
    {{ $attributes->merge([
        'class' => '
            inline-flex h-9 w-9
            items-center justify-center
            rounded-lg
            bg-error-container
            text-error
            transition-colors duration-200
            hover:bg-error/10
            focus:outline-none
            focus-visible:ring-2
            focus-visible:ring-error/30
        '
    ]) }}
>
    <svg
        class="h-4 w-4"
        fill="none"
        stroke="currentColor"
        viewBox="0 0 24 24"
        aria-hidden="true"
    >
        <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
        />
    </svg>
</button>