{{-- En-tête commun aux vues semaine et mois. --}}
<x-head title="Planning" :subtitle="$period->label()">
    <a class="rh-round" href="{{ route('planning.index', [...$query, 'date' => $period->previous()->start->toDateString()]) }}" aria-label="Période précédente"><x-icon name="chevron-left" /></a>
    <x-link-button :href="route('planning.index', array_diff_key($query, ['date' => 1]))">Aujourd’hui</x-link-button>
    <a class="rh-round" href="{{ route('planning.index', [...$query, 'date' => $period->next()->start->toDateString()]) }}" aria-label="Période suivante"><x-icon name="chevron-right" /></a>
    <nav class="app-toggle" aria-label="Vue">
        <a href="{{ route('planning.index', ['date' => $anchor]) }}" @if ($period->isWeek()) aria-current="page" @endif>Semaine</a>
        <a href="{{ route('planning.index', ['vue' => 'mois', 'date' => $anchor]) }}" @if (! $period->isWeek()) aria-current="page" @endif>Mois</a>
    </nav>
    @can('create', App\Models\Shift::class)
        <details class="app-dropdown" data-dropdown>
            <summary class="rh-btn rh-btn--secondary">Copier<x-icon name="chevron-down" /></summary>
            <ul class="rh-card rh-menu app-menu-right">
                @if ($period->isWeek())
                    <li><a href="{{ route('planning.duplicate', ['portee' => 'semaine', 'source' => $period->previous()->start->toDateString(), 'cible' => $period->start->toDateString()]) }}">Copier la semaine précédente<br><span class="rh-meta">Vers la semaine affichée, tous les sites</span></a></li>
                @endif
                <li><a href="{{ route('planning.duplicate', ['portee' => 'semaine', 'source' => $anchor]) }}">Dupliquer une semaine<br><span class="rh-meta">Un site ou tous les sites</span></a></li>
                <li><a href="{{ route('planning.duplicate', ['portee' => 'jour', 'source' => $anchor]) }}">Dupliquer une journée<br><span class="rh-meta">Un seul employé</span></a></li>
            </ul>
        </details>
        <x-link-button :href="route('planning.shifts.create', ['date' => $anchor])" kind="primary" icon="plus">Nouvelle affectation</x-link-button>
    @endcan
</x-head>
