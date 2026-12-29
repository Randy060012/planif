<?php

namespace App\Services\Import;

use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Exceptions\ImportRejected;
use App\Jobs\ProcessImport;
use App\Jobs\UndoImport;
use App\Models\Employee;
use App\Models\Import;
use App\Models\ImportRow;
use App\Models\Site;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use App\Services\MatriculeGenerator;
use App\Services\SettingsRepository;
use App\Support\Period;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Étape 5 et annulation : les seules écritures d'un import dans `employees` et
 * `sites`, toujours dans une transaction unique.
 */
class ImportWriter
{
    /** Champs qu'une mise à jour peut changer. Le matricule sert à reconnaître l'employé. */
    private const UPDATABLE = ['last_name', 'first_name', 'phone', 'email', 'home_site_id', 'contract_type_id', 'start_date', 'end_date', 'status'];

    public function __construct(
        private readonly BusinessContext $context,
        private readonly SettingsRepository $settings,
        private readonly MatriculeGenerator $matricules,
        private readonly AuditLogService $audit,
        private readonly ImportProgress $progress,
    ) {}

    /**
     * Lance l'import tout de suite, ou en file d'attente au-delà de 500 lignes.
     *
     * @throws ImportRejected
     */
    public function start(Import $import, User $user): void
    {
        $this->launch($import, 'import', fn () => ProcessImport::dispatch($this->context->id(), $import->id, $user->id), fn () => $this->process($import, $user));
    }

    /**
     * @throws ImportRejected
     */
    public function startUndo(Import $import, User $user): void
    {
        $this->launch($import, 'undo', fn () => UndoImport::dispatch($this->context->id(), $import->id, $user->id), fn () => $this->undo($import, $user));
    }

    public function canUndo(Import $import): bool
    {
        return $import->status === ImportStatus::Completed
            && ! $import->isQueued()
            && $import->completed_at->greaterThan($this->undoLimit())
            && $import->rows()->exists();
    }

    /** Un import terminé avant cet instant ne s'annule plus. */
    public function undoLimit(): CarbonInterface
    {
        return now()->subDays($this->settings->integer('import_retention_days'));
    }

    public function process(Import $import, User $user): void
    {
        DB::transaction(function () use ($import, $user): void {
            $import = Import::whereKey($import->id)->lockForUpdate()->sole();

            if (! in_array($import->status, [ImportStatus::Validated, ImportStatus::Failed], true)) {
                throw new ImportRejected('Cet import a déjà été traité.');
            }

            $this->reclassify($import);
            $rows = $import->rows()->whereIn('status', [ImportRowStatus::ToCreate, ImportRowStatus::ToUpdate])->orderBy('row_number')->get();
            $sites = $this->createSites($import, $rows);
            $created = $rows->where('status', ImportRowStatus::ToCreate);
            $numbers = $this->numbers($created);
            $defaults = RowNormalizer::defaults(Period::day(null, $this->context->business()->timezone)->toDateString());
            $employees = Employee::whereKey($rows->pluck('employee_id')->filter())->get()->keyBy('id');
            $counts = ['created_count' => 0, 'updated_count' => 0];

            $this->audit->muted(function () use ($rows, $import, $sites, &$numbers, $defaults, $employees, &$counts): void {
                foreach ($rows->values() as $index => $row) {
                    $data = $row->normalized_data;
                    $data['home_site_id'] ??= $sites[ImportText::key((string) $data['new_site'])] ?? null;

                    if ($row->status === ImportRowStatus::ToCreate) {
                        $row->employee()->associate($this->create($import, $data, $numbers, $defaults));
                        $row->status = ImportRowStatus::Imported;
                        $counts['created_count']++;
                    } else {
                        $previous = $this->update($employees[$row->employee_id], $data);
                        $row->previous_values = $previous;
                        $row->status = $previous === [] ? ImportRowStatus::Skipped : ImportRowStatus::Imported;
                        $row->messages = $previous === [] ? ['Déjà à jour.'] : $row->messages;
                        $counts['updated_count'] += (int) ($previous !== []);
                    }

                    $row->save();

                    if ($index % 50 === 0) {
                        $this->progress->set($import, $index, count($rows));
                    }
                }
            });

            $import->rows()->where('status', ImportRowStatus::Duplicate)->update(['status' => ImportRowStatus::Skipped]);

            $import->forceFill([
                ...$counts,
                'skipped_count' => $import->rows()->where('status', ImportRowStatus::Skipped)->count(),
                'error_count' => $import->rows()->where('status', ImportRowStatus::Error)->count(),
                'status' => ImportStatus::Completed,
                'completed_at' => now(),
                'mapping' => array_diff_key($import->mapping, ['queued' => 1, 'failure' => 1]),
            ])->save();

            $this->audit->log('imported', $import, new: ['file' => $import->original_name, ...$import->only(['created_count', 'updated_count', 'skipped_count', 'error_count'])], business: $this->context->business(), user: $user);
        });

        $this->progress->forget($import);
        $import->refresh();
    }

    /**
     * Remet l'entreprise dans l'état d'avant l'import. Un employé créé qui a déjà
     * une affectation est conservé et signalé.
     */
    public function undo(Import $import, User $user): void
    {
        DB::transaction(function () use ($import, $user): void {
            $import = Import::whereKey($import->id)->lockForUpdate()->sole();

            if ($import->status !== ImportStatus::Completed || ! $import->completed_at->greaterThan($this->undoLimit())) {
                throw new ImportRejected('Cet import ne peut plus être annulé.');
            }

            // L'ordre inverse du fichier rend les anciennes valeurs dans le bon sens.
            $rows = $import->rows()->where('status', ImportRowStatus::Imported)->whereNotNull('employee_id')->orderByDesc('row_number')->get();
            $employees = Employee::whereKey($rows->pluck('employee_id'))->withCount('shifts')->lockForUpdate()->get()->keyBy('id');
            $kept = [];
            [$deleted, $restored] = [0, 0];

            $this->audit->muted(function () use ($rows, $employees, $import, &$kept, &$deleted, &$restored): void {
                foreach ($rows->values() as $index => $row) {
                    $employee = $employees[$row->employee_id] ?? null;

                    if ($employee !== null && $row->previous_values !== null) {
                        $employee->fill($row->previous_values)->save();
                        $restored++;
                    } elseif ($employee !== null && $employee->shifts_count > 0) {
                        $kept[] = "{$employee->first_name} {$employee->last_name} ({$employee->matricule})";
                    } elseif ($employee !== null) {
                        // Le lien, en `restrict`, est vidé partout avant la suppression.
                        ImportRow::where('employee_id', $employee->id)->update(['employee_id' => null]);
                        $employee->delete();
                        $deleted++;
                    }

                    if ($index % 50 === 0) {
                        $this->progress->set($import, $index, count($rows));
                    }
                }
            });

            // Comme leur création, la suppression des sites est au journal.
            Site::where('import_id', $import->id)->whereDoesntHave('employees')->whereDoesntHave('shifts')->get()->each->delete();

            $import->forceFill([
                'status' => ImportStatus::Cancelled,
                'mapping' => [...array_diff_key($import->mapping, ['queued' => 1, 'failure' => 1]), 'undo' => ['kept' => $kept, 'deleted' => $deleted, 'restored' => $restored]],
            ])->save();

            $this->audit->log('import_undone', $import, new: ['file' => $import->original_name, 'deleted' => $deleted, 'restored' => $restored, 'kept' => count($kept)], business: $this->context->business(), user: $user);
        });

        $this->progress->forget($import);
        $import->refresh();
    }

    /** Un traitement a échoué : la transaction n'a rien écrit, on peut recommencer. */
    public function fail(Import $import): void
    {
        $undoing = ($import->mapping['queued'] ?? null) === 'undo';

        $import->forceFill([
            'status' => $undoing ? ImportStatus::Completed : ImportStatus::Failed,
            'mapping' => [...array_diff_key($import->mapping, ['queued' => 1]), 'failure' => $undoing
                ? "L'annulation n'a pas abouti. Rien n'a été modifié, vous pouvez recommencer."
                : "Le traitement n'a pas abouti. Aucun employé n'a été créé ni modifié, vous pouvez recommencer."],
        ])->save();
        $this->progress->forget($import);
    }

    private function launch(Import $import, string $action, callable $queue, callable $now): void
    {
        $allowed = $action === 'undo' ? [ImportStatus::Completed] : [ImportStatus::Validated, ImportStatus::Failed];

        $queued = DB::transaction(function () use ($import, $action, $allowed): bool {
            // Verrou : deux clics ne lancent pas deux traitements.
            $locked = Import::whereKey($import->id)->lockForUpdate()->sole();

            if ($locked->isQueued() || ! in_array($locked->status, $allowed, true) || ($action === 'undo' && ! $this->canUndo($locked))) {
                throw new ImportRejected($action === 'undo' ? 'Cet import ne peut plus être annulé.' : 'Cet import a déjà été lancé.');
            }

            if (! $locked->rows()->exists()) {
                throw new ImportRejected('Les lignes de cet import ont été supprimées. Déposez de nouveau le fichier.');
            }

            if ($locked->total_rows <= config('planning.import.queue_above_rows')) {
                return false;
            }

            $locked->update(['mapping' => [...array_diff_key($locked->mapping, ['failure' => 1]), 'queued' => $action]]);

            return true;
        });

        if ($queued) {
            $this->progress->set($import, 0, 1);
            $queue();
            $import->refresh();

            return;
        }

        try {
            $now();
        } catch (ImportRejected $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            $import = $import->refresh();
            $import->mapping = [...$import->mapping, 'queued' => $action];
            $this->fail($import);
        }
    }

    /** Entre l'aperçu et la confirmation, un employé a pu être ajouté à la main. */
    private function reclassify(Import $import): void
    {
        $classifier = new RowClassifier($import->duplicate_policy);

        foreach ($import->rows()->where('status', '!=', ImportRowStatus::Error)->orderBy('row_number')->get() as $row) {
            $result = $classifier->classify($row->normalized_data, $row->row_number);

            if ($result['status'] !== $row->status || $result['employee_id'] !== $row->employee_id) {
                $row->update($result);
            }
        }
    }

    /**
     * @param  Collection<int, ImportRow>  $rows
     * @return array<string, int> nom normalisé => identifiant
     */
    private function createSites(Import $import, Collection $rows): array
    {
        $names = $rows->map(fn (ImportRow $row) => $row->normalized_data['new_site'])->filter()->unique(fn (string $name) => ImportText::key($name));

        if ($names->isEmpty()) {
            return [];
        }

        $sites = Site::all(['id', 'name', 'code']);
        $found = $sites->mapWithKeys(fn (Site $site) => ['='.ImportText::key($site->name) => $site->id])->all();
        $codes = $sites->map(fn (Site $site) => mb_strtoupper($site->code))->all();
        $created = [];

        foreach ($names as $name) {
            $key = ImportText::key($name);

            if (isset($found["={$key}"])) {
                $created[$key] = $found["={$key}"];

                continue;
            }

            $base = Str::upper(Str::limit(str_replace(' ', '-', $key), 24, '')) ?: 'SITE';
            $code = $base;

            for ($copy = 2; in_array($code, $codes, true); $copy++) {
                $code = "{$base}-{$copy}";
            }

            $codes[] = $code;
            $site = new Site(['name' => mb_substr($name, 0, 150), 'code' => $code]);
            $site->import()->associate($import);
            $site->save();
            $created[$key] = $site->id;
        }

        return $created;
    }

    /**
     * Matricules générés pour les lignes qui n'en ont pas.
     *
     * @param  Collection<int, ImportRow>  $rows
     * @return list<string>
     */
    private function numbers(Collection $rows): array
    {
        $missing = $rows->filter(fn (ImportRow $row) => $row->normalized_data['matricule'] === null)->count();

        if ($missing === 0) {
            return [];
        }

        // Le fichier peut donner lui-même un numéro du format (EMP-0012) : il est évité.
        $given = $rows->map(fn (ImportRow $row) => $row->normalized_data['matricule'])->filter()->map(ImportText::key(...))->flip();

        return collect($this->matricules->take($missing + count($given)))->reject(fn (string $number) => isset($given[ImportText::key($number)]))->take($missing)->values()->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $numbers
     * @param  array<string, string>  $defaults
     */
    private function create(Import $import, array $data, array &$numbers, array $defaults): Employee
    {
        $employee = new Employee([
            ...array_intersect_key($data, array_flip(self::UPDATABLE)),
            'matricule' => $data['matricule'] ?? array_shift($numbers),
            'start_date' => $data['start_date'] ?? $defaults['start_date'],
            'status' => $data['status'] ?? $defaults['status'],
        ]);
        $employee->import()->associate($import);
        $employee->save();

        return $employee;
    }

    /**
     * Une cellule vide ne vide jamais une donnée existante.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed> anciennes valeurs des champs changés
     */
    private function update(Employee $employee, array $data): array
    {
        $employee->fill(array_filter(array_intersect_key($data, array_flip(self::UPDATABLE)), fn (mixed $value) => $value !== null && $value !== ''));
        $previous = [];

        foreach (array_keys($employee->getDirty()) as $key) {
            $value = $employee->getOriginal($key);
            $previous[$key] = match (true) {
                $value instanceof \BackedEnum => $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                default => $value,
            };
        }

        $employee->save();

        return $previous;
    }
}
