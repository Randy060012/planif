@extends('layouts.app')

@section('title', $employee->first_name.' '.$employee->last_name)

@php
    $isActive = $employee->status === App\Enums\EmployeeStatus::Active;
@endphp

@section('content')
    <x-head :title="$employee->first_name.' '.$employee->last_name" :subtitle="$employee->matricule.' · '.$employee->contractType->name.' · '.$employee->homeSite->name">
        @if (Route::has('reports.pdf'))
            @can('reports.export')
                <x-link-button :href="route('reports.pdf', ['portee' => 'employe', 'employe' => $employee->id, 'periode' => 'semaine'])" icon="download">Planning en PDF</x-link-button>
            @endcan
        @endif
        @if (Route::has('planning.shifts.create'))
            @can('shifts.manage')
                @if ($isActive)
                    <x-link-button :href="route('planning.shifts.create', ['employe' => $employee->id])" icon="plus">Nouvelle affectation</x-link-button>
                @endif
            @endcan
        @endif
        @can('update', $employee)
            <x-link-button :href="route('employees.edit', $employee)" kind="primary">Modifier</x-link-button>
        @endcan
    </x-head>
    <div class="rh-cols">
        @foreach (['Heures de la semaine' => $week, 'Heures du mois' => $month] as $title => $quota)
            <section class="rh-card rh-box rh-c4">
                <div class="rh-head"><h2 class="rh-section">{{ $title }}</h2>@if ($quota->isOver())<x-badge kind="danger" symbol="■">Dépassement</x-badge>@endif</div>
                <div class="rh-big">{{ $quota->label() }}</div>
                <div @class(['rh-meter', 'is-over' => $quota->isOver()])><b style="width:{{ $quota->percent() }}%"></b></div>
            </section>
        @endforeach
        <section class="rh-card rh-box rh-c4">
            <h2 class="rh-section">Statut</h2>
            <div class="rh-row app-spaced"><x-active-badge :active="$isActive" /><span class="rh-meta">Depuis le {{ $employee->start_date->format('d/m/Y') }}{{ $employee->end_date ? ', jusqu’au '.$employee->end_date->format('d/m/Y') : '' }}</span></div>
        </section>
        <section class="rh-card rh-box rh-c5">
            <h2 class="rh-section">Fiche</h2>
            <ul class="rh-list">
                <li><span class="rh-meta">Site de rattachement</span><b>{{ $employee->homeSite->name }}</b></li>
                <li><span class="rh-meta">Type de contrat</span><b>{{ $employee->contractType->name }}</b></li>
                <li><span class="rh-meta">Quota par semaine</span><b>{{ App\Support\Format::number($employee->weeklyQuota()) }} h{{ $employee->weekly_hours_override !== null ? ' (personnalisé)' : '' }}</b></li>
                <li><span class="rh-meta">Quota par mois</span><b>{{ App\Support\Format::number($employee->monthlyQuota()) }} h{{ $employee->monthly_hours_override !== null ? ' (personnalisé)' : '' }}</b></li>
                <li><span class="rh-meta">Téléphone</span><b>{{ $employee->phone ?? 'Non renseigné' }}</b></li>
                <li><span class="rh-meta">E-mail</span><b>{{ $employee->email ?? 'Non renseigné' }}</b></li>
                @if ($employee->notes)<li><span class="rh-meta">Notes</span><span>{{ $employee->notes }}</span></li>@endif
            </ul>
        </section>
        <section class="rh-card rh-box rh-c7">
            <h2 class="rh-section">Prochaines affectations</h2>
            <ul class="rh-list">
                @forelse ($shifts as $shift)
                    @php([$start, $end] = [$shift->starts_at->setTimezone($period->timezone()), $shift->ends_at->setTimezone($period->timezone())])
                    <li>
                        <b>{{ $start->locale('fr')->isoFormat('ddd D MMM') }}</b>
                        <span class="rh-num">{{ $start->format('H:i') }}-{{ $end->format('H:i') }}{{ $start->isSameDay($end) ? '' : ' +1' }}</span>
                        <span class="rh-meta">{{ $shift->site->name }}</span>
                        <x-shift-status :status="$shift->status" />
                    </li>
                @empty
                    <li><span class="rh-meta">Aucune affectation à partir de cette semaine.</span></li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
