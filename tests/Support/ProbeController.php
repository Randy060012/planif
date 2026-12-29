<?php

namespace Tests\Support;

use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Import;
use App\Models\ImportMapping;
use App\Models\Invitation;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use Illuminate\Http\Request;

/**
 * Routes de test : une par modèle cloisonné, tant que les vraies routes
 * n'existent pas toutes.
 */
class ProbeController
{
    public function site(Site $record): string
    {
        return "vu {$record->id}";
    }

    public function contractType(ContractType $record): string
    {
        return "vu {$record->id}";
    }

    public function employee(Employee $record): string
    {
        return "vu {$record->id}";
    }

    public function shift(Shift $record): string
    {
        return "vu {$record->id}";
    }

    public function shiftTemplate(ShiftTemplate $record): string
    {
        return "vu {$record->id}";
    }

    public function import(Import $record): string
    {
        return "vu {$record->id}";
    }

    public function importMapping(ImportMapping $record): string
    {
        return "vu {$record->id}";
    }

    public function invitation(Invitation $record): string
    {
        return "vu {$record->id}";
    }

    /**
     * @return array<string, mixed>
     */
    public function write(Request $request): array
    {
        return $request->all();
    }
}
