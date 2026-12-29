@extends('layouts.app')

@section('title', 'Planning')

@php
    $days = $period->days();
    $anchor = $period->contains(Carbon\CarbonImmutable::parse($today, $period->timezone())) ? $today : $period->start->toDateString();
    $canManage = auth()->user()->can('create', App\Models\Shift::class);
    $alerts = ['Dépassement', 'Conflit', 'Durée', 'Repos', 'Trajet', 'Pause'];
@endphp

@section('content')
    @include('planning.head', ['query' => []])

    @if ($rows->isEmpty())
        <div class="rh-card rh-empty"><p>Aucun employé à planifier. Ajoutez-en un ou importez votre liste.</p></div>
    @else
        <div class="rh-card rh-fill rh-only-large">
            <table class="rh-week" data-table data-recherche="Nom ou matricule" data-memoire="planning-{{ $business->id }}" aria-label="{{ $period->label() }}">
                <thead>
                    <tr>
                        <th scope="col" class="is-person">Employé</th>
                        @foreach ($days as $day)
                            <th scope="col" data-orderable="false" @class(['is-today' => $day->toDateString() === $today])>{{ Str::ucfirst(str_replace('.', '', $day->locale('fr')->isoFormat('ddd D'))) }}{{ $day->toDateString() === $today ? ' · auj.' : '' }}</th>
                        @endforeach
                        <th scope="col" class="is-total">Heures</th>
                        <th data-visible="false" data-filter="Site" data-multiple @if ($siteName) data-initial="{{ $siteName }}" @endif>Site</th>
                        <th data-visible="false" data-filter="Contrat">Contrat</th>
                        <th data-visible="false" data-filter="Alerte" data-multiple data-values="{{ implode('|', $alerts) }}">Alerte</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php($employee = $row->employee)
                        <tr>
                            <th scope="row" class="is-person" data-order="{{ $employee->last_name }} {{ $employee->first_name }}" data-search="{{ $employee->first_name }} {{ $employee->last_name }} {{ $employee->matricule }}"><a href="{{ route('employees.show', $employee) }}">{{ $employee->first_name }} {{ $employee->last_name }}</a><span class="rh-meta">{{ $employee->matricule }} · {{ $employee->contractType->name }}</span></th>
                            @foreach ($days as $day)
                                @php($cards = $row->days[$day->toDateString()] ?? [])
                                <td data-search="" @class(['is-day' => $day->toDateString() === $today])>
                                    <div class="app-cell">
                                        @foreach ($cards as $card)<x-shift-card :card="$card" />@endforeach
                                        @if ($canManage && $employee->status === App\Enums\EmployeeStatus::Active && ! collect($cards)->contains(fn ($card) => ! $card->isCancelled()))
                                            <a class="rh-add" href="{{ route('planning.shifts.create', ['employe' => $employee->id, 'date' => $day->toDateString()]) }}" aria-label="Ajouter une affectation à {{ $employee->first_name }} {{ $employee->last_name }}, {{ $day->locale('fr')->isoFormat('dddd D') }}">+</a>
                                        @endif
                                    </div>
                                </td>
                            @endforeach
                            <td class="is-total" data-order="{{ $row->quota->minutes }}">{{ $row->quota->label() }}@if ($row->overruns)<br><x-badge kind="danger" symbol="■" :title="'Quota dépassé : '.implode(', ', $row->overruns)">Dépassement</x-badge>@if (! $row->quota->isOver())<span class="rh-meta"> {{ implode(', ', $row->overruns) }}</span>@endif @endif</td>
                            <td>|{{ implode('|', $row->siteNames()) }}|</td>
                            <td>{{ $employee->contractType->name }}</td>
                            <td>|{{ implode('|', $row->alertLabels()) }}|</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="rh-card rh-only-small">
            @foreach ($days as $day)
                @php($cards = $rows->flatMap(fn ($row) => collect($row->days[$day->toDateString()] ?? [])->reject->isCancelled())->sortBy(fn ($card) => $card->slot->start->getTimestamp()))
                <details class="rh-day" @if ($day->toDateString() === $anchor) open @endif>
                    <summary>{{ Str::ucfirst($day->locale('fr')->isoFormat('ddd D MMM')) }}<span class="rh-meta">{{ $cards->count() }} affectation{{ $cards->count() > 1 ? 's' : '' }}</span></summary>
                    <ul>
                        @foreach ($cards as $card)
                            <li><span class="rh-label">{{ $card->employee->first_name }} {{ $card->employee->last_name }}</span><x-shift-card :card="$card" with-site /></li>
                        @endforeach
                        @if ($canManage)<li><x-link-button :href="route('planning.shifts.create', ['date' => $day->toDateString()])" icon="plus">Ajouter ce jour</x-link-button></li>@endif
                    </ul>
                </details>
            @endforeach
        </div>
    @endif
@endsection
