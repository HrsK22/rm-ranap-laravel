<x-layouts.app title="Buat Resume Medis Akhir">
    <div class="w-full">
        <x-ui.card title="Form Resume Medis" description="Pasien: {{ $pendaftaran->pasien->nama_lengkap }} (RM: {{ $pendaftaran->pasien->no_rm }})">
            
            <div class="mb-6 p-4 bg-blue-50 text-blue-700 rounded-lg border border-blue-200 text-sm">
                <span class="font-semibold">Informasi:</span> Menyimpan Resume Medis ini akan secara otomatis mengubah status pasien menjadi <b>Pulang</b> dan mengosongkan Kasur yang ditempati saat ini. Data yang disimpan bersifat final.
            </div>

            <form action="{{ route('dokter.resume-medis.store', $pendaftaran->id_pendaftaran) }}" method="POST" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Kolom Kiri -->
                    <div class="space-y-6">
                        <x-forms.textarea name="indikasi_dirawat" label="Indikasi Dirawat" rows="3" />
                        <x-forms.input name="diagnosa_masuk" label="Diagnosa Masuk" />
                        <x-forms.textarea name="ringkasan_riwayat_penyakit" label="Ringkasan Riwayat Penyakit" rows="4" />
                        <x-forms.textarea name="pemeriksaan_fisik" label="Pemeriksaan Fisik" rows="4" />
                    </div>
                    
                    <!-- Kolom Kanan -->
                    <div class="space-y-6">
                        <x-forms.textarea name="lab_usg_ekg_ctg" label="Hasil Lab / USG / EKG" rows="3" />
                        <x-forms.input name="alergi" label="Riwayat Alergi" />
                        <x-forms.input name="diet" label="Diet / Nutrisi" />
                        <x-forms.textarea name="terapi_selama_dirawat" label="Terapi Selama Dirawat" rows="4" />
                    </div>
                </div>

                <!-- Bagian Bawah -->
                <div class="space-y-6">
                    <x-forms.textarea name="instruksi_edukasi" label="Instruksi / Edukasi Saat Pulang" rows="3" />
                    
                    <div class="w-full md:w-1/3">
                        <x-forms.select name="cara_pulang" label="Cara Pulang" required>
                            <option value="">-- Pilih Cara Pulang --</option>
                            <option value="Sembuh">Sembuh</option>
                            <option value="Membaik">Membaik</option>
                            <option value="Pulang atas permintaan sendiri">Pulang atas permintaan sendiri</option>
                            <option value="Pindah rumah sakit">Pindah Rumah Sakit</option>
                            <option value="Meninggal">Meninggal</option>
                        </x-forms.select>
                    </div>
                </div>

                <hr class="border-gray-200 my-8">

                <!-- Fitur Dynamic Select: Diagnosis -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-medium text-gray-700">Diagnosis Akhir (ICD-10)</label>
                        <x-ui.button type="button" variant="secondary" onclick="openSelectModal('modalDiagnosis', 'searchDiagnosis')" class="py-1.5 text-xs">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Tambah Diagnosis
                        </x-ui.button>
                    </div>
                    
                    <div class="border border-gray-200 rounded-lg bg-gray-50 p-4">
                        <div id="selectedDiagnosisContainer" class="space-y-2">
                            <p id="emptyDiagnosisMsg" class="text-sm text-gray-500 italic">Belum ada diagnosis yang dipilih.</p>
                            <!-- Daftar diagnosis terpilih akan muncul di sini via Javascript -->
                        </div>
                    </div>
                </div>

                <!-- Fitur Dynamic Select: Tindakan -->
                <div class="space-y-3 mt-6">
                    <div class="flex items-center justify-between">
                        <label class="block text-sm font-medium text-gray-700">Tindakan Medis (ICD-9)</label>
                        <x-ui.button type="button" variant="secondary" onclick="openSelectModal('modalTindakan', 'searchTindakan')" class="py-1.5 text-xs">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            Tambah Tindakan
                        </x-ui.button>
                    </div>
                    
                    <div class="border border-gray-200 rounded-lg bg-gray-50 p-4">
                        <div id="selectedTindakanContainer" class="space-y-2">
                            <p id="emptyTindakanMsg" class="text-sm text-gray-500 italic">Belum ada tindakan yang dipilih.</p>
                            <!-- Daftar tindakan terpilih akan muncul di sini via Javascript -->
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('dokter.resume-medis.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        Simpan & Pulangkan Pasien
                    </x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>

    <!-- ============================================== -->
    <!-- MODAL DIAGNOSIS                                -->
    <!-- ============================================== -->
    <x-ui.modal id="modalDiagnosis" title="Pilih Diagnosis (ICD-10)">
        <div class="mb-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" id="searchDiagnosis" onkeyup="filterList('searchDiagnosis', 'listDiagnosis', 'item-diagnosis', 'noResultDiagnosis')" placeholder="Ketik kode atau nama diagnosis..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors">
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <ul id="listDiagnosis" class="max-h-60 overflow-y-auto divide-y divide-gray-100 bg-white">
                @forelse($diagnoses as $diag)
                    <li class="item-diagnosis p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between" 
                        onclick="addToList('Diagnosis', '{{ $diag->id_diagnosis }}', '{{ $diag->kode }}', '{{ addslashes($diag->nama_diagnosis) }}')">
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                {{ $diag->kode }} - {{ $diag->nama_diagnosis }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-gray-500 text-sm">Tidak ada data diagnosis master.</li>
                @endforelse
                <li id="noResultDiagnosis" class="p-6 text-center text-gray-500 text-sm hidden">Diagnosis tidak ditemukan.</li>
            </ul>
        </div>
    </x-ui.modal>

    <!-- ============================================== -->
    <!-- MODAL TINDAKAN                                 -->
    <!-- ============================================== -->
    <x-ui.modal id="modalTindakan" title="Pilih Tindakan (ICD-9)">
        <div class="mb-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" id="searchTindakan" onkeyup="filterList('searchTindakan', 'listTindakan', 'item-tindakan', 'noResultTindakan')" placeholder="Ketik kode atau nama tindakan..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors">
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <ul id="listTindakan" class="max-h-60 overflow-y-auto divide-y divide-gray-100 bg-white">
                @forelse($tindakans as $tindak)
                    <li class="item-tindakan p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between" 
                        onclick="addToList('Tindakan', '{{ $tindak->id_tindakan }}', '{{ $tindak->kode }}', '{{ addslashes($tindak->nama_tindakan) }}')">
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                {{ $tindak->kode }} - {{ $tindak->nama_tindakan }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-gray-500 text-sm">Tidak ada data tindakan master.</li>
                @endforelse
                <li id="noResultTindakan" class="p-6 text-center text-gray-500 text-sm hidden">Tindakan tidak ditemukan.</li>
            </ul>
        </div>
    </x-ui.modal>

    <!-- ============================================== -->
    <!-- SCRIPT MULTI-SELECT DINAMIS                    -->
    <!-- ============================================== -->
    @push('scripts')
    <script>
        // Array untuk menyimpan state ID yang sudah dipilih agar tidak duplicate
        let selectedDiagnoses = [];
        let selectedTindakans = [];

        function openSelectModal(modalId, searchInputId) {
            const modal = document.getElementById(modalId);
            const searchInput = document.getElementById(searchInputId);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('keyup'));
            setTimeout(() => searchInput.focus(), 100);
        }

        function filterList(inputId, listContainerId, itemClassName, noResultId) {
            let input = document.getElementById(inputId);
            let filter = input.value.toLowerCase();
            let ul = document.getElementById(listContainerId);
            let li = ul.getElementsByClassName(itemClassName);
            let hasVisibleItem = false;

            for (let i = 0; i < li.length; i++) {
                let txtValue = li[i].textContent || li[i].innerText;
                if (txtValue.toLowerCase().indexOf(filter) > -1) {
                    li[i].style.display = "flex";
                    hasVisibleItem = true;
                } else {
                    li[i].style.display = "none";
                }
            }

            const noResultEl = document.getElementById(noResultId);
            if (noResultEl) {
                noResultEl.style.display = hasVisibleItem ? "none" : "block";
            }
        }

        function addToList(type, id, code, name) {
            const arrayState = type === 'Diagnosis' ? selectedDiagnoses : selectedTindakans;
            const containerId = type === 'Diagnosis' ? 'selectedDiagnosisContainer' : 'selectedTindakanContainer';
            const emptyMsgId = type === 'Diagnosis' ? 'emptyDiagnosisMsg' : 'emptyTindakanMsg';
            const inputName = type === 'Diagnosis' ? 'diagnosis_ids[]' : 'tindakan_ids[]';

            // Cek Duplikat
            if (arrayState.includes(id)) {
                alert(type + ' ini sudah dipilih!');
                return;
            }

            // Tambah ke array
            arrayState.push(id);

            // Sembunyikan pesan kosong
            document.getElementById(emptyMsgId).style.display = 'none';

            // Buat Elemen UI Baru
            const wrapper = document.createElement('div');
            wrapper.className = 'flex items-center justify-between p-3 bg-white border border-gray-200 rounded-lg shadow-sm';
            wrapper.id = `item_${type}_${id}`;

            wrapper.innerHTML = `
                <div class="flex items-center">
                    <span class="inline-block px-2 py-1 text-xs font-semibold text-blue-800 bg-blue-100 rounded mr-3">${code}</span>
                    <span class="text-sm text-gray-700">${name}</span>
                </div>
                <input type="hidden" name="${inputName}" value="${id}">
                <button type="button" onclick="removeFromList('${type}', '${id}')" class="text-red-500 hover:text-red-700 focus:outline-none p-1 bg-red-50 hover:bg-red-100 rounded transition-colors" title="Hapus">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </button>
            `;

            document.getElementById(containerId).appendChild(wrapper);

            // Tutup Modal Otomatis
            const modalId = type === 'Diagnosis' ? 'modalDiagnosis' : 'modalTindakan';
            document.getElementById(modalId).classList.replace('flex', 'hidden');
            document.body.style.overflow = '';
        }

        function removeFromList(type, id) {
            const arrayState = type === 'Diagnosis' ? selectedDiagnoses : selectedTindakans;
            const containerId = type === 'Diagnosis' ? 'selectedDiagnosisContainer' : 'selectedTindakanContainer';
            const emptyMsgId = type === 'Diagnosis' ? 'emptyDiagnosisMsg' : 'emptyTindakanMsg';

            // Hapus dari Array
            const index = arrayState.indexOf(id);
            if (index > -1) {
                arrayState.splice(index, 1);
            }

            // Hapus Element dari DOM
            const elementToRemove = document.getElementById(`item_${type}_${id}`);
            if (elementToRemove) {
                elementToRemove.remove();
            }

            // Tampilkan kembali pesan kosong jika array kosong
            if (arrayState.length === 0) {
                document.getElementById(emptyMsgId).style.display = 'block';
            }
        }
    </script>
    @endpush
</x-layouts.app>