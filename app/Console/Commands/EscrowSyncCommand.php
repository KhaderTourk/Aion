<?php

namespace App\Console\Commands;

use App\Services\Web3\EscrowSyncService;
use Illuminate\Console\Command;

class EscrowSyncCommand extends Command
{
    protected $signature = 'escrow:sync';

    protected $description = 'Poll Polygon RPC for escrow transaction receipts and update funded state';

    public function handle(EscrowSyncService $escrowSync): int
    {
        $n = $escrowSync->syncAllPending();
        $this->info("Processed {$n} escrow row(s).");

        return self::SUCCESS;
    }
}
