<?php

namespace App\Http\Requests;

use App\Models\ShiftTemplate;
use App\Support\ClockTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ShiftTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can(...($this->route('shiftTemplate') ? ['update', $this->route('shiftTemplate')] : ['create', ShiftTemplate::class]));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'starts_at_time' => ['required', 'date_format:H:i'],
            'ends_at_time' => ['required', 'date_format:H:i', 'different:starts_at_time'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:720'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isEmpty() && $this->integer('break_minutes') >= ClockTime::span($this->input('starts_at_time'), $this->input('ends_at_time'))) {
                $validator->errors()->add('break_minutes', 'La pause doit être plus courte que le créneau.');
            }
        }];
    }
}
