<x-layouts.app title="Edit Diagnosis">

    <div class="w-full">
        <x-ui.card title="Form Edit Diagnosis" description="Perbarui detail kode ICD atau nama penyakit.">
            
            <form action="{{ route('admin.diagnosis.update', $diagnosis->id_diagnosis) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="kode" 
                        label="Kode ICD-10" 
                        :value="$diagnosis->kode"
                        placeholder="Contoh: A09, J01.9" 
                        :required="true" 
                    />

                    <x-forms.input 
                        name="nama_diagnosis" 
                        label="Nama Diagnosis / Penyakit" 
                        :value="$diagnosis->nama_diagnosis"
                        placeholder="Contoh: Diarrhoea and gastroenteritis" 
                        :required="true" 
                    />
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.diagnosis.index') }}" variant="secondary">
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