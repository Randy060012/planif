@extends('layouts.app')

@section('title', $contractType->exists ? 'Modifier un type de contrat' : 'Ajouter un type de contrat')

@section('content')
    <x-form class="app-form" :action="$contractType->exists ? route('contract-types.update', $contractType) : route('contract-types.store')" :method="$contractType->exists ? 'put' : 'post'">
        <x-head :title="$contractType->exists ? $contractType->name : 'Ajouter un type de contrat'" subtitle="Contrats" />
        <div class="rh-card rh-fill">
            <x-section title="Type" help="Par exemple « CDI 24 h » pour un temps partiel." columns="is-2">
                <x-field name="name" label="Nom" :value="$contractType->name" maxlength="100" required />
                <x-select name="is_active" label="Statut" :options="[1 => 'Actif', 0 => 'Inactif']" :value="(int) $contractType->is_active" help="Inactif : les employés actuels le gardent, il n’est plus proposé." />
            </x-section>
            <x-section title="Quotas" help="Un dépassement affiche un badge rouge." columns="is-2">
                <x-field name="weekly_hours" label="Heures par semaine" :value="$contractType->weekly_hours !== null ? App\Support\Format::number($contractType->weekly_hours) : null" inputmode="decimal" required />
                <x-field name="monthly_hours" label="Heures par mois" :value="$contractType->monthly_hours !== null ? App\Support\Format::number($contractType->monthly_hours) : null" inputmode="decimal" required />
            </x-section>
        </div>
        <x-actions note="Un changement de quota s’applique à tous les employés de ce type.">
            <x-link-button :href="route('contract-types.index')">Retour à la liste</x-link-button>
            <x-button>{{ $contractType->exists ? 'Enregistrer le type' : 'Ajouter le type' }}</x-button>
        </x-actions>
    </x-form>
@endsection
