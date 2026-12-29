@extends('layouts.app')

@section('title', $shiftTemplate->exists ? 'Modifier un modèle' : 'Ajouter un modèle')

@section('content')
    <x-form class="app-form" :action="$shiftTemplate->exists ? route('shift-templates.update', $shiftTemplate) : route('shift-templates.store')" :method="$shiftTemplate->exists ? 'put' : 'post'">
        <x-head :title="$shiftTemplate->exists ? $shiftTemplate->name : 'Ajouter un modèle'" subtitle="Modèles de créneaux" />
        <div class="rh-card rh-fill">
            <x-section title="Modèle" help="Son nom apparaît dans le choix rapide du planning." columns="is-2">
                <x-field name="name" label="Nom" :value="$shiftTemplate->name" maxlength="80" required />
                <x-select name="is_active" label="Statut" :options="[1 => 'Actif', 0 => 'Inactif']" :value="(int) $shiftTemplate->is_active" />
            </x-section>
            <x-section title="Horaires" help="Une fin avant le début désigne le lendemain.">
                <x-field name="starts_at_time" label="Début" type="time" :value="$shiftTemplate->starts_at_time ? App\Support\ClockTime::short($shiftTemplate->starts_at_time) : null" required />
                <x-field name="ends_at_time" label="Fin" type="time" :value="$shiftTemplate->ends_at_time ? App\Support\ClockTime::short($shiftTemplate->ends_at_time) : null" required />
                <x-field name="break_minutes" label="Pause (minutes)" type="number" min="0" max="720" :value="$shiftTemplate->break_minutes ?? 0" required />
            </x-section>
        </div>
        <x-actions note="Les affectations déjà créées ne changent pas.">
            <x-link-button :href="route('shift-templates.index')">Retour à la liste</x-link-button>
            <x-button>{{ $shiftTemplate->exists ? 'Enregistrer le modèle' : 'Ajouter le modèle' }}</x-button>
        </x-actions>
    </x-form>
@endsection
