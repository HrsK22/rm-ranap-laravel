<x-layouts.app title="Audit Rekam Medis & Blockchain">

    @if(session('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            {{ $errors->first() }}
        </div>
    @endif

    <!-- Header Pasien -->
    <x-ui.card>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">{{ $pendaftaran->pasien->nama_lengkap }} <span class="text-gray-500 font-normal text-base">(RM: {{ $pendaftaran->pasien->no_rm }})</span></h2>
                <p class="text-sm text-gray-600 mt-1">No. Reg: <span class="font-medium">{{ $pendaftaran->no_registrasi }}</span> | DPJP: <span class="font-medium">{{ $pendaftaran->dpjp->nama_lengkap }}</span></p>
            </div>
            <x-ui.button variant="secondary" as="a" href="{{ route('otoritas.verifikasi-resume.index') }}">Kembali</x-ui.button>
        </div>
    </x-ui.card>

    <!-- Section 1: CPPT -->
    <x-ui.card title="1. Riwayat CPPT Lengkap" noPadding>
        <div class="overflow-x-auto max-h-96 overflow-y-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead class="sticky top-0 bg-white">
                    <tr class="bg-gray-50 text-gray-600 text-sm border-b border-gray-200">
                        <th class="py-2 px-6 font-semibold w-48">Waktu & Profesi</th>
                        <th class="py-2 px-6 font-semibold">SOAP & Instruksi</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @foreach($pendaftaran->cppts as $cppt)
                        <tr class="align-top hover:bg-gray-50">
                            <td class="py-3 px-6">
                                <p class="font-bold">{{ $cppt->waktu_catatan->format('d M Y, H:i') }}</p>
                                <p class="text-xs">{{ $cppt->pembuat->role }} - {{ $cppt->pembuat->nama_lengkap }}</p>
                            </td>
                            <td class="py-3 px-6 whitespace-normal">
                                <p><strong>S:</strong> {{ $cppt->subjektif }}</p>
                                <p><strong>O:</strong> {{ $cppt->objektif }}</p>
                                <p><strong>A:</strong> {{ $cppt->asesmen }}</p>
                                <p><strong>P:</strong> {{ $cppt->plan }}</p>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <!-- Section 2: Resume Medis -->
    <x-ui.card title="2. Resume Medis Akhir">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-700">
            <div>
                <p class="font-semibold text-gray-900 mb-1">Indikasi Dirawat</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->indikasi_dirawat ?: '-' }}</p>

                <p class="font-semibold text-gray-900 mb-1">Pemeriksaan Fisik</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->pemeriksaan_fisik ?: '-' }}</p>

                <p class="font-semibold text-gray-900 mb-1">Diagnosis (ICD-10)</p>
                <ul class="list-disc pl-5 mb-4 bg-blue-50 p-3 rounded border border-blue-100">
                    @foreach($pendaftaran->resumeMedis->diagnosis as $diag)
                        <li><b>{{ $diag->kode }}</b> - {{ $diag->nama_diagnosis }}</li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="font-semibold text-gray-900 mb-1">Terapi Selama Dirawat</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->terapi_selama_dirawat ?: '-' }}</p>
                
                <p class="font-semibold text-gray-900 mb-1">Cara Pulang</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->cara_pulang ?: '-' }}</p>

                <p class="font-semibold text-gray-900 mb-1">Tindakan Medis (ICD-9)</p>
                <ul class="list-disc pl-5 mb-4 bg-green-50 p-3 rounded border border-green-100">
                    @foreach($pendaftaran->resumeMedis->tindakan as $tindak)
                        <li><b>{{ $tindak->kode }}</b> - {{ $tindak->nama_tindakan }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </x-ui.card>

    <!-- Section 3: Panel Blockchain Maker-Checker -->
    <x-ui.card title="3. Otorisasi Keamanan Blockchain">
        
        @php
            $rmb = $pendaftaran->rekamMedisBlockchain;
            $role = Auth::user()->getRawRole(); 
        @endphp

        <!-- Panel Status Blockchain -->
        <div class="flex flex-col space-y-4 mb-6">
            <!-- Info Karu -->
            <div class="flex items-center justify-between p-4 rounded-lg border {{ $rmb && $rmb->tx_hash_karu ? 'bg-blue-50 border-blue-200' : 'bg-gray-50 border-gray-200' }}">
                <div>
                    <h4 class="font-bold text-gray-800">Tahap 1: Verifikasi Kepala Ruangan (Maker)</h4>
                    <p class="text-sm text-gray-600">IPFS CID: <span class="font-mono text-xs">{{ $rmb->cid_ipfs ?? 'Belum ada data' }}</span></p>
                    <p class="text-sm text-gray-600">Tx Hash: <span class="font-mono text-xs">{{ $rmb->tx_hash_karu ?? '-' }}</span></p>
                </div>
                <div>
                    @if($rmb && $rmb->tx_hash_karu)
                        <x-ui.badge color="blue">Terkonfirmasi</x-ui.badge>
                    @else
                        <x-ui.badge color="gray">Menunggu</x-ui.badge>
                    @endif
                </div>
            </div>

            <!-- Info KRM -->
            <div class="flex items-center justify-between p-4 rounded-lg border {{ $rmb && $rmb->tx_hash_krm ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200' }}">
                <div>
                    <h4 class="font-bold text-gray-800">Tahap 2: Verifikasi Kepala Rekam Medis (Checker)</h4>
                    <p class="text-sm text-gray-600">Tx Hash: <span class="font-mono text-xs">{{ $rmb->tx_hash_krm ?? '-' }}</span></p>
                </div>
                <div>
                    @if($rmb && $rmb->tx_hash_krm)
                        <x-ui.badge color="green">Finalized</x-ui.badge>
                    @else
                        <x-ui.badge color="gray">Menunggu</x-ui.badge>
                    @endif
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Smart Contract -->
        <div id="actionContainer" class="flex justify-center border-t border-gray-100 pt-6">
            <p id="loadingMsg" class="hidden text-blue-600 font-semibold animate-pulse">Memproses interaksi dengan Wallet dan Blockchain. Harap tunggu...</p>
            
            @if((!$rmb || !$rmb->tx_hash_karu) && $role === 'Kepala Ruangan')
                <x-ui.button type="button" variant="primary" id="btnKaru" onclick="eksekusiKaru()">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    Verifikasi Karu (Upload IPFS & Blockchain)
                </x-ui.button>
            @elseif($rmb && $rmb->tx_hash_karu && !$rmb->tx_hash_krm && $role === 'Kepala Rekam Medis')
                <x-ui.button type="button" variant="primary" id="btnKRM" onclick="eksekusiKRM()">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                    Verifikasi Final KRM (Sign Blockchain)
                </x-ui.button>
            @elseif($rmb && $rmb->tx_hash_krm)
                <p class="text-green-600 font-bold flex items-center">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Dokumen Rekam Medis Telah Terkunci Aman di Blockchain.
                </p>
            @else
                <p class="text-gray-500 italic">Anda tidak memiliki otorisasi untuk tahap verifikasi saat ini.</p>
            @endif
        </div>

    </x-ui.card>

    <!-- Modal Peringatan Identitas Wallet (UI Lebih Baik) -->
    <x-ui.modal id="modalWalletMismatch" title="Akses Ditolak: Identitas Tidak Cocok">
        <div class="flex items-start space-x-4 mb-4">
            <div class="shrink-0">
                <svg class="h-8 w-8 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <h4 class="text-base font-semibold text-gray-900 mb-1">Keamanan Sistem Diaktifkan</h4>
                <p class="text-sm text-gray-600">Sistem mendeteksi bahwa dompet MetaMask yang sedang Anda gunakan tidak sesuai dengan dompet yang terdaftar pada profil Anda.</p>
            </div>
        </div>

        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 space-y-3 font-mono text-xs">
            <div>
                <p class="text-gray-500 font-sans font-medium mb-1">MetaMask yang Aktif:</p>
                <p id="mismatchActiveWallet" class="text-red-600 break-all bg-red-50 px-2 py-1 rounded border border-red-100"></p>
            </div>
            <div>
                <p class="text-gray-500 font-sans font-medium mb-1">Dompet yang Terdaftar (Harus Dipakai):</p>
                <p class="text-green-600 break-all bg-green-50 px-2 py-1 rounded border border-green-100">{{ Auth::user()->wallet_address ?: 'Belum Ada Data' }}</p>
            </div>
        </div>

        <p class="text-sm text-gray-600 mt-4">
            Harap buka ekstensi MetaMask di browser Anda, ganti ke akun yang benar, lalu muat ulang halaman ini.
        </p>

        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="document.getElementById('modalWalletMismatch').classList.replace('flex', 'hidden'); document.body.style.overflow = '';">
                Mengerti
            </x-ui.button>
        </x-slot>
    </x-ui.modal>

    <!-- Modal Peringatan General/Error -->
    <x-ui.modal id="modalGeneralError" title="Terjadi Kesalahan">
        <div class="flex items-center space-x-3 text-red-600 bg-red-50 p-4 rounded-lg border border-red-100">
            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <p id="generalErrorMessage" class="text-sm font-medium"></p>
        </div>
        <x-slot name="footer">
            <x-ui.button type="button" variant="secondary" onclick="document.getElementById('modalGeneralError').classList.replace('flex', 'hidden'); document.body.style.overflow = '';">
                Tutup
            </x-ui.button>
        </x-slot>
    </x-ui.modal>


    <!-- Skrip Utama Integrasi Blockchain (Ethers.js) -->
    @push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>
    <script>
        // Konfigurasi Smart Contract & Identitas
        const CONTRACT_ADDRESS = "{{ env('SMART_CONTRACT_ADDRESS') }}";
        const NO_REGISTRASI = "{{ $pendaftaran->no_registrasi }}";
        const ID_PENDAFTARAN = "{{ $pendaftaran->id_pendaftaran }}";
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // Identitas User yang Sedang Login
        const REGISTERED_WALLET = "{{ Auth::user()->wallet_address ? strtolower(Auth::user()->wallet_address) : '' }}";
        const USER_ROLE = "{{ $role }}";
        
        const CONTRACT_ABI = [
            "function verifikasiKaru(string memory _noRegistrasi, string memory _cidIPFS) public",
            "function verifikasiKRM(string memory _noRegistrasi) public"
        ];

        function toggleLoading(isLoading) {
            const msg = document.getElementById('loadingMsg');
            const btnKaru = document.getElementById('btnKaru');
            const btnKrm = document.getElementById('btnKRM');
            
            if(isLoading) {
                msg.classList.remove('hidden');
                if(btnKaru) btnKaru.classList.add('hidden');
                if(btnKrm) btnKrm.classList.add('hidden');
            } else {
                msg.classList.add('hidden');
                if(btnKaru) btnKaru.classList.remove('hidden');
                if(btnKrm) btnKrm.classList.remove('hidden');
            }
        }

        // Fungsi Bantuan Menampilkan Error UI (Menggantikan Alert Asli Browser)
        function showErrorModal(message) {
            document.getElementById('generalErrorMessage').innerText = message;
            document.getElementById('modalGeneralError').classList.remove('hidden');
            document.getElementById('modalGeneralError').classList.add('flex');
            document.body.style.overflow = 'hidden';
            toggleLoading(false);
        }

        async function validateWalletIdentity(signerAddress) {
            if (!REGISTERED_WALLET) {
                showErrorModal(`Akun Anda (${USER_ROLE}) belum memiliki Wallet Address yang terdaftar. Hubungi Admin IT.`);
                return false;
            }
            
            if (signerAddress.toLowerCase() !== REGISTERED_WALLET) {
                // Tampilkan Modal UI Khusus Mismatch
                document.getElementById('mismatchActiveWallet').innerText = signerAddress;
                document.getElementById('modalWalletMismatch').classList.remove('hidden');
                document.getElementById('modalWalletMismatch').classList.add('flex');
                document.body.style.overflow = 'hidden';
                return false;
            }
            
            return true;
        }

        async function eksekusiKaru() {
            if (!window.ethereum) return showErrorModal("MetaMask tidak terdeteksi di browser Anda!");
            toggleLoading(true);

            try {
                const provider = new ethers.BrowserProvider(window.ethereum);
                const signer = await provider.getSigner();
                const walletAddress = await signer.getAddress();
                
                const isWalletValid = await validateWalletIdentity(walletAddress);
                if (!isWalletValid) {
                    toggleLoading(false);
                    return;
                }

                const responseIpfs = await fetch(`/otoritas/verifikasi-resume/${ID_PENDAFTARAN}/ipfs`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
                });
                const dataIpfs = await responseIpfs.json();
                
                if (!dataIpfs.success) throw new Error("Gagal mengunggah ke IPFS Pinata: " + dataIpfs.message);
                const cid = dataIpfs.cid;

                const contract = new ethers.Contract(CONTRACT_ADDRESS, CONTRACT_ABI, signer);
                
                const tx = await contract.verifikasiKaru(NO_REGISTRASI, cid);
                const receipt = await tx.wait(); 

                const responseDb = await fetch(`/otoritas/verifikasi-resume/${ID_PENDAFTARAN}/store`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        tahap: 'karu',
                        cid_ipfs: cid,
                        tx_hash: receipt.hash,
                        wallet: walletAddress
                    })
                });

                if (responseDb.ok) {
                    window.location.reload();
                } else {
                    throw new Error("Gagal menyimpan data ke database lokal.");
                }

            } catch (error) {
                console.error(error);
                showErrorModal("Terjadi kesalahan: " + (error.reason || error.message));
            }
        }

        async function eksekusiKRM() {
            if (!window.ethereum) return showErrorModal("MetaMask tidak terdeteksi!");
            toggleLoading(true);

            try {
                const provider = new ethers.BrowserProvider(window.ethereum);
                const signer = await provider.getSigner();
                const walletAddress = await signer.getAddress();
                
                const isWalletValid = await validateWalletIdentity(walletAddress);
                if (!isWalletValid) {
                    toggleLoading(false);
                    return;
                }
                
                const contract = new ethers.Contract(CONTRACT_ADDRESS, CONTRACT_ABI, signer);
                
                const tx = await contract.verifikasiKRM(NO_REGISTRASI);
                const receipt = await tx.wait(); 

                const responseDb = await fetch(`/otoritas/verifikasi-resume/${ID_PENDAFTARAN}/store`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        tahap: 'krm',
                        tx_hash: receipt.hash,
                        wallet: walletAddress
                    })
                });

                if (responseDb.ok) {
                    window.location.reload();
                } else {
                    throw new Error("Gagal menyimpan data ke database lokal.");
                }

            } catch (error) {
                console.error(error);
                showErrorModal("Terjadi kesalahan: " + (error.reason || error.message));
            }
        }
    </script>
    @endpush

</x-layouts.app>