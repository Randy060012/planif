<?php

namespace App\Services\Planning;

use App\Enums\ShiftIssueCode;

final readonly class ShiftIssue
{
    public function __construct(
        public ShiftIssueCode $code,
        public string $message,
    ) {}
}
