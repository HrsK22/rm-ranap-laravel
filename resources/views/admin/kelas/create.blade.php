<x-layouts.app title="Tambah Kelas Perawatan">

    <div class="w-full">
        <x-ui.card title="Form Tambah Kelas" description="Masukkan nama kelas perawatan baru.">
            
            <form action="{{ route('admin.kelas.store') }}" method="POST" class="space-y-6">
                @csrf
                
                <x-forms.input 
                    name="nama_kelas" 
                    label="Nama Kelas" 
                    placeholder="Contoh: Kelas 1, Kelas VIP, Kelas VVIP" 
                    :required="true" 
                />

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.kelas.index') }}" variant="secondary">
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