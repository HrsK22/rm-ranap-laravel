<?php

namespace App\Services\Blockchain;

use RuntimeException;

class WalletAuthorizationVerifierService
{
    /*
    |--------------------------------------------------------------------------
    | Function Selectors RekamMedis
    |--------------------------------------------------------------------------
    */

    private const SELECTOR_AUTHORIZE =
        '0x242fcf07';

    private const SELECTOR_REPLACE =
        '0xfb71c273';

    private const SELECTOR_REVOKE =
        '0x2bcc7171';

    private const SELECTOR_AUTHORIZED_FINALIZERS =
        '0x073fa6a1';

    private const SELECTOR_OWNER =
        '0x8da5cb5b';

    public function __construct(
        private readonly BlockchainRpcService $rpc
    ) {}

    public function verifyApproval(
        string $txHash,
        string $jenis,
        ?string $walletLama,
        string $walletBaru,
        string $adminWallet
    ): array {
        if (!in_array($jenis, ['authorize', 'replace'], true)) {
            throw new RuntimeException(
                'Jenis pengajuan wallet tidak valid.'
            );
        }

        $contractAddress = $this->normalizeAddress(
            (string) config('blockchain.contract_address')
        );

        $walletBaru = $this->normalizeAddress(
            $walletBaru
        );

        $adminWallet = $this->normalizeAddress(
            $adminWallet
        );

        if ($jenis === 'replace') {
            if ($walletLama === null) {
                throw new RuntimeException(
                    'Wallet lama tidak tersedia untuk proses penggantian.'
                );
            }

            $walletLama = $this->normalizeAddress(
                $walletLama
            );

            if ($walletLama === $walletBaru) {
                throw new RuntimeException(
                    'Wallet lama dan wallet baru tidak boleh sama.'
                );
            }
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Pastikan RPC membaca jaringan Sepolia
        |--------------------------------------------------------------------------
        */

        $expectedChainId = (int) config(
            'blockchain.chain_id'
        );

        if ($this->rpc->getChainId() !== $expectedChainId) {
            throw new RuntimeException(
                'RPC blockchain tidak terhubung ke jaringan Sepolia yang benar.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Ambil transaksi dan receipt
        |--------------------------------------------------------------------------
        */

        $transaction = $this->rpc
            ->getTransactionByHash($txHash);

        if ($transaction === null) {
            throw new RuntimeException(
                'Transaksi blockchain tidak ditemukan.'
            );
        }

        $receipt = $this->rpc
            ->getTransactionReceipt($txHash);

        if ($receipt === null) {
            throw new RuntimeException(
                'Transaksi blockchain belum dikonfirmasi.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Receipt harus sukses
        |--------------------------------------------------------------------------
        */

        if (
            strtolower(
                (string) ($receipt['status'] ?? '')
            ) !== '0x1'
        ) {
            throw new RuntimeException(
                'Transaksi blockchain gagal atau mengalami revert.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Transaksi harus menuju RekamMedis contract
        |--------------------------------------------------------------------------
        */

        $transactionTo = $this->normalizeAddress(
            (string) ($transaction['to'] ?? '')
        );

        if ($transactionTo !== $contractAddress) {
            throw new RuntimeException(
                'Tujuan transaksi tidak sesuai dengan Smart Contract RekamMedis.'
            );
        }

        $receiptTo = $this->normalizeAddress(
            (string) ($receipt['to'] ?? '')
        );

        if ($receiptTo !== $contractAddress) {
            throw new RuntimeException(
                'Receipt transaksi tidak berasal dari Smart Contract RekamMedis.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Pengirim transaksi harus wallet Admin
        |--------------------------------------------------------------------------
        */

        $transactionFrom = $this->normalizeAddress(
            (string) ($transaction['from'] ?? '')
        );

        if ($transactionFrom !== $adminWallet) {
            throw new RuntimeException(
                'Wallet pengirim transaksi tidak sesuai dengan wallet Admin.'
            );
        }

        $receiptFrom = $this->normalizeAddress(
            (string) ($receipt['from'] ?? '')
        );

        if ($receiptFrom !== $adminWallet) {
            throw new RuntimeException(
                'Wallet pengirim pada receipt tidak sesuai dengan wallet Admin.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Wallet Admin harus benar-benar owner contract
        |--------------------------------------------------------------------------
        */

        $ownerContract = $this->getContractOwner(
            $contractAddress
        );

        if ($ownerContract !== $adminWallet) {
            throw new RuntimeException(
                'Wallet Admin bukan owner Smart Contract RekamMedis.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 7. Verifikasi fungsi dan parameter transaksi
        |--------------------------------------------------------------------------
        */

        $input = strtolower(
            (string) ($transaction['input'] ?? '')
        );

        if ($jenis === 'authorize') {
            $this->verifyAuthorizeInput(
                $input,
                $walletBaru
            );

            /*
            |--------------------------------------------------------------------------
            | State akhir:
            | wallet baru harus authorized
            |--------------------------------------------------------------------------
            */

            if (
                !$this->isAuthorizedFinalizer(
                    $contractAddress,
                    $walletBaru
                )
            ) {
                throw new RuntimeException(
                    'Wallet baru belum terotorisasi pada Smart Contract.'
                );
            }
        }

        if ($jenis === 'replace') {
            $this->verifyReplaceInput(
                $input,
                $walletLama,
                $walletBaru
            );

            /*
            |--------------------------------------------------------------------------
            | State akhir:
            | wallet lama = false
            | wallet baru = true
            |--------------------------------------------------------------------------
            */

            if (
                $this->isAuthorizedFinalizer(
                    $contractAddress,
                    $walletLama
                )
            ) {
                throw new RuntimeException(
                    'Wallet lama masih terotorisasi pada Smart Contract.'
                );
            }

            if (
                !$this->isAuthorizedFinalizer(
                    $contractAddress,
                    $walletBaru
                )
            ) {
                throw new RuntimeException(
                    'Wallet baru belum terotorisasi pada Smart Contract.'
                );
            }
        }

        return [
            'tx_hash' => $txHash,
            'from' => $transactionFrom,
            'to' => $transactionTo,
        ];
    }

    public function verifyRevoke(
        string $txHash,
        string $walletLama,
        string $adminWallet
    ): array {
        $contractAddress = $this->normalizeAddress(
            (string) config('blockchain.contract_address')
        );

        $walletLama = $this->normalizeAddress(
            $walletLama
        );

        $adminWallet = $this->normalizeAddress(
            $adminWallet
        );

        /*
        |--------------------------------------------------------------------------
        | 1. Pastikan RPC membaca jaringan Sepolia
        |--------------------------------------------------------------------------
        */

        $expectedChainId = (int) config(
            'blockchain.chain_id'
        );

        if ($this->rpc->getChainId() !== $expectedChainId) {
            throw new RuntimeException(
                'RPC blockchain tidak terhubung ke jaringan Sepolia yang benar.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Ambil transaksi dan receipt
        |--------------------------------------------------------------------------
        */

        $transaction = $this->rpc
            ->getTransactionByHash($txHash);

        if ($transaction === null) {
            throw new RuntimeException(
                'Transaksi blockchain tidak ditemukan.'
            );
        }

        $receipt = $this->rpc
            ->getTransactionReceipt($txHash);

        if ($receipt === null) {
            throw new RuntimeException(
                'Transaksi blockchain belum dikonfirmasi.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Receipt harus sukses
        |--------------------------------------------------------------------------
        */

        if (
            strtolower(
                (string) ($receipt['status'] ?? '')
            ) !== '0x1'
        ) {
            throw new RuntimeException(
                'Transaksi blockchain gagal atau mengalami revert.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Transaksi harus menuju RekamMedis contract
        |--------------------------------------------------------------------------
        */

        $transactionTo = $this->normalizeAddress(
            (string) ($transaction['to'] ?? '')
        );

        if ($transactionTo !== $contractAddress) {
            throw new RuntimeException(
                'Tujuan transaksi tidak sesuai dengan Smart Contract RekamMedis.'
            );
        }

        $receiptTo = $this->normalizeAddress(
            (string) ($receipt['to'] ?? '')
        );

        if ($receiptTo !== $contractAddress) {
            throw new RuntimeException(
                'Receipt transaksi tidak berasal dari Smart Contract RekamMedis.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Pengirim transaksi harus wallet Admin
        |--------------------------------------------------------------------------
        */

        $transactionFrom = $this->normalizeAddress(
            (string) ($transaction['from'] ?? '')
        );

        if ($transactionFrom !== $adminWallet) {
            throw new RuntimeException(
                'Wallet pengirim transaksi tidak sesuai dengan wallet Admin.'
            );
        }

        $receiptFrom = $this->normalizeAddress(
            (string) ($receipt['from'] ?? '')
        );

        if ($receiptFrom !== $adminWallet) {
            throw new RuntimeException(
                'Wallet pengirim pada receipt tidak sesuai dengan wallet Admin.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Wallet Admin harus benar-benar owner contract
        |--------------------------------------------------------------------------
        */

        $ownerContract = $this->getContractOwner(
            $contractAddress
        );

        if ($ownerContract !== $adminWallet) {
            throw new RuntimeException(
                'Wallet Admin bukan owner Smart Contract RekamMedis.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 7. Verifikasi revokeFinalizer(wallet)
        |--------------------------------------------------------------------------
        */

        $input = strtolower(
            (string) ($transaction['input'] ?? '')
        );

        $this->verifyRevokeInput(
            $input,
            $walletLama
        );

        /*
        |--------------------------------------------------------------------------
        | 8. State akhir wallet harus tidak terotorisasi
        |--------------------------------------------------------------------------
        */

        if (
            $this->isAuthorizedFinalizer(
                $contractAddress,
                $walletLama
            )
        ) {
            throw new RuntimeException(
                'Wallet masih terotorisasi pada Smart Contract setelah proses pencabutan.'
            );
        }

        return [
            'tx_hash' => $txHash,
            'from' => $transactionFrom,
            'to' => $transactionTo,
        ];
    }

    private function verifyAuthorizeInput(
        string $input,
        string $walletBaru
    ): void {
        /*
         * 0x + selector 8 hex + 1 address word 64 hex
         */
        if (strlen($input) !== 74) {
            throw new RuntimeException(
                'Data transaksi authorizeFinalizer tidak valid.'
            );
        }

        if (
            substr($input, 0, 10)
            !== self::SELECTOR_AUTHORIZE
        ) {
            throw new RuntimeException(
                'Transaksi bukan pemanggilan authorizeFinalizer().'
            );
        }

        $walletInput = $this->decodeAddressArgument(
            $input,
            0
        );

        if ($walletInput !== $walletBaru) {
            throw new RuntimeException(
                'Wallet pada transaksi authorize tidak sesuai dengan pengajuan.'
            );
        }
    }

    private function verifyReplaceInput(
        string $input,
        string $walletLama,
        string $walletBaru
    ): void {
        /*
         * 0x + selector 8 hex + 2 address words
         */
        if (strlen($input) !== 138) {
            throw new RuntimeException(
                'Data transaksi replaceFinalizer tidak valid.'
            );
        }

        if (
            substr($input, 0, 10)
            !== self::SELECTOR_REPLACE
        ) {
            throw new RuntimeException(
                'Transaksi bukan pemanggilan replaceFinalizer().'
            );
        }

        $walletLamaInput =
            $this->decodeAddressArgument(
                $input,
                0
            );

        $walletBaruInput =
            $this->decodeAddressArgument(
                $input,
                1
            );

        if ($walletLamaInput !== $walletLama) {
            throw new RuntimeException(
                'Wallet lama pada transaksi tidak sesuai dengan data pengajuan.'
            );
        }

        if ($walletBaruInput !== $walletBaru) {
            throw new RuntimeException(
                'Wallet baru pada transaksi tidak sesuai dengan data pengajuan.'
            );
        }
    }

    private function verifyRevokeInput(
        string $input,
        string $walletLama
    ): void {
        /*
         * 0x + selector 8 hex + 1 address word 64 hex
         */
        if (strlen($input) !== 74) {
            throw new RuntimeException(
                'Data transaksi revokeFinalizer tidak valid.'
            );
        }

        if (
            substr($input, 0, 10)
            !== self::SELECTOR_REVOKE
        ) {
            throw new RuntimeException(
                'Transaksi bukan pemanggilan revokeFinalizer().'
            );
        }

        $walletInput = $this->decodeAddressArgument(
            $input,
            0
        );

        if ($walletInput !== $walletLama) {
            throw new RuntimeException(
                'Wallet pada transaksi revoke tidak sesuai dengan wallet aktif Kepala Ruangan.'
            );
        }
    }

    private function getContractOwner(
        string $contractAddress
    ): string {
        $result = $this->rpc->ethCall(
            $contractAddress,
            self::SELECTOR_OWNER
        );

        return $this->decodeAddressResult(
            $result
        );
    }

    private function isAuthorizedFinalizer(
        string $contractAddress,
        string $wallet
    ): bool {
        $walletHex = substr(
            $this->normalizeAddress($wallet),
            2
        );

        $data =
            self::SELECTOR_AUTHORIZED_FINALIZERS
            . str_pad(
                $walletHex,
                64,
                '0',
                STR_PAD_LEFT
            );

        $result = strtolower(
            $this->rpc->ethCall(
                $contractAddress,
                $data
            )
        );

        if (
            !preg_match(
                '/^0x[a-f0-9]{64}$/',
                $result
            )
        ) {
            throw new RuntimeException(
                'Respons authorizedFinalizers() tidak valid.'
            );
        }

        return substr($result, -1) === '1';
    }

    private function decodeAddressArgument(
        string $input,
        int $index
    ): string {
        /*
         * Lewati:
         * 0x = 2 karakter
         * selector = 8 karakter
         */
        $arguments = substr(
            $input,
            10
        );

        $word = substr(
            $arguments,
            $index * 64,
            64
        );

        if (
            strlen($word) !== 64
            || !ctype_xdigit($word)
        ) {
            throw new RuntimeException(
                'Parameter address transaksi blockchain tidak valid.'
            );
        }

        return $this->normalizeAddress(
            '0x' . substr($word, 24, 40)
        );
    }

    private function decodeAddressResult(
        string $result
    ): string {
        $result = strtolower($result);

        if (
            !preg_match(
                '/^0x[a-f0-9]{64}$/',
                $result
            )
        ) {
            throw new RuntimeException(
                'Respons address dari Smart Contract tidak valid.'
            );
        }

        return $this->normalizeAddress(
            '0x' . substr($result, -40)
        );
    }

    private function normalizeAddress(
        string $address
    ): string {
        $address = strtolower(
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
}