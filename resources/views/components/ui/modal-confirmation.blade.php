@props([
    'id' => 'modalConfirmation'
])

<div
    id="{{ $id }}"
    class="fixed inset-0 z-70 hidden items-center justify-center bg-gray-950/50 px-4 backdrop-blur-sm transition-opacity"
>
    <div
        class="w-full max-w-sm overflow-hidden rounded-2xl border border-outline-variant/20 bg-surface-container-lowest p-6 text-center shadow-clinical-modal sm:p-8"
    >
        {{-- Ikon peringatan --}}
        <div
            class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-error-container text-error"
            aria-hidden="true"
        >
            <svg
                class="h-7 w-7"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                />
            </svg>
        </div>

        <h3
            id="{{ $id }}_title"
            class="text-lg font-semibold text-on-surface"
        >
            Konfirmasi
        </h3>

        <p
            id="{{ $id }}_message"
            class="mt-2 text-sm leading-relaxed text-on-surface-variant"
        >
            Apakah Anda yakin ingin melanjutkan tindakan ini?
        </p>

        <form
            id="{{ $id }}_form"
            method="POST"
            action=""
            class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-center"
        >
            @csrf

            <input
                id="{{ $id }}_method"
                type="hidden"
                name="_method"
                value="PATCH"
            >

            <button
                type="button"
                onclick="closeConfirmationModal('{{ $id }}')"
                class="inline-flex w-full items-center justify-center rounded-lg border border-outline-variant/50 bg-surface-container-lowest px-5 py-2.5 text-sm font-semibold text-on-surface-variant transition-colors hover:bg-surface-container-low focus:outline-none focus-visible:ring-2 focus-visible:ring-outline-variant/50 sm:w-auto"
            >
                Batal
            </button>

            <button
                id="{{ $id }}_confirm"
                type="submit"
                class="inline-flex w-full items-center justify-center rounded-lg bg-error px-5 py-2.5 text-sm font-semibold text-on-error transition-colors hover:bg-on-error-container focus:outline-none focus-visible:ring-2 focus-visible:ring-error/30 sm:w-auto"
            >
                Ya, Lanjutkan
            </button>
        </form>
    </div>
</div>

@push('scripts')
<script>
    if (typeof window.openConfirmationModal !== 'function') {
        window.openConfirmationModal = function ({
            actionUrl,
            method = 'PATCH',
            title = 'Konfirmasi',
            message = 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
            confirmText = 'Ya, Lanjutkan',
            modalId = 'modalConfirmation'
        }) {
            const modal = document.getElementById(modalId);
            const form = document.getElementById(modalId + '_form');
            const methodInput = document.getElementById(modalId + '_method');
            const titleElement = document.getElementById(modalId + '_title');
            const messageElement = document.getElementById(modalId + '_message');
            const confirmButton = document.getElementById(modalId + '_confirm');

            if (
                !modal ||
                !form ||
                !methodInput ||
                !titleElement ||
                !messageElement ||
                !confirmButton
            ) {
                return;
            }

            form.action = actionUrl;
            methodInput.value = method.toUpperCase();

            titleElement.textContent = title;
            messageElement.textContent = message;
            confirmButton.textContent = confirmText;

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            document.body.style.overflow = 'hidden';
        };
    }

    if (typeof window.closeConfirmationModal !== 'function') {
        window.closeConfirmationModal = function (
            modalId = 'modalConfirmation'
        ) {
            const modal = document.getElementById(modalId);

            if (!modal) {
                return;
            }

            modal.classList.remove('flex');
            modal.classList.add('hidden');

            document.body.style.overflow = '';
        };
    }
</script>
@endpush