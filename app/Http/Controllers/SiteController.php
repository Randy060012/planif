<?php

namespace App\Http\Controllers;

use App\Enums\EmployeeStatus;
use App\Http\Requests\SiteRequest;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\Reports\ActivityService;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function __construct(private readonly BusinessContext $context) {}

    public function index(ActivityService $activity): View
    {
        Gate::authorize('viewAny', Site::class);

        $week = Period::week(null, $this->context->business()->timezone);

        return view('sites.index', [
            'sites' => Site::withCount(['employees' => fn ($employees) => $employees->where('status', EmployeeStatus::Active)])->orderBy('name')->get(),
            'minutes' => $activity->minutesBySite($week),
            'week' => $week,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Site::class);

        return view('sites.form', ['site' => new Site(['is_active' => true])]);
    }

    public function store(SiteRequest $request): RedirectResponse
    {
        $site = $this->context->business()->sites()->create($request->validated());

        return redirect()->route('sites.show', $site)->with('status', 'Site ajouté.');
    }

    public function show(Site $site, ActivityService $activity): View
    {
        Gate::authorize('view', $site);

        $week = Period::week(null, $this->context->business()->timezone);

        return view('sites.show', [
            'site' => $site,
            'employees' => $site->employees()->with('contractType')->orderBy('last_name')->orderBy('first_name')->get(),
            'week' => $week,
            'days' => $activity->peopleByDay($week, $site),
        ]);
    }

    public function edit(Site $site): View
    {
        Gate::authorize('update', $site);

        return view('sites.form', ['site' => $site]);
    }

    public function update(SiteRequest $request, Site $site): RedirectResponse
    {
        $site->update($request->validated());

        return redirect()->route('sites.show', $site)->with('status', 'Site enregistré.');
    }
}
