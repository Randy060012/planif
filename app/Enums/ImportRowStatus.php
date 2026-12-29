<?php

namespace App\Enums;

enum ImportRowStatus: string
{
    case ToCreate = 'to_create';
    case ToUpdate = 'to_update';
    case Duplicate = 'duplicate';
    case Error = 'error';
    case Imported = 'imported';
    case Skipped = 'skipped';
}
