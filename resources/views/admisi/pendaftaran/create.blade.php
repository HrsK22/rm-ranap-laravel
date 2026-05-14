<x-layouts.app title="Tambah Pendaftaran">
    <div class="w-full">
        <x-ui.card title="Form Pendaftaran Rawat Inap">
            
            <form action="{{ route('admisi.pendaftaran.store') }}" method="POST" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- ===================== -->
                    <!-- 1. Pilihan Pasien     -->
                    <!-- ===================== -->
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Pasien <span class="text-red-500">*</span></label>
                        <div class="flex items-center space-x-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <!-- Input Hidden untuk dikirim ke Controller -->
                                <input type="hidden" name="id_pasien" id="id_pasien" value="{{ old('id_pasien') }}">
                                
                                <!-- Penanganan old value display -->
                                @php
                                    $oldPasien = old('id_pasien') ? $pasiens->firstWhere('id_pasien', old('id_pasien')) : null;
                                    $oldPasienText = $oldPasien ? $oldPasien->no_rm . ' - ' . $oldPasien->nama_lengkap : '';
                                @endphp
                                
                                <input type="text" id="pasien_display" readonly 
                                    class="w-full pl-10 pr-4 py-2 border {{ $errors->has('id_pasien') ? 'border-red-500 bg-red-50' : 'border-gray-300 bg-gray-50' }} rounded-lg text-gray-700 cursor-not-allowed focus:outline-none text-sm" 
                                    placeholder="Klik tombol cari untuk memilih pasien..." 
                                    value="{{ $oldPasienText }}">
                            </div>
                            <x-ui.button type="button" variant="secondary" onclick="openSelectModal('modalPasien', 'searchPasien')" class="whitespace-nowrap">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                Cari
                            </x-ui.button>
                        </div>
                        @error('id_pasien') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <!-- ===================== -->
                    <!-- 2. Pilihan Kasur/Bed  -->
                    <!-- ===================== -->
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Ruangan & Kasur <span class="text-red-500">*</span></label>
                        <div class="flex items-center space-x-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"></path></svg>
                                </div>
                                <input type="hidden" name="id_kasur" id="id_kasur" value="{{ old('id_kasur') }}">
                                
                                @php
                                    $oldKasur = old('id_kasur') ? $kasurs->firstWhere('id_kasur', old('id_kasur')) : null;
                                    $oldKasurText = $oldKasur ? ($oldKasur->ruangan->nama_ruangan ?? '') . ' - Bed ' . $oldKasur->nomor_kasur : '';
                                @endphp

                                <input type="text" id="kasur_display" readonly 
                                    class="w-full pl-10 pr-4 py-2 border {{ $errors->has('id_kasur') ? 'border-red-500 bg-red-50' : 'border-gray-300 bg-gray-50' }} rounded-lg text-gray-700 cursor-not-allowed focus:outline-none text-sm" 
                                    placeholder="Klik tombol cari untuk memilih kasur..." 
                                    value="{{ $oldKasurText }}">
                            </div>
                            <x-ui.button type="button" variant="secondary" onclick="openSelectModal('modalKasur', 'searchKasur')" class="whitespace-nowrap">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                Cari
                            </x-ui.button>
                        </div>
                        @error('id_kasur') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <!-- ===================== -->
                    <!-- 3. Pilihan DPJP       -->
                    <!-- ===================== -->
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Dokter DPJP <span class="text-red-500">*</span></label>
                        <div class="flex items-center space-x-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                </div>
                                <input type="hidden" name="id_dpjp" id="id_dpjp" value="{{ old('id_dpjp') }}">
                                
                                @php
                                    $oldDpjp = old('id_dpjp') ? $dpjps->firstWhere('id_user', old('id_dpjp')) : null;
                                    $oldDpjpText = $oldDpjp ? $oldDpjp->nama_lengkap : '';
                                @endphp

                                <input type="text" id="dpjp_display" readonly 
                                    class="w-full pl-10 pr-4 py-2 border {{ $errors->has('id_dpjp') ? 'border-red-500 bg-red-50' : 'border-gray-300 bg-gray-50' }} rounded-lg text-gray-700 cursor-not-allowed focus:outline-none text-sm" 
                                    placeholder="Klik tombol cari untuk memilih dokter..." 
                                    value="{{ $oldDpjpText }}">
                            </div>
                            <x-ui.button type="button" variant="secondary" onclick="openSelectModal('modalDpjp', 'searchDpjp')" class="whitespace-nowrap">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                Cari
                            </x-ui.button>
                        </div>
                        @error('id_dpjp') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <!-- ===================== -->
                    <!-- 4. Tanggal Masuk      -->
                    <!-- ===================== -->
                    <x-forms.input 
                        type="datetime-local" 
                        name="tanggal_masuk" 
                        label="Waktu Masuk Rawat Inap" 
                        value="{{ old('tanggal_masuk', now()->format('Y-m-d\TH:i')) }}" 
                        required 
                    />

                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admisi.pendaftaran.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        Simpan Pendaftaran
                    </x-ui.button>
                </div>
            </form>

        </x-ui.card>
    </div>

    <!-- ============================================== -->
    <!-- MODAL PASIEN                                   -->
    <!-- ============================================== -->
    <x-ui.modal id="modalPasien" title="Pilih Pasien">
        <div class="mb-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" id="searchPasien" onkeyup="filterList('searchPasien', 'listPasien', 'item-pasien', 'noResultPasien')" placeholder="Ketik nama, RM, atau NIK..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors">
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <ul id="listPasien" class="max-h-60 overflow-y-auto divide-y divide-gray-100 bg-white">
                @forelse($pasiens as $pasien)
                    <li class="item-pasien p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between" 
                        onclick="selectData('id_pasien', 'pasien_display', '{{ $pasien->id_pasien }}', '{{ $pasien->no_rm }} - {{ addslashes($pasien->nama_lengkap) }}', 'modalPasien')">
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                {{ $pasien->nama_lengkap }}
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                RM: <span class="font-medium">{{ $pasien->no_rm }}</span> | NIK: {{ $pasien->nik }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-gray-500 text-sm">Tidak ada data pasien.</li>
                @endforelse
                <li id="noResultPasien" class="p-6 text-center text-gray-500 text-sm hidden">Pasien tidak ditemukan.</li>
            </ul>
        </div>
    </x-ui.modal>

    <!-- ============================================== -->
    <!-- MODAL KASUR                                    -->
    <!-- ============================================== -->
    <x-ui.modal id="modalKasur" title="Pilih Ruangan & Kasur">
        <div class="mb-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" id="searchKasur" onkeyup="filterList('searchKasur', 'listKasur', 'item-kasur', 'noResultKasur')" placeholder="Ketik nama ruangan atau nomor bed..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors">
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <ul id="listKasur" class="max-h-60 overflow-y-auto divide-y divide-gray-100 bg-white">
                @forelse($kasurs as $kasur)
                    <li class="item-kasur p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between" 
                        onclick="selectData('id_kasur', 'kasur_display', '{{ $kasur->id_kasur }}', '{{ addslashes($kasur->ruangan->nama_ruangan ?? '') }} - Bed {{ $kasur->nomor_kasur }}', 'modalKasur')">
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                Bed {{ $kasur->nomor_kasur }}
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                Ruangan: <span class="font-medium">{{ $kasur->ruangan->nama_ruangan ?? '-' }}</span>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-gray-500 text-sm">Tidak ada kasur tersedia saat ini.</li>
                @endforelse
                <li id="noResultKasur" class="p-6 text-center text-gray-500 text-sm hidden">Kasur tidak ditemukan.</li>
            </ul>
        </div>
    </x-ui.modal>

    <!-- ============================================== -->
    <!-- MODAL DPJP                                     -->
    <!-- ============================================== -->
    <x-ui.modal id="modalDpjp" title="Pilih Dokter DPJP">
        <div class="mb-4 relative">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
            </div>
            <input type="text" id="searchDpjp" onkeyup="filterList('searchDpjp', 'listDpjp', 'item-dpjp', 'noResultDpjp')" placeholder="Ketik nama dokter atau NIP..." class="w-full pl-10 pr-4 py-2.5 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500 outline-none text-sm transition-colors">
        </div>

        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <ul id="listDpjp" class="max-h-60 overflow-y-auto divide-y divide-gray-100 bg-white">
                @forelse($dpjps as $dpjp)
                    <li class="item-dpjp p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between" 
                        onclick="selectData('id_dpjp', 'dpjp_display', '{{ $dpjp->id_user }}', '{{ addslashes($dpjp->nama_lengkap) }}', 'modalDpjp')">
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                {{ $dpjp->nama_lengkap }}
                            </div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                NIP: {{ $dpjp->nip ?? '-' }}
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="p-6 text-center text-gray-500 text-sm">Tidak ada data Dokter/DPJP.</li>
                @endforelse
                <li id="noResultDpjp" class="p-6 text-center text-gray-500 text-sm hidden">Dokter tidak ditemukan.</li>
            </ul>
        </div>
    </x-ui.modal>

    <!-- ============================================== -->
    <!-- SCRIPT LOGIKA MODAL & PENCARIAN                -->
    <!-- ============================================== -->
    @push('scripts')
    <script>
        // Fungsi untuk membuka modal dan otomatis fokus ke input search
        function openSelectModal(modalId, searchInputId) {
            const modal = document.getElementById(modalId);
            const searchInput = document.getElementById(searchInputId);
            
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';

            // Reset input search saat modal dibuka
            searchInput.value = '';
            // Trigger keyup untuk mengembalikan list yang ter-filter sebelumnya
            searchInput.dispatchEvent(new Event('keyup'));
            // Set fokus ke input search agar bisa langsung mengetik
            setTimeout(() => searchInput.focus(), 100);
        }

        // Fungsi Universal untuk mengisi data ke form dan menutup modal
        function selectData(hiddenInputId, displayInputId, value, text, modalId) {
            // Set Value ke Hidden Input (Untuk disubmit ke backend)
            document.getElementById(hiddenInputId).value = value;
            // Set Text ke Display Input (Readonly)
            document.getElementById(displayInputId).value = text;
            
            // Tutup Modal
            document.getElementById(modalId).classList.replace('flex', 'hidden');
            document.body.style.overflow = '';
        }

        // Fungsi Universal untuk filter list realtime
        function filterList(inputId, listContainerId, itemClassName, noResultId) {
            let input = document.getElementById(inputId);
            let filter = input.value.toLowerCase();
            let ul = document.getElementById(listContainerId);
            let li = ul.getElementsByClassName(itemClassName);
            let hasVisibleItem = false;

            for (let i = 0; i < li.length; i++) {
                // Ambil semua teks di dalam <li>
                let txtValue = li[i].textContent || li[i].innerText;
                if (txtValue.toLowerCase().indexOf(filter) > -1) {
                    li[i].style.display = "flex";
                    hasVisibleItem = true;
                } else {
                    li[i].style.display = "none";
                }
            }

            // Tampilkan/Sembunyikan pesan "Tidak ditemukan"
            const noResultEl = document.getElementById(noResultId);
            if (noResultEl) {
                noResultEl.style.display = hasVisibleItem ? "none" : "block";
            }
        }
    </script>
    @endpush

</x-layouts.app>