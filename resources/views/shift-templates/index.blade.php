@extends('layouts.app')

@section('title', 'Modèles de créneaux')

@php
    use App\Support\ClockTime;
    use App\Support\Format;
@endphp

@section('content')
    <x-head title="Modèles de créneaux" subtitle="Appliqués en un clic depuis le planning.">
        @can('create', App\Models\ShiftTemplate::class)
            <x-link-button :href="route('shift-templates.create')" kind="primary" icon="plus" data-modal>Ajouter un modèle</x-link-button>
        @endcan
    </x-head>
    @if ($shiftTemplates->where('is_active', true)->isNotEmpty())
        <section class="rh-card rh-box">
            <h2 class="rh-section">Répartition sur 24 heures</h2>
            <div class="rh-hours app-spaced">
                <span></span><div class="rh-hours__axis" aria-hidden="true"><span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>24:00</span></div>
                @foreach ($shiftTemplates->where('is_active', true) as $shiftTemplate)
                    @php
                        $start = ClockTime::minutes($shiftTemplate->starts_at_time);
                        $end = $start + ClockTime::span($shiftTemplate->starts_at_time, $shiftTemplate->ends_at_time);
                        $label = ClockTime::short($shiftTemplate->starts_at_time).'-'.ClockTime::short($shiftTemplate->ends_at_time);
                    @endphp
                    <span>{{ $shiftTemplate->name }}</span>
                    <div class="rh-hours__line">
                        <b style="left:{{ round($start / 14.4, 3) }}%;width:{{ round((min($end, 1440) - $start) / 14.4, 3) }}%">{{ $label }}</b>
                        @if ($end > 1440)<b style="left:0%;width:{{ round(($end - 1440) / 14.4, 3) }}%" aria-hidden="true">+1 jour</b>@endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    <div class="rh-card rh-fill">
        <table class="rh-table" data-table data-memoire="modeles-{{ app(App\Services\BusinessContext::class)->id() }}" data-recherche="Nom du modèle">
            <thead><tr><th scope="col">Nom</th><th scope="col">Début</th><th scope="col">Fin</th><th scope="col" class="is-num">Pause</th><th scope="col" class="is-num">Durée</th><th scope="col" data-filter="Statut">Statut</th><th scope="col" data-orderable="false" class="is-num"><span class="rh-sr">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($shiftTemplates as $shiftTemplate)
                    @php
                        $span = ClockTime::span($shiftTemplate->starts_at_time, $shiftTemplate->ends_at_time);
                        $isNight = ClockTime::minutes($shiftTemplate->starts_at_time) + $span > 1440;
                    @endphp
                    <tr>
                        <th scope="row" data-label="Nom">{{ $shiftTemplate->name }}</th>
                        <td data-label="Début">{{ ClockTime::short($shiftTemplate->starts_at_time) }}</td>
                        <td data-label="Fin">{{ ClockTime::short($shiftTemplate->ends_at_time) }}{{ $isNight ? ' +1 jour' : '' }}</td>
                        <td data-label="Pause" class="is-num" data-order="{{ $shiftTemplate->break_minutes }}">{{ $shiftTemplate->break_minutes }} min</td>
                        <td data-label="Durée" class="is-num" data-order="{{ $span - $shiftTemplate->break_minutes }}">{{ Format::duration($span - $shiftTemplate->break_minutes) }}</td>
                        <td data-label="Statut" data-search="{{ $shiftTemplate->is_active ? 'Actif' : 'Inactif' }}"><x-active-badge :active="$shiftTemplate->is_active" /></td>
                        <td class="is-num">@can('update', $shiftTemplate)<a class="rh-link" data-modal href="{{ route('shift-templates.edit', $shiftTemplate) }}">Modifier<span class="rh-sr"> {{ $shiftTemplate->name }}</span></a>@endcan</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
