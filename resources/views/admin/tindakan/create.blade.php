<x-layouts.app title="Tambah Tindakan Medis">

    <div class="w-full">
        <x-ui.card title="Form Tambah Tindakan" description="Masukkan kode standar ICD-9-CM dan nama tindakan medis.">
            
            <form action="{{ route('admin.tindakan.store') }}" method="POST" class="space-y-6">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="kode" 
                        label="Kode ICD-9-CM" 
                        placeholder="Contoh: 89.52, 87.44" 
                        :required="true" 
                    />

                    <x-forms.input 
                        name="nama_tindakan" 
                        label="Nama Tindakan Medis" 
                        placeholder="Contoh: Electrocardiogram (ECG)" 
                        :required="true" 
                    />
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.tindakan.index') }}" variant="secondary">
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