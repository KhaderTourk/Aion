<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;

/**
 * Thrown when an on-chain escrow operation (deposit verification edge-case, release, refund) cannot be completed safely.
 */
class EscrowFundTransferException extends Exception
{
    public function __construct(
        string $message = 'Escrow fund transfer could not be completed.',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
