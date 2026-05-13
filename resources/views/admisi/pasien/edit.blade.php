<x-layouts.app title="Edit Data Pasien">

    <div class="w-full">
        <x-ui.card title="Form Edit Data Pasien" description="Perbarui data demografi dan identitas pasien.">
            
            <form action="{{ route('admisi.pasien.update', $pasien->id_pasien) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                
                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2">Identitas Utama</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="no_rm_display" 
                        label="Nomor Rekam Medis (No. RM)" 
                        :value="$pasien->no_rm"
                        :disabled="true" 
                    />

                    <x-forms.input 
                        name="nik" 
                        label="Nomor Induk Kependudukan (NIK)" 
                        :value="$pasien->nik"
                        :required="true" 
                    />
                </div>

                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2 pt-2">Data Personal</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="nama_lengkap" 
                        label="Nama Lengkap Pasien" 
                        :value="$pasien->nama_lengkap"
                        :required="true" 
                    />

                    <x-forms.input 
                        type="date"
                        name="tanggal_lahir" 
                        label="Tanggal Lahir" 
                        :value="$pasien->tanggal_lahir ? $pasien->tanggal_lahir->format('Y-m-d') : ''"
                    />
                    
                    <x-forms.select 
                        name="jenis_kelamin" 
                        label="Jenis Kelamin" 
                    >
                        <option value="">-- Pilih --</option>
                        <option value="L" {{ old('jenis_kelamin', $pasien->jenis_kelamin) == 'L' ? 'selected' : '' }}>Laki-Laki</option>
                        <option value="P" {{ old('jenis_kelamin', $pasien->jenis_kelamin) == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </x-forms.select>

                    <x-forms.select 
                        name="agama" 
                        label="Agama" 
                    >
                        <option value="">-- Pilih --</option>
                        @foreach(['Islam', 'Katholik', 'Kristen', 'Hindu', 'Budha', 'Lainnya'] as $agm)
                            <option value="{{ $agm }}" {{ old('agama', $pasien->agama) == $agm ? 'selected' : '' }}>{{ $agm }}</option>
                        @endforeach
                    </x-forms.select>
                </div>

                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2 pt-2">Informasi Kontak</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="col-span-1 md:col-span-2">
                        <x-forms.textarea 
                            name="alamat" 
                            label="Alamat Domisili" 
                            :value="$pasien->alamat"
                        />
                    </div>
                    
                    <div class="col-span-1">
                        <x-forms.input 
                            name="no_telepon" 
                            label="Nomor WhatsApp / Telepon Aktif" 
                            :value="$pasien->no_telepon"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admisi.pasien.index') }}" variant="secondary">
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