<?php

namespace App\Services\Import;

use App\Enums\EmployeeStatus;
use App\Enums\ImportField;
use App\Models\ContractType;
use App\Models\ImportMapping;
use App\Models\Site;
use App\Models\User;

/**
 * Propose le champ de chaque colonne, puis la valeur de l'application qui
 * correspond à chaque valeur du fichier.
 */
class ColumnMappingService
{
    /** Valeur du formulaire : créer le site absent de l'application. */
    public const NEW_SITE = 'new';

    /**
     * @param  list<string>  $headers
     * @return array<int, string> colonne => champ
     */
    public function suggest(array $headers): array
    {
        $keys = array_map(ImportText::key(...), $headers);
        $found = [];

        foreach (config('import_synonyms.fields') as $field => $synonyms) {
            foreach ($synonyms as $synonym) {
                $column = array_search($synonym, $keys, true);

                if ($column !== false && ! isset($found[$column])) {
                    $found[$column] = $field;

                    break;
                }
            }
        }

        foreach (config('import_synonyms.words') as $field => $words) {
            foreach ($keys as $column => $key) {
                if (! isset($found[$column]) && ! in_array($field, $found, true) && array_intersect($words, explode(' ', $key)) !== []) {
                    $found[$column] = $field;
                }
            }
        }

        return $found;
    }

    /**
     * Correspondance enregistrée appliquée aux en-têtes d'un autre fichier.
     *
     * @param  list<string>  $headers
     * @return array<int, string>
     */
    public function fromSaved(ImportMapping $saved, array $headers): array
    {
        $found = [];

        foreach ($headers as $column => $header) {
            $field = ImportField::tryFrom((string) ($saved->mapping[ImportText::key($header)] ?? ''));

            if ($field !== null && ! in_array($field->value, $found, true)) {
                $found[$column] = $field->value;
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $headers
     * @param  array<int, string>  $columns
     */
    public function save(string $name, array $headers, array $columns, User $user): void
    {
        $mapping = ImportMapping::firstOrNew(['name' => $name]);
        $mapping->mapping = collect($columns)->mapWithKeys(fn (string $field, int $column) => [ImportText::key($headers[$column]) => $field])->all();

        if (! $mapping->exists) {
            $mapping->creator()->associate($user);
        }

        $mapping->save();
    }

    /**
     * Valeurs proposées pour un champ, par identifiant.
     *
     * @return array<int|string, string>
     */
    public function options(ImportField $field): array
    {
        return match ($field) {
            ImportField::HomeSite => Site::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            ImportField::ContractType => ContractType::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all(),
            ImportField::Status => [EmployeeStatus::Active->value => 'Actif', EmployeeStatus::Inactive->value => 'Inactif'],
            default => [],
        };
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string> valeur du fichier => identifiant, « new » ou vide
     */
    public function suggestValues(ImportField $field, array $values): array
    {
        $known = match ($field) {
            ImportField::Status => collect(config('import_synonyms.statuses'))->flatMap(fn (array $words, string $status) => array_fill_keys(array_map(fn (string $word) => "={$word}", $words), $status))->all(),
            ImportField::HomeSite => Site::where('is_active', true)->get()->flatMap(fn (Site $site) => ['='.ImportText::key($site->code) => $site->id, '='.ImportText::key($site->name) => $site->id])->all(),
            default => collect($this->options($field))->mapWithKeys(fn (string $name, int|string $id) => ['='.ImportText::key($name) => $id])->all(),
        };

        return collect($values)
            ->mapWithKeys(fn (string $value) => [$value => (string) ($known['='.ImportText::key($value)] ?? ($field === ImportField::HomeSite ? self::NEW_SITE : ''))])
            ->all();
    }
}
