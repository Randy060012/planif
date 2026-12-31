@extends('layouts.app')

@section('title', 'Rapports')

@php
    use App\Support\Format;
    $period = $report->period;
@endphp

@section('content')
    <x-head title="Rapports" :subtitle="$report->scope().', '.$period->label().'. Les affectations annulées ne sont pas comptées.'">
        <a class="rh-round" href="{{ route('reports.index', [...$query, 'date' => $period->previous()->start->toDateString()]) }}" aria-label="Période précédente"><x-icon name="chevron-left" /></a>
        <x-link-button :href="route('reports.index', array_diff_key($query, ['date' => 1]))">Aujourd’hui</x-link-button>
        <a class="rh-round" href="{{ route('reports.index', [...$query, 'date' => $period->next()->start->toDateString()]) }}" aria-label="Période suivante"><x-icon name="chevron-right" /></a>
        <x-link-button :href="route('reports.print', $query)" icon="printer" target="_blank" rel="noopener">Imprimer</x-link-button>
        <x-link-button :href="route('reports.excel', $query)" icon="download">Export Excel</x-link-button>
        <x-link-button :href="route('reports.pdf', $query)" kind="primary" icon="download">Export PDF</x-link-button>
    </x-head>
    <form class="rh-card app-pad" method="get" action="{{ route('reports.index') }}" data-autosubmit>
        <div class="app-filters">
            <x-select name="periode" label="Période" :options="['semaine' => 'Semaine', 'mois' => 'Mois']" :value="$period->type" />
            <x-field name="date" label="Date" type="date" :value="$period->start->toDateString()" />
            <x-select name="site" label="Site" :options="$sites" :value="$report->site?->id" placeholder="Toute l’entreprise" />
            <x-select name="employe" label="Employé" :options="$employees" :value="$report->employee?->id" placeholder="Tous" />
            <button type="submit" class="rh-btn rh-btn--secondary" data-nojs>Afficher</button>
        </div>
    </form>
    <div class="rh-card rh-fill">
        <table class="rh-table" data-table data-recherche="Nom ou matricule" aria-label="Récapitulatif des heures">
            <thead>
                <tr>
                    <th scope="col">Nom</th><th scope="col">Matricule</th><th scope="col" data-filter="Site">Site de rattachement</th><th scope="col" data-filter="Contrat">Contrat</th>
                    @if ($report->site)<th scope="col" class="is-num">Heures sur {{ $report->site->name }}</th>@endif
                    <th scope="col" class="is-num">Heures planifiées</th><th scope="col" class="is-num">Quota</th><th scope="col" class="is-num">Écart</th><th scope="col" data-filter="Alerte">Alerte</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report->rows as $row)
                    <tr>
                        <th scope="row" data-label="Nom" data-order="{{ $row->employee->last_name }} {{ $row->employee->first_name }}"><a href="{{ route('employees.show', $row->employee) }}">{{ $row->employee->first_name }} {{ $row->employee->last_name }}</a></th>
                        <td data-label="Matricule">{{ $row->employee->matricule }}</td>
                        <td data-label="Site">{{ $row->employee->homeSite->name }}</td>
                        <td data-label="Contrat">{{ $row->employee->contractType->name }}</td>
                        @if ($report->site)<td data-label="Heures sur le site" class="is-num" data-order="{{ $report->siteMinutes($row) }}">{{ Format::hours($report->siteMinutes($row)) }}</td>@endif
                        <td data-label="Heures planifiées" class="is-num" data-order="{{ $row->quota->minutes }}">{{ Format::hours($row->quota->minutes) }}</td>
                        <td data-label="Quota" class="is-num" data-order="{{ $row->quota->quotaMinutes }}">{{ Format::hours($row->quota->quotaMinutes) }}</td>
                        <td data-label="Écart" class="is-num" data-order="{{ $row->quota->difference() }}">{{ Format::difference($row->quota->difference()) }}</td>
                        <td data-label="Alerte" data-search="{{ $row->quota->isOver() ? 'Dépassement' : '' }}">@if ($row->quota->isOver())<x-badge kind="danger" symbol="■">Dépassement</x-badge>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
