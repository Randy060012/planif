@extends('layouts.app')

@section('title', 'Planning du mois')

@php
    use App\Support\Format;
    $anchor = $period->contains(Carbon\CarbonImmutable::parse($today, $period->timezone())) ? $today : $period->start->toDateString();
    $first = $period->start->startOfWeek(Carbon\CarbonImmutable::MONDAY);
    $weekCount = (int) ceil($first->diffInDays($period->end) / 7 - 0.01);
    $dayUrl = fn (string $date) => route('planning.index', [...$query, 'vue' => 'mois', 'date' => $period->start->toDateString(), 'jour' => $date]).'#jour';
@endphp

@section('content')
    @include('planning.head', ['query' => [...$query, 'vue' => 'mois']])

    <form class="rh-card app-pad" method="get" action="{{ route('planning.index') }}" data-autosubmit>
        <input type="hidden" name="vue" value="mois">
        <input type="hidden" name="date" value="{{ $period->start->toDateString() }}">
        <div class="app-filters">
            <x-select name="employe" label="Employé" :options="$employees" :value="$filters['employe']" placeholder="Tous" />
            <x-select name="site" label="Site" :options="$sites" :value="$filters['site']" placeholder="Tous" />
            <x-select name="contrat" label="Contrat" :options="$contracts" :value="$filters['contrat']" placeholder="Tous" />
            <x-select name="statut" label="Statut" :options="['brouillon' => 'Brouillon', 'validee' => 'Validée', 'annulee' => 'Annulée']" :value="$filters['statut']" placeholder="Brouillon et validée" />
            <button type="submit" class="rh-btn rh-btn--secondary" data-nojs>Filtrer</button>
        </div>
    </form>

    <div class="rh-cols rh-fillgrid">
        <section class="rh-card rh-c8 app-month" aria-label="{{ $period->title() }}">
            <table>
                <thead><tr>@foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $name)<th scope="col">{{ $name }}</th>@endforeach</tr></thead>
                <tbody>
                    @for ($week = 0; $week < $weekCount; $week++)
                        <tr>
                            @for ($weekday = 0; $weekday < 7; $weekday++)
                                @php($day = $first->addDays($week * 7 + $weekday))
                                @php($date = $day->toDateString())
                                @if (! $period->contains($day))
                                    <td class="is-out"></td>
                                @else
                                    @php($cards = $days[$date] ?? collect())
                                    <td @class(['is-now' => $date === $today, 'is-selected' => $date === $selected])>
                                        <a href="{{ $dayUrl($date) }}" @if ($date === $selected) aria-current="date" @endif aria-label="{{ $day->locale('fr')->isoFormat('dddd D MMMM') }} : {{ $cards->count() }} affectation{{ $cards->count() > 1 ? 's' : '' }}, {{ Format::hours($cards->sum(fn ($card) => $card->shift->duration_minutes)) }}">
                                            <b>{{ $day->day }}</b>
                                            @if ($cards->isNotEmpty())
                                                <span>{{ $cards->count() }}<i> affect.</i></span>
                                                <span class="rh-meta">{{ Format::hours($cards->sum(fn ($card) => $card->shift->duration_minutes)) }}</span>
                                                @if ($cards->contains(fn ($card) => $card->issues))<em aria-hidden="true">▲</em><span class="rh-sr">avec alertes</span>@endif
                                            @endif
                                        </a>
                                    </td>
                                @endif
                            @endfor
                        </tr>
                    @endfor
                </tbody>
            </table>
        </section>
        <section class="rh-card rh-box rh-c4" id="jour">
            @php($cards = $days[$selected] ?? collect())
            <div class="rh-head">
                <div><h2 class="rh-section">{{ Str::ucfirst(Carbon\CarbonImmutable::parse($selected)->locale('fr')->isoFormat('dddd D MMMM')) }}</h2><span class="rh-meta">{{ $cards->count() }} affectation{{ $cards->count() > 1 ? 's' : '' }}</span></div>
                @can('create', App\Models\Shift::class)<x-link-button :href="route('planning.shifts.create', array_filter(['date' => $selected, 'employe' => $filters['employe']]))" icon="plus">Ajouter</x-link-button>@endcan
            </div>
            <ul class="app-day-list app-spaced">
                @forelse ($cards as $card)
                    <li><span class="rh-label">{{ $card->employee->first_name }} {{ $card->employee->last_name }}</span><x-shift-card :card="$card" with-site /></li>
                @empty
                    <li class="rh-meta">Aucune affectation ce jour.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
