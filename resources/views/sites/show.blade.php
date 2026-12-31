@extends('layouts.app')

@section('title', $site->name)

@section('content')
    <x-head :title="$site->name" :subtitle="'Site '.$site->code.($site->city ? ' · '.$site->city : '')">
        @if (Route::has('planning.index'))
            <x-link-button :href="route('planning.index', ['site' => $site->id])" icon="calendar-days">Voir le planning</x-link-button>
        @endif
        @can('update', $site)
            <x-link-button :href="route('sites.edit', $site)" kind="primary">Modifier</x-link-button>
        @endcan
    </x-head>
    <div class="rh-cols">
        <section class="rh-card rh-box rh-c5">
            <h2 class="rh-section">Informations</h2>
            <ul class="rh-list">
                <li><span class="rh-meta">Statut</span><x-active-badge :active="$site->is_active" /></li>
                <li><span class="rh-meta">Adresse</span><b>{{ collect([$site->address, $site->city])->filter()->join(', ') ?: 'Non renseignée' }}</b></li>
                <li><span class="rh-meta">Responsable</span><b>{{ $site->manager_name ?? 'Non renseigné' }}</b></li>
                <li><span class="rh-meta">Téléphone</span><b>{{ $site->phone ?? 'Non renseigné' }}</b></li>
                <li><span class="rh-meta">E-mail</span><b>{{ $site->email ?? 'Non renseigné' }}</b></li>
            </ul>
        </section>
        <section class="rh-card rh-box rh-c7">
            <h2 class="rh-section">Personnes prévues par jour</h2>
            <span class="rh-meta">{{ $week->label() }}</span>
            <x-week-bars class="app-spaced" :days="$days" />
        </section>
    </div>
    <div class="rh-card rh-fill">
        <table class="rh-table" data-table data-recherche="Nom ou matricule" aria-label="Employés rattachés au site">
            <thead><tr><th scope="col">Employé rattaché</th><th scope="col">Matricule</th><th scope="col" data-filter="Contrat">Contrat</th><th scope="col" data-filter="Statut">Statut</th></tr></thead>
            <tbody>
                @foreach ($employees as $employee)
                    <tr>
                        <th scope="row" data-label="Employé" data-order="{{ $employee->last_name }}"><a href="{{ route('employees.show', $employee) }}">{{ $employee->first_name }} {{ $employee->last_name }}</a></th>
                        <td data-label="Matricule">{{ $employee->matricule }}</td>
                        <td data-label="Contrat">{{ $employee->contractType->name }}</td>
                        <td data-label="Statut" data-search="{{ $employee->status === App\Enums\EmployeeStatus::Active ? 'Actif' : 'Inactif' }}"><x-active-badge :active="$employee->status === App\Enums\EmployeeStatus::Active" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
