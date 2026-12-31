<?php

namespace App\Jobs;

use App\Models\Business;
use App\Models\Import;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\Import\ImportWriter;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Un job n'a ni session ni entreprise active : il porte l'identifiant de
 * l'entreprise et rétablit le contexte lui-même.
 */
abstract class ImportJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Toujours inférieur à `retry_after` de config/queue.php. */
    public int $timeout = 600;

    public int $uniqueFor = 3600;

    // Sans `readonly` : PHP 8.2 ne sait pas relire une propriété héritée ainsi déclarée.
    public function __construct(
        public int $businessId,
        public int $importId,
        public int $userId,
    ) {}

    /** Méthode d'ImportWriter à exécuter. */
    abstract protected function action(): string;

    public function uniqueId(): string
    {
        return "{$this->importId}-{$this->action()}";
    }

    public function handle(BusinessContext $context, ImportWriter $writer): void
    {
        $context->runAs(Business::findOrFail($this->businessId), fn () => $writer->{$this->action()}(Import::findOrFail($this->importId), User::findOrFail($this->userId)));
    }

    public function failed(?Throwable $exception): void
    {
        app(BusinessContext::class)->runAs(Business::findOrFail($this->businessId), fn () => app(ImportWriter::class)->fail(Import::findOrFail($this->importId)));
    }
}
