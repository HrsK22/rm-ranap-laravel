<x-layouts.app title="Tambah Data Pasien">

    <div class="w-full">
        <x-ui.card title="Form Pendaftaran Pasien Baru" description="Masukkan data demografi dan identitas pasien secara lengkap.">
            
            <form action="{{ route('admisi.pasien.store') }}" method="POST" class="space-y-6">
                @csrf
                
                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2">Identitas Utama</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="no_rm_display" 
                        label="Nomor Rekam Medis (No. RM)" 
                        value="[Dibuat Otomatis oleh Sistem]" 
                        :disabled="true" 
                    />

                    <x-forms.input 
                        name="nik" 
                        label="Nomor Induk Kependudukan (NIK)" 
                        placeholder="16 Digit NIK KTP" 
                        :required="true" 
                    />
                </div>

                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2 pt-2">Data Personal</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="nama_lengkap" 
                        label="Nama Lengkap Pasien" 
                        placeholder="Sesuai KTP" 
                        :required="true" 
                    />

                    <x-forms.input 
                        type="date"
                        name="tanggal_lahir" 
                        label="Tanggal Lahir" 
                    />
                    
                    <x-forms.select 
                        name="jenis_kelamin" 
                        label="Jenis Kelamin" 
                    >
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="L" {{ old('jenis_kelamin') == 'L' ? 'selected' : '' }}>Laki-Laki</option>
                        <option value="P" {{ old('jenis_kelamin') == 'P' ? 'selected' : '' }}>Perempuan</option>
                    </x-forms.select>

                    <x-forms.select 
                        name="agama" 
                        label="Agama" 
                    >
                        <option value="">-- Pilih Agama --</option>
                        @foreach(['Islam', 'Katholik', 'Kristen', 'Hindu', 'Budha', 'Lainnya'] as $agm)
                            <option value="{{ $agm }}" {{ old('agama') == $agm ? 'selected' : '' }}>{{ $agm }}</option>
                        @endforeach
                    </x-forms.select>
                </div>

                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2 pt-2">Informasi Kontak</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="col-span-1 md:col-span-2">
                        <x-forms.textarea 
                            name="alamat" 
                            label="Alamat Domisili" 
                            placeholder="Jalan, RT/RW, Kelurahan..." 
                        />
                    </div>
                    
                    <div class="col-span-1">
                        <x-forms.input 
                            name="no_telepon" 
                            label="Nomor WhatsApp / Telepon Aktif" 
                            placeholder="Contoh: 0812xxxxxx" 
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admisi.pasien.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    
                    <x-ui.button variant="primary" type="submit">
                        Simpan Data Pasien
                    </x-ui.button>
                </div>
            </form>

        </x-ui.card>
    </div>

</x-layouts.app>