<x-layouts.app title="Tambah CPPT">
    <div class="w-full">
        <x-ui.card title="Form Tambah CPPT" description="Pasien: {{ $pendaftaran->pasien->nama_lengkap }} (RM: {{ $pendaftaran->pasien->no_rm }})">
            
            <form action="{{ route('perawat.cppt.store', $pendaftaran->id_pendaftaran) }}" method="POST" class="space-y-6">
                @csrf

                <!-- Waktu Catatan -->
                <div class="w-full md:w-1/3">
                    <x-forms.input 
                        type="datetime-local" 
                        name="waktu_catatan" 
                        label="Waktu Pemeriksaan" 
                        value="{{ old('waktu_catatan', now()->format('Y-m-d\TH:i')) }}" 
                        required 
                    />
                </div>

                <hr class="border-gray-100">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- S: Subjektif -->
                    <x-forms.textarea 
                        name="subjektif" 
                        label="Subjektif (S)" 
                        rows="4" 
                        placeholder="Keluhan pasien saat ini..." 
                        value="{{ old('subjektif') }}" 
                    />

                    <!-- O: Objektif -->
                    <x-forms.textarea 
                        name="objektif" 
                        label="Objektif (O)" 
                        rows="4" 
                        placeholder="Hasil pemeriksaan fisik, vital sign..." 
                        value="{{ old('objektif') }}" 
                    />

                    <!-- A: Asesmen -->
                    <x-forms.textarea 
                        name="asesmen" 
                        label="Asesmen (A)" 
                        rows="4" 
                        placeholder="Diagnosis atau masalah medis saat ini..." 
                        value="{{ old('asesmen') }}" 
                    />

                    <!-- P: Plan -->
                    <x-forms.textarea 
                        name="plan" 
                        label="Plan (P)" 
                        rows="4" 
                        placeholder="Rencana tindakan, terapi, diet..." 
                        value="{{ old('plan') }}" 
                    />
                </div>

                <!-- Instruksi Medis -->
                <div class="mt-4">
                    <x-forms.textarea 
                        name="instruksi" 
                        label="Instruksi (Opsional)" 
                        rows="3" 
                        placeholder="Instruksi khusus kepada perawat/tenaga medis lain..." 
                        value="{{ old('instruksi') }}" 
                    />
                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        Simpan CPPT
                    </x-ui.button>
                </div>
            </form>

        </x-ui.card>
    </div>
</x-layouts.app>