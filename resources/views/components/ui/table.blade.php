@props(['headers'])

<div class="overflow-x-auto">
    <table class="w-full text-left whitespace-nowrap">
        <thead>
            <tr class="bg-gray-50 text-gray-600 text-sm leading-normal">
                @foreach($headers as $header)
                    @if(is_array($header))
                        <!-- Jika header berupa array (contoh: ['label' => 'Aksi', 'classes' => 'text-center w-12']) -->
                        <th class="py-3 px-6 font-semibold {{ $header['classes'] ?? '' }}">
                            {{ $header['label'] }}
                        </th>
                    @else
                        <!-- Jika header berupa string biasa -->
                        <th class="py-3 px-6 font-semibold">
                            {{ $header }}
                        </th>
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody class="text-sm text-gray-600">
            {{ $slot }}
        </tbody>
    </table>
</div>