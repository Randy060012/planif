<?php

namespace App\Http\Controllers;

use App\Enums\ShiftStatus;
use App\Http\Requests\DuplicateRequest;
use App\Http\Requests\PlanningRequest;
use App\Models\ContractType;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\Planning\PlanningBoard;
use App\Services\Planning\PlanningService;
use App\Services\Planning\ShiftCard;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PlanningController extends Controller
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly PlanningBoard $board,
    ) {}

    public function index(PlanningRequest $request): View
    {
        $period = $request->period($this->context->business()->timezone);
        $request->session()->put('planning_return', ['business' => $this->context->id(), 'query' => $request->toQuery()]);

        return $period->isWeek() ? $this->week($request, $period) : $this->month($request, $period);
    }

    /** Résumé avant copie : « N affectations seront copiées ». */
    public function duplicate(Request $request): View
    {
        Gate::authorize('create', Shift::class);

        // Paramètres complets : on montre ce qui sera copié. Sinon, le formulaire seul.
        $plan = $request->has('cible') ? app(DuplicateRequest::class)->plan() : null;
        $timezone = $this->context->business()->timezone;
        $scope = is_string($request->query('portee')) && isset(DuplicateRequest::SCOPES[$request->query('portee')]) ? $request->query('portee') : 'semaine';

        return view('planning.duplicate', [
            'plan' => $plan,
            'scope' => $scope,
            'timezone' => $timezone,
            'shift' => $scope === 'affectation' && ctype_digit((string) $request->query('affectation')) ? Shift::with(['employee', 'site'])->findOrFail((int) $request->query('affectation')) : null,
            'sites' => Site::orderBy('name')->pluck('name', 'id'),
            'employees' => $this->employeeOptions(),
            'today' => Period::day(null, $timezone)->toDateString(),
        ]);
    }

    public function copy(DuplicateRequest $request, PlanningService $planning): RedirectResponse
    {
        $plan = $request->plan();
        $report = $planning->copy($plan->shifts, $plan->days, $request->user());

        return redirect()
            ->route('planning.index', ['date' => $request->validated('cible')])
            ->with('report', ['title' => $report->summary('copiée'), 'lines' => $report->lines(), 'refused' => $report->refusals !== []]);
    }

    private function week(PlanningRequest $request, Period $period): View
    {
        $site = $request->identifier('site');

        return view('planning.week', [
            'period' => $period,
            'rows' => $this->board->rows($period),
            'today' => Period::day(null, $period->timezone())->toDateString(),
            'siteName' => $site ? Site::find($site)?->name : null,
            'business' => $this->context->business(),
        ]);
    }

    private function month(PlanningRequest $request, Period $period): View
    {
        [$site, $employee, $contract, $status] = [$request->identifier('site'), $request->identifier('employe'), $request->identifier('contrat'), $request->status()];

        $rows = $this->board->rows($period, fn ($employees) => $employees
            ->when($employee, fn ($query) => $query->whereKey($employee))
            ->when($contract, fn ($query) => $query->where('contract_type_id', $contract)));

        $days = $rows->flatMap->cards()
            ->filter(fn (ShiftCard $card) => ($site === null || $card->shift->site_id === $site)
                && ($status === null ? $card->shift->status !== ShiftStatus::Cancelled : $card->shift->status === $status))
            ->sortBy(fn (ShiftCard $card) => $card->slot->start->getTimestamp())
            ->groupBy(fn (ShiftCard $card) => $card->slot->day());

        $today = Period::day(null, $period->timezone());
        $selected = Period::day($request->text('jour'), $period->timezone());

        return view('planning.month', [
            'period' => $period,
            'days' => $days,
            'today' => $today->toDateString(),
            'selected' => ($period->contains($selected) ? $selected : $period->start)->toDateString(),
            'query' => array_diff_key($request->toQuery(), ['jour' => true]),
            'filters' => ['site' => $site, 'employe' => $employee, 'contrat' => $contract, 'statut' => $request->text('statut')],
            'sites' => Site::orderBy('name')->pluck('name', 'id'),
            'contracts' => ContractType::orderBy('name')->pluck('name', 'id'),
            'employees' => $this->employeeOptions(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function employeeOptions(): array
    {
        return Employee::orderBy('last_name')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'matricule'])
            ->mapWithKeys(fn (Employee $employee) => [$employee->id => "{$employee->last_name} {$employee->first_name} ({$employee->matricule})"])
            ->all();
    }
}
