<?php

namespace App\Http\Requests;

use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;

class ChooseBusinessRequest extends FormRequest
{
    /**
     * Le droit d'activer l'entreprise est vérifié par business() : une entreprise
     * inaccessible répond 404, comme une entreprise inexistante.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'business' => ['required', 'integer'],
        ];
    }

    public function business(): Business
    {
        return Business::accessibleTo($this->user())->findOrFail($this->integer('business'));
    }
}
