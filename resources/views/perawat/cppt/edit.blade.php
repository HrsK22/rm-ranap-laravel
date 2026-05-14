<x-layouts.app title="Edit CPPT">
    <div class="w-full">
        <x-ui.card title="Edit Data CPPT" description="Pasien: {{ $pendaftaran->pasien->nama_lengkap }} (RM: {{ $pendaftaran->pasien->no_rm }})">
            
            <form action="{{ route('perawat.cppt.update', ['pendaftaran' => $pendaftaran->id_pendaftaran, 'cppt' => $cppt->id_cppt]) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                @if($cppt->verified_by)
                    <div class="p-4 bg-red-50 text-red-700 rounded-lg border border-red-200 text-sm mb-6">
                        <span class="font-semibold">Perhatian:</span> CPPT ini sudah diverifikasi oleh Dokter DPJP. Anda tidak diizinkan mengubah isinya.
                    </div>
                @endif

                <!-- Waktu Catatan -->
                <div class="w-full md:w-1/3">
                    <x-forms.input 
                        type="datetime-local" 
                        name="waktu_catatan" 
                        label="Waktu Pemeriksaan" 
                        value="{{ old('waktu_catatan', $cppt->waktu_catatan->format('Y-m-d\TH:i')) }}" 
                        required 
                        :disabled="$cppt->verified_by ? true : false"
                    />
                </div>

                <hr class="border-gray-100">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- S: Subjektif -->
                    <x-forms.textarea 
                        name="subjektif" 
                        label="Subjektif (S)" 
                        rows="4" 
                        value="{{ old('subjektif', $cppt->subjektif) }}" 
                        :disabled="$cppt->verified_by ? true : false"
                    />

                    <!-- O: Objektif -->
                    <x-forms.textarea 
                        name="objektif" 
                        label="Objektif (O)" 
                        rows="4" 
                        value="{{ old('objektif', $cppt->objektif) }}" 
                        :disabled="$cppt->verified_by ? true : false"
                    />

                    <!-- A: Asesmen -->
                    <x-forms.textarea 
                        name="asesmen" 
                        label="Asesmen (A)" 
                        rows="4" 
                        value="{{ old('asesmen', $cppt->asesmen) }}" 
                        :disabled="$cppt->verified_by ? true : false"
                    />

                    <!-- P: Plan -->
                    <x-forms.textarea 
                        name="plan" 
                        label="Plan (P)" 
                        rows="4" 
                        value="{{ old('plan', $cppt->plan) }}" 
                        :disabled="$cppt->verified_by ? true : false"
                    />
                </div>

                <!-- Instruksi Medis -->
                <div class="mt-4">
                    <x-forms.textarea 
                        name="instruksi" 
                        label="Instruksi (Opsional)" 
                        rows="3" 
                        value="{{ old('instruksi', $cppt->instruksi) }}" 
                        :disabled="$cppt->verified_by ? true : false"
                    />
                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('perawat.cppt.show', $pendaftaran->id_pendaftaran) }}" variant="secondary">
                        Kembali
                    </x-ui.button>
                    @if(!$cppt->verified_by)
                        <x-ui.button type="submit" variant="primary">
                            Perbarui CPPT
                        </x-ui.button>
                    @endif
                </div>
            </form>

        </x-ui.card>
    </div>
</x-layouts.app>