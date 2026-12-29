@extends('layouts.app')

@section('title', $business->exists ? 'Modifier une entreprise' : 'Nouvelle entreprise')

@section('content')
    <x-form class="app-form" global :action="$business->exists ? route('businesses.update', $business) : route('businesses.store')" :method="$business->exists ? 'put' : 'post'">
        <x-head :title="$business->exists ? $business->name : 'Nouvelle entreprise'" subtitle="Entreprises" />
        <div class="rh-card rh-fill">
            <x-section title="Identité" help="Le code est unique.">
                <x-field name="name" label="Nom" :value="$business->name" maxlength="150" required />
                <x-field name="code" label="Code" :value="$business->code" maxlength="30" required />
                <x-field name="sector" label="Secteur" :value="$business->sector" maxlength="80" placeholder="Hôtellerie, sécurité…" />
            </x-section>
            <x-section title="Heure et téléphone" help="Obligatoires, sans valeur proposée : aucun pays n’est supposé." columns="is-2">
                <x-select name="timezone" label="Fuseau horaire" :options="array_combine(timezone_identifiers_list(), timezone_identifiers_list())" :value="$business->timezone" placeholder="Choisir" required />
                <x-field name="phone_prefix" label="Préfixe téléphonique" :value="$phonePrefix" placeholder="+…" maxlength="5" required help="Ajouté aux numéros saisis sans indicatif." />
            </x-section>
            <x-section title="Contact" help="Facultatif.">
                <x-field name="address" label="Adresse" :value="$business->address" maxlength="255" />
                <x-field name="phone" label="Téléphone" type="tel" :value="$business->phone" maxlength="30" />
                <x-field name="email" label="E-mail" type="email" :value="$business->email" maxlength="150" />
            </x-section>
            <x-section title="Statut" help="Désactivée : ses données restent consultables, aucune affectation ne peut être ajoutée.">
                <x-select name="is_active" label="Statut" :options="[1 => 'Active', 0 => 'Désactivée']" :value="(int) $business->is_active" />
            </x-section>
        </div>
        <x-actions :note="$business->exists ? '' : 'Trois contrats, trois modèles de créneaux et les paramètres de départ seront créés.'">
            <x-link-button :href="route('businesses.index')">Retour à la liste</x-link-button>
            <x-button>{{ $business->exists ? 'Enregistrer l’entreprise' : 'Créer l’entreprise' }}</x-button>
        </x-actions>
    </x-form>
@endsection
