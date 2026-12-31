<?php

namespace App\Services\Import;

use App\Enums\DuplicatePolicy;
use App\Enums\ImportField;
use App\Enums\ImportRowStatus;
use App\Enums\ImportStatus;
use App\Exceptions\ImportRejected;
use App\Models\Import;
use App\Models\ImportRow;
use App\Models\User;
use App\Services\BusinessContext;
use App\Services\SettingsRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Étapes 1 à 4 d'un import : dépôt, colonnes, valeurs, aperçu. Rien n'est écrit
 * dans `employees` ici ; voir ImportWriter pour la suite.
 *
 * `imports.mapping` garde : sheets, sheet, header_row, headers, samples, count,
 * columns (colonne => champ), distinct et values (champ => valeur => choix).
 */
class EmployeeImportService
{
    /** Au-delà, la colonne choisie n'est sans doute pas la bonne. */
    private const MAX_DISTINCT = 100;

    public function __construct(
        private readonly BusinessContext $context,
        private readonly SettingsRepository $settings,
        private readonly SpreadsheetReader $reader,
        private readonly ColumnMappingService $mapping,
    ) {}

    /**
     * @throws ImportRejected
     */
    public function upload(UploadedFile $file, User $user): Import
    {
        $name = mb_substr($file->getClientOriginalName(), -200);
        $csv = $this->isCsv($name);
        $this->reader->assertSafe($file->getRealPath(), $csv);
        $sheet = $this->firstSheet($file->getRealPath(), $csv);

        $import = new Import(['original_name' => $name, 'mapping' => $this->describe($sheet, 1)]);
        $import->user()->associate($user);
        $import->stored_path = $this->context->id().'/'.Str::uuid();
        $import->total_rows = count($sheet->rows);
        Storage::disk('imports')->putFileAs(dirname($import->stored_path), $file, basename($import->stored_path));
        $import->save();

        return $import;
    }

    /**
     * Autre feuille ou autre ligne d'en-tête : les étapes suivantes repartent de zéro.
     *
     * @throws ImportRejected
     */
    public function chooseSheet(Import $import, string $name, int $headerRow): void
    {
        $this->assertEditable($import);
        $sheet = $this->read($import, $name, $headerRow);

        DB::transaction(function () use ($import, $sheet, $headerRow): void {
            $import->rows()->delete();
            $import->mapping = $this->describe($sheet, $headerRow);
            $import->total_rows = count($sheet->rows);
            $import->status = ImportStatus::Uploaded;
            $import->save();
        });
    }

    /**
     * @param  array<int, string>  $columns  colonne => champ
     *
     * @throws ImportRejected
     */
    public function chooseColumns(Import $import, array $columns): void
    {
        $this->assertEditable($import);
        $sheet = $this->read($import);
        $distinct = [];
        $values = [];

        foreach (ImportField::matched() as $field) {
            $column = array_search($field->value, $columns, true);

            if ($column === false) {
                continue;
            }

            $list = array_values(array_unique(array_filter(array_column($sheet->rows, $column), fn (string $value) => $value !== '')));

            if (count($list) > self::MAX_DISTINCT) {
                throw new ImportRejected("La colonne « {$sheet->headers[$column]} » contient ".count($list)." valeurs différentes : elle ne correspond sans doute pas au champ {$field->label()}.");
            }

            sort($list, SORT_NATURAL | SORT_FLAG_CASE);
            $distinct[$field->value] = $list;
            $values[$field->value] = $this->mapping->suggestValues($field, $list);
        }

        DB::transaction(function () use ($import, $columns, $distinct, $values): void {
            $import->rows()->delete();
            $import->mapping = [...$import->mapping, 'columns' => $columns, 'distinct' => $distinct, 'values' => $values];
            $import->status = ImportStatus::Mapped;
            $import->save();
        });
    }

    /**
     * Enregistre les rapprochements, puis charge et contrôle toutes les lignes.
     *
     * @param  array<string, array<array-key, string>>  $values
     *
     * @throws ImportRejected
     */
    public function chooseValues(Import $import, array $values): void
    {
        $this->assertEditable($import);

        if (empty($import->mapping['columns'])) {
            throw new ImportRejected('Associez d’abord les colonnes.');
        }

        $sheet = $this->read($import);
        $import->mapping = [...$import->mapping, 'values' => $values];
        $lines = $this->prepare($import, $sheet);

        DB::transaction(function () use ($import, $lines): void {
            $import->rows()->delete();

            foreach (array_chunk($lines, 500) as $chunk) {
                ImportRow::insert($chunk);
            }

            $import->status = ImportStatus::Validated;
            $import->save();
        });
    }

    /** Politique pour les employés déjà enregistrés ; l'aperçu suit. */
    public function choosePolicy(Import $import, DuplicatePolicy $policy): void
    {
        $this->assertEditable($import);

        DB::transaction(function () use ($import, $policy): void {
            $import->update(['duplicate_policy' => $policy]);
            $import->rows()
                ->whereNotNull('employee_id')
                ->whereIn('status', [ImportRowStatus::Duplicate, ImportRowStatus::ToUpdate])
                ->update(['status' => $policy === DuplicatePolicy::Update ? ImportRowStatus::ToUpdate : ImportRowStatus::Duplicate]);
        });
    }

    /** Un import en cours de saisie, dont le fichier existe encore. */
    public function assertEditable(Import $import): void
    {
        if ($import->isQueued() || in_array($import->status, [ImportStatus::Completed, ImportStatus::Cancelled], true)) {
            throw new ImportRejected('Cet import ne peut plus être modifié.');
        }

        if ($import->stored_path === null) {
            throw new ImportRejected('Le fichier de cet import a été supprimé. Déposez-le de nouveau.');
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function prepare(Import $import, ImportSheet $sheet): array
    {
        $normalizer = new RowNormalizer(
            $import->mapping['columns'],
            $import->mapping['values'],
            collect(ImportField::matched())->mapWithKeys(fn (ImportField $field) => [$field->value => $this->mapping->options($field)])->all(),
            $this->settings->get(SettingsRepository::PHONE_PREFIX),
            $this->settings->boolean('phone_strip_leading_zero'),
        );
        $classifier = new RowClassifier($import->duplicate_policy);
        $lines = [];
        $now = now();

        foreach ($sheet->rows as $number => $cells) {
            ['data' => $data, 'errors' => $errors, 'warnings' => $warnings] = $normalizer->normalize($cells);
            $result = $errors === []
                ? $classifier->classify($data, $number)
                : ['status' => ImportRowStatus::Error, 'employee_id' => null, 'messages' => []];

            $lines[] = [
                'import_id' => $import->id,
                'row_number' => $number,
                'raw_data' => json_encode(array_combine($sheet->headers, $cells), JSON_UNESCAPED_UNICODE),
                'normalized_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'status' => $result['status']->value,
                'employee_id' => $result['employee_id'],
                'messages' => json_encode([...$errors, ...$result['messages'], ...$warnings], JSON_UNESCAPED_UNICODE),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $lines;
    }

    /** Première feuille qui contient des données : une page de garde n'arrête pas l'import. */
    private function firstSheet(string $path, bool $csv): ImportSheet
    {
        $refusal = null;

        foreach ($csv ? [null] : $this->reader->sheetNames($path) as $name) {
            try {
                return $this->reader->read($path, $csv, $name, 1, $this->settings->integer('import_max_rows'));
            } catch (ImportRejected $exception) {
                $refusal ??= $exception;
            }
        }

        throw $refusal ?? new ImportRejected('Ce classeur ne contient aucune feuille de données.');
    }

    private function read(Import $import, ?string $sheet = null, ?int $headerRow = null): ImportSheet
    {
        return $this->reader->read(
            Storage::disk('imports')->path($import->stored_path),
            $this->isCsv($import->original_name),
            $sheet ?? $import->mapping['sheet'],
            $headerRow ?? $import->mapping['header_row'],
            $this->settings->integer('import_max_rows'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function describe(ImportSheet $sheet, int $headerRow): array
    {
        return [
            'sheets' => $sheet->sheets,
            'sheet' => $sheet->sheet,
            'header_row' => $headerRow,
            'headers' => $sheet->headers,
            'samples' => $sheet->samples(),
        ];
    }

    private function isCsv(string $name): bool
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'csv';
    }
}
