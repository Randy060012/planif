@extends('layouts.app')

@section('title', 'Tableau de bord')

@php
    use App\Support\Format;
    $max = max(1, (int) ceil(max($days) / 60 / 3)) * 180;
    $todo = 6;
    $planningUrl = route('planning.index', ['date' => $week->start->toDateString()]);
@endphp

@section('content')
    <x-head :title="'Bonjour, '.Str::before(auth()->user()->name, ' ')" :subtitle="$business->name.'. '.$week->label()">
        <a class="rh-round" href="{{ route('dashboard', ['date' => $week->previous()->start->toDateString()]) }}" aria-label="Semaine précédente"><x-icon name="chevron-left" /></a>
        <x-link-button :href="route('dashboard')">Aujourd’hui</x-link-button>
        <a class="rh-round" href="{{ route('dashboard', ['date' => $week->next()->start->toDateString()]) }}" aria-label="Semaine suivante"><x-icon name="chevron-right" /></a>
    </x-head>

    @unless ($business->is_active)
        <div class="rh-alert rh-alert--warning" role="status"><span aria-hidden="true">▲</span><div>Cette entreprise est désactivée : ses données restent consultables, mais aucune affectation ne peut être ajoutée.</div></div>
    @endunless

    @if ($businesses->count() > 1)
        <x-business-cards :businesses="$businesses" :current="$business" :figures="$figures" />
    @endif

    @if ($needsSetup)
        <section class="rh-card rh-box">
            <h2 class="rh-section">Pour démarrer</h2>
            <ul class="rh-list">
                @can('settings.manage')<li><span>1. Vérifier les paramètres de l’entreprise</span><a class="rh-link" href="{{ route('settings.edit') }}">Paramètres</a></li>@endcan
                @can('sites.manage')<li><span>2. Créer un site</span><a class="rh-link" href="{{ route('sites.create') }}">Ajouter un site</a></li>@endcan
                @can('employees.manage')<li><span>3. Ajouter ou importer des employés</span><span class="rh-row"><a class="rh-link" href="{{ route('employees.create') }}">Ajouter</a>@if (Route::has('imports.create'))<a class="rh-link" href="{{ route('imports.create') }}">Importer</a>@endif</span></li>@else<li><span class="rh-meta">Un responsable doit d’abord créer les sites et les employés.</span></li>@endcan
            </ul>
        </section>
    @endif

    <div class="rh-kpis">
        <a href="{{ route('reports.index', ['date' => $week->start->toDateString()]) }}" class="rh-card rh-kpi rh-kpi--accent">Heures planifiées<span class="rh-round rh-round--soft"><x-icon name="arrow-up-right" /></span><div><strong>{{ Format::hours($minutes) }}</strong><span class="rh-meta">{{ $week->title() }}</span></div></a>
        <a href="{{ route('employees.index') }}" class="rh-card rh-kpi">Employés actifs<span class="rh-round rh-round--soft"><x-icon name="arrow-up-right" /></span><div><strong>{{ $employees }}</strong></div></a>
        <a href="{{ route('sites.index') }}" class="rh-card rh-kpi">Sites actifs<span class="rh-round rh-round--soft"><x-icon name="arrow-up-right" /></span><div><strong>{{ $sites }}</strong></div></a>
        <a href="{{ $planningUrl }}" class="rh-card rh-kpi">Conflits et dépassements<span class="rh-round rh-round--soft"><x-icon name="arrow-up-right" /></span><div><strong>{{ $problems }}</strong>@if ($problems > 0)<x-badge kind="danger" symbol="■">À traiter</x-badge>@endif</div></a>
    </div>

    <div class="rh-cols rh-fillgrid">
        <section class="rh-card rh-box rh-c7">
            <div class="rh-head"><h2 class="rh-section">Heures par jour</h2><a href="{{ route('reports.index', ['date' => $week->start->toDateString()]) }}" class="rh-round rh-round--dark" aria-label="Ouvrir : Rapports"><x-icon name="arrow-up-right" /></a></div>
            <div class="rh-chart">
                <div class="rh-chart__grid" aria-hidden="true">@foreach ([3, 2, 1, 0] as $step)<span><i>{{ Format::hours($max * $step / 3) }}</i></span>@endforeach</div>
                <ul class="rh-chart__bars">
                    @foreach ($days as $date => $value)
                        <li tabindex="0" style="--h:{{ round($value / $max * 100, 1) }}%"><b style="height:var(--h)"></b><q>{{ Format::hours($value) }}</q><em>{{ Str::ucfirst(rtrim(Carbon\CarbonImmutable::parse($date)->locale('fr')->isoFormat('ddd'), '.')) }}</em></li>
                    @endforeach
                </ul>
            </div>
        </section>
        <div class="rh-c5 rh-stack">
            <section class="rh-card rh-box">
                <div class="rh-head"><h2 class="rh-section">À traiter</h2><a href="{{ $planningUrl }}" class="rh-round rh-round--dark" aria-label="Ouvrir : Planning"><x-icon name="arrow-up-right" /></a></div>
                <ul class="rh-list">
                    @foreach ($conflicts->take($todo) as $card)
                        <li><span><b><a href="{{ route('planning.shifts.show', $card->shift) }}">{{ $card->employee->first_name }} {{ $card->employee->last_name }}</a></b> <span class="rh-meta">{{ $card->shift->site->name }}</span></span><span class="rh-row rh-num">{{ $card->slot->dayLabel() }}, {{ $card->slot->hours() }}<x-issue-badges :issues="$card->issues" /></span></li>
                    @endforeach
                    @foreach ($overruns->take(max(0, $todo - $conflicts->count())) as $row)
                        <li><span><b><a href="{{ route('employees.show', $row->employee) }}">{{ $row->employee->first_name }} {{ $row->employee->last_name }}</a></b> <span class="rh-meta">{{ $row->employee->homeSite->name }}</span></span><span class="rh-row rh-num">{{ $row->quota->isOver() ? $row->quota->label() : implode(', ', $row->overruns) }}<x-badge kind="danger" symbol="■">Dépassement</x-badge></span></li>
                    @endforeach
                    @if ($problems > $todo)<li><a class="rh-link" href="{{ $planningUrl }}">Voir les {{ $problems }} dans le planning</a></li>@endif
                    @if ($warnings->isNotEmpty())<li><span>Alertes de temps de travail</span><span class="rh-row rh-num">{{ $warnings->count() }}<x-badge kind="warning" symbol="▲">{{ $warnings->flatMap->labels()->unique()->join(', ') }}</x-badge></span></li>@endif
                    @if ($drafts > 0)<li><span>Affectations à valider</span><span class="rh-row rh-num">{{ $drafts }}<x-badge kind="draft" symbol="○">Brouillon</x-badge></span></li>@endif
                    @if ($problems + $drafts + $warnings->count() === 0)<li><span class="rh-meta">Rien à traiter cette semaine.</span></li>@endif
                </ul>
            </section>
            <section class="rh-card rh-box">
                <div class="rh-head"><h2 class="rh-section">Planning du jour</h2><a href="{{ route('planning.index', ['vue' => 'mois', 'date' => $todayDate, 'jour' => $todayDate]) }}" class="rh-round rh-round--dark" aria-label="Ouvrir : Planning du jour"><x-icon name="arrow-up-right" /></a></div>
                <ul class="rh-list">
                    @forelse ($today as $line)
                        <li><b>{{ $line['site']->name }}</b><span class="rh-num">{{ $line['detail'] }}</span><span class="rh-meta">{{ $line['people'] }} personne{{ $line['people'] > 1 ? 's' : '' }}</span></li>
                    @empty
                        <li><span class="rh-meta">Personne n’est prévu aujourd’hui.</span></li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endsection
