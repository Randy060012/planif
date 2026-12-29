<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Rules\InActiveBusiness;
use App\Services\BusinessContext;
use App\Services\Planning\TimeSlot;
use App\Support\ClockTime;
use App\Support\Period;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création (un ou plusieurs jours) et modification (un seul jour) d'une affectation.
 */
class ShiftRequest extends FormRequest
{
    private ?ShiftTemplate $template = null;

    public function authorize(): bool
    {
        return $this->user()->can(...($this->shift() ? ['update', $this->shift()] : ['create', Shift::class]));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', new InActiveBusiness(Employee::class)],
            'site_id' => ['required', new InActiveBusiness(Site::class)],
            'days' => ['required', 'array', 'min:1', $this->shift() ? 'max:1' : 'max:7'],
            'days.*' => ['required', 'date_format:Y-m-d', 'distinct'],
            'template_id' => ['nullable', new InActiveBusiness(ShiftTemplate::class)],
            // Le modèle fournit ses propres horaires.
            'starts_at_time' => ['required_without:template_id', 'nullable', 'date_format:H:i'],
            'ends_at_time' => ['required_without:template_id', 'nullable', 'date_format:H:i'],
            'break_minutes' => ['required_without:template_id', 'nullable', 'integer', 'min:0', 'max:720'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'days.required' => 'Choisissez au moins un jour.',
            'days.max' => 'Une affectation ne concerne qu\'un seul jour.',
            'starts_at_time.required_without' => 'Choisissez un modèle ou saisissez le début.',
            'ends_at_time.required_without' => 'Choisissez un modèle ou saisissez la fin.',
            'break_minutes.required_without' => 'Saisissez la pause, 0 s\'il n\'y en a pas.',
        ];
    }

    /**
     * @return list<TimeSlot>
     */
    public function slots(): array
    {
        [$start, $end, $break] = $this->times();
        $timezone = app(BusinessContext::class)->business()->timezone;
        $days = $this->validated('days');
        sort($days);

        return array_map(
            fn (string $day) => TimeSlot::onDay(Period::day($day, $timezone), $start, $end, $break, (int) $this->validated('site_id'), $this->shift()?->id),
            $days,
        );
    }

    public function employeeId(): int
    {
        return (int) $this->validated('employee_id');
    }

    private function shift(): ?Shift
    {
        return $this->route('shift');
    }

    /**
     * @return array{string, string, int}
     */
    private function times(): array
    {
        if ($this->validated('template_id')) {
            $this->template ??= ShiftTemplate::findOrFail($this->validated('template_id'));

            return [ClockTime::short($this->template->starts_at_time), ClockTime::short($this->template->ends_at_time), $this->template->break_minutes];
        }

        return [$this->validated('starts_at_time'), $this->validated('ends_at_time'), (int) $this->validated('break_minutes')];
    }
}
