<?php

namespace App\Jobs;

/** Annulation d'un import de plus de 500 lignes. */
class UndoImport extends ImportJob
{
    protected function action(): string
    {
        return 'undo';
    }
}
