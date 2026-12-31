<?php

namespace App\Services\Import;

use App\Enums\DuplicatePolicy;
use App\Enums\ImportRowStatus;
use App\Models\Employee;

/**
 * Classe les lignes valides : à créer, doublon ou à mettre à jour. Tout est
 * comparé dans l'entreprise active, chargée en une requête.
 */
final class RowClassifier
{
    /** @var array<string, Employee> */
    private array $byMatricule = [];

    /** @var array<string, Employee> */
    private array $byIdentity = [];

    /** @var array<string, true> */
    private array $names = [];

    /** @var array<string, int> clé => première ligne du fichier */
    private array $seen = [];

    public function __construct(private readonly DuplicatePolicy $policy)
    {
        foreach (Employee::orderByDesc('id')->get(['id', 'matricule', 'first_name', 'last_name', 'phone']) as $employee) {
            $name = $this->name($employee->last_name, $employee->first_name);
            $this->byMatricule['m '.ImportText::key($employee->matricule)] = $employee;
            $this->byIdentity["{$name}|{$employee->phone}"] = $employee;
            $this->names[$name] = true;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{status: ImportRowStatus, employee_id: ?int, messages: list<string>}
     */
    public function classify(array $data, int $line): array
    {
        $matricule = $data['matricule'] === null ? null : 'm '.ImportText::key($data['matricule']);
        $name = $this->name($data['last_name'], $data['first_name']);
        $identity = "{$name}|{$data['phone']}";
        // Même matricule ; sans matricule, mêmes nom, prénom et téléphone.
        $key = $matricule ?? "i {$identity}";

        if (isset($this->seen[$key])) {
            return ['status' => ImportRowStatus::Duplicate, 'employee_id' => null, 'messages' => ["Déjà présent à la ligne {$this->seen[$key]} du fichier."]];
        }

        $this->seen[$key] = $line;
        // Une ligne suivante sans matricule reste reconnue comme la même personne.
        $this->seen["i {$identity}"] ??= $line;

        $employee = $matricule !== null ? ($this->byMatricule[$matricule] ?? null) : ($this->byIdentity[$identity] ?? null);

        if ($employee !== null) {
            $messages = [$matricule !== null ? "Matricule déjà utilisé par {$employee->first_name} {$employee->last_name}." : "Déjà enregistré : même nom et même téléphone ({$employee->matricule})."];

            if ($matricule !== null && $this->name($employee->last_name, $employee->first_name) !== $name) {
                $messages[] = 'Le nom est différent : vérifiez avant de mettre à jour.';
            }

            return ['status' => $this->existing(), 'employee_id' => $employee->id, 'messages' => $messages];
        }

        return ['status' => ImportRowStatus::ToCreate, 'employee_id' => null, 'messages' => isset($this->names[$name]) ? ['Un employé du même nom existe déjà.'] : []];
    }

    private function existing(): ImportRowStatus
    {
        return $this->policy === DuplicatePolicy::Update ? ImportRowStatus::ToUpdate : ImportRowStatus::Duplicate;
    }

    private function name(string $last, string $first): string
    {
        return ImportText::key($last).' '.ImportText::key($first);
    }
}
