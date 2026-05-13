<x-layouts.app title="Tambah Diagnosis">

    <div class="w-full">
        <x-ui.card title="Form Tambah Diagnosis" description="Masukkan kode standar ICD-10 dan nama penyakit.">
            
            <form action="{{ route('admin.diagnosis.store') }}" method="POST" class="space-y-6">
                @csrf
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-forms.input 
                        name="kode" 
                        label="Kode ICD-10" 
                        placeholder="Contoh: A09, J01.9" 
                        :required="true" 
                    />

                    <x-forms.input 
                        name="nama_diagnosis" 
                        label="Nama Diagnosis / Penyakit" 
                        placeholder="Contoh: Diarrhoea and gastroenteritis" 
                        :required="true" 
                    />
                </div>

                <div class="flex items-center justify-end space-x-3 pt-4 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admin.diagnosis.index') }}" variant="secondary">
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