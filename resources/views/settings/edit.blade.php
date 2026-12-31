@extends('layouts.app')

@section('title', 'Paramètres')

@php
    $number = fn (string $key) => App\Support\Format::number($values[$key]);
    $default = fn (string $key, string $unit) => 'Valeur de départ : '.App\Support\Format::number($defaults[$key]).' '.$unit;
@endphp

@section('content')
    <x-form class="app-form" :action="route('settings.update')" method="put">
        <x-head title="Paramètres" :subtitle="$business->name" />
        <div class="rh-cols">
            <div class="rh-card rh-fill rh-c8">
                <x-section title="Entreprise" help="Fuseau horaire et préfixe sont obligatoires.">
                    <x-select name="timezone" label="Fuseau horaire" :options="array_combine(timezone_identifiers_list(), timezone_identifiers_list())" :value="$business->timezone" help="Le changer décale l’heure affichée des affectations existantes." />
                    <x-field name="phone_prefix" label="Préfixe téléphonique" :value="$values['phone_prefix']" maxlength="5" required />
                    <x-select name="phone_strip_leading_zero" label="0 au début d’un numéro" :options="[1 => 'Retiré avec le préfixe', 0 => 'Conservé']" :value="$values['phone_strip_leading_zero']" help="Selon les usages du pays." />
                </x-section>
                <x-section title="Temps de travail" help="Un écart affiche une alerte orange, sans bloquer." columns="is-5">
                    <x-field name="max_daily_hours" label="Durée maximale par jour (h)" :value="$number('max_daily_hours')" inputmode="decimal" :help="$default('max_daily_hours', 'h')" required />
                    <x-field name="min_rest_hours" label="Repos entre deux jours (h)" :value="$number('min_rest_hours')" inputmode="decimal" :help="$default('min_rest_hours', 'h')" required />
                    <x-field name="travel_min_minutes" label="Trajet entre deux sites (min)" type="number" min="0" :value="$values['travel_min_minutes']" :help="$default('travel_min_minutes', 'min')" required />
                    <x-field name="min_break_minutes" label="Pause minimale (min)" type="number" min="0" :value="$values['min_break_minutes']" :help="$default('min_break_minutes', 'min')" required />
                    <x-field name="break_threshold_hours" label="Pause exigée au-delà de (h)" :value="$number('break_threshold_hours')" inputmode="decimal" :help="$default('break_threshold_hours', 'h')" required />
                </x-section>
                <x-section title="Dépassement de quota" help="Au-dessus de 100 % du quota.">
                    <fieldset class="rh-choices rh-wide">
                        <legend class="rh-sr">Dépassement de quota</legend>
                        @foreach ([0 => ['Alerter', 'Enregistrée, avec un badge rouge'], 1 => ['Bloquer', 'L’affectation est refusée']] as $value => [$label, $help])
                            <label><input type="radio" name="quota_overrun_blocking" value="{{ $value }}" @checked((string) old('quota_overrun_blocking', $values['quota_overrun_blocking']) === (string) $value)>{{ $label }}<small>{{ $help }}</small></label>
                        @endforeach
                    </fieldset>
                </x-section>
                <x-section title="Employés et import" help="Limites des fichiers et numérotation.">
                    <x-field name="matricule_format" label="Format des matricules" :value="$values['matricule_format']" maxlength="20" help="Lettres puis chiffres, par exemple EMP-0001." required />
                    <x-field name="import_max_size_mb" label="Taille d’un fichier (Mo)" type="number" min="1" max="20" :value="$values['import_max_size_mb']" required />
                    <x-field name="import_max_rows" label="Lignes par fichier" type="number" min="1" max="5000" :value="$values['import_max_rows']" required />
                    <x-field name="import_retention_days" label="Annulation d’un import (jours)" type="number" min="1" max="90" :value="$values['import_retention_days']" help="Ensuite, le fichier et ses lignes sont supprimés." required />
                </x-section>
                <x-section title="Liens par e-mail" help="Durée de validité." columns="is-2">
                    <x-field name="invitation_hours" label="Invitation (heures)" type="number" min="1" max="720" :value="$values['invitation_hours']" required />
                    <x-field name="password_reset_minutes" label="Mot de passe oublié (minutes)" type="number" min="5" max="1440" :value="$values['password_reset_minutes']" required />
                </x-section>
            </div>
            <aside class="rh-c4 rh-stack">
                <section class="rh-card rh-box">
                    <div class="rh-head"><h2 class="rh-section">Utilisateurs</h2><x-link-button :href="route('settings.users.create')" icon="plus" data-modal>Inviter</x-link-button></div>
                    <ul class="rh-list">
                        @foreach ($users as $user)
                            <li><b>{{ $user->name }}</b><span class="rh-meta">{{ $user->pivot->role->label() }}{{ $user->is_active ? '' : ' · désactivé' }}</span></li>
                        @endforeach
                        @if ($pendingCount > 0)<li><span class="rh-meta">Invitations en attente</span><b class="rh-num">{{ $pendingCount }}</b></li>@endif
                    </ul>
                    <x-link-button class="app-spaced" :href="route('settings.users.index')">Gérer les utilisateurs</x-link-button>
                </section>
            </aside>
        </div>
        <x-actions note="Vérifiez que ces règles respectent le droit applicable à l’entreprise.">
            <x-button>Enregistrer les paramètres</x-button>
        </x-actions>
    </x-form>
@endsection
