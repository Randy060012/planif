<?php

namespace App\Http\Requests;

use App\Enums\ImportField;
use App\Services\Import\ColumnMappingService;
use Illuminate\Validation\Rule;

class ImportValuesRequest extends ImportStepRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [];

        foreach (ImportField::matched() as $field) {
            $count = count($this->distinct($field));
            $options = array_keys(app(ColumnMappingService::class)->options($field));

            if ($field === ImportField::HomeSite) {
                $options[] = ColumnMappingService::NEW_SITE;
            }

            $rules[$field->value] = [$count > 0 ? 'required' : 'nullable', 'array', "size:{$count}"];
            $rules["{$field->value}.*"] = ['nullable', Rule::in($options)];
        }

        return $rules;
    }

    /**
     * Le formulaire désigne chaque valeur du fichier par son rang.
     *
     * @return array<string, array<array-key, string>> champ => valeur du fichier => choix
     */
    public function values(): array
    {
        $values = [];

        foreach (ImportField::matched() as $field) {
            foreach ($this->distinct($field) as $index => $value) {
                $values[$field->value][$value] = (string) $this->input("{$field->value}.{$index}");
            }
        }

        return $values;
    }

    /**
     * @return list<string>
     */
    private function distinct(ImportField $field): array
    {
        return $this->route('import')->mapping['distinct'][$field->value] ?? [];
    }
}
