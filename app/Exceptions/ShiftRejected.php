<?php

namespace App\Exceptions;

use App\Services\Planning\ShiftCheckResult;
use RuntimeException;

/**
 * Affectation refusée par un contrôle bloquant.
 */
class ShiftRejected extends RuntimeException
{
    public function __construct(public readonly ShiftCheckResult $result)
    {
        parent::__construct('Affectation refusée.');
    }
}
