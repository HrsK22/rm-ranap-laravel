<x-layouts.app title="Edit Kelas Perawatan">

    <div class="w-full">
        <x-ui.card title="Form Edit Kelas" description="Perbarui nama kelas perawatan.">
            
            <form action="{{ route('admin.kelas.update', $kelas->id_kelas) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                
                <x-forms.input 
                    name="nama_kelas" 
                    label="Nama Kelas" 
                    :value="$kelas->nama_kelas"
                    placeholder="Contoh: Kelas 1, Kelas VIP, Kelas VVIP" 
                    :required="true" 
                />

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.kelas.index') }}" variant="secondary">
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