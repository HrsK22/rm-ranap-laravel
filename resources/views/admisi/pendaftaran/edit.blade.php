<x-layouts.app title="Edit Pendaftaran">
    <div class="w-full">
        <x-ui.card title="Edit Data Pendaftaran" description="No. Registrasi: {{ $pendaftaran->no_registrasi }}">
            
            <form action="{{ route('admisi.pendaftaran.update', $pendaftaran->id_pendaftaran) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <!-- Alert Info -->
                <div class="p-4 bg-blue-50 text-blue-700 rounded-lg border border-blue-200 text-sm">
                    <span class="font-semibold">Perhatian:</span> Anda hanya dapat mengubah <b>Ruangan/Kasur</b> dan <b>DPJP</b>. Jika terjadi kesalahan pada pemilihan Pasien atau Tanggal Masuk, silakan batalkan pendaftaran ini dan buat pendaftaran baru.
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <!-- ===================== -->
                    <!-- 1. Pasien (Disabled)  -->
                    <!-- ===================== -->
                    <div class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700">Pasien <span class="text-xs text-gray-400 font-normal">(Tidak dapat diubah)</span></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </div>
                            <input type="text" disabled readonly 
                                class="w-full pl-10 pr-4 py-2 border border-gray-200 bg-gray-100 rounded-lg text-gray-500 cursor-not-allowed focus:outline-none text-sm" 
                                value="{{ $pendaftaran->pasien->no_rm ?? '-' }} - {{ $pendaftaran->pasien->nama_lengkap ?? '-' }}">
                        </div>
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
                                <input type="hidden" name="id_kasur" id="id_kasur" value="{{ old('id_kasur', $pendaftaran->id_kasur) }}">
                                
                                @php
                                    $currentKasur = old('id_kasur', $pendaftaran->id_kasur);
                                    $selectedKasurObj = $kasurs->firstWhere('id_kasur', $currentKasur);
                                    $kasurDisplay = $selectedKasurObj ? ($selectedKasurObj->ruangan->nama_ruangan ?? '') . ' - Bed ' . $selectedKasurObj->nomor_kasur : '';
                                @endphp

                                <input type="text" id="kasur_display" readonly 
                                    class="w-full pl-10 pr-4 py-2 border {{ $errors->has('id_kasur') ? 'border-red-500 bg-red-50' : 'border-gray-300 bg-gray-50' }} rounded-lg text-gray-700 cursor-not-allowed focus:outline-none text-sm" 
                                    placeholder="Klik tombol cari untuk memilih kasur..." 
                                    value="{{ $kasurDisplay }}">
                            </div>
                            <x-ui.button type="button" variant="secondary" onclick="openSelectModal('modalKasur', 'searchKasur')" class="whitespace-nowrap">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                Ubah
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
                                <input type="hidden" name="id_dpjp" id="id_dpjp" value="{{ old('id_dpjp', $pendaftaran->id_dpjp) }}">
                                
                                @php
                                    $currentDpjp = old('id_dpjp', $pendaftaran->id_dpjp);
                                    $selectedDpjpObj = $dpjps->firstWhere('id_user', $currentDpjp);
                                    $dpjpDisplay = $selectedDpjpObj ? $selectedDpjpObj->nama_lengkap : '';
                                @endphp

                                <input type="text" id="dpjp_display" readonly 
                                    class="w-full pl-10 pr-4 py-2 border {{ $errors->has('id_dpjp') ? 'border-red-500 bg-red-50' : 'border-gray-300 bg-gray-50' }} rounded-lg text-gray-700 cursor-not-allowed focus:outline-none text-sm" 
                                    placeholder="Klik tombol cari untuk memilih dokter..." 
                                    value="{{ $dpjpDisplay }}">
                            </div>
                            <x-ui.button type="button" variant="secondary" onclick="openSelectModal('modalDpjp', 'searchDpjp')" class="whitespace-nowrap">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                                Ubah
                            </x-ui.button>
                        </div>
                        @error('id_dpjp') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <!-- ===================== -->
                    <!-- 4. Tgl Masuk (Disabled)-->
                    <!-- ===================== -->
                    <x-forms.input 
                        type="datetime-local" 
                        name="tanggal_masuk_disabled" 
                        label="Waktu Masuk Rawat Inap (Tidak dapat diubah)" 
                        value="{{ $pendaftaran->tanggal_masuk->format('Y-m-d\TH:i') }}" 
                        disabled 
                    />

                </div>

                <div class="flex justify-end space-x-3 pt-6 mt-6 border-t border-gray-100">
                    <x-ui.button as="a" href="{{ route('admisi.pendaftaran.index') }}" variant="secondary">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" variant="primary">
                        Perbarui Pendaftaran
                    </x-ui.button>
                </div>
            </form>

        </x-ui.card>
    </div>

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
                    <li class="item-kasur p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between {{ $kasur->id_kasur == $pendaftaran->id_kasur ? 'bg-blue-50' : '' }}" 
                        onclick="selectData('id_kasur', 'kasur_display', '{{ $kasur->id_kasur }}', '{{ addslashes($kasur->ruangan->nama_ruangan ?? '') }} - Bed {{ $kasur->nomor_kasur }}', 'modalKasur')">
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                Bed {{ $kasur->nomor_kasur }}
                                @if($kasur->id_kasur == $pendaftaran->id_kasur)
                                    <span class="ml-2 text-xs font-normal text-blue-600 bg-blue-100 px-2 py-0.5 rounded-full">Bed Saat Ini</span>
                                @endif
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
                    <li class="item-dpjp p-3 hover:bg-blue-50 cursor-pointer transition-colors group flex items-center justify-between {{ $dpjp->id_user == $pendaftaran->id_dpjp ? 'bg-blue-50' : '' }}" 
                        onclick="selectData('id_dpjp', 'dpjp_display', '{{ $dpjp->id_user }}', '{{ addslashes($dpjp->nama_lengkap) }}', 'modalDpjp')">
                        <div>
                            <div class="font-bold text-gray-800 group-hover:text-blue-700 text-sm transition-colors">
                                {{ $dpjp->nama_lengkap }}
                                @if($dpjp->id_user == $pendaftaran->id_dpjp)
                                    <span class="ml-2 text-xs font-normal text-blue-600 bg-blue-100 px-2 py-0.5 rounded-full">DPJP Saat Ini</span>
                                @endif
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

        function selectData(hiddenInputId, displayInputId, value, text, modalId) {
            document.getElementById(hiddenInputId).value = value;
            document.getElementById(displayInputId).value = text;
            
            document.getElementById(modalId).classList.replace('flex', 'hidden');
            document.body.style.overflow = '';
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
    </script>
    @endpush

</x-layouts.app>