@extends('layouts.app')

@section('title', 'Contrats')

@section('content')
    <x-head title="Types de contrat" subtitle="Les quotas s’appliquent à chaque employé, sauf quota personnalisé.">
        @can('create', App\Models\ContractType::class)
            <x-link-button :href="route('contract-types.create')" kind="primary" icon="plus" data-modal>Ajouter un type</x-link-button>
        @endcan
    </x-head>
    <div class="rh-cols">
        <div class="rh-card rh-fill rh-c7">
            <table class="rh-table" data-table data-memoire="contrats-{{ app(App\Services\BusinessContext::class)->id() }}" data-recherche="Type de contrat">
                <thead><tr><th scope="col">Nom</th><th scope="col" class="is-num">Par semaine</th><th scope="col" class="is-num">Par mois</th><th scope="col" data-filter="Statut">Statut</th><th scope="col" data-orderable="false" class="is-num"><span class="rh-sr">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($contractTypes as $contractType)
                        <tr>
                            <th scope="row" data-label="Nom">{{ $contractType->name }}</th>
                            <td data-label="Par semaine" class="is-num" data-order="{{ $contractType->weekly_hours }}">{{ App\Support\Format::number($contractType->weekly_hours) }} h</td>
                            <td data-label="Par mois" class="is-num" data-order="{{ $contractType->monthly_hours }}">{{ App\Support\Format::number($contractType->monthly_hours) }} h</td>
                            <td data-label="Statut" data-search="{{ $contractType->is_active ? 'Actif' : 'Inactif' }}"><x-active-badge :active="$contractType->is_active" /></td>
                            <td class="is-num">@can('update', $contractType)<a class="rh-link" data-modal href="{{ route('contract-types.edit', $contractType) }}">Modifier<span class="rh-sr"> {{ $contractType->name }}</span></a>@endcan</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <section class="rh-card rh-box rh-c5">
            <h2 class="rh-section">Employés actifs par contrat</h2>
            <ul class="rh-list">
                @foreach ($contractTypes->sortByDesc('employees_count') as $contractType)
                    <li><div class="app-grow"><div class="rh-head"><b>{{ $contractType->name }}</b><span class="rh-num">{{ $contractType->employees_count }}</span></div><div class="rh-meter"><b style="width:{{ round($contractType->employees_count / max(1, $contractTypes->max('employees_count')) * 100) }}%"></b></div></div></li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
