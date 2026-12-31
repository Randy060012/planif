<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Exceptions\ShiftRejected;
use App\Http\Requests\PlanningRequest;
use App\Http\Requests\ShiftPreviewRequest;
use App\Http\Requests\ShiftRequest;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftTemplate;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\Planning\PlanningBoard;
use App\Services\Planning\PlanningService;
use App\Services\Planning\ShiftPreview;
use App\Services\Planning\TimeSlot;
use App\Support\ClockTime;
use App\Support\Period;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly PlanningService $planning,
        private readonly ShiftPreview $preview,
    ) {}

    /** L'employé et la date d'une case vide arrivent dans l'adresse. */
    public function create(PlanningRequest $request): View
    {
        Gate::authorize('create', Shift::class);

        $timezone = $this->context->business()->timezone;
        $date = Period::day($request->text('date'), $timezone)->toDateString();
        $employee = $request->identifier('employe') ? Employee::findOrFail($request->identifier('employe')) : null;

        return $this->form($request, new Shift, [
            'employee_id' => $employee?->id,
            'site_id' => $employee->home_site_id ?? null,
            'week' => $date,
            'days' => $request->text('date') === null ? [] : [$date],
            'template_id' => null,
            'starts_at_time' => null,
            'ends_at_time' => null,
            'break_minutes' => 0,
            'notes' => null,
        ]);
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        $employee = Employee::findOrFail($request->employeeId());
        $slots = $request->slots();

        if (count($slots) === 1) {
            return $this->guarded(function () use ($request, $employee, $slots): RedirectResponse {
                [, $result] = $this->planning->create($employee->id, $slots[0], $request->validated('notes'), $request->user());

                return $this->saved($slots[0]->day(), $result->alertMessages());
            });
        }

        $report = $this->planning->createMany($employee, $slots, $request->validated('notes'), $request->user());

        if ($report->created === []) {
            return back()->withInput()->withErrors(['planning' => $report->refusals]);
        }

        return $this->backToPlanning($slots[0]->day())
            ->with('report', ['title' => $report->summary(), 'lines' => $report->lines(), 'refused' => $report->refusals !== []]);
    }

    public function show(PlanningRequest $request, Shift $shift, PlanningBoard $board): View
    {
        Gate::authorize('view', $shift);

        $card = $board->card($shift, $this->context->business()->timezone);
        $shift->load(['creator', 'validator', 'canceller']);

        if ($card->isCancelled() || $request->user()->cannot('update', $shift)) {
            return view('planning.shift', ['card' => $card, 'shift' => $shift, 'back' => $this->returnUrl()]);
        }

        return $this->form($request, $shift, [
            'employee_id' => $shift->employee_id,
            'site_id' => $shift->site_id,
            'week' => $card->slot->day(),
            'days' => [$card->slot->day()],
            'template_id' => null,
            'starts_at_time' => $card->slot->start->format('H:i'),
            'ends_at_time' => $card->slot->end->format('H:i'),
            'break_minutes' => $shift->break_minutes,
            'notes' => $shift->notes,
        ], ['card' => $card]);
    }

    public function update(ShiftRequest $request, Shift $shift): RedirectResponse
    {
        return $this->guarded(function () use ($request, $shift): RedirectResponse {
            $slot = $request->slots()[0];
            $result = $this->planning->update($shift, $request->employeeId(), $slot, $request->validated('notes'));

            return $this->saved($slot->day(), $result->alertMessages());
        });
    }

    public function validateShift(Request $request, Shift $shift): RedirectResponse
    {
        Gate::authorize('validate', $shift);

        return $this->guarded(function () use ($request, $shift): RedirectResponse {
            $this->planning->validate($shift, $request->user());

            return $this->backToPlanning($this->day($shift))->with('status', 'Affectation validée.');
        });
    }

    public function revert(Shift $shift): RedirectResponse
    {
        Gate::authorize('revertToDraft', $shift);
        $this->planning->revertToDraft($shift);

        return redirect()->route('planning.shifts.show', $shift)->with('status', 'Affectation repassée en brouillon.');
    }

    public function cancel(Request $request, Shift $shift): RedirectResponse
    {
        Gate::authorize('cancel', $shift);
        $this->planning->cancel($shift, $request->user());

        return $this->backToPlanning($this->day($shift))->with('status', 'Affectation annulée.');
    }

    /** Fragment HTML mis à jour pendant la saisie. */
    public function preview(ShiftPreviewRequest $request): View
    {
        return view('planning.preview', $this->preview->build($request->validated()));
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, mixed>  $extra
     */
    private function form(Request $request, Shift $shift, array $values, array $extra = []): View
    {
        // Après un refus, la saisie revient telle quelle, aperçu compris.
        $values = [...$values, ...array_intersect_key($request->session()->getOldInput(), $values)];
        $timezone = $this->context->business()->timezone;
        $week = Period::week(is_string($values['week']) ? $values['week'] : null, $timezone);
        $values['days'] = array_filter((array) $values['days'], 'is_string');
        $weeks = [];

        for ($i = -4; $i <= 12; $i++) {
            $option = Period::week($week->start->addWeeks($i), $timezone);
            $weeks[$option->start->toDateString()] = $option->label();
        }

        $input = validator([...$values, 'week' => $week->start->toDateString(), 'shift' => $shift->id], (new ShiftPreviewRequest)->rules())->valid();

        return view('planning.form', [
            'shift' => $shift,
            'values' => $values,
            'week' => $week,
            'weeks' => $weeks,
            'employees' => Employee::where(fn ($query) => $query->where('status', EmployeeStatus::Active)->orWhere('id', $values['employee_id']))->orderBy('last_name')->orderBy('first_name')->get(),
            'sites' => Site::where(fn ($query) => $query->where('is_active', true)->orWhere('id', $shift->site_id))->orderBy('name')->pluck('name', 'id'),
            'templates' => ShiftTemplate::where('is_active', true)->orderBy('starts_at_time')->get()->map(fn (ShiftTemplate $template) => [
                'id' => $template->id,
                'name' => $template->name,
                'start' => ClockTime::short($template->starts_at_time),
                'end' => ClockTime::short($template->ends_at_time),
                'break' => $template->break_minutes,
            ]),
            'preview' => $this->preview->build($input),
            'back' => $this->returnUrl(),
            'card' => null,
            ...$extra,
        ]);
    }

    /**
     * @param  Closure(): RedirectResponse  $action
     */
    private function guarded(Closure $action): RedirectResponse
    {
        try {
            return $action();
        } catch (ShiftRejected $rejected) {
            return back()->withInput()->withErrors(['planning' => $rejected->result->errorMessages()]);
        }
    }

    /**
     * @param  list<string>  $alerts
     */
    private function saved(string $day, array $alerts): RedirectResponse
    {
        $response = $this->backToPlanning($day);

        return $alerts === []
            ? $response->with('status', 'Affectation enregistrée.')
            : $response->with('report', ['title' => 'Affectation enregistrée avec '.count($alerts).' alerte'.(count($alerts) > 1 ? 's' : '').'.', 'lines' => $alerts, 'refused' => false]);
    }

    private function backToPlanning(string $day): RedirectResponse
    {
        return redirect()->to($this->returnUrl($day));
    }

    /** Dernière vue du planning, sur la période de l'affectation. */
    private function returnUrl(?string $day = null): string
    {
        $return = session('planning_return');
        $query = is_array($return) && $return['business'] === $this->context->id() ? $return['query'] : [];

        return route('planning.index', $day === null ? $query : [...$query, 'date' => $day]);
    }

    private function day(Shift $shift): string
    {
        return TimeSlot::fromShift($shift, $this->context->business()->timezone)->day();
    }
}
