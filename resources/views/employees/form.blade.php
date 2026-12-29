@extends('layouts.app')

@section('title', $employee->exists ? 'Modifier un employé' : 'Ajouter un employé')

@section('content')
    <x-form class="app-form" :action="$employee->exists ? route('employees.update', $employee) : route('employees.store')" :method="$employee->exists ? 'put' : 'post'">
        <x-head :title="$employee->exists ? $employee->first_name.' '.$employee->last_name : 'Ajouter un employé'" subtitle="Employés" />
        <div class="rh-cols">
            <div class="rh-card rh-fill rh-c8">
                <x-section title="Identité" help="Le matricule est unique dans l’entreprise.">
                    <x-field name="first_name" label="Prénom" :value="$employee->first_name" maxlength="100" required />
                    <x-field name="last_name" label="Nom" :value="$employee->last_name" maxlength="100" required />
                    <x-field name="matricule" label="Matricule" :value="$employee->matricule" maxlength="40" :help="$employee->exists ? null : 'Vide : numéroté sur le format '.$matriculeFormat.'.'" />
                </x-section>
                <x-section title="Contact" help="Facultatif." columns="is-2">
                    <x-field name="phone" label="Téléphone" type="tel" :value="$employee->phone" :help="'Sans indicatif, le préfixe '.$phonePrefix.' est ajouté.'" />
                    <x-field name="email" label="E-mail" type="email" :value="$employee->email" maxlength="190" />
                </x-section>
                <x-section title="Contrat" help="Le quota vient du type de contrat.">
                    <x-select name="home_site_id" label="Site de rattachement" :options="$sites" :value="$employee->home_site_id" placeholder="Choisir" required />
                    <x-select name="contract_type_id" label="Type de contrat" :options="$contracts->pluck('name', 'id')" :value="$employee->contract_type_id" placeholder="Choisir" required />
                    <x-select name="status" label="Statut" :options="['active' => 'Actif', 'inactive' => 'Inactif']" :value="$employee->status->value" />
                    <x-field name="start_date" label="Date de début" type="date" :value="$employee->start_date?->toDateString()" required />
                    <x-field name="end_date" label="Date de fin" type="date" :value="$employee->end_date?->toDateString()" />
                </x-section>
                <x-section title="Quota personnalisé" help="Vide : celui du contrat." columns="is-2">
                    <x-field name="weekly_hours_override" label="Heures par semaine" :value="$employee->weekly_hours_override !== null ? App\Support\Format::number($employee->weekly_hours_override) : null" inputmode="decimal" />
                    <x-field name="monthly_hours_override" label="Heures par mois" :value="$employee->monthly_hours_override !== null ? App\Support\Format::number($employee->monthly_hours_override) : null" inputmode="decimal" />
                </x-section>
                <x-section title="Notes" help="Visibles par toute l’équipe RH.">
                    <x-field name="notes" label="Notes" type="textarea" :value="$employee->notes" wide hide-label maxlength="2000" />
                </x-section>
            </div>
            <aside class="rh-c4 rh-stack">
                <section class="rh-card rh-box">
                    <h2 class="rh-section">Quotas des contrats</h2>
                    <ul class="rh-list">
                        @foreach ($contracts as $contract)
                            <li><b>{{ $contract->name }}</b><span class="rh-num">{{ App\Support\Format::number($contract->weekly_hours) }} h par semaine · {{ App\Support\Format::number($contract->monthly_hours) }} h par mois</span></li>
                        @endforeach
                    </ul>
                </section>
            </aside>
        </div>
        <x-actions note="Prénom, nom, site, contrat et date de début sont obligatoires.">
            <x-link-button :href="$employee->exists ? route('employees.show', $employee) : route('employees.index')">Retour</x-link-button>
            <x-button>{{ $employee->exists ? 'Enregistrer l’employé' : 'Ajouter l’employé' }}</x-button>
        </x-actions>
    </x-form>
@endsection
