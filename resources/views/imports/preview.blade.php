@extends('layouts.app')

@section('title', 'Aperçu de l’import')

@php
    use App\Enums\ImportRowStatus as Row;
    $boxes = [['vert', 'À créer', Row::ToCreate], ['bleu', 'À mettre à jour', Row::ToUpdate], ['jaune', 'Doublons', Row::Duplicate], ['orange', 'Erreurs', Row::Error]];
@endphp

@section('content')
    <x-head title="Aperçu de l’import" :subtitle="$import->original_name.', '.$import->total_rows.' lignes'">
        @if ($counts[Row::Error->value] > 0)<x-link-button :href="route('imports.errors', $import)" icon="download">Télécharger les erreurs</x-link-button>@endif
    </x-head>
    @include('imports.steps', ['step' => 4])
    <div class="rh-kpis">
        @foreach ($boxes as [$colour, $label, $status])
            <button type="button" class="rh-card rh-count rh-count--{{ $colour }}" data-table-filter="Résultat" data-value="{{ $status->badge()[0] }}" aria-controls="lignes" aria-pressed="false"><span>{{ $label }}</span><strong>{{ $counts[$status->value] }}</strong></button>
        @endforeach
    </div>
    @include('imports.policy')
    @include('imports.rows', ['statuses' => [Row::ToCreate, Row::ToUpdate, Row::Duplicate, Row::Error]])
    <x-actions note="Aucun employé n’est encore créé.">
        <x-link-button :href="route('imports.values', $import)">Retour aux valeurs</x-link-button>
        <x-link-button :href="route('imports.confirm', $import)" kind="primary">Continuer</x-link-button>
    </x-actions>
@endsection
