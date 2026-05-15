<x-layouts.app title="Audit Rekam Medis & Blockchain">

    <!-- 1. Notifikasi Session (Dari Controller) -->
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

    @php
        // Menentukan Status Blockchain
        $rmb = $pendaftaran->rekamMedisBlockchain;
        $statusChain = 'NONE';
        
        if ($rmb && $rmb->tx_hash_karu && !$rmb->tx_hash_krm) {
            $statusChain = 'PENDING_KRM';
        } elseif ($rmb && $rmb->tx_hash_karu && $rmb->tx_hash_krm) {
            $statusChain = 'FINALIZED';
        }
        
        // Memeriksa Role User yang Login
        $role = Auth::user()->getRawRole();
        $isKaru = $role === 'Kepala Ruangan';
        $isKRM = $role === 'Kepala Rekam Medis';
    @endphp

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

    <!-- Section 1: CPPT (Layout Lama yang Terperinci) -->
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
                    @forelse($pendaftaran->cppts as $cppt)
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
                                @if($cppt->instruksi)
                                    <div class="mt-2 p-2 bg-yellow-50 rounded border border-yellow-100 text-yellow-800 text-xs">
                                        <span class="font-bold block mb-1">Instruksi:</span>
                                        {{ $cppt->instruksi }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="py-6 text-center text-gray-500">Tidak ada riwayat CPPT.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <!-- Section 2: Resume Medis (Layout Grid Detail) -->
    <x-ui.card title="2. Resume Medis Akhir">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-700">
            <div>
                <p class="font-semibold text-gray-900 mb-1">Indikasi Dirawat</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->indikasi_dirawat ?: '-' }}</p>

                <p class="font-semibold text-gray-900 mb-1">Pemeriksaan Fisik</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->pemeriksaan_fisik ?: '-' }}</p>

                <p class="font-semibold text-gray-900 mb-1">Diagnosis (ICD-10)</p>
                <ul class="list-disc pl-5 mb-4 bg-blue-50 p-3 rounded border border-blue-100">
                    @forelse($pendaftaran->resumeMedis->diagnosis as $diag)
                        <li><b>{{ $diag->kode }}</b> - {{ $diag->nama_diagnosis }}</li>
                    @empty
                        <li class="list-none text-gray-500 italic text-xs">Tidak ada diagnosis</li>
                    @endforelse
                </ul>
            </div>
            <div>
                <p class="font-semibold text-gray-900 mb-1">Terapi Selama Dirawat</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->terapi_selama_dirawat ?: '-' }}</p>
                
                <p class="font-semibold text-gray-900 mb-1">Cara Pulang</p>
                <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100">{{ $pendaftaran->resumeMedis->cara_pulang ?: '-' }}</p>

                <p class="font-semibold text-gray-900 mb-1">Tindakan Medis (ICD-9)</p>
                <ul class="list-disc pl-5 mb-4 bg-green-50 p-3 rounded border border-green-100">
                    @forelse($pendaftaran->resumeMedis->tindakan as $tindak)
                        <li><b>{{ $tindak->kode }}</b> - {{ $tindak->nama_tindakan }}</li>
                    @empty
                        <li class="list-none text-gray-500 italic text-xs">Tidak ada tindakan</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </x-ui.card>

    <!-- Section 3: Panel Blockchain Maker-Checker -->
    <x-ui.card title="3. Otorisasi Keamanan Blockchain">
        
        <!-- Panel Status Blockchain -->
        <div class="flex flex-col space-y-4 mb-6">
            <!-- Info Karu -->
            <div class="flex items-center justify-between p-4 rounded-lg border {{ $statusChain !== 'NONE' ? 'bg-blue-50 border-blue-200' : 'bg-gray-50 border-gray-200' }}">
                <div>
                    <h4 class="font-bold text-gray-800">Tahap 1: Verifikasi Kepala Ruangan (Maker)</h4>
                    <p class="text-sm text-gray-600">IPFS CID: <span class="font-mono text-xs">{{ $statusChain !== 'NONE' ? $rmb->cid_ipfs : 'Belum ada data' }}</span></p>
                    <p class="text-sm text-gray-600">Tx Hash: <span class="font-mono text-xs">{{ $statusChain !== 'NONE' ? $rmb->tx_hash_karu : '-' }}</span></p>
                </div>
                <div>
                    @if($statusChain !== 'NONE')
                        <x-ui.badge color="blue">Terkonfirmasi</x-ui.badge>
                    @else
                        <x-ui.badge color="gray">Menunggu</x-ui.badge>
                    @endif
                </div>
            </div>

            <!-- Info KRM -->
            <div class="flex items-center justify-between p-4 rounded-lg border {{ $statusChain === 'FINALIZED' ? 'bg-green-50 border-green-200' : 'bg-gray-50 border-gray-200' }}">
                <div>
                    <h4 class="font-bold text-gray-800">Tahap 2: Verifikasi Kepala Rekam Medis (Checker)</h4>
                    <p class="text-sm text-gray-600">Tx Hash: <span class="font-mono text-xs">{{ $statusChain === 'FINALIZED' ? $rmb->tx_hash_krm : '-' }}</span></p>
                </div>
                <div>
                    @if($statusChain === 'FINALIZED')
                        <x-ui.badge color="green">Finalized</x-ui.badge>
                    @else
                        <x-ui.badge color="gray">Menunggu</x-ui.badge>
                    @endif
                </div>
            </div>
        </div>

        <!-- Tombol Aksi Smart Contract -->
        <div id="actionContainer" class="flex justify-center border-t border-gray-100 pt-6">
            
            @if($statusChain === 'NONE')
                @if($isKaru)
                    <x-ui.button type="button" variant="primary" id="btnKaru" onclick="eksekusiKaru()">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        Verifikasi Karu (Upload IPFS & Blockchain)
                    </x-ui.button>
                @else
                    <p class="text-gray-500 italic">Menunggu Kepala Ruangan melakukan verifikasi Tahap 1.</p>
                @endif
                
            @elseif($statusChain === 'PENDING_KRM')
                @if($isKRM)
                    <!-- Mengirimkan cid_ipfs ke eksekusiKRM() untuk Double Hash -->
                    <x-ui.button type="button" variant="primary" id="btnKRM" class="bg-green-600 hover:bg-green-700" onclick="eksekusiKRM('{{ $rmb->cid_ipfs }}')">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                        Verifikasi Final KRM (Double-Hash Verification)
                    </x-ui.button>
                @else
                    <p class="text-gray-500 italic">Menunggu Kepala Rekam Medis melakukan verifikasi Tahap 2.</p>
                @endif
                
            @elseif($statusChain === 'FINALIZED')
                <p class="text-green-600 font-bold flex items-center">
                    <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    Dokumen Rekam Medis Telah Terkunci Aman di Blockchain.
                </p>
            @endif
        </div>

    </x-ui.card>

    <!-- ========================================== -->
    <!-- MODAL CUSTOM                               -->
    <!-- ========================================== -->

    <!-- Modal Loading Dinamis -->
    <div id="modalLoading" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900 bg-opacity-70 backdrop-blur-sm">
        <div class="bg-white p-8 rounded-xl shadow-2xl text-center flex flex-col items-center max-w-sm w-full mx-4">
            <svg class="animate-spin h-12 w-12 text-blue-600 mb-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <h3 class="text-lg font-bold text-gray-900 mb-2" id="loadingTitle">Memproses Transaksi</h3>
            <p class="text-sm text-gray-500 leading-relaxed" id="loadingDesc">Mohon setujui transaksi di MetaMask...</p>
        </div>
    </div>

    <!-- Modal Peringatan Identitas Wallet (Milik Anda) -->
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

    <!-- Modal Peringatan General/Error (Milik Anda) -->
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

    <!-- ========================================== -->
    <!-- SCRIPT ETHERS.JS V6 & WEB3 LOGIC           -->
    <!-- ========================================== -->
    @push('scripts')
    <!-- KEMBALI KE ETHERS.JS VERSI 6 (Sesuai kode asli Anda yang berhasil) -->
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

        // Fungsi UI Loading
        function showLoading(title, desc) {
            document.getElementById('loadingTitle').innerText = title;
            document.getElementById('loadingDesc').innerText = desc;
            document.getElementById('modalLoading').classList.remove('hidden');
            document.getElementById('modalLoading').classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function hideLoading() {
            document.getElementById('modalLoading').classList.replace('flex', 'hidden');
            document.body.style.overflow = '';
        }

        // Fungsi Error Modal
        function showErrorModal(message) {
            hideLoading();
            document.getElementById('generalErrorMessage').innerText = message;
            document.getElementById('modalGeneralError').classList.remove('hidden');
            document.getElementById('modalGeneralError').classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        // Fungsi Validasi Wallet (Keamanan Utama)
        async function validateWalletIdentity(signerAddress) {
            if (!REGISTERED_WALLET) {
                showErrorModal(`Akun Anda (${USER_ROLE}) belum memiliki Wallet Address yang terdaftar. Hubungi Admin IT.`);
                return false;
            }
            
            if (signerAddress.toLowerCase() !== REGISTERED_WALLET) {
                hideLoading();
                document.getElementById('mismatchActiveWallet').innerText = signerAddress;
                document.getElementById('modalWalletMismatch').classList.remove('hidden');
                document.getElementById('modalWalletMismatch').classList.add('flex');
                document.body.style.overflow = 'hidden';
                return false;
            }
            
            return true;
        }

        // Fetch ABI dinamis dari Server (Arsitektur Modern)
        async function fetchContractABI() {
            try {
                const response = await fetch('/contracts/RekamMedis.json');
                if (!response.ok) throw new Error("Gagal mengambil ABI dari /contracts/RekamMedis.json (Error 404/500)");
                const data = await response.json();
                return data.abi;
            } catch (error) {
                console.error(error);
                showErrorModal("Gagal memuat arsitektur Smart Contract (ABI). Pastikan file JSON ada di folder public/contracts/.");
                return null;
            }
        }

        // Fungsi Error Handler khusus Ethers v6
        function handleBlockchainError(error) {
            console.error("Blockchain Error:", error);
            let errorMsg = "Terjadi kesalahan yang tidak terduga.";
            
            if (error.reason) {
                // Pesan require() dari Solidity (misal: "Akses Ditolak: CID tidak cocok!")
                errorMsg = error.reason;
            } else if (error.info && error.info.error && error.info.error.message) {
                // Pesan revert dari RPC node
                errorMsg = error.info.error.message;
            } else if (error.message) {
                errorMsg = error.message;
            }
            
            // Tangkap jika user reject di MetaMask
            if (error.code === 'ACTION_REJECTED' || error.code === 4001) {
                errorMsg = "Transaksi dibatalkan secara manual oleh Anda (MetaMask).";
            }
            
            showErrorModal(errorMsg);
        }

        // ==========================================
        // EKSEKUSI TAHAP 1: KEPALA RUANGAN
        // ==========================================
        async function eksekusiKaru() {
            if (!window.ethereum) return showErrorModal("MetaMask tidak terdeteksi di browser Anda!");
            
            try {
                showLoading("Menghubungkan MetaMask", "Memverifikasi identitas dompet Anda...");
                
                // Gunakan Ethers v6 BrowserProvider
                const provider = new ethers.BrowserProvider(window.ethereum);
                const signer = await provider.getSigner();
                const walletAddress = await signer.getAddress();
                
                // Cek apakah wallet cocok dengan database MySQL
                const isWalletValid = await validateWalletIdentity(walletAddress);
                if (!isWalletValid) return;

                // Mengambil ABI
                const abi = await fetchContractABI();
                if (!abi) return;

                // Proses IPFS
                showLoading("Langkah 1/2: Upload ke IPFS", "Sedang mengemas dokumen dan mengirimnya ke Pinata...");
                const responseIpfs = await fetch(`/otoritas/verifikasi-resume/${ID_PENDAFTARAN}/ipfs`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
                });
                const dataIpfs = await responseIpfs.json();
                if (!dataIpfs.success) throw new Error("Gagal mengunggah ke IPFS: " + dataIpfs.message);
                const cid = dataIpfs.cid;

                // Proses Blockchain
                showLoading("Langkah 2/2: Kunci ke Blockchain", "Mohon konfirmasi transaksi yang muncul di MetaMask Anda...");
                const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, signer);
                
                const tx = await contract.verifikasiKaru(NO_REGISTRASI, cid);
                
                showLoading("Menunggu Konfirmasi Jaringan", "Transaksi sedang diproses oleh jaringan Blockchain...");
                const receipt = await tx.wait(); 

                // Simpan ke MySQL
                const responseDb = await fetch(`/otoritas/verifikasi-resume/${ID_PENDAFTARAN}/store`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        tahap: 'karu',
                        cid_ipfs: cid,
                        tx_hash: receipt.hash, // Di v6 namanya receipt.hash
                        wallet: walletAddress
                    })
                });

                if (responseDb.ok) {
                    window.location.reload();
                } else {
                    throw new Error("Transaksi Blockchain berhasil, tetapi gagal menyimpan riwayat ke database lokal.");
                }

            } catch (error) {
                handleBlockchainError(error);
            }
        }

        // ==========================================
        // EKSEKUSI TAHAP 2: KEPALA REKAM MEDIS
        // ==========================================
        async function eksekusiKRM(cidIPFS) {
            if (!window.ethereum) return showErrorModal("MetaMask tidak terdeteksi!");
            if (!cidIPFS) return showErrorModal("CID IPFS tidak ditemukan. Karu belum menyelesaikan Tahap 1.");
            
            try {
                showLoading("Menghubungkan MetaMask", "Memverifikasi identitas dompet Anda...");
                
                // Gunakan Ethers v6 BrowserProvider
                const provider = new ethers.BrowserProvider(window.ethereum);
                const signer = await provider.getSigner();
                const walletAddress = await signer.getAddress();
                
                // Cek apakah wallet KRM cocok dengan database
                const isWalletValid = await validateWalletIdentity(walletAddress);
                if (!isWalletValid) return;
                
                // Mengambil ABI
                const abi = await fetchContractABI();
                if (!abi) return;

                showLoading("Double-Hash Verification", "Mencocokkan CID dan meminta persetujuan di MetaMask...");
                const contract = new ethers.Contract(CONTRACT_ADDRESS, abi, signer);
                
                // Eksekusi fungsi KRM dengan parameter CID untuk dicocokkan
                const tx = await contract.verifikasiKRM(NO_REGISTRASI, cidIPFS);
                
                showLoading("Menunggu Konfirmasi Jaringan", "Transaksi Pengesahan Final sedang diproses...");
                const receipt = await tx.wait(); 

                // Simpan ke MySQL
                const responseDb = await fetch(`/otoritas/verifikasi-resume/${ID_PENDAFTARAN}/store`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        tahap: 'krm',
                        cid_ipfs: cidIPFS,
                        tx_hash: receipt.hash,
                        wallet: walletAddress
                    })
                });

                if (responseDb.ok) {
                    window.location.reload();
                } else {
                    throw new Error("Gagal menyimpan data konfirmasi ke database lokal.");
                }

            } catch (error) {
                handleBlockchainError(error);
            }
        }
    </script>
    @endpush

</x-layouts.app>