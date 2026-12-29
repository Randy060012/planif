<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * L'identifiant désigne une donnée de l'entreprise active (scope du modèle).
 */
class InActiveBusiness implements ValidationRule
{
    /**
     * @param  class-string<Model>  $model
     */
    public function __construct(private readonly string $model) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_scalar($value) || ! ctype_digit((string) $value) || $this->model::query()->whereKey($value)->doesntExist()) {
            $fail('validation.exists')->translate();
        }
    }
}
