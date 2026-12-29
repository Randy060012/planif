<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Base des étapes d'un import existant : même droit partout. */
abstract class ImportStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('import'));
    }
}
