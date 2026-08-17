<?php

namespace App\Services\Blockchain;

use RuntimeException;

class RekamMedisFinalizationVerifierService
{
    /*
    |--------------------------------------------------------------------------
    | Function Selectors RekamMedis
    |--------------------------------------------------------------------------
    */

    private const SELECTOR_FINALISASI =
        '0x261cb05a';

    private const SELECTOR_IS_FINALIZED =
        '0xc3860e70';

    private const SELECTOR_GET_METADATA =
        '0x56076c94';

    private const SELECTOR_GET_JUMLAH_CPPT =
        '0x0a658838';

    private const SELECTOR_GET_CPPT =
        '0x6647d98b';

    private const SELECTOR_GET_RESUME =
        '0xa583504d';

    private const SELECTOR_GET_JUMLAH_DIAGNOSIS =
        '0x7d7b71ab';

    private const SELECTOR_GET_DIAGNOSIS =
        '0x3def24f2';

    private const SELECTOR_GET_JUMLAH_TINDAKAN =
        '0x507d8b4b';

    private const SELECTOR_GET_TINDAKAN =
        '0x34519bbb';

    public function __construct(
        private readonly BlockchainRpcService $rpc
    ) {}

    /**
     * Membaca snapshot Rekam Medis final terbaru
     * langsung dari state Smart Contract.
     *
     * Method ini digunakan oleh modul Arsip Rekam Medis
     * untuk validasi integritas dan penyajian data klinis.
     */
    public function readFinalizedSnapshotForArchive(
        string $noRegistrasi
    ): array {
        $noRegistrasi = trim(
            $noRegistrasi
        );

        if ($noRegistrasi === '') {
            throw new RuntimeException(
                'Nomor registrasi tidak boleh kosong.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Pastikan RPC berada pada jaringan yang benar
        |--------------------------------------------------------------------------
        */

        $expectedChainId =
            (int) config(
                'blockchain.chain_id'
            );

        if (
            $this->rpc->getChainId()
            !== $expectedChainId
        ) {
            throw new RuntimeException(
                'RPC blockchain tidak terhubung ke jaringan Sepolia yang benar.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Contract RekamMedis
        |--------------------------------------------------------------------------
        */

        $contractAddress =
            $this->normalizeAddress(
                (string) config(
                    'blockchain.contract_address'
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Baca state terbaru Smart Contract
        |--------------------------------------------------------------------------
        |
        | Rekam Medis yang sudah finalized bersifat immutable,
        | sehingga pembacaan latest aman digunakan untuk arsip.
        |
        */

        return $this->readFinalizedSnapshot(
            $contractAddress,
            $noRegistrasi,
            'latest'
        );
    }

    /**
     * Memverifikasi transaksi finalisasi Rekam Medis
     * dan membandingkan snapshot blockchain dengan MySQL.
     */
    public function verifyFinalization(
        string $txHash,
        string $walletKaru,
        array $expectedSnapshot
    ): array {
        $contractAddress =
            $this->normalizeAddress(
                (string) config(
                    'blockchain.contract_address'
                )
            );

        $walletKaru =
            $this->normalizeAddress(
                $walletKaru
            );

        $this->validateSnapshotStructure(
            $expectedSnapshot
        );

        /*
        |--------------------------------------------------------------------------
        | 1. Pastikan RPC berada pada jaringan yang benar
        |--------------------------------------------------------------------------
        */

        $expectedChainId =
            (int) config(
                'blockchain.chain_id'
            );

        if (
            $this->rpc->getChainId()
            !== $expectedChainId
        ) {
            throw new RuntimeException(
                'RPC blockchain tidak terhubung ke jaringan Sepolia yang benar.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Ambil transaksi dan receipt
        |--------------------------------------------------------------------------
        */

        $transaction =
            $this->rpc
                ->getTransactionByHash(
                    $txHash
                );

        if ($transaction === null) {
            throw new RuntimeException(
                'Transaksi finalisasi blockchain tidak ditemukan.'
            );
        }

        $receipt =
            $this->rpc
                ->getTransactionReceipt(
                    $txHash
                );

        if ($receipt === null) {
            throw new RuntimeException(
                'Transaksi finalisasi blockchain belum dikonfirmasi.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Receipt harus sukses
        |--------------------------------------------------------------------------
        */

        if (
            strtolower(
                (string) (
                    $receipt['status']
                    ?? ''
                )
            )
            !== '0x1'
        ) {
            throw new RuntimeException(
                'Transaksi finalisasi blockchain gagal atau mengalami revert.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Tujuan transaksi harus contract RekamMedis
        |--------------------------------------------------------------------------
        */

        $transactionTo =
            $this->normalizeAddress(
                (string) (
                    $transaction['to']
                    ?? ''
                )
            );

        $receiptTo =
            $this->normalizeAddress(
                (string) (
                    $receipt['to']
                    ?? ''
                )
            );

        if (
            $transactionTo
                !== $contractAddress
            ||
            $receiptTo
                !== $contractAddress
        ) {
            throw new RuntimeException(
                'Transaksi finalisasi tidak menuju Smart Contract RekamMedis yang benar.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Pengirim harus wallet aktif Kepala Ruangan
        |--------------------------------------------------------------------------
        */

        $transactionFrom =
            $this->normalizeAddress(
                (string) (
                    $transaction['from']
                    ?? ''
                )
            );

        $receiptFrom =
            $this->normalizeAddress(
                (string) (
                    $receipt['from']
                    ?? ''
                )
            );

        if (
            $transactionFrom
                !== $walletKaru
            ||
            $receiptFrom
                !== $walletKaru
        ) {
            throw new RuntimeException(
                'Wallet pengirim transaksi tidak sesuai dengan wallet aktif Kepala Ruangan.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Ikat transaction hash dengan Rekam Medis
        |--------------------------------------------------------------------------
        |
        | Tidak perlu mendecode seluruh calldata yang kompleks.
        | Cukup verifikasi:
        |
        | - selector finalisasiRekamMedis()
        | - noRegistrasi
        | - waktuVerifikasiRekamMedisDpjp
        |
        | Seluruh data klinis akan diverifikasi dengan
        | membaca kembali state contract setelah transaksi.
        |
        */

        $input =
            strtolower(
                (string) (
                    $transaction['input']
                    ?? ''
                )
            );

        $this->verifyFinalizationInput(
            $input,
            (string) $expectedSnapshot[
                'noRegistrasi'
            ],
            (int) $expectedSnapshot[
                'waktuVerifikasiRekamMedisDpjp'
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | 7. Ambil blok tempat transaksi berhasil
        |--------------------------------------------------------------------------
        */

        $blockTag =
            strtolower(
                (string) (
                    $receipt['blockNumber']
                    ?? ''
                )
            );

        if (
            !preg_match(
                '/^0x[0-9a-f]+$/',
                $blockTag
            )
        ) {
            throw new RuntimeException(
                'Nomor blok transaksi finalisasi tidak valid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 8. Baca kembali snapshot tepat pada blok transaksi
        |--------------------------------------------------------------------------
        */

        $actualSnapshot =
            $this->readFinalizedSnapshot(
                $contractAddress,
                (string) $expectedSnapshot[
                    'noRegistrasi'
                ],
                $blockTag
            );

        /*
        |--------------------------------------------------------------------------
        | 9. Bandingkan blockchain dengan snapshot MySQL
        |--------------------------------------------------------------------------
        */

        $this->compareSnapshot(
            $expectedSnapshot,
            $actualSnapshot,
            $walletKaru
        );

        return [
            'tx_hash' =>
                $txHash,

            'from' =>
                $transactionFrom,

            'to' =>
                $transactionTo,

            'block_number' =>
                $this->hexToInt(
                    $blockTag
                ),

            'wallet_karu' =>
                $actualSnapshot[
                    'metadata'
                ][
                    'walletKaru'
                ],

            'waktu_finalisasi' =>
                $actualSnapshot[
                    'metadata'
                ][
                    'waktuFinalisasi'
                ],
        ];
    }

    /**
     * Memverifikasi bahwa transaksi finalisasi benar-benar
     * gagal/revert di blockchain.
     *
     * Method ini hanya digunakan untuk menentukan apakah
     * state submitted aman dilepas agar finalisasi dapat
     * dicoba kembali.
     */
    public function verifyFailedFinalization(
        string $txHash,
        string $walletKaru,
        array $expectedSnapshot
    ): array {
        $contractAddress =
            $this->normalizeAddress(
                (string) config(
                    'blockchain.contract_address'
                )
            );

        $walletKaru =
            $this->normalizeAddress(
                $walletKaru
            );

        $this->validateSnapshotStructure(
            $expectedSnapshot
        );

        /*
        |--------------------------------------------------------------------------
        | 1. Pastikan RPC berada pada jaringan yang benar
        |--------------------------------------------------------------------------
        */

        $expectedChainId =
            (int) config(
                'blockchain.chain_id'
            );

        if (
            $this->rpc->getChainId()
            !== $expectedChainId
        ) {
            throw new RuntimeException(
                'RPC blockchain tidak terhubung ke jaringan Sepolia yang benar.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Transaksi harus benar-benar ditemukan
        |--------------------------------------------------------------------------
        */

        $transaction =
            $this->rpc
                ->getTransactionByHash(
                    $txHash
                );

        if ($transaction === null) {
            throw new RuntimeException(
                'Transaksi finalisasi blockchain tidak ditemukan.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Receipt wajib sudah tersedia
        |--------------------------------------------------------------------------
        |
        | Receipt null berarti transaksi masih mungkin pending.
        | Dalam kondisi tersebut state submitted tidak boleh dilepas.
        |
        */

        $receipt =
            $this->rpc
                ->getTransactionReceipt(
                    $txHash
                );

        if ($receipt === null) {
            throw new RuntimeException(
                'Transaksi finalisasi masih menunggu konfirmasi blockchain.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Receipt harus benar-benar menunjukkan kegagalan
        |--------------------------------------------------------------------------
        */

        $receiptStatus =
            strtolower(
                (string) (
                    $receipt['status']
                    ?? ''
                )
            );

        if ($receiptStatus === '0x1') {
            throw new RuntimeException(
                'Transaksi finalisasi berhasil dan tidak boleh dilepas sebagai transaksi gagal.'
            );
        }

        if ($receiptStatus !== '0x0') {
            throw new RuntimeException(
                'Status receipt transaksi finalisasi tidak valid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Tujuan transaksi harus contract RekamMedis
        |--------------------------------------------------------------------------
        */

        $transactionTo =
            $this->normalizeAddress(
                (string) (
                    $transaction['to']
                    ?? ''
                )
            );

        $receiptTo =
            $this->normalizeAddress(
                (string) (
                    $receipt['to']
                    ?? ''
                )
            );

        if (
            $transactionTo
                !== $contractAddress
            ||
            $receiptTo
                !== $contractAddress
        ) {
            throw new RuntimeException(
                'Transaksi gagal tidak menuju Smart Contract RekamMedis yang benar.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Pengirim harus wallet Kepala Ruangan
        |--------------------------------------------------------------------------
        */

        $transactionFrom =
            $this->normalizeAddress(
                (string) (
                    $transaction['from']
                    ?? ''
                )
            );

        $receiptFrom =
            $this->normalizeAddress(
                (string) (
                    $receipt['from']
                    ?? ''
                )
            );

        if (
            $transactionFrom
                !== $walletKaru
            ||
            $receiptFrom
                !== $walletKaru
        ) {
            throw new RuntimeException(
                'Wallet pengirim transaksi gagal tidak sesuai dengan wallet Kepala Ruangan.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 7. Transaksi harus tetap merupakan finalisasi RM yang sama
        |--------------------------------------------------------------------------
        */

        $input =
            strtolower(
                (string) (
                    $transaction['input']
                    ?? ''
                )
            );

        $this->verifyFinalizationInput(
            $input,
            (string) $expectedSnapshot[
                'noRegistrasi'
            ],
            (int) $expectedSnapshot[
                'waktuVerifikasiRekamMedisDpjp'
            ]
        );

        return [
            'tx_hash' =>
                strtolower($txHash),

            'from' =>
                $transactionFrom,

            'to' =>
                $transactionTo,

            'status' =>
                'reverted',
        ];
    }

    /**
     * Verifikasi bagian penting calldata
     * finalisasiRekamMedis().
     */
    private function verifyFinalizationInput(
        string $input,
        string $expectedNoRegistrasi,
        int $expectedWaktuVerifikasiDpjp
    ): void {
        if (
            strlen($input) < 10
            ||
            substr(
                $input,
                0,
                10
            )
            !== self::SELECTOR_FINALISASI
        ) {
            throw new RuntimeException(
                'Transaksi bukan pemanggilan finalisasiRekamMedis().'
            );
        }

        $argumentsHex =
            substr(
                $input,
                10
            );

        if (
            $argumentsHex === ''
            ||
            !ctype_xdigit(
                $argumentsHex
            )
            ||
            strlen(
                $argumentsHex
            ) % 64 !== 0
        ) {
            throw new RuntimeException(
                'Calldata finalisasiRekamMedis tidak valid.'
            );
        }

        /*
         * Argument pertama:
         * string noRegistrasi.
         *
         * Argument kedua:
         * uint256 waktuVerifikasiRekamMedisDpjp.
         */

        $actualNoRegistrasi =
            $this->decodeTupleString(
                $argumentsHex,
                0,
                0
            );

        $actualWaktuVerifikasiDpjp =
            $this->wordToInt(
                $this->wordAt(
                    $argumentsHex,
                    1
                )
            );

        if (
            $actualNoRegistrasi
            !== $expectedNoRegistrasi
        ) {
            throw new RuntimeException(
                'Nomor registrasi pada transaksi finalisasi tidak sesuai.'
            );
        }

        if (
            $actualWaktuVerifikasiDpjp
            !== $expectedWaktuVerifikasiDpjp
        ) {
            throw new RuntimeException(
                'Waktu verifikasi Rekam Medis DPJP pada transaksi finalisasi tidak sesuai.'
            );
        }
    }

    /**
     * Membaca seluruh Rekam Medis final dari contract.
     */
    private function readFinalizedSnapshot(
        string $contractAddress,
        string $noRegistrasi,
        string $blockTag
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Status finalized
        |--------------------------------------------------------------------------
        */

        $isFinalized =
            $this->decodeBoolResult(
                $this->rpc->ethCall(
                    $contractAddress,
                    $this->encodeStringCall(
                        self::SELECTOR_IS_FINALIZED,
                        $noRegistrasi
                    ),
                    $blockTag
                )
            );

        if (!$isFinalized) {
            throw new RuntimeException(
                'Rekam Medis belum berstatus finalized pada Smart Contract.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Metadata
        |--------------------------------------------------------------------------
        */

        $metadata =
            $this->decodeMetadataResult(
                $this->rpc->ethCall(
                    $contractAddress,
                    $this->encodeStringCall(
                        self::SELECTOR_GET_METADATA,
                        $noRegistrasi
                    ),
                    $blockTag
                )
            );

        /*
        |--------------------------------------------------------------------------
        | CPPT
        |--------------------------------------------------------------------------
        */

        $jumlahCppt =
            $this->decodeUintResult(
                $this->rpc->ethCall(
                    $contractAddress,
                    $this->encodeStringCall(
                        self::SELECTOR_GET_JUMLAH_CPPT,
                        $noRegistrasi
                    ),
                    $blockTag
                )
            );

        $cppts = [];

        for (
            $index = 0;
            $index < $jumlahCppt;
            $index++
        ) {
            $cppts[] =
                $this->decodeCpptResult(
                    $this->rpc->ethCall(
                        $contractAddress,
                        $this->encodeStringUintCall(
                            self::SELECTOR_GET_CPPT,
                            $noRegistrasi,
                            $index
                        ),
                        $blockTag
                    )
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Resume
        |--------------------------------------------------------------------------
        */

        $resume =
            $this->decodeResumeResult(
                $this->rpc->ethCall(
                    $contractAddress,
                    $this->encodeStringCall(
                        self::SELECTOR_GET_RESUME,
                        $noRegistrasi
                    ),
                    $blockTag
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Diagnosis
        |--------------------------------------------------------------------------
        */

        $jumlahDiagnosis =
            $this->decodeUintResult(
                $this->rpc->ethCall(
                    $contractAddress,
                    $this->encodeStringCall(
                        self::SELECTOR_GET_JUMLAH_DIAGNOSIS,
                        $noRegistrasi
                    ),
                    $blockTag
                )
            );

        $diagnosis = [];

        for (
            $index = 0;
            $index < $jumlahDiagnosis;
            $index++
        ) {
            $diagnosis[] =
                $this->decodePairOfStringsResult(
                    $this->rpc->ethCall(
                        $contractAddress,
                        $this->encodeStringUintCall(
                            self::SELECTOR_GET_DIAGNOSIS,
                            $noRegistrasi,
                            $index
                        ),
                        $blockTag
                    )
                );
        }

        /*
        |--------------------------------------------------------------------------
        | Tindakan
        |--------------------------------------------------------------------------
        */

        $jumlahTindakan =
            $this->decodeUintResult(
                $this->rpc->ethCall(
                    $contractAddress,
                    $this->encodeStringCall(
                        self::SELECTOR_GET_JUMLAH_TINDAKAN,
                        $noRegistrasi
                    ),
                    $blockTag
                )
            );

        $tindakan = [];

        for (
            $index = 0;
            $index < $jumlahTindakan;
            $index++
        ) {
            $tindakan[] =
                $this->decodePairOfStringsResult(
                    $this->rpc->ethCall(
                        $contractAddress,
                        $this->encodeStringUintCall(
                            self::SELECTOR_GET_TINDAKAN,
                            $noRegistrasi,
                            $index
                        ),
                        $blockTag
                    )
                );
        }

        return [
            'noRegistrasi' =>
                $noRegistrasi,

            'metadata' =>
                $metadata,

            'cppts' =>
                $cppts,

            'resume' =>
                $resume,

            'diagnosis' =>
                $diagnosis,

            'tindakan' =>
                $tindakan,
        ];
    }

    /**
     * Bandingkan seluruh state klinis blockchain
     * dengan snapshot MySQL.
     */
    private function compareSnapshot(
        array $expected,
        array $actual,
        string $walletKaru
    ): void {
        if (
            $actual[
                'metadata'
            ][
                'waktuVerifikasiRekamMedisDpjp'
            ]
            !==
            (int) $expected[
                'waktuVerifikasiRekamMedisDpjp'
            ]
        ) {
            throw new RuntimeException(
                'Waktu verifikasi Rekam Medis DPJP pada blockchain tidak sesuai dengan snapshot MySQL.'
            );
        }

        if (
            $actual[
                'metadata'
            ][
                'walletKaru'
            ]
            !== $walletKaru
        ) {
            throw new RuntimeException(
                'Wallet Kepala Ruangan pada metadata blockchain tidak sesuai.'
            );
        }

        if (
            $actual[
                'metadata'
            ][
                'waktuFinalisasi'
            ]
            <= 0
        ) {
            throw new RuntimeException(
                'Waktu finalisasi pada blockchain tidak valid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | CPPT
        |--------------------------------------------------------------------------
        */

        $this->compareList(
            'CPPT',
            $expected['cppts'],
            $actual['cppts']
        );

        /*
        |--------------------------------------------------------------------------
        | Resume
        |--------------------------------------------------------------------------
        */

        if (
            $expected['resume']
            !== $actual['resume']
        ) {
            throw new RuntimeException(
                'Resume Medis pada blockchain tidak sesuai dengan snapshot MySQL.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Diagnosis
        |--------------------------------------------------------------------------
        */

        $this->compareList(
            'diagnosis',
            $expected['diagnosis'],
            $actual['diagnosis']
        );

        /*
        |--------------------------------------------------------------------------
        | Tindakan
        |--------------------------------------------------------------------------
        */

        $this->compareList(
            'tindakan',
            $expected['tindakan'],
            $actual['tindakan']
        );
    }

    private function compareList(
        string $label,
        array $expected,
        array $actual
    ): void {
        if (
            count($expected)
            !== count($actual)
        ) {
            throw new RuntimeException(
                "Jumlah {$label} pada blockchain tidak sesuai dengan snapshot MySQL."
            );
        }

        foreach (
            $expected
            as $index => $expectedItem
        ) {
            if (
                $expectedItem
                !== $actual[$index]
            ) {
                throw new RuntimeException(
                    ucfirst($label)
                    . ' ke-'
                    . ($index + 1)
                    . ' pada blockchain tidak sesuai dengan snapshot MySQL.'
                );
            }
        }
    }

    /**
     * Memastikan snapshot minimal memiliki
     * seluruh parameter contract.
     */
    private function validateSnapshotStructure(
        array $snapshot
    ): void {
        foreach (
            [
                'noRegistrasi',
                'waktuVerifikasiRekamMedisDpjp',
                'cppts',
                'resume',
                'diagnosis',
                'tindakan',
            ]
            as $key
        ) {
            if (
                !array_key_exists(
                    $key,
                    $snapshot
                )
            ) {
                throw new RuntimeException(
                    'Snapshot finalisasi Rekam Medis tidak lengkap.'
                );
            }
        }

        if (
            (string) $snapshot[
                'noRegistrasi'
            ]
            === ''
        ) {
            throw new RuntimeException(
                'Nomor registrasi pada snapshot finalisasi tidak valid.'
            );
        }

        if (
            !is_array(
                $snapshot['cppts']
            )
            ||
            !is_array(
                $snapshot['resume']
            )
            ||
            !is_array(
                $snapshot['diagnosis']
            )
            ||
            !is_array(
                $snapshot['tindakan']
            )
        ) {
            throw new RuntimeException(
                'Struktur snapshot finalisasi Rekam Medis tidak valid.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ABI Encoder
    |--------------------------------------------------------------------------
    */

    private function encodeStringCall(
        string $selector,
        string $value
    ): string {
        $valueHex =
            bin2hex(
                $value
            );

        return
            $selector
            . $this->encodeUintWord(
                32
            )
            . $this->encodeUintWord(
                strlen($value)
            )
            . $this->padDynamicHex(
                $valueHex
            );
    }

    private function encodeStringUintCall(
        string $selector,
        string $value,
        int $number
    ): string {
        $valueHex =
            bin2hex(
                $value
            );

        return
            $selector
            . $this->encodeUintWord(
                64
            )
            . $this->encodeUintWord(
                $number
            )
            . $this->encodeUintWord(
                strlen($value)
            )
            . $this->padDynamicHex(
                $valueHex
            );
    }

    private function encodeUintWord(
        int $value
    ): string {
        if ($value < 0) {
            throw new RuntimeException(
                'Nilai uint blockchain tidak boleh negatif.'
            );
        }

        return str_pad(
            dechex($value),
            64,
            '0',
            STR_PAD_LEFT
        );
    }

    private function padDynamicHex(
        string $hex
    ): string {
        $remainder =
            strlen($hex) % 64;

        if (
            $remainder === 0
        ) {
            return $hex;
        }

        return str_pad(
            $hex,
            strlen($hex)
                + (64 - $remainder),
            '0',
            STR_PAD_RIGHT
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ABI Decoder - primitive
    |--------------------------------------------------------------------------
    */

    private function decodeBoolResult(
        string $result
    ): bool {
        $word =
            $this->singleWordResult(
                $result
            );

        $value =
            $this->wordToInt(
                $word
            );

        if (
            !in_array(
                $value,
                [0, 1],
                true
            )
        ) {
            throw new RuntimeException(
                'Respons boolean dari Smart Contract tidak valid.'
            );
        }

        return $value === 1;
    }

    private function decodeUintResult(
        string $result
    ): int {
        return $this->wordToInt(
            $this->singleWordResult(
                $result
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ABI Decoder - Metadata
    |--------------------------------------------------------------------------
    */

    private function decodeMetadataResult(
        string $result
    ): array {
        $hex =
            $this->normalizeHexResult(
                $result
            );

        if (
            strlen($hex)
            !== 64 * 3
        ) {
            throw new RuntimeException(
                'Respons metadata Rekam Medis dari Smart Contract tidak valid.'
            );
        }

        return [
            'waktuVerifikasiRekamMedisDpjp' =>
                $this->wordToInt(
                    $this->wordAt(
                        $hex,
                        0
                    )
                ),

            'walletKaru' =>
                $this->addressFromWord(
                    $this->wordAt(
                        $hex,
                        1
                    )
                ),

            'waktuFinalisasi' =>
                $this->wordToInt(
                    $this->wordAt(
                        $hex,
                        2
                    )
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ABI Decoder - CPPT
    |--------------------------------------------------------------------------
    */

    private function decodeCpptResult(
        string $result
    ): array {
        $hex =
            $this->normalizeHexResult(
                $result
            );

        $base =
            $this->dynamicTupleBase(
                $hex
            );

        return [
            'cpptKe' =>
                $this->wordToInt(
                    $this->wordAtByteOffset(
                        $hex,
                        $base
                    )
                ),

            'versi' =>
                $this->wordToInt(
                    $this->wordAtByteOffset(
                        $hex,
                        $base + 32
                    )
                ),

            'waktuCatatan' =>
                $this->wordToInt(
                    $this->wordAtByteOffset(
                        $hex,
                        $base + 64
                    )
                ),

            'subjektif' =>
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base + 96
                ),

            'objektif' =>
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base + 128
                ),

            'asesmen' =>
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base + 160
                ),

            'plan' =>
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base + 192
                ),

            'instruksi' =>
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base + 224
                ),

            'waktuVerifikasiDpjp' =>
                $this->wordToInt(
                    $this->wordAtByteOffset(
                        $hex,
                        $base + 256
                    )
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ABI Decoder - Resume
    |--------------------------------------------------------------------------
    */

    private function decodeResumeResult(
        string $result
    ): array {
        $hex =
            $this->normalizeHexResult(
                $result
            );

        $base =
            $this->dynamicTupleBase(
                $hex
            );

        $keys = [
            'indikasiDirawat',
            'diagnosaMasuk',
            'ringkasanRiwayatPenyakit',
            'pemeriksaanFisik',
            'labUsgEkgCtg',
            'alergi',
            'diet',
            'instruksiEdukasi',
            'terapiSelamaDirawat',
            'caraPulang',
        ];

        $resume = [
            'versi' =>
                $this->wordToInt(
                    $this->wordAtByteOffset(
                        $hex,
                        $base
                    )
                ),
        ];

        foreach (
            $keys
            as $index => $key
        ) {
            $resume[$key] =
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base
                        + 32
                        + ($index * 32)
                );
        }

        return $resume;
    }

    /*
    |--------------------------------------------------------------------------
    | ABI Decoder - Diagnosis / Tindakan
    |--------------------------------------------------------------------------
    */

    private function decodePairOfStringsResult(
        string $result
    ): array {
        $hex =
            $this->normalizeHexResult(
                $result
            );

        $base =
            $this->dynamicTupleBase(
                $hex
            );

        return [
            'kode' =>
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base
                ),

            'nama' =>
                $this->decodeTupleString(
                    $hex,
                    $base,
                    $base + 32
                ),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ABI Decoder Helpers
    |--------------------------------------------------------------------------
    */

    private function dynamicTupleBase(
        string $hex
    ): int {
        if (
            strlen($hex) < 64
        ) {
            throw new RuntimeException(
                'Respons tuple dari Smart Contract terlalu pendek.'
            );
        }

        $offset =
            $this->wordToInt(
                $this->wordAt(
                    $hex,
                    0
                )
            );

        if (
            $offset % 32 !== 0
        ) {
            throw new RuntimeException(
                'Offset tuple dari Smart Contract tidak valid.'
            );
        }

        if (
            ($offset * 2)
            >= strlen($hex)
        ) {
            throw new RuntimeException(
                'Offset tuple berada di luar respons Smart Contract.'
            );
        }

        return $offset;
    }

    private function decodeTupleString(
        string $hex,
        int $tupleBase,
        int $offsetWordBytePosition
    ): string {
        $relativeOffset =
            $this->wordToInt(
                $this->wordAtByteOffset(
                    $hex,
                    $offsetWordBytePosition
                )
            );

        if (
            $relativeOffset % 32 !== 0
        ) {
            throw new RuntimeException(
                'Offset string pada respons Smart Contract tidak valid.'
            );
        }

        $lengthPosition =
            $tupleBase
            + $relativeOffset;

        $length =
            $this->wordToInt(
                $this->wordAtByteOffset(
                    $hex,
                    $lengthPosition
                )
            );

        $dataHexStart =
            ($lengthPosition + 32)
            * 2;

        $dataHexLength =
            $length * 2;

        if (
            $dataHexStart < 0
            ||
            $dataHexLength < 0
            ||
            (
                $dataHexStart
                + $dataHexLength
            )
            > strlen($hex)
        ) {
            throw new RuntimeException(
                'Data string berada di luar respons Smart Contract.'
            );
        }

        if (
            $dataHexLength === 0
        ) {
            return '';
        }

        $binary =
            hex2bin(
                substr(
                    $hex,
                    $dataHexStart,
                    $dataHexLength
                )
            );

        if (
            $binary === false
        ) {
            throw new RuntimeException(
                'Data string dari Smart Contract tidak valid.'
            );
        }

        return $binary;
    }

    private function singleWordResult(
        string $result
    ): string {
        $hex =
            $this->normalizeHexResult(
                $result
            );

        if (
            strlen($hex)
            !== 64
        ) {
            throw new RuntimeException(
                'Respons uint/bool dari Smart Contract tidak valid.'
            );
        }

        return $hex;
    }

    private function normalizeHexResult(
        string $result
    ): string {
        $result =
            strtolower(
                trim($result)
            );

        if (
            !preg_match(
                '/^0x[0-9a-f]*$/',
                $result
            )
        ) {
            throw new RuntimeException(
                'Respons hexadecimal dari Smart Contract tidak valid.'
            );
        }

        $hex =
            substr(
                $result,
                2
            );

        if (
            $hex === ''
            ||
            strlen($hex) % 64 !== 0
        ) {
            throw new RuntimeException(
                'Panjang respons ABI dari Smart Contract tidak valid.'
            );
        }

        return $hex;
    }

    private function wordAt(
        string $hex,
        int $index
    ): string {
        return $this->wordAtByteOffset(
            $hex,
            $index * 32
        );
    }

    private function wordAtByteOffset(
        string $hex,
        int $byteOffset
    ): string {
        if (
            $byteOffset < 0
        ) {
            throw new RuntimeException(
                'Offset ABI tidak valid.'
            );
        }

        $start =
            $byteOffset * 2;

        $word =
            substr(
                $hex,
                $start,
                64
            );

        if (
            strlen($word)
            !== 64
        ) {
            throw new RuntimeException(
                'Word ABI berada di luar respons Smart Contract.'
            );
        }

        return $word;
    }

    private function wordToInt(
        string $word
    ): int {
        if (
            strlen($word) !== 64
            ||
            !ctype_xdigit($word)
        ) {
            throw new RuntimeException(
                'Nilai uint ABI tidak valid.'
            );
        }

        $normalized =
            ltrim(
                strtolower($word),
                '0'
            );

        if (
            $normalized === ''
        ) {
            return 0;
        }

        /*
         * Nilai aplikasi seperti timestamp,
         * jumlah CPPT, versi, dan index berada
         * jauh di bawah batas ini.
         */
        if (
            strlen($normalized)
            > 15
        ) {
            throw new RuntimeException(
                'Nilai uint blockchain melebihi batas integer aplikasi.'
            );
        }

        return (int) hexdec(
            $normalized
        );
    }

    private function addressFromWord(
        string $word
    ): string {
        if (
            strlen($word) !== 64
            ||
            !ctype_xdigit($word)
        ) {
            throw new RuntimeException(
                'Nilai address ABI tidak valid.'
            );
        }

        return $this->normalizeAddress(
            '0x'
            . substr(
                $word,
                -40
            )
        );
    }

    private function normalizeAddress(
        string $address
    ): string {
        $address =
            strtolower(
                trim($address)
            );

        if (
            !preg_match(
                '/^0x[a-f0-9]{40}$/',
                $address
            )
        ) {
            throw new RuntimeException(
                'Ethereum wallet address tidak valid.'
            );
        }

        return $address;
    }

    private function hexToInt(
        string $hex
    ): int {
        if (
            !preg_match(
                '/^0x[0-9a-f]+$/',
                $hex
            )
        ) {
            throw new RuntimeException(
                'Nilai hexadecimal blockchain tidak valid.'
            );
        }

        $normalized =
            ltrim(
                substr(
                    $hex,
                    2
                ),
                '0'
            );

        if (
            $normalized === ''
        ) {
            return 0;
        }

        if (
            strlen($normalized)
            > 15
        ) {
            throw new RuntimeException(
                'Nilai blockchain melebihi batas integer aplikasi.'
            );
        }

        return (int) hexdec(
            $normalized
        );
    }
}