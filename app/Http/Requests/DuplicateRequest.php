<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Rules\InActiveBusiness;
use App\Services\BusinessContext;
use App\Services\Planning\CopyPlan;
use App\Support\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Portée et dates d'une copie. Sert au résumé (GET) et à la copie (POST).
 */
class DuplicateRequest extends FormRequest
{
    public const SCOPES = ['semaine' => 'Une semaine', 'jour' => 'Une journée d’un employé', 'affectation' => 'Une affectation'];

    protected $redirectRoute = 'planning.index';

    public function authorize(): bool
    {
        return $this->user()->can('create', Shift::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'portee' => ['required', Rule::in(array_keys(self::SCOPES))],
            'site' => ['nullable', new InActiveBusiness(Site::class)],
            'employe' => ['nullable', 'required_if:portee,jour', new InActiveBusiness(Employee::class)],
            'affectation' => ['nullable', 'required_if:portee,affectation', new InActiveBusiness(Shift::class)],
            'source' => ['nullable', 'required_unless:portee,affectation', 'date_format:Y-m-d'],
            'cible' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->plan()->days === 0) {
                $validator->errors()->add('cible', 'Choisissez une période différente de la période à copier.');
            }
        }];
    }

    protected function failedValidation($validator): void
    {
        // La phrase apparaît en tête de page : ce formulaire tient sur une ligne.
        $validator->errors()->add('planning', $validator->errors()->first());

        parent::failedValidation($validator);
    }

    public function plan(): CopyPlan
    {
        $timezone = app(BusinessContext::class)->business()->timezone;
        $target = Period::day($this->input('cible'), $timezone);

        return match ($this->input('portee')) {
            'affectation' => CopyPlan::shift(Shift::with(['employee', 'site'])->findOrFail($this->input('affectation')), $target),
            'jour' => CopyPlan::day(Employee::findOrFail($this->input('employe')), Period::day($this->input('source'), $timezone), $target),
            default => CopyPlan::week($this->input('site') ? Site::findOrFail($this->input('site')) : null, Period::week($this->input('source'), $timezone), Period::week($target, $timezone)),
        };
    }
}
