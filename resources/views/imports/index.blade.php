@extends('layouts.app')

@section('title', 'Imports')

@section('content')
    <x-head title="Imports d’employés" subtitle="Un import terminé peut être annulé tant que ses lignes sont conservées.">
        <x-link-button :href="route('imports.template')" icon="download">Modèle Excel</x-link-button>
        <x-link-button :href="route('imports.create')" kind="primary" icon="upload">Importer un fichier</x-link-button>
    </x-head>
    @if ($imports->isEmpty())
        <div class="rh-card rh-empty"><p>Aucun import pour le moment. Déposez votre liste d’employés, au format Excel ou CSV.</p></div>
    @else
        <div class="rh-card rh-fill">
            <table class="rh-table" data-table data-recherche="Fichier ou utilisateur" aria-label="Imports">
                <thead><tr><th scope="col">Fichier</th><th scope="col">Date</th><th scope="col" data-filter="Utilisateur">Utilisateur</th><th scope="col" class="is-num">Lignes</th><th scope="col" class="is-num">Créés</th><th scope="col" class="is-num">Mis à jour</th><th scope="col" class="is-num">Ignorées</th><th scope="col" class="is-num">Erreurs</th><th scope="col" data-filter="Statut">Statut</th></tr></thead>
                <tbody>
                    @foreach ($imports as $import)
                        @php([$label, $kind, $symbol] = $import->isQueued() ? ['En cours', 'info', '↻'] : $import->status->badge())
                        <tr>
                            <th scope="row" data-label="Fichier"><a href="{{ route('imports.show', $import) }}">{{ $import->original_name }}</a></th>
                            <td data-label="Date" data-order="{{ $import->created_at->getTimestamp() }}">{{ $import->created_at->setTimezone($timezone)->format('d/m/Y H:i') }}</td>
                            <td data-label="Utilisateur">{{ $import->user->name }}</td>
                            <td data-label="Lignes" class="is-num">{{ $import->total_rows }}</td>
                            @foreach (['created_count' => 'Créés', 'updated_count' => 'Mis à jour', 'skipped_count' => 'Ignorées', 'error_count' => 'Erreurs'] as $key => $name)
                                <td data-label="{{ $name }}" class="is-num">{{ $import->completed_at ? $import->$key : '' }}</td>
                            @endforeach
                            <td data-label="Statut" data-search="{{ $label }}"><x-badge :kind="$kind" :symbol="$symbol">{{ $label }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
