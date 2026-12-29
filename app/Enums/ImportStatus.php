<?php

namespace App\Enums;

enum ImportStatus: string
{
    case Uploaded = 'uploaded';
    case Mapped = 'mapped';
    case Validated = 'validated';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
}
