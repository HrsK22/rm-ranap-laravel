<x-layouts.app title="Riwayat CPPT">

    @php
        $statusBlockchain = $pendaftaran->rekamMedisBlockchain?->status_blockchain;
        $sudahAdaResume = $pendaftaran->resumeMedis !== null;

        $bolehTambahCppt =
            !$sudahAdaResume &&
            !in_array($statusBlockchain, ['pending_krm', 'finalized', 'destroyed'], true);
    @endphp

    @if(session('success'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg shadow-sm border border-green-200">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-lg shadow-sm border border-red-200">
            {{ session('error') }}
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
                    No. Reg:
                    <span class="font-medium">{{ $pendaftaran->no_registrasi }}</span> |

                    Ruangan:
                    <span class="font-medium">
                        {{ $pendaftaran->kasur?->ruangan?->nama_ruangan ?? '-' }}
                        @if($pendaftaran->kasur)
                            (Bed {{ $pendaftaran->kasur->nomor_kasur }})
                        @endif
                    </span> |

                    DPJP:
                    <span class="font-medium">{{ $pendaftaran->dpjp->nama_lengkap ?? '-' }}</span>
                </p>

                @if($statusBlockchain)
                    <p class="text-xs text-gray-500 mt-2">
                        Status blockchain:
                        <span class="font-semibold uppercase">{{ $statusBlockchain }}</span>
                    </p>
                @endif
            </div>

            <x-ui.button variant="secondary" as="a" href="{{ route('perawat.cppt.index') }}">
                Kembali
            </x-ui.button>
        </div>
    </x-ui.card>

    @if($sudahAdaResume)
        <div class="mb-4 p-4 bg-yellow-50 text-yellow-800 rounded-lg border border-yellow-200 text-sm">
            CPPT tidak dapat ditambahkan karena Resume Medis untuk pendaftaran ini sudah dibuat.
        </div>
    @endif

    @if(in_array($statusBlockchain, ['finalized', 'destroyed'], true))
        <div class="mb-4 p-4 bg-red-50 text-red-700 rounded-lg border border-red-200 text-sm">
            CPPT tidak dapat ditambah atau dikoreksi karena rekam medis sudah
            {{ $statusBlockchain === 'destroyed' ? 'dimusnahkan' : 'difinalisasi' }}.
        </div>
    @endif

    <x-ui.card title="Catatan Perkembangan Pasien Terintegrasi (CPPT)" noPadding>
        <x-slot:headerActions>
            @if($bolehTambahCppt)
                <x-ui.button variant="primary" as="a" href="{{ route('perawat.cppt.create', $pendaftaran->id_pendaftaran) }}">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Tambah CPPT
                </x-ui.button>
            @else
                <x-ui.button variant="secondary" type="button" disabled>
                    Tambah CPPT Tidak Tersedia
                </x-ui.button>
            @endif
        </x-slot:headerActions>

        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead>
                    <tr class="bg-gray-50 text-gray-600 text-sm leading-normal border-b border-gray-200">
                        <th class="py-3 px-6 font-semibold w-48">Tgl/Jam & Profesi</th>
                        <th class="py-3 px-6 font-semibold">SOAP & Instruksi</th>
                        <th class="py-3 px-6 font-semibold w-44">Verifikasi</th>
                        <th class="py-3 px-6 font-semibold w-40">Aksi</th>
                    </tr>
                </thead>

                <tbody class="text-sm text-gray-600 divide-y divide-gray-100">
                    @forelse($cppts as $cppt)
                        @php
                            $isCpptAktif = $cppt->relationLoaded('koreksi')
                                ? $cppt->koreksi === null
                                : $cppt->isAktif();

                            $bolehKoreksiCppt =
                                $isCpptAktif &&
                                !in_array($statusBlockchain, ['finalized', 'destroyed'], true) &&
                                !empty($cppt->cid_ipfs) &&
                                !empty($cppt->tx_hash) &&
                                $cppt->blockchain_cppt_index !== null;
                        @endphp

                        <tr class="hover:bg-gray-50 transition-colors align-top">
                            <td class="py-4 px-6">
                                <p class="font-bold text-gray-800">
                                    {{ $cppt->waktu_catatan->format('d M Y') }}
                                </p>

                                <p class="text-blue-600 font-medium mb-2">
                                    {{ $cppt->waktu_catatan->format('H:i') }} WIB
                                </p>

                                <p class="text-xs text-gray-500 uppercase tracking-wider font-semibold">
                                    {{ $cppt->pembuat->role ?? '-' }}
                                </p>

                                <p class="text-sm font-medium text-gray-700">
                                    {{ $cppt->pembuat->nama_lengkap ?? '-' }}
                                </p>

                                <div class="mt-3 space-y-1">
                                    @if($cppt->is_koreksi)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                            CPPT Koreksi
                                        </span>

                                        @if($cppt->cpptAsal)
                                            <p class="text-xs text-gray-500">
                                                Koreksi dari CPPT #{{ $cppt->cpptAsal->id_cppt }}
                                            </p>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                                            CPPT Asli
                                        </span>
                                    @endif

                                    @if(!$isCpptAktif)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-50 text-yellow-700 border border-yellow-200">
                                            Sudah Dikoreksi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                                            Aktif
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-6 whitespace-normal">
                                <div class="space-y-2">
                                    <p><strong>S:</strong> {{ $cppt->subjektif ?: '-' }}</p>
                                    <p><strong>O:</strong> {{ $cppt->objektif ?: '-' }}</p>
                                    <p><strong>A:</strong> {{ $cppt->asesmen ?: '-' }}</p>
                                    <p><strong>P:</strong> {{ $cppt->plan ?: '-' }}</p>

                                    @if($cppt->instruksi)
                                        <div class="mt-2 p-3 bg-yellow-50 rounded border border-yellow-100 text-yellow-800">
                                            <span class="font-bold block mb-1">Instruksi Medis:</span>
                                            {{ $cppt->instruksi }}
                                        </div>
                                    @endif

                                    @if($cppt->cid_ipfs || $cppt->tx_hash)
                                        <div class="mt-3 text-xs text-gray-500 space-y-1">
                                            @if($cppt->cid_ipfs)
                                                <p>
                                                    <span class="font-semibold">CID IPFS:</span>
                                                    <span class="font-mono break-all">{{ $cppt->cid_ipfs }}</span>
                                                </p>
                                            @endif

                                            @if($cppt->tx_hash)
                                                <p>
                                                    <span class="font-semibold">Tx Submit:</span>
                                                    <span class="font-mono break-all">{{ $cppt->tx_hash }}</span>
                                                </p>
                                            @endif

                                            @if($cppt->blockchain_cppt_index !== null)
                                                <p>
                                                    <span class="font-semibold">Index Blockchain:</span>
                                                    <span class="font-mono">{{ $cppt->blockchain_cppt_index }}</span>
                                                </p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <td class="py-4 px-6">
                                @if($cppt->is_verified_dpjp)
                                    <x-ui.badge color="green">Terverifikasi</x-ui.badge>

                                    <p class="text-xs text-gray-500 mt-1">
                                        {{ $cppt->verifikator->nama_lengkap ?? '' }}
                                    </p>

                                    @if($cppt->verified_at)
                                        <p class="text-xs text-gray-400">
                                            {{ $cppt->verified_at->format('d/m/Y H:i') }}
                                        </p>
                                    @endif

                                    @if($cppt->tx_hash_verif_dpjp)
                                        <p class="text-xs text-gray-400 font-mono break-all mt-1">
                                            {{ $cppt->tx_hash_verif_dpjp }}
                                        </p>
                                    @endif
                                @elseif($cppt->tx_hash && $cppt->blockchain_cppt_index !== null)
                                    <x-ui.badge color="yellow">Menunggu DPJP</x-ui.badge>
                                    <p class="text-xs text-gray-400 mt-1">Sudah tercatat di blockchain</p>
                                @else
                                    <x-ui.badge color="yellow">Belum Sinkron</x-ui.badge>
                                    <p class="text-xs text-gray-400 mt-1">Belum tercatat di blockchain</p>
                                @endif
                            </td>

                            <td class="py-4 px-6">
                                @if($bolehKoreksiCppt)
                                    <x-ui.button
                                        variant="secondary"
                                        as="a"
                                        href="{{ route('perawat.cppt.koreksi', $cppt->id_cppt) }}"
                                    >
                                        Koreksi
                                    </x-ui.button>

                                    @if($statusBlockchain === 'pending_krm')
                                        <p class="text-xs text-yellow-600 mt-2 leading-relaxed">
                                            Jika dikoreksi, validasi Karu harus diulang.
                                        </p>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">
                                        Tidak tersedia
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 px-6 text-center text-gray-500">
                                Belum ada catatan perkembangan (CPPT) untuk pasien ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layouts.app>