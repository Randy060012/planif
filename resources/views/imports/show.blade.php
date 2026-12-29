@extends('layouts.app')

@section('title', 'Import')

@php
    use App\Enums\ImportRowStatus as Row;
    use App\Enums\ImportStatus;
    $queued = $import->mapping['queued'] ?? null;
    $undo = $import->mapping['undo'] ?? null;
    [$label, $kind, $symbol] = $queued ? ['En cours', 'info', '↻'] : $import->status->badge();
@endphp

@section('content')
    <x-head :title="$import->original_name" :subtitle="'Import du '.$import->created_at->setTimezone($timezone)->format('d/m/Y à H:i').', par '.$import->user->name">
        <x-badge :kind="$kind" :symbol="$symbol">{{ $label }}</x-badge>
        <x-link-button :href="route('imports.index')">Tous les imports</x-link-button>
        @if ($canUndo)
            <x-form :action="route('imports.undo', $import)" data-confirm="Annuler cet import ?" data-confirm-button="Annuler cet import" data-confirm-text="Les employés créés sont supprimés et les employés mis à jour retrouvent leurs anciennes valeurs. Un employé déjà planifié est conservé."><x-button kind="danger">Annuler cet import</x-button></x-form>
        @endif
    </x-head>
    @isset ($import->mapping['failure'])<div class="rh-alert rh-alert--danger" role="alert"><span aria-hidden="true">✕</span><div>{{ $import->mapping['failure'] }}</div></div>@endisset

    @if ($queued)
        <section class="rh-card rh-box" data-import-progress="{{ route('imports.progress', $import) }}">
            <h2 class="rh-section">{{ $queued === 'undo' ? 'Annulation en cours' : 'Import en cours' }}</h2>
            <progress class="app-progress" max="100" value="{{ $percent }}" aria-label="Avancement">{{ $percent }} %</progress>
            <p class="rh-meta">Le traitement démarre dans la minute. Vous pouvez quitter cette page, il continue sans elle. <noscript><a href="">Actualiser</a></noscript></p>
        </section>
    @elseif ($import->completed_at)
        <div class="rh-kpis">
            @foreach ([['vert', 'Employés créés', $import->created_count], ['bleu', 'Employés mis à jour', $import->updated_count], ['jaune', 'Lignes ignorées', $import->skipped_count], ['orange', 'Erreurs', $import->error_count]] as [$colour, $name, $count])
                <div class="rh-card rh-count rh-count--{{ $colour }}"><span>{{ $name }}</span><strong>{{ $count }}</strong></div>
            @endforeach
        </div>
        @if ($undo)
            <div class="rh-alert rh-alert--{{ $undo['kept'] ? 'warning' : 'success' }}" role="status"><span aria-hidden="true">{{ $undo['kept'] ? '▲' : '✓' }}</span><div>
                Import annulé : {{ $undo['deleted'] }} employés supprimés, {{ $undo['restored'] }} rétablis.
                @if ($undo['kept'])
                    Conservés, car ils ont déjà une affectation :
                    <ul class="app-report">@foreach ($undo['kept'] as $name)<li>{{ $name }}</li>@endforeach</ul>
                @endif
            </div></div>
        @endif
        @if ($hasRows)
            @include('imports.rows', ['statuses' => [Row::Imported, Row::Skipped, Row::Error]])
            <x-actions :note="$import->error_count > 0 ? 'Corrigez les lignes en erreur, puis importez de nouveau ce fichier.' : ''">
                @if ($import->error_count > 0)<x-link-button :href="route('imports.errors', $import)" icon="download">Télécharger les erreurs</x-link-button>@endif
                <x-link-button :href="route('employees.index')" kind="primary">Voir les employés</x-link-button>
            </x-actions>
        @else
            <div class="rh-card rh-empty"><p>Le fichier et ses lignes ont été supprimés à la fin de la durée de conservation. Cet import ne peut plus être annulé.</p></div>
        @endif
    @else
        <div class="rh-card rh-empty"><p>Le fichier a été supprimé avant la fin de l’import. Aucun employé n’a été créé.</p><x-link-button :href="route('imports.create')" kind="primary">Déposer un fichier</x-link-button></div>
    @endif
@endsection

@if ($queued)
    @push('scripts')<script src="{{ asset('js/import.js') }}" defer></script>@endpush
@endif
