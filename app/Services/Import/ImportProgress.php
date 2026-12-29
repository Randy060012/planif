<?php

namespace App\Services\Import;

use App\Models\Import;
use Illuminate\Support\Facades\Cache;

/**
 * Avancement d'un traitement en file d'attente. Gardé en fichier : le cache en
 * base serait invisible tant que la transaction de l'import n'est pas validée.
 */
class ImportProgress
{
    public function set(Import $import, int $done, int $total): void
    {
        Cache::store('file')->put($this->key($import), (int) floor($done / max(1, $total) * 100), 3600);
    }

    public function percent(Import $import): int
    {
        return (int) Cache::store('file')->get($this->key($import), 0);
    }

    public function forget(Import $import): void
    {
        Cache::store('file')->forget($this->key($import));
    }

    private function key(Import $import): string
    {
        return "import-progress-{$import->getKey()}";
    }
}
