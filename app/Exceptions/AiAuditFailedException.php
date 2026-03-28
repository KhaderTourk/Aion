<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;

/**
 * Thrown when the AI audit pipeline cannot produce a valid result (LLM error, invalid payload, policy rejection, etc.).
 */
class AiAuditFailedException extends Exception
{
    public function __construct(
        string $message = 'AI audit failed.',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
