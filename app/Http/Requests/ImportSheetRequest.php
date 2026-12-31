<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ImportSheetRequest extends ImportStepRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sheet' => ['required', 'string', Rule::in($this->route('import')->mapping['sheets'] ?? [])],
            'header_row' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
