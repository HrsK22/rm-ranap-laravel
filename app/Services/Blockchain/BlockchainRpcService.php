<?php

namespace App\Services\Blockchain;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class BlockchainRpcService
{
    public function call(
        string $method,
        array $params = []
    ): mixed {
        $rpcUrl = (string) config(
            'blockchain.rpc_url'
        );

        if ($rpcUrl === '') {
            throw new RuntimeException(
                'RPC URL blockchain belum dikonfigurasi.'
            );
        }

        $response = Http::acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($rpcUrl, [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => $method,
                'params' => $params,
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Gagal terhubung ke RPC blockchain.'
            );
        }

        $payload = $response->json();

        if (!is_array($payload)) {
            throw new RuntimeException(
                'Respons RPC blockchain tidak valid.'
            );
        }

        if (isset($payload['error'])) {
            $message = $payload['error']['message']
                ?? 'Terjadi kesalahan pada RPC blockchain.';

            throw new RuntimeException($message);
        }

        if (!array_key_exists('result', $payload)) {
            throw new RuntimeException(
                'Respons RPC blockchain tidak memiliki result.'
            );
        }

        return $payload['result'];
    }

    public function getChainId(): int
    {
        $result = $this->call(
            'eth_chainId'
        );

        return $this->hexToInt(
            (string) $result
        );
    }

    public function getBlockNumber(): int
    {
        $result = $this->call(
            'eth_blockNumber'
        );

        return $this->hexToInt(
            (string) $result
        );
    }

    public function getTransactionByHash(
        string $txHash
    ): ?array {
        $this->validateTransactionHash(
            $txHash
        );

        $result = $this->call(
            'eth_getTransactionByHash',
            [$txHash]
        );

        return is_array($result)
            ? $result
            : null;
    }

    public function getTransactionReceipt(
        string $txHash
    ): ?array {
        $this->validateTransactionHash(
            $txHash
        );

        $result = $this->call(
            'eth_getTransactionReceipt',
            [$txHash]
        );

        return is_array($result)
            ? $result
            : null;
    }

    public function ethCall(
        string $to,
        string $data,
        string $block = 'latest'
    ): string {
        $result = $this->call(
            'eth_call',
            [
                [
                    'to' => $to,
                    'data' => $data,
                ],
                $block,
            ]
        );

        if (!is_string($result)) {
            throw new RuntimeException(
                'Hasil eth_call tidak valid.'
            );
        }

        return $result;
    }

    private function validateTransactionHash(
        string $txHash
    ): void {
        if (
            !preg_match(
                '/^0x[a-fA-F0-9]{64}$/',
                $txHash
            )
        ) {
            throw new RuntimeException(
                'Transaction hash tidak valid.'
            );
        }
    }

    private function hexToInt(
        string $hex
    ): int {
        if (
            !preg_match(
                '/^0x[0-9a-fA-F]+$/',
                $hex
            )
        ) {
            throw new RuntimeException(
                'Nilai hexadecimal blockchain tidak valid.'
            );
        }

        return (int) hexdec(
            substr($hex, 2)
        );
    }
}