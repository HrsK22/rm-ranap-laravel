<x-layouts.app title="Tambah Ruangan">

    <!-- Container w-full mengikuti lebar penuh -->
    <div class="w-full">
        <x-ui.card title="Form Tambah Ruangan" description="Masukkan data ruangan baru beserta kelasnya.">
            
            <form action="{{ route('admin.ruangan.store') }}" method="POST" class="space-y-6">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Input Nama Ruangan -->
                    <x-forms.input 
                        name="nama_ruangan" 
                        label="Nama Ruangan" 
                        placeholder="Contoh: Mawar 1, Melati VIP" 
                        :required="true" 
                    />

                    <!-- Select Kelas (Dropdown) -->
                    <x-forms.select 
                        name="id_kelas" 
                        label="Kelas Perawatan" 
                        :required="true"
                    >
                        <option value="">-- Pilih Kelas Perawatan --</option>
                        @foreach($kelass as $kelas)
                            <option value="{{ $kelas->id_kelas }}" {{ old('id_kelas') == $kelas->id_kelas ? 'selected' : '' }}>
                                {{ $kelas->nama_kelas }}
                            </option>
                        @endforeach
                    </x-forms.select>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.ruangan.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    
                    <x-ui.button variant="primary" type="submit">
                        Simpan Data
                    </x-ui.button>
                </div>
            </form>

        </x-ui.card>
    </div>

</x-layouts.app>