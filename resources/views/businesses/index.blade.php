@extends('layouts.app')

@section('title', 'Entreprises')

@section('content')
    <x-head title="Entreprises" :subtitle="$businesses->where('is_active', true)->count().' actives'">
        <x-link-button :href="route('businesses.create')" kind="primary" icon="plus">Nouvelle entreprise</x-link-button>
    </x-head>
    <div class="rh-card rh-fill">
        <table class="rh-table" data-table data-recherche="Nom ou code">
            <thead><tr><th scope="col">Nom</th><th scope="col">Code</th><th scope="col" data-filter="Secteur">Secteur</th><th scope="col">Fuseau horaire</th><th scope="col" class="is-num">Utilisateurs</th><th scope="col" data-filter="Statut">Statut</th><th scope="col" data-orderable="false" class="is-num"><span class="rh-sr">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($businesses as $business)
                    <tr>
                        <th scope="row" data-label="Nom">{{ $business->name }}</th>
                        <td data-label="Code">{{ $business->code }}</td>
                        <td data-label="Secteur">{{ $business->sector }}</td>
                        <td data-label="Fuseau horaire">{{ $business->timezone }}</td>
                        <td data-label="Utilisateurs" class="is-num">{{ $business->users_count }}</td>
                        <td data-label="Statut" data-search="{{ $business->is_active ? 'Actif' : 'Inactif' }}"><x-active-badge :active="$business->is_active" /></td>
                        <td class="is-num"><a class="rh-link" href="{{ route('businesses.edit', $business) }}">Modifier<span class="rh-sr"> {{ $business->name }}</span></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
