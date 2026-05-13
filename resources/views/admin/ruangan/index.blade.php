<x-layouts.app title="Master Data Ruangan">
    
    @if(session('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ $errors->first() }}
        </div>
    @endif

    <x-ui.card title="Daftar Ruangan" description="Kelola master data ruangan berdasarkan kelas perawatan.">
        
        <x-slot:headerActions>
            <x-ui.button variant="primary" as="a" href="{{ route('admin.ruangan.create') }}">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Ruangan
            </x-ui.button>
        </x-slot:headerActions>

        <x-ui.table :headers="['No', 'Nama Ruangan', 'Kelas Perawatan', ['label' => 'Aksi', 'classes' => 'text-right']]">
            @forelse($ruangans as $index => $r)
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 whitespace-nowrap">{{ $ruangans->firstItem() + $index }}</td>
                    <td class="py-3 px-6 text-gray-800 font-medium">{{ $r->nama_ruangan }}</td>
                    <td class="py-3 px-6 text-gray-600">
                        <x-ui.badge color="blue">{{ $r->kelas->nama_kelas ?? 'Tanpa Kelas' }}</x-ui.badge>
                    </td>
                    <td class="py-3 px-6 flex justify-end gap-2">
                        <x-ui.action-button href="{{ route('admin.ruangan.edit', $r->id_ruangan) }}" color="yellow" title="Edit Data">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </x-ui.action-button>
                        
                        <x-ui.delete-button action="{{ route('admin.ruangan.destroy', $r->id_ruangan) }}" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-6 px-6 text-center text-gray-500">Belum ada data ruangan yang terdaftar.</td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $ruangans->links('components.ui.pagination') }}
        </x-slot:footer>

    </x-ui.card>

    <x-ui.modal-delete />

</x-layouts.app>