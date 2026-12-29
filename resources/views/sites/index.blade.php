@extends('layouts.app')

@section('title', 'Sites')

@section('content')
    <x-head title="Sites" :subtitle="$sites->where('is_active', true)->count().' actifs, '.$sites->where('is_active', false)->count().' inactifs'">
        @can('create', App\Models\Site::class)
            <x-link-button :href="route('sites.create')" kind="primary" icon="plus">Ajouter un site</x-link-button>
        @endcan
    </x-head>
    <div class="rh-card rh-fill">
        <table class="rh-table" data-table data-recherche="Nom, code ou responsable">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">Code</th>
                    <th scope="col" data-filter="Ville">Ville</th>
                    <th scope="col">Responsable</th>
                    <th scope="col" class="is-num">Employés</th>
                    <th scope="col" class="is-num">{{ $week->title() }}</th>
                    <th scope="col" data-filter="Statut">Statut</th>
                    <th scope="col" data-orderable="false" class="is-num"><span class="rh-sr">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sites as $site)
                    <tr>
                        <th scope="row" data-label="Nom"><a href="{{ route('sites.show', $site) }}">{{ $site->name }}</a></th>
                        <td data-label="Code">{{ $site->code }}</td>
                        <td data-label="Ville">{{ $site->city }}</td>
                        <td data-label="Responsable">{{ $site->manager_name }}</td>
                        <td data-label="Employés" class="is-num">{{ $site->employees_count }}</td>
                        <td data-label="{{ $week->title() }}" class="is-num" data-order="{{ $minutes[$site->id] ?? 0 }}">{{ App\Support\Format::hours($minutes[$site->id] ?? 0) }}</td>
                        <td data-label="Statut" data-search="{{ $site->is_active ? 'Actif' : 'Inactif' }}"><x-active-badge :active="$site->is_active" /></td>
                        <td class="is-num">@can('update', $site)<a class="rh-link" href="{{ route('sites.edit', $site) }}">Modifier<span class="rh-sr"> {{ $site->name }}</span></a>@endcan</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
