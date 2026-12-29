<?php

namespace App\Http\Requests;

use App\Enums\DuplicatePolicy;
use Illuminate\Validation\Rule;

class ImportPolicyRequest extends ImportStepRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['duplicate_policy' => ['required', Rule::enum(DuplicatePolicy::class)]];
    }

    public function policy(): DuplicatePolicy
    {
        return $this->enum('duplicate_policy', DuplicatePolicy::class);
    }
}
