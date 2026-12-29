<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('businesses.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('businesses', 'code')->ignore($this->route('business'))],
            'sector' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d][\d\s.\-()]*$/'],
            'email' => ['nullable', 'string', 'email', 'max:150'],
            'timezone' => ['required', 'timezone:all'],
            'phone_prefix' => ['required', 'string', 'regex:/^\+[1-9]\d{0,3}$/'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
