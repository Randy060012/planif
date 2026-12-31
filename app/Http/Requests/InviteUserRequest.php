<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use App\Services\BusinessContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InviteUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:190'],
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty()
                && app(BusinessContext::class)->business()->users()->where('email', $this->input('email'))->exists()) {
                $validator->errors()->add('email', 'Cette personne fait déjà partie de l\'équipe.');
            }
        }];
    }

    public function role(): Role
    {
        return Role::from($this->validated('role'));
    }
}
