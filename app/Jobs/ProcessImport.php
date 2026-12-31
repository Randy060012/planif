<?php

namespace App\Jobs;

/** Import de plus de 500 lignes, hors de la requête web. */
class ProcessImport extends ImportJob
{
    protected function action(): string
    {
        return 'process';
    }
}
