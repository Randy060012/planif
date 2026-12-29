<?php

namespace App\Http\Requests;

use App\Enums\ImportField;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ImportColumnsRequest extends ImportStepRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'columns' => ['required', 'array', 'max:'.count($this->headers())],
            'columns.*' => ['nullable', Rule::enum(ImportField::class)],
            'save_as' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $used = array_count_values($this->columns());

            foreach ($used as $field => $count) {
                if ($count > 1) {
                    $validator->errors()->add('columns', 'Le champ « '.ImportField::from($field)->label().' » est associé à plusieurs colonnes.');
                }
            }

            $missing = array_filter(ImportField::required(), fn (ImportField $field) => ! isset($used[$field->value]));

            if ($missing !== []) {
                $validator->errors()->add('columns', 'Champs obligatoires manquants : '.implode(', ', array_map(fn (ImportField $field) => $field->label(), $missing)).'.');
            }
        }];
    }

    /**
     * @return array<int, string> colonne => champ, sans les colonnes ignorées
     */
    public function columns(): array
    {
        return array_intersect_key(array_filter((array) $this->input('columns')), $this->headers());
    }

    /**
     * @return list<string>
     */
    private function headers(): array
    {
        return $this->route('import')->mapping['headers'] ?? [];
    }
}
