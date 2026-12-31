<?php

namespace App\Exports;

use App\Services\Reports\Report;
use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PlanningExport implements WithMultipleSheets
{
    public function __construct(
        private readonly Report $report,
        private readonly string $generatedAt,
    ) {}

    /**
     * @return list<ReportSheet>
     */
    public function sheets(): array
    {
        return [
            new ReportSheet('Affectations', $this->report, $this->generatedAt, [
                'Date', 'Matricule', 'Nom', 'Prénom', 'Contrat', 'Site de rattachement', "Site d'affectation", 'Mobilité', 'Début', 'Fin', 'Pause (min)', 'Durée (h)', 'Statut', 'Alertes', 'Commentaire',
            ], $this->shifts()),
            new ReportSheet('Récapitulatif', $this->report, $this->generatedAt, array_values(array_filter([
                'Matricule', 'Nom', 'Prénom', 'Contrat', 'Site de rattachement', $this->report->site ? "Heures sur {$this->report->site->name}" : null, 'Heures planifiées', 'Quota (h)', 'Écart (h)', 'Alerte',
            ])), $this->summary()),
        ];
    }

    /**
     * @return list<list<string|int|float|CarbonImmutable>>
     */
    private function shifts(): array
    {
        $lines = [];

        foreach ($this->report->rows as $row) {
            foreach ($this->report->cards($row) as $card) {
                $lines[] = [
                    $card->slot->start,
                    $row->employee->matricule,
                    $row->employee->last_name,
                    $row->employee->first_name,
                    $row->employee->contractType->name,
                    $row->employee->homeSite->name,
                    $card->shift->site->name,
                    $card->isMobile() ? 'Oui' : 'Non',
                    $card->slot->start->format('H:i'),
                    $card->slot->end->format('H:i').($card->slot->endsNextDay() ? ' +1' : ''),
                    $card->shift->break_minutes,
                    round($card->shift->duration_minutes / 60, 2),
                    $card->shift->status->label(),
                    implode(', ', $card->labels()),
                    (string) $card->shift->notes,
                ];
            }
        }

        return $lines;
    }

    /**
     * @return list<list<string|int|float>>
     */
    private function summary(): array
    {
        return $this->report->rows->map(fn ($row) => [
            $row->employee->matricule,
            $row->employee->last_name,
            $row->employee->first_name,
            $row->employee->contractType->name,
            $row->employee->homeSite->name,
            ...($this->report->site ? [round($this->report->siteMinutes($row) / 60, 2)] : []),
            round($row->quota->minutes / 60, 2),
            round($row->quota->quotaMinutes / 60, 2),
            round($row->quota->difference() / 60, 2),
            $row->quota->isOver() ? 'Dépassement' : '',
        ])->all();
    }
}
