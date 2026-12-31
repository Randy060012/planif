@extends('layouts.app')

@section('title', 'Confirmer l’import')

@php
    $write = $counts['to_create'] + $counts['to_update'];
    $lines = [
        ['Employés à créer', $counts['to_create'], 'success', '+'],
        ['Employés à mettre à jour', $counts['to_update'], 'info', '↻'],
        ['Doublons ignorés', $counts['duplicate'], 'warning', '▲'],
        ['Lignes en erreur, non importées', $counts['error'], 'danger', '✕'],
    ];
@endphp

@section('content')
    <x-head title="Confirmer l’import" :subtitle="$import->original_name.', '.$import->total_rows.' lignes'">
        @if ($counts['error'] > 0)<x-link-button :href="route('imports.errors', $import)" icon="download">Télécharger les erreurs</x-link-button>@endif
    </x-head>
    @include('imports.steps', ['step' => 5])
    @isset ($import->mapping['failure'])<div class="rh-alert rh-alert--danger" role="alert"><span aria-hidden="true">✕</span><div>{{ $import->mapping['failure'] }}</div></div>@endisset
    @include('imports.policy')
    <section class="rh-card rh-box rh-fill">
        <h2 class="rh-section">Ce qui sera fait</h2>
        <ul class="rh-list">
            @foreach ($lines as [$label, $count, $kind, $symbol])
                <li><span>{{ $label }}</span><x-badge :kind="$count > 0 ? $kind : ''" :symbol="$count > 0 ? $symbol : null">{{ $count }}</x-badge></li>
            @endforeach
        </ul>
    </section>
    <x-form :action="route('imports.start', $import)">
        <x-actions :note="$write > 0 ? 'Tout est importé ensemble, ou rien. L’import reste annulable ensuite.' : 'Aucune ligne à importer.'">
            <x-link-button :href="route('imports.preview', $import)">Retour à l’aperçu</x-link-button>
            @if ($write > 0)<x-button>Importer {{ $write }} employé{{ $write > 1 ? 's' : '' }}</x-button>@endif
        </x-actions>
    </x-form>
@endsection
