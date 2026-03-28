<?php

declare(strict_types=1);

namespace App\Services\Web3;

use App\Enums\EscrowStatus;
use App\Models\Escrow;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final class EscrowSyncService
{
    public function syncEscrow(Escrow $escrow): void
    {
        $hash = $escrow->transaction_hash;
        if ($hash === null || $hash === '' || ! str_starts_with($hash, '0x')) {
            return;
        }

        $rpc = (string) config('aion.polygon.rpc_url');

        try {
            $response = Http::timeout(30)->post($rpc, [
                'jsonrpc' => '2.0',
                'id' => 1,
                'method' => 'eth_getTransactionReceipt',
                'params' => [$hash],
            ]);
            if (! $response->successful()) {
                return;
            }
            $receipt = $response->json('result');
            if (! is_array($receipt) || empty($receipt['status'])) {
                return;
            }

            $ok = $receipt['status'] === '0x1';
            if ($ok && $escrow->escrow_status === EscrowStatus::Pending) {
                $escrow->escrow_status = EscrowStatus::Funded;
                $escrow->save();
            }
        } catch (Throwable $e) {
            Log::debug('Escrow RPC sync failed', ['error' => $e->getMessage()]);
        }
    }

    public function syncAllPending(): int
    {
        $count = 0;
        Escrow::query()
            ->whereIn('escrow_status', [EscrowStatus::Pending, EscrowStatus::Funded])
            ->each(function (Escrow $escrow) use (&$count): void {
                $this->syncEscrow($escrow);
                $count++;
            });

        return $count;
    }
}
