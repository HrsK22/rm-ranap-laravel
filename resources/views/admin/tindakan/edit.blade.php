<x-layouts.app title="Edit Tindakan Medis">

    <div class="w-full">
        <x-ui.card title="Form Edit Tindakan" description="Perbarui detail kode ICD-9-CM atau nama tindakan medis.">
            
            <form action="{{ route('admin.tindakan.update', $tindakan->id_tindakan) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="kode" 
                        label="Kode ICD-9-CM" 
                        :value="$tindakan->kode"
                        placeholder="Contoh: 89.52" 
                        :required="true" 
                    />

                    <x-forms.input 
                        name="nama_tindakan" 
                        label="Nama Tindakan Medis" 
                        :value="$tindakan->nama_tindakan"
                        placeholder="Contoh: Electrocardiogram (ECG)" 
                        :required="true" 
                    />
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.tindakan.index') }}" variant="secondary">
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