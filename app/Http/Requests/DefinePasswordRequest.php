<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class DefinePasswordRequest extends FormRequest
{
    /** Le droit vient du jeton, vérifié par les services de compte. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['nullable', 'string', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:72', 'confirmed', Password::defaults()],
        ];
    }
}
