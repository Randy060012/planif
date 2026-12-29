{{-- Que faire des employés déjà enregistrés. Attend $import, $policies et $existing. --}}
@if ($existing > 0)
    <x-form class="rh-card app-pad app-inline-form" :action="route('imports.policy', $import)" method="put" data-autosubmit>
        <label for="duplicate_policy">{{ $existing }} {{ $existing > 1 ? 'employés sont déjà enregistrés' : 'employé est déjà enregistré' }}</label>
        <select class="rh-input" id="duplicate_policy" name="duplicate_policy">
            @foreach ($policies as $key => $label)<option value="{{ $key }}" @selected($import->duplicate_policy->value === $key)>{{ $label }}</option>@endforeach
        </select>
        <button type="submit" class="rh-btn rh-btn--secondary" data-nojs>Appliquer</button>
        <span class="rh-meta">Une mise à jour ne vide jamais une donnée : une cellule vide laisse la valeur actuelle.</span>
    </x-form>
@endif
