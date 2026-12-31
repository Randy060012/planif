@extends('layouts.app')

@section('title', 'Affectation')

@section('content')
    <x-head :title="'Affectation du '.$card->slot->start->locale('fr')->isoFormat('dddd D MMMM YYYY')" :subtitle="$card->employee->first_name.' '.$card->employee->last_name">
        <x-link-button :href="$back">Retour au planning</x-link-button>
    </x-head>
    <section class="rh-card rh-box rh-fill">
        <h2 class="rh-section">Détail</h2>
        <ul class="rh-list">
            <li><span class="rh-meta">Statut</span><x-shift-status :status="$shift->status" /></li>
            <li><span class="rh-meta">Employé</span><b><a href="{{ route('employees.show', $card->employee) }}">{{ $card->employee->first_name }} {{ $card->employee->last_name }}</a></b></li>
            <li><span class="rh-meta">Site</span><b>{{ $shift->site->name }}</b></li>
            <li><span class="rh-meta">Horaires</span><b class="rh-num">{{ $card->slot->hours() }}{{ $card->slot->endsNextDay() ? ' (+1 jour)' : '' }}</b></li>
            <li><span class="rh-meta">Pause</span><b class="rh-num">{{ $shift->break_minutes }} min</b></li>
            <li><span class="rh-meta">Durée</span><b class="rh-num">{{ App\Support\Format::duration($shift->duration_minutes) }}</b></li>
            <li><span class="rh-meta">Créée par</span><b>{{ $shift->creator->name }}</b></li>
            @if ($shift->canceller)<li><span class="rh-meta">Annulée par</span><b>{{ $shift->canceller->name }}, le {{ $shift->cancelled_at->setTimezone($card->slot->start->getTimezone())->format('d/m/Y à H:i') }}</b></li>@endif
            @if ($shift->notes)<li><span class="rh-meta">Commentaire</span><span>{{ $shift->notes }}</span></li>@endif
        </ul>
    </section>
@endsection
