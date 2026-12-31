<?php

namespace App\Http\Requests;

use App\Enums\ShiftStatus;
use App\Support\Period;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtres du planning. Une valeur inconnue dans l'adresse est ignorée plutôt
 * que refusée : un lien ancien ouvre toujours une page utile.
 */
class PlanningRequest extends FormRequest
{
    private const STATUSES = ['brouillon' => ShiftStatus::Draft, 'validee' => ShiftStatus::Validated, 'annulee' => ShiftStatus::Cancelled];

    public function authorize(): bool
    {
        return $this->user()->can('shifts.view');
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
        return Period::of($this->text('vue'), $this->text('date'), $timezone);
    }

    public function identifier(string $key): ?int
    {
        $value = $this->text($key);

        return $value !== null && ctype_digit($value) ? (int) $value : null;
    }

    public function status(): ?ShiftStatus
    {
        return self::STATUSES[$this->text('statut') ?? ''] ?? null;
    }

    public function text(string $key): ?string
    {
        $value = $this->query($key);

        return is_string($value) && $value !== '' ? mb_substr($value, 0, 30) : null;
    }

    /**
     * Adresse de retour après une saisie : même vue, mêmes filtres.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter(array_combine(
            $keys = ['vue', 'date', 'site', 'employe', 'contrat', 'statut'],
            array_map(fn (string $key) => $this->text($key), $keys),
        ), fn (?string $value) => $value !== null);
    }
}
