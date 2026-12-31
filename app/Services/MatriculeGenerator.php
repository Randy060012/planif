<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Employee;

/**
 * Numérote les employés d'après le format de l'entreprise (« EMP-0001 »).
 * À appeler dans une transaction : la ligne de l'entreprise est verrouillée
 * pour que deux créations simultanées ne prennent pas le même numéro.
 */
class MatriculeGenerator
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly SettingsRepository $settings,
    ) {}

    public function next(): string
    {
        return $this->take(1)[0];
    }

    /**
     * @return list<string>
     */
    public function take(int $count): array
    {
        Business::whereKey($this->context->id())->lockForUpdate()->first();

        preg_match('/^(.*?)(\d+)$/', $this->settings->get('matricule_format'), $format);
        [, $prefix, $digits] = $format;
        $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';

        $last = Employee::where('matricule', 'like', addcslashes($prefix, '%_\\').'%')
            ->pluck('matricule')
            ->map(fn (string $matricule) => preg_match($pattern, $matricule, $match) ? (int) $match[1] : 0)
            ->max() ?? 0;

        return array_map(
            fn (int $offset) => $prefix.str_pad((string) ($last + $offset), strlen($digits), '0', STR_PAD_LEFT),
            range(1, $count),
        );
    }
}
