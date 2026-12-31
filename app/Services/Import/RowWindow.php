<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/** Ne charge en mémoire qu'un bloc de lignes. */
final class RowWindow implements IReadFilter
{
    public function __construct(
        private readonly int $first,
        private readonly int $last,
        private readonly int $columns,
    ) {}

    public function readCell($columnAddress, $row, $worksheetName = ''): bool
    {
        return $row >= $this->first && $row <= $this->last && Coordinate::columnIndexFromString($columnAddress) <= $this->columns;
    }
}
