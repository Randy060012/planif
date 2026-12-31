<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\Employee;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\Reports\Report;
use App\Services\Reports\ReportExportService;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Le droit `reports.export` est vérifié par ReportRequest.
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly ReportExportService $reports,
    ) {}

    public function index(ReportRequest $request): View
    {
        $report = $this->report($request);

        return view('reports.index', [
            'report' => $report,
            'query' => array_filter([
                'periode' => $report->period->type,
                'date' => $report->period->start->toDateString(),
                'site' => $report->site?->id,
                'employe' => $report->employee?->id,
            ]),
            'sites' => Site::orderBy('name')->pluck('name', 'id'),
            'employees' => Employee::orderBy('last_name')->orderBy('first_name')->get()->mapWithKeys(fn (Employee $employee) => [$employee->id => "{$employee->last_name} {$employee->first_name} ({$employee->matricule})"]),
        ]);
    }

    public function pdf(ReportRequest $request): Response
    {
        return $this->reports->pdf($this->report($request));
    }

    public function excel(ReportRequest $request): BinaryFileResponse
    {
        return $this->reports->excel($this->report($request));
    }

    public function print(ReportRequest $request): View
    {
        return view('reports.print', $this->reports->print($this->report($request)));
    }

    private function report(ReportRequest $request): Report
    {
        return $this->reports->build($request->period($this->context->business()->timezone), $request->site(), $request->employee());
    }
}
