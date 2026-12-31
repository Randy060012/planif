@extends('layouts.app')

@section('title', 'Importer des employés')

@section('content')
    <x-head title="Importer des employés" subtitle="Aucun employé n’est créé avant la dernière étape.">
        <x-link-button :href="route('imports.template')" icon="download">Modèle Excel</x-link-button>
    </x-head>
    @include('imports.steps', ['step' => 1])
    <x-form class="app-form" :action="route('imports.store')" enctype="multipart/form-data">
        <div class="rh-card rh-fill">
            <x-section title="Votre fichier" :help="'Excel (.xlsx) ou CSV, '.$maxSize.' Mo et '.$maxRows.' lignes au maximum.'" columns="is-2">
                <div class="rh-field">
                    <label for="file">Fichier</label>
                    <input class="rh-input app-file" type="file" id="file" name="file" accept=".xlsx,.csv" required @error('file') aria-invalid="true" aria-describedby="file-erreur" @enderror>
                    @error('file')<p class="rh-error" id="file-erreur">{{ $message }}</p>@enderror
                </div>
                <div class="rh-field">
                    <span class="rh-label">Contenu attendu</span>
                    <p class="rh-help">Une ligne par employé, avec au moins le nom, le prénom, le site et le type de contrat. Les colonnes peuvent porter n’importe quel nom et être dans n’importe quel ordre.</p>
                </div>
            </x-section>
            <x-section title="Ce qui va se passer" columns="is-2">
                <div class="rh-field"><span class="rh-label">Avant d’importer</span><p class="rh-help">Vous associez les colonnes et les valeurs, puis vous voyez chaque ligne avec son résultat : à créer, doublon ou erreur.</p></div>
                <div class="rh-field"><span class="rh-label">Après l’import</span><p class="rh-help">Vous pouvez l’annuler pendant {{ $retention }} jours. Le fichier est ensuite supprimé.</p></div>
            </x-section>
        </div>
        <x-actions note="Un fichier Word ou PDF doit d’abord être converti en Excel ou CSV.">
            <x-link-button :href="route('imports.index')">Retour aux imports</x-link-button>
            <x-button>Continuer</x-button>
        </x-actions>
    </x-form>
@endsection
