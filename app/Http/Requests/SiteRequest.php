<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\Site;
use App\Services\BusinessContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SiteRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()->can(...($this->route('site') ? ['update', $this->route('site')] : ['create', Site::class]));
    }

    protected function prepareForValidation(): void
    {
        $this->normalizePhone();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('sites', 'code')->where('business_id', app(BusinessContext::class)->id())->ignore($this->route('site'))],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'phone' => $this->phoneRules(),
            'email' => ['nullable', 'string', 'email', 'max:190'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
