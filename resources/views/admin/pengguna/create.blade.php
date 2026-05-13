<x-layouts.app title="Tambah Akun Pengguna">

    <div class="w-full">
        <x-ui.card title="Form Pendaftaran Akun" description="Masukkan data identitas pegawai dan tentukan hak akses sistem.">
            
            <form action="{{ route('admin.pengguna.store') }}" method="POST" class="space-y-6">
                @csrf
                
                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2">Informasi Profil</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="nip" 
                        label="NIP Pegawai" 
                        placeholder="Contoh: PRW-002, DOK-005" 
                        :required="true" 
                    />

                    <x-forms.input 
                        name="nama_lengkap" 
                        label="Nama Lengkap & Gelar" 
                        placeholder="Contoh: dr. Budi Santoso, Sp.PD" 
                        :required="true" 
                    />
                </div>

                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2 pt-2">Kredensial Login</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="email" 
                        type="email"
                        label="Alamat Email" 
                        placeholder="email@rsx.com" 
                        :required="true" 
                        icon="email"
                    />

                    <x-forms.input 
                        name="password" 
                        type="password"
                        label="Kata Sandi Awal" 
                        placeholder="Minimal 8 karakter" 
                        :required="true" 
                        icon="lock"
                    />
                </div>

                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2 pt-2">Hak Akses & Otoritas</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.select 
                        name="role" 
                        label="Role Akses Sistem" 
                        :required="true"
                    >
                        <option value="">-- Pilih Hak Akses --</option>
                        @foreach($roles as $role)
                            <option value="{{ $role }}" {{ old('role') == $role ? 'selected' : '' }}>{{ $role }}</option>
                        @endforeach
                    </x-forms.select>

                    <x-forms.input 
                        name="wallet_address" 
                        label="Wallet Address (Khusus Otoritas Web3)" 
                        placeholder="0x..." 
                    />
                </div>
                <p class="text-xs text-gray-500 mt-1">* Wallet Address hanya diperlukan bagi role Kepala Ruangan dan Kepala Rekam Medis untuk penandatanganan Blockchain.</p>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.pengguna.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    
                    <x-ui.button variant="primary" type="submit">
                        Simpan Data Pengguna
                    </x-ui.button>
                </div>
            </form>

        </x-ui.card>
    </div>

</x-layouts.app>