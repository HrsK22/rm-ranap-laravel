<x-layouts.app title="Edit Ruangan">

    <div class="w-full">
        <x-ui.card title="Form Edit Ruangan" description="Perbarui data ruangan dan kelas perawatannya.">
            
            <form action="{{ route('admin.ruangan.update', $ruangan->id_ruangan) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="nama_ruangan" 
                        label="Nama Ruangan" 
                        :value="$ruangan->nama_ruangan"
                        placeholder="Contoh: Mawar 1, Melati VIP" 
                        :required="true" 
                    />

                    <x-forms.select 
                        name="id_kelas" 
                        label="Kelas Perawatan" 
                        :required="true"
                    >
                        <option value="">-- Pilih Kelas Perawatan --</option>
                        @foreach($kelass as $kelas)
                            <option value="{{ $kelas->id_kelas }}" {{ (old('id_kelas', $ruangan->id_kelas) == $kelas->id_kelas) ? 'selected' : '' }}>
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
                        Simpan Perubahan
                    </x-ui.button>
                </div>
            </form>

        </x-ui.card>
    </div>

</x-layouts.app>