@extends('layouts.app')

@section('title', 'Dupliquer')

@php
    $value = fn (string $key, ?string $default = null) => is_string(request()->query($key)) ? request()->query($key) : $default;
    $scopes = App\Http\Requests\DuplicateRequest::SCOPES;
@endphp

@section('content')
    <x-head title="Dupliquer" subtitle="Les copies sont créées en brouillon. Les affectations annulées ne sont pas copiées.">
        <x-link-button :href="route('planning.index', array_filter(['date' => $value('cible', $value('source'))]))">Retour au planning</x-link-button>
    </x-head>
    <div class="rh-card">
        @unless ($shift)
            <nav class="app-tabs" aria-label="Portée">
                @foreach (['semaine', 'jour'] as $key)<a href="{{ route('planning.duplicate', array_filter(['portee' => $key, 'source' => $value('source')])) }}" @if ($scope === $key) aria-current="page" @endif>{{ $scopes[$key] }}</a>@endforeach
            </nav>
        @endunless
        <form class="app-pad" method="get" action="{{ route('planning.duplicate') }}">
            <input type="hidden" name="portee" value="{{ $scope }}">
            <div class="app-filters">
                @if ($shift)
                    <input type="hidden" name="affectation" value="{{ $shift->id }}">
                    <div class="rh-field"><span class="rh-label">Affectation</span><b>{{ $shift->employee->first_name }} {{ $shift->employee->last_name }}, {{ $shift->starts_at->setTimezone($timezone)->format('d/m H:i') }}, {{ $shift->site->name }}</b></div>
                @elseif ($scope === 'jour')
                    <x-select name="employe" label="Employé" :options="$employees" :value="$value('employe')" placeholder="Choisir" required />
                    <x-field name="source" label="Jour à copier" type="date" :value="$value('source', $today)" required />
                @else
                    <x-select name="site" label="Site" :options="$sites" :value="$value('site')" placeholder="Tous les sites" />
                    <x-field name="source" label="Semaine à copier" type="date" :value="$value('source', $today)" help="Un jour de cette semaine." required />
                @endif
                <x-field name="cible" :label="$scope === 'semaine' ? 'Vers la semaine du' : 'Vers le'" type="date" :value="$value('cible')" required />
                <div class="rh-field"><span class="rh-label" aria-hidden="true">&nbsp;</span><button type="submit" class="rh-btn rh-btn--secondary">Voir ce qui sera copié</button></div>
            </div>
        </form>
    </div>
    @if ($plan)
        <div class="rh-card rh-fill">
            <table class="rh-table" data-table data-recherche="Nom ou site" aria-label="Affectations à copier">
                <thead><tr><th scope="col">Employé</th><th scope="col">Affectation d’origine</th><th scope="col">Copie</th><th scope="col">Horaires</th><th scope="col" data-filter="Site">Site</th></tr></thead>
                <tbody>
                    @foreach ($plan->shifts as $item)
                        @php($slot = App\Services\Planning\TimeSlot::fromShift($item, $timezone))
                        @php($target = $slot->addDays($plan->days))
                        <tr>
                            <th scope="row" data-label="Employé">{{ $item->employee->first_name }} {{ $item->employee->last_name }}</th>
                            <td data-label="Origine" data-order="{{ $slot->start->getTimestamp() }}">{{ $slot->start->locale('fr')->isoFormat('ddd D MMM') }}</td>
                            <td data-label="Copie" data-order="{{ $target->start->getTimestamp() }}">{{ $target->start->locale('fr')->isoFormat('ddd D MMM') }}</td>
                            <td data-label="Horaires">{{ $slot->hours() }}{{ $slot->endsNextDay() ? ' +1' : '' }}</td>
                            <td data-label="Site">{{ $item->site->name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-form class="rh-card rh-actions" :action="route('planning.copy')">
            @foreach (['portee', 'site', 'employe', 'affectation', 'source', 'cible'] as $key)
                @if ($value($key))<input type="hidden" name="{{ $key }}" value="{{ $value($key) }}">@endif
            @endforeach
            <span class="rh-meta">{{ $plan->title }}. Une copie impossible n’est pas créée et apparaît dans le compte rendu.</span>
            @if ($plan->shifts->isEmpty())
                <b>Aucune affectation à copier.</b>
            @else
                <x-button>Copier {{ $plan->shifts->count() }} affectation{{ $plan->shifts->count() > 1 ? 's' : '' }}</x-button>
            @endif
        </x-form>
    @endif
@endsection
