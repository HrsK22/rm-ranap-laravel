<x-layouts.app title="Data Pasien Rekam Medis">
    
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

    <x-ui.card title="Daftar Indeks Pasien" description="Kelola data demografi dan identitas pasien rumah sakit.">
        
        <x-slot:headerActions>
            <!-- 1. Tombol Tambah (Dipindah ke atas/kiri agar persis seperti gambar referensi) -->
            <x-ui.button variant="primary" as="a" href="{{ route('admisi.pasien.create') }}">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Pasien Baru
            </x-ui.button>

            <!-- 2. Form Pencarian (Di bawah/kanan, diberi class w-full sm:w-auto) -->
            <form method="GET" action="{{ route('admisi.pasien.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar 
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari No RM / NIK / Nama..." 
                />
            </form>
        </x-slot:headerActions>

        <x-ui.table :headers="['No. RM', 'Identitas', 'Jenis Kelamin', 'Kontak', ['label' => 'Aksi', 'classes' => 'text-right']]">
            @forelse($pasiens as $p)
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 font-semibold text-blue-600">{{ $p->no_rm }}</td>
                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">{{ $p->nama_lengkap }}</p>
                        <p class="text-xs text-gray-500">NIK: {{ $p->nik }}</p>
                    </td>
                    <td class="py-3 px-6">
                        @if($p->jenis_kelamin === 'L')
                            <x-ui.badge color="blue">Laki-Laki</x-ui.badge>
                        @elseif($p->jenis_kelamin === 'P')
                            <x-ui.badge color="pink">Perempuan</x-ui.badge>
                        @else
                            <span class="text-gray-400 text-sm">-</span>
                        @endif
                    </td>
                    <td class="py-3 px-6 text-gray-600 text-sm">
                        {{ $p->no_telepon ?? '-' }}
                    </td>
                    <td class="py-3 px-6 flex justify-end gap-2">
                        <x-ui.action-button href="{{ route('admisi.pasien.edit', $p->id_pasien) }}" color="yellow" title="Edit Data">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </x-ui.action-button>
                        
                        <x-ui.delete-button action="{{ route('admisi.pasien.destroy', $p->id_pasien) }}" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-6 px-6 text-center text-gray-500">Belum ada data pasien terdaftar.</td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $pasiens->links('components.ui.pagination') }}
        </x-slot:footer>

    </x-ui.card>

    <x-ui.modal-delete />

</x-layouts.app>