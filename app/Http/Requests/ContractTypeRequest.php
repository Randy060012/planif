<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\ContractType;
use App\Services\BusinessContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContractTypeRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()->can(...($this->route('contractType') ? ['update', $this->route('contractType')] : ['create', ContractType::class]));
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('weekly_hours', 'monthly_hours');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('contract_types', 'name')->where('business_id', app(BusinessContext::class)->id())->ignore($this->route('contractType'))],
            'weekly_hours' => ['required', 'numeric', 'gt:0', 'max:168', 'decimal:0,2'],
            'monthly_hours' => ['required', 'numeric', 'gte:weekly_hours', 'max:744', 'decimal:0,2'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
