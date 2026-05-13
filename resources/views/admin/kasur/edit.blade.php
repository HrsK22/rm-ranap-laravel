<x-layouts.app title="Edit Kasur">

    <div class="w-full">
        <x-ui.card title="Form Edit Kasur" description="Perbarui detail data dan status ketersediaan kasur.">
            
            <form action="{{ route('admin.kasur.update', $kasur->id_kasur) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="nomor_kasur" 
                        label="Nomor/Nama Kasur" 
                        :value="$kasur->nomor_kasur"
                        placeholder="Contoh: Bed 01, Bed 02A" 
                        :required="true" 
                    />

                    <x-forms.select 
                        name="id_ruangan" 
                        label="Lokasi Ruangan" 
                        :required="true"
                    >
                        <option value="">-- Pilih Ruangan --</option>
                        @foreach($ruangans as $ruangan)
                            <option value="{{ $ruangan->id_ruangan }}" {{ (old('id_ruangan', $kasur->id_ruangan) == $ruangan->id_ruangan) ? 'selected' : '' }}>
                                {{ $ruangan->nama_ruangan }} ({{ $ruangan->kelas->nama_kelas ?? 'Tanpa Kelas' }})
                            </option>
                        @endforeach
                    </x-forms.select>
                </div>

                <!-- Select Status (Menggantikan Checkbox) -->
                <div class="w-full md:w-1/2 pt-2">
                    <x-forms.select 
                        name="status" 
                        label="Status Ketersediaan" 
                        :required="true"
                    >
                        <option value="Tersedia" {{ old('status', $kasur->status) === 'Tersedia' ? 'selected' : '' }}>Tersedia</option>
                        <option value="Terisi" {{ old('status', $kasur->status) === 'Terisi' ? 'selected' : '' }}>Terisi</option>
                    </x-forms.select>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.kasur.index') }}" variant="secondary">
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