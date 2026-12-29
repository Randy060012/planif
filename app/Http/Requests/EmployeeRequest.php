<?php

namespace App\Http\Requests;

use App\Enums\EmployeeStatus;
use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Site;
use App\Rules\InActiveBusiness;
use App\Services\BusinessContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()->can(...($this->route('employee') ? ['update', $this->route('employee')] : ['create', Employee::class]));
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
        $this->normalizeDecimals('weekly_hours_override', 'monthly_hours_override');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'matricule' => ['nullable', 'string', 'max:40', Rule::unique('employees', 'matricule')->where('business_id', app(BusinessContext::class)->id())->ignore($this->route('employee'))],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => $this->phoneRules(),
            'email' => ['nullable', 'string', 'email', 'max:190'],
            'home_site_id' => ['required', new InActiveBusiness(Site::class)],
            'contract_type_id' => ['required', new InActiveBusiness(ContractType::class)],
            'weekly_hours_override' => ['nullable', 'numeric', 'gt:0', 'max:168', 'decimal:0,2'],
            'monthly_hours_override' => ['nullable', 'numeric', 'gt:0', 'max:744', 'decimal:0,2'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['required', Rule::enum(EmployeeStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
