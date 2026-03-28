<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * Central place for platform fee rules (fiat leg, reconciliation with on-chain escrow, etc.).
 */
final class PlatformFeeService
{
    public function defaultEscrowPlatformFee(): float
    {
        return (float) config('aion.payments.platform_fee_usd', 10.0);
    }
}
