@extends('layouts.app')

@section('title', 'Employés')

@section('content')
    <x-head title="Employés" :subtitle="$activeCount.' employés actifs'">
        @if (Route::has('imports.create'))
            @can('employees.import')
                <x-link-button :href="route('imports.create')" icon="upload">Importer</x-link-button>
            @endcan
        @endif
        @can('create', App\Models\Employee::class)
            <x-link-button :href="route('employees.create')" kind="primary" icon="plus">Ajouter un employé</x-link-button>
        @endcan
    </x-head>
    @if ($total === 0)
        <div class="rh-card rh-empty"><p>Aucun employé pour le moment. Ajoutez-en un ou importez votre liste.</p></div>
    @else
        <div class="rh-card rh-fill">
            <table class="rh-table" data-table data-url="{{ route('employees.data') }}" data-recherche="Nom, matricule ou téléphone" aria-label="Employés">
                <thead>
                    <tr>
                        <th scope="col">Matricule</th>
                        <th scope="col">Nom</th>
                        <th scope="col" data-filter="Site" data-values="{{ $siteNames->join('|') }}">Site</th>
                        <th scope="col" data-filter="Contrat" data-values="{{ $contractNames->join('|') }}">Contrat</th>
                        <th scope="col" data-orderable="false">Téléphone</th>
                        <th scope="col" data-filter="Statut" data-values="Actif|Inactif">Statut</th>
                        <th scope="col" class="is-num">Heures semaine</th>
                        <th scope="col" data-orderable="false" data-filter="Alerte" data-values="Dépassement">Alerte</th>
                        <th scope="col" data-orderable="false" class="is-num" data-label=""><span class="rh-sr">Actions</span></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <noscript><div class="rh-alert rh-alert--warning">Cette liste a besoin de JavaScript.</div></noscript>
    @endif
@endsection
