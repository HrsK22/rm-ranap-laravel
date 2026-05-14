<x-layouts.app title="Data Pendaftaran Rawat Inap">
    
    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg shadow-sm border border-green-200">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg shadow-sm border border-red-200">
            {{ session('error') }}
        </div>
    @endif

    <x-ui.card title="Daftar Pasien Rawat Inap" description="Manajemen pendaftaran dan alokasi ruangan pasien." noPadding>
        
        <x-slot:headerActions>
            <!-- 1. Tombol Tambah (Dipindah ke atas/kiri agar persis seperti gambar referensi) -->
            <x-ui.button variant="primary" as="a" href="{{ route('admisi.pendaftaran.create') }}">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Pendaftaran Baru
            </x-ui.button>

            <!-- 2. Form Pencarian (Di bawah/kanan, diberi class w-full sm:w-auto) -->
            <form method="GET" action="{{ route('admisi.pendaftaran.index') }}" class="w-full sm:w-auto m-0 p-0">
                <x-ui.search-bar 
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Cari No Reg / RM / Nama..." 
                />
            </form>
        </x-slot:headerActions>

        <x-ui.table :headers="['No. Registrasi', 'Pasien', 'Ruangan / Kasur', 'DPJP', 'Tgl Masuk', 'Status', ['label' => 'Aksi', 'classes' => 'text-right w-32']]">
            @forelse($pendaftarans as $item)
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 font-medium text-gray-900">{{ $item->no_registrasi }}</td>
                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">{{ $item->pasien->nama_lengkap ?? '-' }}</p>
                        <p class="text-xs text-gray-500">RM: {{ $item->pasien->no_rm ?? '-' }}</p>
                    </td>
                    <td class="py-3 px-6">
                        <p class="font-medium text-gray-800">{{ $item->kasur->ruangan->nama_ruangan ?? '-' }}</p>
                        <p class="text-xs text-gray-500">Bed: {{ $item->kasur->nomor_kasur ?? '-' }}</p>
                    </td>
                    <td class="py-3 px-6">{{ $item->dpjp->nama_lengkap ?? '-' }}</td>
                    <td class="py-3 px-6">{{ $item->tanggal_masuk->format('d M Y, H:i') }}</td>
                    <td class="py-3 px-6">
                        @if($item->status_perawatan === 'Dirawat')
                            <x-ui.badge color="blue">Dirawat</x-ui.badge>
                        @elseif($item->status_perawatan === 'Pulang')
                            <x-ui.badge color="green">Pulang</x-ui.badge>
                        @else
                            <x-ui.badge color="red">Dibatalkan</x-ui.badge>
                        @endif
                    </td>
                    <td class="py-3 px-6 flex justify-end space-x-2">
                        @if($item->status_perawatan === 'Dirawat')
                            <!-- Tombol Edit -->
                            <x-ui.action-button href="{{ route('admisi.pendaftaran.edit', $item->id_pendaftaran) }}" color="yellow" title="Edit Data">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            </x-ui.action-button>
                            
                            <!-- Tombol Batal (Memicu Modal Kustom) -->
                            <x-ui.action-button type="button" color="red" title="Batalkan Pendaftaran" onclick="openCancelModal('{{ route('admisi.pendaftaran.cancel', $item->id_pendaftaran) }}')">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </x-ui.action-button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-8 px-6 text-center text-gray-500">Belum ada data pendaftaran pasien.</td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot name="footer">
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
                {{ $pendaftarans->links('components.ui.pagination') }}
            </div>
        </x-slot>

    </x-ui.card>

    <x-ui.modal id="modalCancel" title="Konfirmasi Pembatalan">
        <div class="text-center sm:text-left">
            <p class="text-gray-600 mb-2">Apakah Anda yakin ingin membatalkan pendaftaran ini?</p>
            <p class="text-sm text-red-600 font-medium bg-red-50 p-3 rounded-lg border border-red-100">
                Perhatian: Pasien akan dibatalkan perawatannya dan Kasur akan dikembalikan ke status "Tersedia". Data rekam jejak tidak akan dihapus permanen.
            </p>
        </div>

        <!-- Form tersembunyi yang akan disubmit oleh tombol di footer -->
        <form id="formCancel" method="POST" action="">
            @csrf
            @method('PATCH')
        </form>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="document.getElementById('modalCancel').classList.replace('flex', 'hidden'); document.body.style.overflow = '';">
                Tutup
            </x-ui.button>
            <x-ui.button type="submit" variant="danger" form="formCancel">
                Ya, Batalkan
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    @push('scripts')
    <script>
        function openCancelModal(url) {
            // Set URL action dari form ke route pembatalan yang dikirim
            document.getElementById('formCancel').action = url;
            
            // Buka Modal
            const modal = document.getElementById('modalCancel');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    </script>
    @endpush

</x-layouts.app>