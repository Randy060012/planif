<?php

namespace App\Http\Requests\Concerns;

use App\Services\SettingsRepository;
use App\Support\PhoneNumber;

trait NormalizesInput
{
    /**
     * Met le téléphone au format international ; un numéro invalide est laissé
     * tel quel et refusé par la règle `phoneRules`.
     */
    protected function normalizePhone(string $field = 'phone'): void
    {
        $raw = $this->input($field);

        if (is_string($raw) && $raw !== '') {
            $settings = app(SettingsRepository::class);
            $this->merge([$field => PhoneNumber::normalize(
                $raw,
                $settings->get(SettingsRepository::PHONE_PREFIX),
                $settings->boolean('phone_strip_leading_zero'),
            ) ?? $raw]);
        }
    }

    /** Accepte la virgule décimale. */
    protected function normalizeDecimals(string ...$fields): void
    {
        foreach ($fields as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => str_replace([',', ' '], ['.', ''], $this->input($field))]);
            }
        }
    }

    /**
     * @return list<string>
     */
    protected function phoneRules(): array
    {
        return ['nullable', 'string', 'regex:/^\+[1-9]\d{6,14}$/'];
    }
}
