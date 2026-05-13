<div>
    <!-- Let all your things have their places; let each part of your business have its time. - Benjamin Franklin -->
</div>
<x-layouts.app title="Master Data Kelas">
    
    <!-- Alert Success (Bisa dibuat komponen terpisah nanti, ini inline sementara) -->
    @if(session('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    <x-ui.card title="Daftar Kelas Perawatan" description="Kelola master data tingkat kelas perawatan di rumah sakit.">
        
        <x-slot:headerActions>
            <x-ui.button variant="primary" as="a" href="{{ route('admin.kelas.create') }}">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Tambah Kelas
            </x-ui.button>
        </x-slot:headerActions>

        <x-ui.table :headers="['No', 'Nama Kelas', 'Tanggal Dibuat', ['label' => 'Aksi', 'classes' => 'text-right']]">
            @forelse($kelass as $index => $k)
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 whitespace-nowrap">{{ $kelass->firstItem() + $index }}</td>
                    <td class="py-3 px-6 text-gray-800 font-medium">{{ $k->nama_kelas }}</td>
                    <td class="py-3 px-6 text-gray-500">{{ $k->created_at->format('d M Y') }}</td>
                    <td class="py-3 px-6 flex justify-end gap-2">
                        <!-- Tombol Edit -->
                        <x-ui.action-button href="{{ route('admin.kelas.edit', $k->id_kelas) }}" color="yellow" title="Edit Data">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </x-ui.action-button>
                        
                        <!-- Tombol Hapus (Otomatis panggil modal) -->
                        <x-ui.delete-button action="{{ route('admin.kelas.destroy', $k->id_kelas) }}" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-6 px-6 text-center text-gray-500">Belum ada data kelas yang terdaftar.</td>
                </tr>
            @endforelse
        </x-ui.table>

        <!-- Pagination -->
        <x-slot:footer>
            {{ $kelass->links('components.ui.pagination') }}
        </x-slot:footer>

    </x-ui.card>

    <!-- Modal Delete Component (Wajib ditaruh di bawah agar bisa dipanggil tombol hapus) -->
    <x-ui.modal-delete />

</x-layouts.app>