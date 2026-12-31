<?php

namespace App\Enums;

enum DuplicatePolicy: string
{
    case Skip = 'skip';
    case Update = 'update';
}
