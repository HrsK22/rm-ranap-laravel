<x-layouts.app title="Audit Integritas Rekam Medis">

    @php
        $rmb = $pendaftaran->rekamMedisBlockchain;
        $resume = $pendaftaran->resumeMedis;

        $statusDatabase = $rmb?->status_blockchain;

        $isFinalizedDatabase =
            $statusDatabase === 'finalized'
            || (
                empty($statusDatabase)
                && $rmb
                && !empty($rmb->tx_hash_karu)
                && !empty($rmb->tx_hash_krm)
            );

        $cpptItems = $pendaftaran->cppts->map(function ($cppt) {
            $isAktif = $cppt->relationLoaded('koreksi')
                ? $cppt->koreksi === null
                : (method_exists($cppt, 'isAktif') ? $cppt->isAktif() : true);

            return [
                'id_cppt' => $cppt->id_cppt,
                'cid_ipfs' => $cppt->cid_ipfs,
                'tx_hash_perawat' => $cppt->tx_hash,
                'wallet_address_perawat' => $cppt->wallet_address_perawat,
                'blockchain_cppt_index' => $cppt->blockchain_cppt_index,
                'tx_hash_verif_dpjp' => $cppt->tx_hash_verif_dpjp,
                'wallet_address_dpjp' => $cppt->wallet_address_dpjp,
                'is_verified_dpjp' => (bool) $cppt->is_verified_dpjp,
                'is_koreksi' => (bool) $cppt->is_koreksi,
                'is_aktif' => (bool) $isAktif,
                'cppt_id_asal' => $cppt->cppt_id_asal,
                'verified_at' => optional($cppt->verified_at)->format('d/m/Y H:i'),
                'pembuat' => optional($cppt->pembuat)->nama_lengkap,
                'verifikator' => optional($cppt->verifikator)->nama_lengkap,
            ];
        })->values();
    @endphp

    @if(session('success'))
        <div class="mb-4 bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9z"></path>
            </svg>
            {{ $errors->first() }}
        </div>
    @endif

    <x-ui.card>
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="text-xl font-bold text-gray-800">
                    {{ $pendaftaran->pasien->nama_lengkap }}
                    <span class="text-gray-500 font-normal text-base">
                        (RM: {{ $pendaftaran->pasien->no_rm }})
                    </span>
                </h2>

                <p class="text-sm text-gray-600 mt-1">
                    No. Registrasi:
                    <span class="font-medium text-indigo-600">
                        {{ $pendaftaran->no_registrasi }}
                    </span>
                </p>

                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                        Status Database: {{ strtoupper($rmb->status_blockchain ?? '-') }}
                    </span>

                    @if($isFinalizedDatabase)
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                            Arsip Final
                        </span>
                    @else
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700 border border-yellow-200">
                            Belum Final
                        </span>
                    @endif
                </div>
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
        <h3 class="text-lg font-bold text-gray-900 mb-2">Memverifikasi Arsip ke Smart Contract...</h3>
        <p class="text-sm text-gray-500 max-w-lg">
            Sistem sedang membaca status, CID Resume Medis, dan seluruh CID CPPT langsung dari smart contract.
        </p>
    </div>

    <div id="dokumenContainer" class="hidden space-y-6">

        <x-ui.card title="Bukti Keaslian Digital (Cryptographic Proof)">
            <div class="space-y-3 font-mono text-xs">
                <div class="bg-gray-50 p-3 rounded border border-gray-200">
                    <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                        Alamat Smart Contract
                    </p>
                    <p class="text-gray-800 break-all">{{ env('SMART_CONTRACT_ADDRESS') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-green-50 p-3 rounded border border-green-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Status Database
                        </p>
                        <p class="text-green-700 break-all font-bold">
                            {{ strtoupper($rmb->status_blockchain ?? '-') }}
                        </p>
                    </div>

                    <div class="bg-green-50 p-3 rounded border border-green-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Status Smart Contract
                        </p>
                        <p class="text-green-700 break-all font-bold" id="statusBlockchainText">
                            -
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-blue-50 p-3 rounded border border-blue-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            CID Resume Medis Database
                        </p>
                        <p class="text-blue-700 break-all font-bold">
                            {{ optional($resume)->cid_ipfs ?? '-' }}
                        </p>
                    </div>

                    <div class="bg-blue-50 p-3 rounded border border-blue-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            CID Resume Medis Smart Contract
                        </p>
                        <p class="text-blue-700 break-all font-bold" id="resumeCidBlockchainText">
                            -
                        </p>
                    </div>
                </div>

                <div class="bg-indigo-50 p-3 rounded border border-indigo-200">
                    <p class="text-gray-500 font-sans font-medium uppercase tracking-wider text-[10px] mb-2">
                        Perbandingan CID CPPT Database vs Smart Contract
                    </p>

                    <div class="space-y-2 max-h-72 overflow-y-auto pr-2" id="cpptCidComparisonContainer">
                        <p class="text-gray-500">Memuat data CID CPPT...</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Tx Hash Resume DPJP
                        </p>
                        <p class="text-gray-800 break-all">{{ optional($resume)->tx_hash ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Wallet DPJP
                        </p>
                        <p class="text-gray-800 break-all">{{ optional($resume)->wallet_address_dpjp ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Tx Hash Validasi Karu
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->tx_hash_karu ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Tx Hash Finalisasi KRM
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->tx_hash_krm ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Wallet Karu
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->wallet_karu ?? '-' }}</p>
                    </div>

                    <div class="bg-gray-50 p-3 rounded border border-gray-200">
                        <p class="text-gray-500 font-sans font-medium mb-1 uppercase tracking-wider text-[10px]">
                            Wallet KRM
                        </p>
                        <p class="text-gray-800 break-all">{{ $rmb->wallet_krm ?? '-' }}</p>
                    </div>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Resume Medis Akhir (Diambil dari IPFS berdasarkan CID Smart Contract)">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm text-gray-700">
                <div>
                    <p class="font-semibold text-gray-900 mb-1">Indikasi Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resIndikasi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Diagnosa Masuk</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resDiagnosaMasuk">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Ringkasan Riwayat Penyakit</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resRiwayat">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Pemeriksaan Fisik</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resFisik">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Diagnosis Akhir (ICD-10)</p>
                    <ul class="list-disc pl-5 mb-4 bg-blue-50 p-3 rounded border border-blue-100" id="resDiagnosis"></ul>
                </div>

                <div>
                    <p class="font-semibold text-gray-900 mb-1">Hasil Lab / USG / EKG</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resLab">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Alergi</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resAlergi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Diet</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resDiet">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Terapi Selama Dirawat</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resTerapi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Instruksi / Edukasi</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100" id="resInstruksi">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Cara Pulang</p>
                    <p class="mb-4 bg-gray-50 p-3 rounded border border-gray-100 font-bold" id="resPulang">-</p>

                    <p class="font-semibold text-gray-900 mb-1">Tindakan Medis (ICD-9)</p>
                    <ul class="list-disc pl-5 mb-4 bg-green-50 p-3 rounded border border-green-100" id="resTindakan"></ul>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Riwayat Catatan Perkembangan Pasien Terintegrasi (CPPT)" noPadding>
            <div class="overflow-x-auto max-h-96 overflow-y-auto p-6 bg-gray-50">
                <div class="space-y-4" id="cpptContainer"></div>
            </div>
        </x-ui.card>
    </div>

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/ethers/6.7.0/ethers.umd.min.js"></script>
        <script>
            const IPFS_GATEWAY = 'https://gateway.pinata.cloud/ipfs/';

            const CONTRACT_ADDRESS = "{{ env('SMART_CONTRACT_ADDRESS') }}";
            const NO_REGISTRASI = "{{ $pendaftaran->no_registrasi }}";

            const RESUME_CID_DB = @json(optional($resume)->cid_ipfs);
            const CPPT_ITEMS_DB = @json($cpptItems);

            const STATUS_MAP = ['ACTIVE', 'PENDING_KRM', 'FINALIZED'];

            document.addEventListener('DOMContentLoaded', async () => {
                const statusDiv = document.getElementById('statusForensik');
                const dokumenDiv = document.getElementById('dokumenContainer');

                try {
                    if (!window.ethereum) {
                        throw new Error('MetaMask tidak terdeteksi. Sistem membutuhkan MetaMask untuk membaca data dari smart contract.');
                    }

                    showStatusProgress(
                        'Menghubungkan ke Smart Contract...',
                        'Sistem sedang membaca status arsip, CID Resume, dan CID CPPT dari blockchain.'
                    );

                    const contract = await getReadOnlyContract();

                    const statusRaw = await contract.getStatus(NO_REGISTRASI);
                    const statusNumber = Number(statusRaw);
                    const statusText = STATUS_MAP[statusNumber] || 'UNKNOWN';

                    if (!RESUME_CID_DB) {
                        throw new Error('CID Resume Medis di database tidak ditemukan.');
                    }

                    if (!CPPT_ITEMS_DB.length) {
                        throw new Error('Data CPPT di database tidak ditemukan.');
                    }

                    if (statusNumber !== 2) {
                        throw new Error(`Status smart contract belum FINALIZED. Status saat ini: ${statusText}.`);
                    }

                    const resumeCidBlockchain = await contract.getResumeCid(NO_REGISTRASI);
                    const cpptCidsBlockchain = await contract.getAllCpptCids(NO_REGISTRASI);

                    document.getElementById('statusBlockchainText').innerText = statusText;
                    document.getElementById('resumeCidBlockchainText').innerText = resumeCidBlockchain;

                    validateResumeCid(RESUME_CID_DB, resumeCidBlockchain);

                    const validatedCpptItems = validateAndMergeCpptCids(
                        CPPT_ITEMS_DB,
                        cpptCidsBlockchain
                    );

                    renderCpptCidComparison(validatedCpptItems);

                    showStatusProgress(
                        'CID Smart Contract Valid',
                        'CID database cocok dengan CID smart contract. Sistem mulai mengambil dokumen dari IPFS.'
                    );

                    const resumeJson = await fetchIpfsJson(resumeCidBlockchain);

                    const cpptPayloads = await Promise.all(
                        validatedCpptItems.map(async (item) => {
                            return {
                                meta: item,
                                data: await fetchIpfsJson(item.cid_ipfs_blockchain),
                            };
                        })
                    );

                    renderResume(resumeJson);
                    renderCppts(cpptPayloads);

                    statusDiv.className = "mb-6 p-4 rounded-xl border border-green-200 bg-green-50 flex items-center shadow-sm";
                    statusDiv.innerHTML = `
                        <svg class="w-8 h-8 text-green-500 mr-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div class="text-left">
                            <h3 class="text-sm font-bold text-green-800">Integritas Arsip Tervalidasi Smart Contract</h3>
                            <p class="text-xs text-green-700 mt-0.5">
                                Status smart contract FINALIZED. CID Resume dan ${validatedCpptItems.length} CID CPPT cocok dengan database. Dokumen ditampilkan dari IPFS berdasarkan CID smart contract.
                            </p>
                        </div>
                    `;

                    dokumenDiv.classList.remove('hidden');
                } catch (error) {
                    console.error(error);

                    statusDiv.className = "mb-6 p-6 rounded-xl border border-red-200 bg-red-50 text-center shadow-sm";
                    statusDiv.innerHTML = `
                        <svg class="w-12 h-12 text-red-500 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <h3 class="text-lg font-bold text-red-800 mb-2">Akses Arsip Ditolak</h3>
                        <p class="text-sm text-red-600 font-medium">${escapeHtml(error.message)}</p>
                        <p class="text-xs text-red-500 mt-2">
                            Arsip tidak ditampilkan karena validasi smart contract atau integritas CID tidak terpenuhi.
                        </p>
                    `;
                }
            });

            function showStatusProgress(title, desc) {
                const statusDiv = document.getElementById('statusForensik');

                statusDiv.innerHTML = `
                    <svg class="animate-spin h-10 w-10 text-indigo-600 mb-4 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">${escapeHtml(title)}</h3>
                    <p class="text-sm text-gray-500 max-w-lg mx-auto">${escapeHtml(desc)}</p>
                `;
            }

            async function getReadOnlyContract() {
                const provider = new ethers.BrowserProvider(window.ethereum);
                const abi = await fetchContractABI();

                return new ethers.Contract(
                    CONTRACT_ADDRESS,
                    abi,
                    provider
                );
            }

            async function fetchContractABI() {
                const response = await fetch('/contracts/RekamMedis.json');

                if (!response.ok) {
                    throw new Error('Gagal mengambil ABI Smart Contract dari public/contracts/RekamMedis.json.');
                }

                const contractData = await response.json();

                return contractData.abi;
            }

            function normalizeCid(cid) {
                return String(cid ?? '').trim();
            }

            function validateResumeCid(cidDatabase, cidBlockchain) {
                if (normalizeCid(cidDatabase) !== normalizeCid(cidBlockchain)) {
                    throw new Error('PERINGATAN FORENSIK: CID Resume Medis di database tidak cocok dengan CID di smart contract.');
                }
            }

            function validateAndMergeCpptCids(cpptItemsDatabase, cpptCidsBlockchain) {
                const blockchainCids = Array.from(cpptCidsBlockchain).map(cid => String(cid));

                if (cpptItemsDatabase.length !== blockchainCids.length) {
                    throw new Error(`Jumlah CPPT database (${cpptItemsDatabase.length}) tidak cocok dengan jumlah CPPT smart contract (${blockchainCids.length}).`);
                }

                const dbByIndex = new Map();

                cpptItemsDatabase.forEach((item) => {
                    const index = Number(item.blockchain_cppt_index);

                    if (!Number.isInteger(index) || index < 0) {
                        throw new Error(`Index blockchain CPPT tidak valid pada data CPPT ID ${item.id_cppt}.`);
                    }

                    dbByIndex.set(index, item);
                });

                const merged = [];

                blockchainCids.forEach((cidBlockchain, index) => {
                    const dbItem = dbByIndex.get(index);

                    if (!dbItem) {
                        throw new Error(`CPPT index ${index} ada di smart contract, tetapi tidak ditemukan di database.`);
                    }

                    if (normalizeCid(dbItem.cid_ipfs) !== normalizeCid(cidBlockchain)) {
                        throw new Error(`PERINGATAN FORENSIK: CID CPPT index ${index} di database tidak cocok dengan smart contract.`);
                    }

                    merged.push({
                        ...dbItem,
                        cid_ipfs_blockchain: cidBlockchain,
                    });
                });

                return merged;
            }

            function renderCpptCidComparison(items) {
                const container = document.getElementById('cpptCidComparisonContainer');
                container.innerHTML = '';

                items.forEach((item) => {
                    const jenis = item.is_koreksi ? 'CPPT Koreksi' : 'CPPT Asli';
                    const statusAktif = item.is_aktif ? 'Aktif' : 'Riwayat';

                    container.innerHTML += `
                        <div class="bg-white border border-indigo-100 rounded p-2">
                            <p class="text-indigo-800 font-sans font-semibold text-[11px] mb-1">
                                CPPT Index #${escapeHtml(String(item.blockchain_cppt_index ?? '-'))}
                                · ${escapeHtml(jenis)}
                                · ${escapeHtml(statusAktif)}
                            </p>
                            <p class="text-gray-500 font-sans text-[10px]">Database:</p>
                            <p class="text-indigo-700 break-all mb-1">${escapeHtml(item.cid_ipfs || '-')}</p>
                            <p class="text-gray-500 font-sans text-[10px]">Smart Contract:</p>
                            <p class="text-indigo-700 break-all font-bold">${escapeHtml(item.cid_ipfs_blockchain || '-')}</p>
                        </div>
                    `;
                });
            }

            async function fetchIpfsJson(cid) {
                const response = await fetch(`${IPFS_GATEWAY}${cid}`);

                if (!response.ok) {
                    throw new Error(`Gagal mengambil data IPFS untuk CID: ${cid}`);
                }

                return await response.json();
            }

            function renderResume(data) {
                const res = findResumeObjectDeep(data);

                setText('resIndikasi', res.indikasi_dirawat);
                setText('resDiagnosaMasuk', res.diagnosa_masuk);
                setText('resRiwayat', res.ringkasan_riwayat_penyakit);
                setText('resFisik', res.pemeriksaan_fisik);
                setText('resLab', res.lab_usg_ekg_ctg);
                setText('resAlergi', res.alergi);
                setText('resDiet', res.diet);
                setText('resTerapi', res.terapi_selama_dirawat);
                setText('resInstruksi', res.instruksi_edukasi);
                setText('resPulang', res.cara_pulang);

                const diagnosisItems = findArrayDeep(data, [
                    'diagnosis_akhir',
                    'diagnosis',
                    'diagnoses',
                    'icd10',
                ]);

                const tindakanItems = findArrayDeep(data, [
                    'tindakan_medis',
                    'tindakan',
                    'tindakans',
                    'icd9',
                ]);

                renderList('resDiagnosis', diagnosisItems, 'nama');
                renderList('resTindakan', tindakanItems, 'nama');
            }

            function findResumeObjectDeep(payload) {
                if (!payload || typeof payload !== 'object') {
                    return {};
                }

                const found = deepFindObject(payload, isResumeObject);

                return found || {};
            }

            function deepFindObject(value, predicate, visited = new WeakSet()) {
                if (!value || typeof value !== 'object') {
                    return null;
                }

                if (visited.has(value)) {
                    return null;
                }

                visited.add(value);

                if (!Array.isArray(value) && predicate(value)) {
                    return value;
                }

                if (Array.isArray(value)) {
                    for (const item of value) {
                        const found = deepFindObject(item, predicate, visited);

                        if (found) {
                            return found;
                        }
                    }

                    return null;
                }

                const priorityKeys = [
                    'resume_medis',
                    'resume',
                    'resume_data',
                    'resumeData',
                    'resume_medis_baru',
                    'resume_baru',
                    'data_resume',
                    'data_resume_medis',
                    'data',
                    'data_baru',
                    'data_koreksi',
                    'dokumen',
                    'dokumen_baru',
                    'dokumen_koreksi',
                ];

                for (const key of priorityKeys) {
                    if (Object.prototype.hasOwnProperty.call(value, key)) {
                        const found = deepFindObject(value[key], predicate, visited);

                        if (found) {
                            return found;
                        }
                    }
                }

                for (const key of Object.keys(value)) {
                    if (priorityKeys.includes(key)) {
                        continue;
                    }

                    const found = deepFindObject(value[key], predicate, visited);

                    if (found) {
                        return found;
                    }
                }

                return null;
            }

            function isResumeObject(value) {
                if (!value || typeof value !== 'object' || Array.isArray(value)) {
                    return false;
                }

                const resumeKeys = [
                    'indikasi_dirawat',
                    'diagnosa_masuk',
                    'ringkasan_riwayat_penyakit',
                    'pemeriksaan_fisik',
                    'lab_usg_ekg_ctg',
                    'alergi',
                    'diet',
                    'terapi_selama_dirawat',
                    'instruksi_edukasi',
                    'cara_pulang',
                ];

                return resumeKeys.some(key => Object.prototype.hasOwnProperty.call(value, key));
            }

            function findArrayDeep(payload, possibleKeys) {
                const found = deepFindArrayByKeys(payload, possibleKeys);

                return Array.isArray(found) ? found : [];
            }

            function deepFindArrayByKeys(value, possibleKeys, visited = new WeakSet()) {
                if (!value || typeof value !== 'object') {
                    return null;
                }

                if (visited.has(value)) {
                    return null;
                }

                visited.add(value);

                if (!Array.isArray(value)) {
                    for (const key of possibleKeys) {
                        if (
                            Object.prototype.hasOwnProperty.call(value, key)
                            && Array.isArray(value[key])
                        ) {
                            return value[key];
                        }
                    }
                }

                if (Array.isArray(value)) {
                    for (const item of value) {
                        const found = deepFindArrayByKeys(item, possibleKeys, visited);

                        if (found) {
                            return found;
                        }
                    }

                    return null;
                }

                for (const key of Object.keys(value)) {
                    const found = deepFindArrayByKeys(value[key], possibleKeys, visited);

                    if (found) {
                        return found;
                    }
                }

                return null;
            }

            function renderList(elementId, items, nameKey) {
                const list = document.getElementById(elementId);
                list.innerHTML = '';

                if (!Array.isArray(items) || !items.length) {
                    list.innerHTML = '<li class="list-none text-gray-500 italic text-xs">Tidak ada data</li>';
                    return;
                }

                items.forEach(item => {
                    const li = document.createElement('li');

                    if (typeof item === 'string') {
                        li.innerHTML = escapeHtml(item);
                    } else {
                        const kode =
                            item.kode
                            || item.kode_diagnosis
                            || item.kode_tindakan
                            || item.code
                            || '-';

                        const nama =
                            item[nameKey]
                            || item.nama
                            || item.nama_diagnosis
                            || item.nama_tindakan
                            || item.name
                            || item.deskripsi
                            || '-';

                        li.innerHTML = `<b>${escapeHtml(kode)}</b> - ${escapeHtml(nama)}`;
                    }

                    list.appendChild(li);
                });
            }

            function renderCppts(payloads) {
                const cpptDiv = document.getElementById('cpptContainer');
                cpptDiv.innerHTML = '';

                payloads.forEach(({ meta, data }) => {
                    const c = data.cppt || {};
                    const waktu = c.waktu_catatan
                        ? new Date(c.waktu_catatan).toLocaleString('id-ID')
                        : '-';

                    const badgeJenis = meta.is_koreksi
                        ? '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">CPPT Koreksi</span>'
                        : '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">CPPT Asli</span>';

                    const badgeAktif = meta.is_aktif
                        ? '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">Aktif</span>'
                        : '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700 border border-yellow-200">Riwayat</span>';

                    cpptDiv.innerHTML += `
                        <div class="bg-white p-4 rounded-lg border border-gray-200 shadow-sm">
                            <div class="border-b border-gray-100 pb-2 mb-3">
                                <div class="flex flex-wrap gap-2 mb-2">
                                    ${badgeJenis}
                                    ${badgeAktif}
                                </div>

                                <p class="text-xs text-gray-500 font-bold">${escapeHtml(waktu)}</p>
                                <p class="text-xs text-gray-500">Pembuat: ${escapeHtml(meta.pembuat || '-')}</p>
                                <p class="text-xs text-gray-500">Index Blockchain: ${escapeHtml(String(meta.blockchain_cppt_index ?? '-'))}</p>
                            </div>

                            <p class="text-sm mb-1"><strong>S:</strong> ${escapeHtml(c.subjektif || '-')}</p>
                            <p class="text-sm mb-1"><strong>O:</strong> ${escapeHtml(c.objektif || '-')}</p>
                            <p class="text-sm mb-1"><strong>A:</strong> ${escapeHtml(c.asesmen || '-')}</p>
                            <p class="text-sm mb-1"><strong>P:</strong> ${escapeHtml(c.plan || '-')}</p>

                            ${c.instruksi ? `
                                <p class="text-xs mt-2 bg-yellow-50 text-yellow-800 p-2 rounded">
                                    <b>Instruksi:</b> ${escapeHtml(c.instruksi)}
                                </p>
                            ` : ''}

                            <div class="mt-3 pt-3 border-t border-gray-100 space-y-1 font-mono text-[11px] text-gray-500">
                                <p><span class="font-sans font-semibold">CID IPFS Database:</span> ${escapeHtml(meta.cid_ipfs || '-')}</p>
                                <p><span class="font-sans font-semibold">CID IPFS Smart Contract:</span> ${escapeHtml(meta.cid_ipfs_blockchain || '-')}</p>
                                <p><span class="font-sans font-semibold">Tx Submit Perawat:</span> ${escapeHtml(meta.tx_hash_perawat || '-')}</p>
                                <p><span class="font-sans font-semibold">Tx Verifikasi DPJP:</span> ${escapeHtml(meta.tx_hash_verif_dpjp || '-')}</p>
                                <p><span class="font-sans font-semibold">Wallet Perawat:</span> ${escapeHtml(meta.wallet_address_perawat || '-')}</p>
                                <p><span class="font-sans font-semibold">Wallet DPJP:</span> ${escapeHtml(meta.wallet_address_dpjp || '-')}</p>
                            </div>
                        </div>
                    `;
                });
            }

            function setText(id, value) {
                document.getElementById(id).innerText = value || '-';
            }

            function escapeHtml(value) {
                return String(value ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#039;');
            }
        </script>
    @endpush

</x-layouts.app>