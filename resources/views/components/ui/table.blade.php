@props(['headers'])

<div class="w-full overflow-x-auto">
    <table class="w-full border-collapse whitespace-nowrap text-left">
        <thead class="bg-primary text-on-primary">
            <tr class="border-b border-primary-container">
                @foreach($headers as $header)
                    @if(is_array($header))
                        <th
                            class="px-6 py-4 text-xs font-bold uppercase tracking-wider {{ $header['classes'] ?? '' }}"
                        >
                            {{ $header['label'] }}
                        </th>
                    @else
                        <th class="px-6 py-4 text-xs font-bold uppercase tracking-wider">
                            {{ $header }}
                        </th>
                    @endif
                @endforeach
            </tr>
        </thead>

        <tbody class="divide-y divide-outline-variant/20 bg-surface-container-lowest text-sm text-on-surface-variant">
            {{ $slot }}
        </tbody>
    </table>
</div>