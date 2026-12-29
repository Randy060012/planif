@extends('layouts.app')

@section('title', 'Import : colonnes')

@php
    $mapping = $import->mapping;
    $labels = collect($fields)->mapWithKeys(fn ($field) => [$field->value => $field->label()]);
    $requiredKeys = array_column($required, 'value');
@endphp

@section('content')
    <x-head title="Associer les colonnes" :subtitle="$import->original_name.', '.$import->total_rows.' lignes'" />
    @include('imports.steps', ['step' => 2])
    @error('columns')<div class="rh-alert rh-alert--danger" role="alert"><span aria-hidden="true">✕</span><div>@foreach ($errors->get('columns') as $message)<div>{{ $message }}</div>@endforeach</div></div>@enderror
    <div class="rh-cols rh-fillgrid">
        <div class="rh-card rh-c8">
            <table class="rh-table" aria-label="Correspondance des colonnes">
                <thead><tr><th scope="col">Colonne du fichier</th><th scope="col">Champ de l’application</th><th scope="col">Exemple</th></tr></thead>
                <tbody>
                    @foreach ($mapping['headers'] as $index => $header)
                        <tr>
                            <th scope="row" data-label="Colonne">{{ $header }}</th>
                            <td data-label="Champ">
                                <label class="rh-sr" for="colonne-{{ $index }}">Champ pour {{ $header }}</label>
                                <select class="rh-input" id="colonne-{{ $index }}" name="columns[{{ $index }}]" form="colonnes" data-import-column>
                                    <option value="">Ignorer</option>
                                    @foreach ($labels as $key => $label)<option value="{{ $key }}" @selected(old("columns.$index", $errors->has('columns') ? '' : ($columns[$index] ?? '')) === $key)>{{ $label }}{{ in_array($key, $requiredKeys, true) ? ' (obligatoire)' : '' }}</option>@endforeach
                                </select>
                            </td>
                            <td data-label="Exemple" class="app-wrap">{{ $mapping['samples'][$index] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <aside class="rh-c4 rh-stack">
            <section class="rh-card rh-box">
                <h2 class="rh-section">Champs obligatoires</h2>
                <ul class="rh-list">
                    @foreach ($required as $field)
                        <li data-import-required="{{ $field->value }}"><span>{{ $field->label() }}</span><span data-found><x-badge kind="success" symbol="✓">Associé</x-badge></span><span data-missing hidden><x-badge kind="danger" symbol="✕">À associer</x-badge></span></li>
                    @endforeach
                </ul>
            </section>
            <section class="rh-card rh-box">
                <h2 class="rh-section">Fichier</h2>
                <x-form class="app-stack app-spaced" :action="route('imports.sheet', $import)" method="put">
                    @if (count($mapping['sheets']) > 1)
                        <x-select name="sheet" label="Feuille" :options="array_combine($mapping['sheets'], $mapping['sheets'])" :value="$mapping['sheet']" />
                    @else
                        <input type="hidden" name="sheet" value="{{ $mapping['sheet'] }}">
                    @endif
                    <x-field name="header_row" label="Ligne d’en-tête" type="number" min="1" max="50" :value="$mapping['header_row']" help="La ligne qui contient les titres des colonnes." required />
                    @error('sheet')<p class="rh-error">{{ $message }}</p>@enderror
                    <x-button kind="secondary">Relire le fichier</x-button>
                </x-form>
            </section>
            <section class="rh-card rh-box">
                <h2 class="rh-section">Correspondance enregistrée</h2>
                <div class="app-stack app-spaced">
                    @if ($savedMappings->isNotEmpty())
                        <form method="get" action="{{ route('imports.columns', $import) }}" data-autosubmit>
                            <x-select name="correspondance" label="Réutiliser" :options="$savedMappings" :value="$saved?->id" placeholder="Choisir" />
                            <button type="submit" class="rh-btn rh-btn--secondary" data-nojs>Appliquer</button>
                        </form>
                    @endif
                    <x-field name="save_as" label="Enregistrer celle-ci sous" maxlength="100" form="colonnes" help="Facultatif. Un nom déjà pris est remplacé." />
                </div>
            </section>
        </aside>
    </div>
    <x-form id="colonnes" :action="route('imports.columns.update', $import)" method="put">
        <x-actions note="Les colonnes ignorées ne sont pas importées.">
            <x-link-button :href="route('imports.create')">Changer de fichier</x-link-button>
            <x-button data-import-next>Continuer</x-button>
        </x-actions>
    </x-form>
@endsection

@push('scripts')<script src="{{ asset('js/import.js') }}" defer></script>@endpush
