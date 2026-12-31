@extends('layouts.app')

@section('title', $site->exists ? 'Modifier un site' : 'Ajouter un site')

@section('content')
    <x-form class="app-form" :action="$site->exists ? route('sites.update', $site) : route('sites.store')" :method="$site->exists ? 'put' : 'post'">
        <x-head :title="$site->exists ? $site->name : 'Ajouter un site'" subtitle="Sites" />
        <div class="rh-card rh-fill">
            <x-section title="Identité" help="Le code est unique dans l’entreprise.">
                <x-field name="name" label="Nom" :value="$site->name" maxlength="150" required />
                <x-field name="code" label="Code" :value="$site->code" maxlength="30" required />
                <x-select name="is_active" label="Statut" :options="[1 => 'Actif', 0 => 'Inactif']" :value="(int) $site->is_active" help="Un site inactif n’accepte plus d’affectation." />
            </x-section>
            <x-section title="Adresse" help="Facultatif." columns="is-2">
                <x-field name="address" label="Adresse" :value="$site->address" maxlength="255" />
                <x-field name="city" label="Ville" :value="$site->city" maxlength="100" />
            </x-section>
            <x-section title="Contact" help="Facultatif.">
                <x-field name="manager_name" label="Responsable" :value="$site->manager_name" maxlength="150" />
                <x-field name="phone" label="Téléphone" type="tel" :value="$site->phone" help="Le préfixe de l’entreprise est ajouté." />
                <x-field name="email" label="E-mail" type="email" :value="$site->email" maxlength="190" />
            </x-section>
        </div>
        <x-actions note="Le nom et le code sont obligatoires.">
            <x-link-button :href="route('sites.index')">Retour à la liste</x-link-button>
            <x-button>{{ $site->exists ? 'Enregistrer le site' : 'Ajouter le site' }}</x-button>
        </x-actions>
    </x-form>
@endsection
