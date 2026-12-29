<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Rules\InActiveBusiness;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saisie en cours : tout est facultatif, seul le format est vérifié.
 */
class ShiftPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('shifts.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'shift' => ['nullable', new InActiveBusiness(Shift::class)],
            'employee_id' => ['nullable', new InActiveBusiness(Employee::class)],
            'site_id' => ['nullable', new InActiveBusiness(Site::class)],
            'week' => ['nullable', 'date_format:Y-m-d'],
            'days' => ['nullable', 'array', 'max:7'],
            'days.*' => ['date_format:Y-m-d'],
            'starts_at_time' => ['nullable', 'date_format:H:i'],
            'ends_at_time' => ['nullable', 'date_format:H:i'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
        ];
    }
}
