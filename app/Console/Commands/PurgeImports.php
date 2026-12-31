<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\Import;
use App\Services\BusinessContext;
use App\Services\Import\ImportWriter;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class PurgeImports extends Command
{
    protected $signature = 'imports:purge';

    protected $description = "Supprime les fichiers et les lignes d'import plus anciens que la durée de conservation de chaque entreprise";

    public function handle(BusinessContext $context, ImportWriter $writer): int
    {
        $purged = 0;

        foreach (Business::all() as $business) {
            $purged += $context->runAs($business, function () use ($writer): int {
                $limit = $writer->undoLimit();
                $imports = Import::whereNotNull('stored_path')
                    ->where(fn (Builder $old) => $old
                        ->where('completed_at', '<=', $limit)
                        ->orWhere(fn (Builder $abandoned) => $abandoned->whereNull('completed_at')->where('created_at', '<=', $limit)))
                    ->get()
                    ->reject(fn (Import $import) => $import->isQueued() && $import->updated_at->greaterThan($limit));

                foreach ($imports as $import) {
                    Storage::disk('imports')->delete($import->stored_path);
                    $import->rows()->delete();
                    // Les compteurs restent ; les données du fichier s'en vont.
                    $import->stored_path = null;
                    $import->mapping = array_intersect_key($import->mapping ?? [], ['undo' => 1]);
                    $import->save();
                }

                return $imports->count();
            });
        }

        $this->info("{$purged} import(s) purgé(s).");

        return self::SUCCESS;
    }
}
