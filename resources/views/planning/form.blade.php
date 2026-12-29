@extends('layouts.app')

@section('title', $shift->exists ? 'Affectation' : 'Nouvelle affectation')

@push('scripts')
    <script src="{{ asset('js/affectation.js') }}" defer></script>
@endpush

@section('content')
    @if ($shift->exists)
        <x-form hidden id="valider" :action="route('planning.shifts.validate', $shift)" />
        <x-form hidden id="brouillon" :action="route('planning.shifts.revert', $shift)" />
        <x-form hidden id="annuler" :action="route('planning.shifts.cancel', $shift)" data-confirm="Annuler cette affectation ?" data-confirm-text="Elle quittera les heures et les exports. Une affectation annulée ne peut pas être reprise." data-confirm-button="Annuler l’affectation" />
    @endif
    <x-form class="app-form" id="affectation" :action="$shift->exists ? route('planning.shifts.update', $shift) : route('planning.shifts.store')" :method="$shift->exists ? 'put' : 'post'" :data-preview="route('planning.shifts.preview')" :data-shift="$shift->id">
        <x-head :title="$shift->exists ? 'Affectation du '.$card->slot->start->locale('fr')->isoFormat('dddd D MMMM') : 'Nouvelle affectation'" :subtitle="$shift->exists ? 'Créée par '.$shift->creator->name.($shift->validator ? ', validée par '.$shift->validator->name.' le '.$shift->validated_at->setTimezone($week->timezone())->format('d/m/Y à H:i') : '') : 'Planning'">
            @if ($shift->exists)
                <x-shift-status :status="$shift->status" />
                @if ($card->isMobile())<x-badge kind="info" symbol="⇄">Mobilité</x-badge>@endif
                <x-issue-badges :issues="$card->issues" />
                <x-link-button :href="route('planning.duplicate', ['portee' => 'affectation', 'affectation' => $shift->id])">Dupliquer</x-link-button>
                <button type="submit" form="annuler" class="rh-btn rh-btn--secondary">Annuler l’affectation</button>
                @if ($shift->status === App\Enums\ShiftStatus::Draft)
                    <button type="submit" form="valider" class="rh-btn rh-btn--secondary">Valider</button>
                @elsecan('revertToDraft', $shift)
                    <button type="submit" form="brouillon" class="rh-btn rh-btn--secondary">Repasser en brouillon</button>
                @endif
            @endif
        </x-head>
        <div class="rh-cols">
            <div class="rh-card rh-fill rh-c8">
                <x-section title="Qui et où" help="Le site de rattachement est proposé par défaut.">
                    <div class="rh-field">
                        <label for="employee_id">Employé</label>
                        <select class="rh-input" id="employee_id" name="employee_id" required @error('employee_id') aria-invalid="true" aria-describedby="employee_id-erreur" @enderror>
                            <option value="">Choisir</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" data-site="{{ $employee->home_site_id }}" @selected((string) $values['employee_id'] === (string) $employee->id)>{{ $employee->last_name }} {{ $employee->first_name }} ({{ $employee->matricule }})</option>
                            @endforeach
                        </select>
                        @error('employee_id')<p class="rh-error" id="employee_id-erreur">{{ $message }}</p>@enderror
                    </div>
                    <x-select name="site_id" label="Site" :options="$sites" :value="$values['site_id']" placeholder="Choisir" required />
                    <x-select name="week" label="Semaine" :options="$weeks" :value="$week->start->toDateString()" />
                </x-section>
                <x-section title="Quand" :help="$shift->exists ? 'Une affectation concerne un seul jour.' : 'Un modèle peut couvrir plusieurs jours.'">
                    <fieldset class="rh-choices rh-wide">
                        <legend class="rh-label">Modèle de créneau</legend>
                        @foreach ($templates as $template)
                            <label><input type="radio" name="template_id" value="{{ $template['id'] }}" data-start="{{ $template['start'] }}" data-end="{{ $template['end'] }}" data-break="{{ $template['break'] }}" @checked((string) $values['template_id'] === (string) $template['id'])>{{ $template['name'] }}<small>{{ $template['start'] }}-{{ $template['end'] }}</small></label>
                        @endforeach
                        <label><input type="radio" name="template_id" value="" @checked(! $values['template_id'])>Autre horaire<small>À saisir</small></label>
                    </fieldset>
                    @error('template_id')<p class="rh-error rh-wide">{{ $message }}</p>@enderror
                    <div class="rh-wide" data-target="days">@include('planning.preview-days', $preview)</div>
                    @error('days')<p class="rh-error rh-wide">{{ $message }}</p>@enderror
                </x-section>
                <x-section title="Horaires" help="La durée est calculée sans la pause. Une fin avant le début désigne le lendemain.">
                    <x-field name="starts_at_time" label="Début" type="time" :value="$values['starts_at_time']" />
                    <x-field name="ends_at_time" label="Fin" type="time" :value="$values['ends_at_time']" />
                    <x-field name="break_minutes" label="Pause (minutes)" type="number" min="0" max="720" :value="$values['break_minutes']" />
                </x-section>
                <x-section title="Commentaire" help="Facultatif, interne à l’équipe.">
                    <x-field name="notes" label="Commentaire" type="textarea" :value="$values['notes']" wide hide-label maxlength="1000" />
                </x-section>
            </div>
            <aside class="rh-c4 rh-stack" aria-live="polite" data-target="result">@include('planning.preview-result', $preview)</aside>
        </div>
        <x-actions :note="$shift->exists ? ($shift->status === App\Enums\ShiftStatus::Validated ? 'Elle reste validée ; le changement est noté dans l’audit.' : 'Elle reste en brouillon.') : 'Créée en brouillon. Une alerte n’empêche pas d’enregistrer.'">
            <x-link-button :href="$back">Retour au planning</x-link-button>
            <x-button>Enregistrer l’affectation</x-button>
        </x-actions>
    </x-form>
@endsection
