<x-layouts.app title="Kelola Akun Pengguna">
    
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

    <x-ui.card title="Daftar Pengguna Sistem" description="Kelola hak akses dan identitas tenaga kesehatan serta petugas.">
        
        <x-slot:headerActions>
            <x-ui.button variant="primary" as="a" href="{{ route('admin.pengguna.create') }}">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
                Tambah Pengguna
            </x-ui.button>
        </x-slot:headerActions>

        <x-ui.table :headers="['Pegawai', 'Kontak', 'Hak Akses', ['label' => 'Aksi', 'classes' => 'text-right']]">
            @forelse($penggunas as $p)
                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                    <td class="py-3 px-6 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-bold uppercase mr-3">
                                {{ substr($p->nama_lengkap, 0, 1) }}
                            </div>
                            <div>
                                <p class="font-medium text-gray-800">{{ $p->nama_lengkap }}</p>
                                <p class="text-xs text-gray-500">NIP: {{ $p->nip }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 px-6 text-gray-600 text-sm">
                        {{ $p->email }}
                    </td>
                    <td class="py-3 px-6">
                        @php
                            $badgeColor = match($p->getRawRole()) {
                                'Admin' => 'red',
                                'DPJP' => 'blue',
                                'Perawat' => 'green',
                                'Admisi' => 'yellow',
                                default => 'purple'
                            };
                        @endphp
                        <x-ui.badge :color="$badgeColor">{{ $p->getRawRole() }}</x-ui.badge>
                    </td>
                    <td class="py-3 px-6 flex justify-end gap-2">
                        <x-ui.action-button href="{{ route('admin.pengguna.edit', $p->id_user) }}" color="yellow" title="Edit Data">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        </x-ui.action-button>
                        
                        <!-- Cegah tampilkan tombol hapus untuk diri sendiri -->
                        @if(Auth::id() !== $p->id_user)
                            <x-ui.delete-button action="{{ route('admin.pengguna.destroy', $p->id_user) }}" />
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-6 px-6 text-center text-gray-500">Belum ada data pengguna.</td>
                </tr>
            @endforelse
        </x-ui.table>

        <x-slot:footer>
            {{ $penggunas->links('components.ui.pagination') }}
        </x-slot:footer>

    </x-ui.card>

    <x-ui.modal-delete />

</x-layouts.app>