<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Models\Site;
use App\Support\Period;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Portée et période d'un rapport. Une date illisible vaut aujourd'hui ; un site
 * ou un employé inconnu, ou d'une autre entreprise, répond 404.
 */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reports.export');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    public function period(string $timezone): Period
    {
        return Period::of($this->text('periode'), $this->text('date'), $timezone);
    }

    public function site(): ?Site
    {
        return $this->text('site') === null ? null : Site::findOrFail((int) $this->text('site'));
    }

    public function employee(): ?Employee
    {
        return $this->text('employe') === null ? null : Employee::findOrFail((int) $this->text('employe'));
    }

    private function text(string $key): ?string
    {
        $value = $this->query($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
