<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesInput;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('max_daily_hours', 'min_rest_hours', 'break_threshold_hours');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'timezone' => ['required', 'timezone:all'],
            'phone_prefix' => ['required', 'string', 'regex:/^\+[1-9]\d{0,3}$/'],
            'phone_strip_leading_zero' => ['required', 'boolean'],
            'max_daily_hours' => ['required', 'numeric', 'gt:0', 'max:24', 'decimal:0,2'],
            'min_rest_hours' => ['required', 'numeric', 'min:0', 'max:48', 'decimal:0,2'],
            'travel_min_minutes' => ['required', 'integer', 'min:0', 'max:600'],
            'break_threshold_hours' => ['required', 'numeric', 'min:0', 'max:24', 'decimal:0,2'],
            'min_break_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'quota_overrun_blocking' => ['required', 'boolean'],
            'matricule_format' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z][A-Za-z\-_\/]*\d{1,8}$/'],
            'import_max_size_mb' => ['required', 'integer', 'min:1', 'max:20'],
            'import_max_rows' => ['required', 'integer', 'min:1', 'max:5000'],
            'import_retention_days' => ['required', 'integer', 'min:1', 'max:90'],
            'invitation_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'password_reset_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
        ];
    }
}
