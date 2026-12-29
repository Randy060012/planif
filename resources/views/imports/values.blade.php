@extends('layouts.app')

@section('title', 'Import : valeurs')

@php
    $empty = ['home_site' => 'Ne pas associer (lignes en erreur)', 'contract_type' => 'Ne pas associer (lignes en erreur)', 'status' => 'Ne pas associer (lignes en erreur)'];
@endphp

@section('content')
    <x-head title="Associer les valeurs" :subtitle="$import->original_name.', '.$import->total_rows.' lignes'" />
    @include('imports.steps', ['step' => 3])
    <x-form class="app-form" :action="route('imports.values.update', $import)" method="put">
        <div class="rh-card rh-fill">
            <table class="rh-table" aria-label="Rapprochement des valeurs">
                <thead><tr><th scope="col">Champ</th><th scope="col">Valeur du fichier</th><th scope="col">Valeur dans l’application</th></tr></thead>
                <tbody>
                    @foreach ($groups as $group)
                        @foreach ($group['values'] as $index => $value)
                            @php($id = $group['field']->value.'-'.$index)
                            @php($chosen = (string) old($group['field']->value.'.'.$index, $group['chosen'][$value] ?? ''))
                            <tr>
                                <td data-label="Champ">{{ $group['field']->label() }}</td>
                                <th scope="row" data-label="Valeur du fichier">{{ $value }}</th>
                                <td data-label="Dans l’application">
                                    <label class="rh-sr" for="{{ $id }}">{{ $group['field']->label() }} pour {{ $value }}</label>
                                    <select class="rh-input" id="{{ $id }}" name="{{ $group['field']->value }}[{{ $index }}]" @if ($chosen === '') aria-invalid="true" @endif>
                                        <option value="">{{ $empty[$group['field']->value] }}</option>
                                        @if ($group['field'] === App\Enums\ImportField::HomeSite)<option value="new" @selected($chosen === 'new')>Créer le site « {{ $value }} »</option>@endif
                                        @foreach ($group['options'] as $key => $label)<option value="{{ $key }}" @selected($chosen === (string) $key)>{{ $label }}</option>@endforeach
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-actions note="Un site créé reçoit un code tiré de son nom, modifiable ensuite.">
            <x-link-button :href="route('imports.columns', $import)">Retour aux colonnes</x-link-button>
            <x-button>Contrôler les lignes</x-button>
        </x-actions>
    </x-form>
@endsection
