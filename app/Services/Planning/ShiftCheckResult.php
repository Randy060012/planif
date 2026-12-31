<?php

namespace App\Services\Planning;

/**
 * Résultat des contrôles : motifs bloquants et alertes.
 */
final readonly class ShiftCheckResult
{
    /** @var list<ShiftIssue> */
    public array $errors;

    /** @var list<ShiftIssue> */
    public array $alerts;

    /**
     * @param  list<ShiftIssue>  $issues
     */
    public function __construct(array $issues)
    {
        $this->errors = array_values(array_filter($issues, fn (ShiftIssue $issue) => $issue->code->isBlocking()));
        $this->alerts = array_values(array_filter($issues, fn (ShiftIssue $issue) => ! $issue->code->isBlocking()));
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return list<string>
     */
    public function errorMessages(): array
    {
        return array_map(fn (ShiftIssue $issue) => $issue->message, $this->errors);
    }

    /**
     * @return list<string>
     */
    public function alertMessages(): array
    {
        return array_map(fn (ShiftIssue $issue) => $issue->message, $this->alerts);
    }
}
