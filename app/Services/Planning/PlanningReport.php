<?php

namespace App\Services\Planning;

use App\Models\Shift;

/**
 * Compte rendu d'une création en série : rien n'est ignoré en silence.
 */
final class PlanningReport
{
    /** @var list<Shift> */
    public array $created = [];

    /** @var list<string> */
    public array $alerts = [];

    /** @var list<string> */
    public array $refusals = [];

    /** Une phrase, « 4 affectations créées, 1 refusée. » */
    public function summary(string $verb = 'créée'): string
    {
        $count = count($this->created);
        $parts = [$count.' affectation'.($count > 1 ? 's ' : ' ').$verb.($count > 1 ? 's' : '')];

        if ($this->refusals !== []) {
            $parts[] = count($this->refusals).' refusée'.(count($this->refusals) > 1 ? 's' : '');
        }

        return implode(', ', $parts).'.';
    }

    /**
     * @return list<string>
     */
    public function lines(): array
    {
        return [
            ...array_map(fn (string $line) => "Refusée. {$line}", $this->refusals),
            ...array_map(fn (string $line) => "Alerte. {$line}", $this->alerts),
        ];
    }
}
