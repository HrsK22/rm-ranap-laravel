<x-layouts.app title="Audit Integritas Rekam Medis">

    <x-ui.card>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">{{ $pendaftaran->pasien->nama_lengkap }} <span class="text-gray-500 font-normal text-base">(RM: {{ $pendaftaran->pasien->no_rm }})</span></h2>
                <p class="text-sm text-gray-600 mt-1">No. Registrasi: <span class="font-medium text-indigo-600">{{ $pendaftaran->no_registrasi }}</span></p>
            </div>
            <x-ui.button variant="secondary" as="a" href="{{ route('otoritas.arsip.riwayat', $pendaftaran->id_pasien) }}">
                Kembali ke Riwayat
            </x-ui.button>
        </div>
    </x-ui.card>

    <div id="statusForensik" class="mb-6 p-6 rounded-xl border border-gray-200 bg-white shadow-sm flex flex-col items-center justify-center text-center">
        <svg class="animate-spin h-10 w-10 text-indigo-600 mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <h3 class="text-lg font-bold text-gray-900 mb-2">Memeriksa Integritas Data di Blockchain...</h3>
        <p class="text-sm text-gray-500 max-w-lg">Sistem sedang menarik CID IPFS dari Smart Contract dan mencocokkannya dengan database lokal untuk mencegah manipulasi data.</p>
    </div>

    <div id="dokumenContainer" class="hidden space-y-6">
        
        <!-- Bukti Kriptografi -->
        <x-ui.card title="Bukti Keaslian Digital (Cryptographic Proof)">
            <div class="space-y-3 font-mono text-xs">
                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">Alamat Smart Contract</p>
                    <p class="text-gray-800 break-all">{{ env('SMART_CONTRACT_ADDRESS') }}</p>
                </div>
                <div class="bg-blue-50 p-3 rounded border border-blue-200">
                    <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">CID Dokumen IPFS Terverifikasi</p>
                    <p class="text-blue-700 break-all font-bold" id="ipfsCidText">-</p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">Tx Hash Pembuat (Karu)</p>
                        <p class="text-gray-800 break-all">{{ $pendaftaran->rekamMedisBlockchain->tx_hash_karu }}</p>
                    </div>
                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">Tx Hash Pengesah (KRM)</p>
                        <p class="text-gray-800 break-all">{{ $pendaftaran->rekamMedisBlockchain->tx_hash_krm }}</p>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <!-- Resume Medis (Render dari IPFS) -->
        <x-ui.card title="Resume Medis Akhir (Diambil dari Jaringan IPFS)">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-700">
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Indikasi Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resIndikasi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Pemeriksaan Fisik</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resFisik">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Diagnosis (ICD-10)</p>
                    <ul class="list-disc pl-5 mb-4 bg-blue-50 p-3 rounded border border-blue-100" id="resDiagnosis">
                    </ul>
                </div>
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Terapi Selama Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resTerapi">-</p>
                    
                    <p class="font-semibold text-gray-900 mb-1">Cara Pulang</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100 font-bold" id="resPulang">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Tindakan Medis (ICD-9)</p>
                    <ul class="list-disc pl-5 mb-4 bg-green-50 p-3 rounded border border-green-100" id="resTindakan">
                    </ul>
                </div>
            </div>
        </x-ui.card>

        <!-- CPPT (Render dari IPFS) -->
        <x-ui.card title="Riwayat Catatan Perkembangan (CPPT)" noPadding>
            <div class="overflow-x-auto max-h-96 overflow-y-auto p-6 bg-gray-50">
                <div class="space-y-4" id="cpptContainer">
                    <!-- CPPT items will be injected here via JS -->
                </div>
            </div>
        </x-ui.card>

    </div>

    @push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>
    <script>
        const CONTRACT_ADDRESS = "{{ env('SMART_CONTRACT_ADDRESS') }}";
        const NO_REGISTRASI = "{{ $pendaftaran->no_registrasi }}";
        const CID_DATABASE = "{{ $pendaftaran->rekamMedisBlockchain->cid_ipfs }}";

        document.addEventListener('DOMContentLoaded', async () => {
            const statusDiv = document.getElementById('statusForensik');
            const dokumenDiv = document.getElementById('dokumenContainer');
            
            try {
                // 1. Inisialisasi Provider Read-Only ke Jaringan Testnet/Localhost via MetaMask
                if (!window.ethereum) throw new Error("MetaMask tidak terdeteksi. Silakan pasang ekstensi MetaMask untuk verifikasi Web3.");
                
                const provider = new ethers.BrowserProvider(window.ethereum);
                
                // Ambil ABI
                const resAbi = await fetch('/contracts/RekamMedis.json');
                if (!resAbi.ok) throw new Error("Gagal mengambil ABI Smart Contract.");
                const contractData = await resAbi.json();
                
                // Instance Contract
                const contract = new ethers.Contract(CONTRACT_ADDRESS, contractData.abi, provider);

                // 2. Tanya ke Blockchain: "Tolong berikan detail rekam medis untuk No Registrasi ini"
                const onChainData = await contract.getRekamMedis(NO_REGISTRASI);
                
                // Output fungsi getRekamMedis di Solidity
                const cidBlockchain = onChainData[1];
                const statusBlockchain = Number(onChainData[6]); // 2 = FINALIZED

                // 3. Pencocokan Forensik!
                if (statusBlockchain !== 2) {
                    throw new Error("Peringatan: Dokumen di Blockchain belum berstatus Finalized.");
                }

                if (CID_DATABASE !== cidBlockchain) {
                    throw new Error("PERINGATAN FORENSIK: Integritas MySQL dikompromikan! CID di database tidak cocok dengan catatan abadi Blockchain.");
                }

                // 4. Jika cocok, tarik data JSON dari jaringan IPFS
                document.getElementById('ipfsCidText').innerText = cidBlockchain;
                statusDiv.innerHTML = `<p class="text-blue-600 font-semibold mb-2">Mengunduh dokumen dari jaringan terdesentralisasi IPFS...</p><p class="text-xs text-gray-500 font-mono">CID: ${cidBlockchain}</p>`;
                
                // Menggunakan public gateway IPFS
                const ipfsGatewayUrl = `https://gateway.pinata.cloud/ipfs/${cidBlockchain}`;
                const ipfsResponse = await fetch(ipfsGatewayUrl);
                
                if (!ipfsResponse.ok) throw new Error("Gagal mengunduh dokumen dari IPFS. Jaringan mungkin sedang lambat.");
                const dataMedis = await ipfsResponse.json();

                // 5. Render Data ke Layar
                renderDokumen(dataMedis);

                // 6. Tampilkan UI Sukses
                statusDiv.className = "mb-6 p-4 rounded-xl border border-green-200 bg-green-50 flex items-center shadow-sm";
                statusDiv.innerHTML = `
                    <svg class="w-8 h-8 text-green-500 mr-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" transform="translate(0, 0) scale(0.9)"></path></svg>
                    <div class="text-left">
                        <h3 class="text-sm font-bold text-green-800">Integritas Data Tervalidasi Kriptografis</h3>
                        <p class="text-xs text-green-700 mt-0.5">Dokumen ini otentik 100%. Data dibaca langsung dari jaringan desentralisasi IPFS dan divalidasi oleh Smart Contract.</p>
                    </div>
                `;
                dokumenDiv.classList.remove('hidden');

            } catch (error) {
                console.error(error);
                statusDiv.className = "mb-6 p-6 rounded-xl border border-red-200 bg-red-50 text-center shadow-sm";
                statusDiv.innerHTML = `
                    <svg class="w-12 h-12 text-red-500 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    <h3 class="text-lg font-bold text-red-800 mb-2">Akses Dokumen Ditolak</h3>
                    <p class="text-sm text-red-600 font-medium">${error.message}</p>
                `;
            }
        });

        // Fungsi bantuan untuk mengisi HTML
        function renderDokumen(data) {
            const res = data.resume_medis;
            document.getElementById('resIndikasi').innerText = res.indikasi_dirawat || '-';
            document.getElementById('resFisik').innerText = res.pemeriksaan_fisik || '-';
            document.getElementById('resTerapi').innerText = res.terapi_selama_dirawat || '-';
            document.getElementById('resPulang').innerText = res.cara_pulang || '-';

            // Diagnosis
            const diagList = document.getElementById('resDiagnosis');
            res.diagnosis_akhir.forEach(d => {
                const li = document.createElement('li');
                li.innerHTML = `<b>${d.kode}</b> - ${d.nama}`;
                diagList.appendChild(li);
            });

            // Tindakan
            const tindakList = document.getElementById('resTindakan');
            res.tindakan_medis.forEach(t => {
                const li = document.createElement('li');
                li.innerHTML = `<b>${t.kode}</b> - ${t.nama}`;
                tindakList.appendChild(li);
            });

            // CPPT
            const cpptDiv = document.getElementById('cpptContainer');
            data.cppt.forEach(c => {
                const date = new Date(c.waktu).toLocaleString('id-ID');
                cpptDiv.innerHTML += `
                    <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
                        <p class="text-xs text-gray-500 font-bold mb-2 border-b pb-2">${date}</p>
                        <p class="text-sm mb-1"><strong>S:</strong> ${c.subjektif || '-'}</p>
                        <p class="text-sm mb-1"><strong>O:</strong> ${c.objektif || '-'}</p>
                        <p class="text-sm mb-1"><strong>A:</strong> ${c.asesmen || '-'}</p>
                        <p class="text-sm"><strong>P:</strong> ${c.plan || '-'}</p>
                        ${c.instruksi ? `<p class="text-xs mt-2 bg-yellow-50 text-yellow-800 p-2 rounded"><b>Instruksi:</b> ${c.instruksi}</p>` : ''}
                    </div>
                `;
            });
        }
    </script>
    @endpush

</x-layouts.app>