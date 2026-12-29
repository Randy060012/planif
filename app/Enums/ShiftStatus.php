<?php

namespace App\Enums;

enum ShiftStatus: string
{
    case Draft = 'draft';
    case Validated = 'validated';
    case Cancelled = 'cancelled';
}
