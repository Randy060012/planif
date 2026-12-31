<?php

namespace App\Services\Reports;

use App\Exports\PlanningExport;
use App\Models\Employee;
use App\Models\Site;
use App\Services\AuditLogService;
use App\Services\BusinessContext;
use App\Services\Planning\PlanningBoard;
use App\Services\Planning\PlanningRow;
use App\Services\Planning\ShiftCard;
use App\Support\Period;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportService
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly PlanningBoard $board,
        private readonly AuditLogService $audit,
    ) {}

    public function build(Period $period, ?Site $site, ?Employee $employee): Report
    {
        $rows = $this->board
            ->rows($period, $employee ? fn ($employees) => $employees->whereKey($employee->id) : null)
            // Par site : ses employés rattachés et ceux qui y viennent en mobilité.
            ->when($site !== null, fn ($rows) => $rows->filter(fn (PlanningRow $row) => $row->employee->home_site_id === $site->id
                || collect($row->activeCards())->contains(fn (ShiftCard $card) => $card->shift->site_id === $site->id)))
            ->values();

        return new Report($this->context->business(), $period, $rows, $site, $employee);
    }

    public function pdf(Report $report): Response
    {
        $this->log($report, 'PDF');

        return Pdf::loadView('reports.pdf', ['report' => $report, 'generatedAt' => $this->now()])
            ->setPaper('a4', $report->employee ? 'portrait' : 'landscape')
            ->download($report->filename('pdf'));
    }

    public function excel(Report $report): BinaryFileResponse
    {
        $this->log($report, 'Excel');

        return Excel::download(new PlanningExport($report, $this->now()), $report->filename('xlsx'));
    }

    /**
     * @return array<string, mixed> données de la page d'impression
     */
    public function print(Report $report): array
    {
        $this->log($report, 'Impression');

        return ['report' => $report, 'generatedAt' => $this->now()];
    }

    private function log(Report $report, string $format): void
    {
        $this->audit->log('exported', $report->business, new: [
            'format' => $format,
            'scope' => $report->scope(),
            'period' => $report->period->label(),
        ], business: $report->business);
    }

    private function now(): string
    {
        return now($this->context->business()->timezone)->format('d/m/Y à H:i');
    }
}
