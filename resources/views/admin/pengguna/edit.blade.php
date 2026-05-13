<x-layouts.app title="Edit Akun Pengguna">

    <div class="w-full">
        <x-ui.card title="Form Edit Akun" description="Perbarui profil, kredensial, atau hak akses pengguna.">
            
            <form action="{{ route('admin.pengguna.update', $pengguna->id_user) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                
                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2">Informasi Profil</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="nip" 
                        label="NIP Pegawai" 
                        :value="$pengguna->nip"
                        :required="true" 
                    />

                    <x-forms.input 
                        name="nama_lengkap" 
                        label="Nama Lengkap & Gelar" 
                        :value="$pengguna->nama_lengkap"
                        :required="true" 
                    />
                </div>

                <h4 class="text-sm font-semibold text-gray-700 border-b pb-2 pt-2">Kredensial Login</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="email" 
                        type="email"
                        label="Alamat Email" 
                        :value="$pengguna->email"
                        :required="true" 
                        icon="email"
                    />

                    <x-forms.input 
                        name="password" 
                        type="password"
                        label="Kata Sandi Baru (Opsional)" 
                        placeholder="Kosongkan jika tidak ingin mengubah sandi" 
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
                        @foreach($roles as $role)
                            <option value="{{ $role }}" {{ old('role', $pengguna->getRawRole()) == $role ? 'selected' : '' }}>{{ $role }}</option>
                        @endforeach
                    </x-forms.select>

                    <x-forms.input 
                        name="wallet_address" 
                        label="Wallet Address (Khusus Otoritas Web3)" 
                        :value="$pengguna->wallet_address"
                        placeholder="0x..." 
                    />
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.pengguna.index') }}" variant="secondary">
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