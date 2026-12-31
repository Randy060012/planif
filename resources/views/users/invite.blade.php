@extends('layouts.app')

@section('title', 'Inviter un utilisateur')

@section('content')
    <x-form class="app-form" :action="route('settings.users.store')">
        <x-head title="Inviter un utilisateur" subtitle="Paramètres · Utilisateurs" />
        <div class="rh-card rh-fill">
            <x-section title="Personne" help="Elle choisira elle-même son mot de passe." columns="is-2">
                <x-field name="name" label="Nom" maxlength="150" required />
                <x-field name="email" label="E-mail" type="email" maxlength="190" required />
            </x-section>
            <x-section title="Rôle" help="Valable pour cette entreprise seulement.">
                <fieldset class="rh-choices rh-wide">
                    <legend class="rh-sr">Rôle</legend>
                    @foreach (['admin' => 'Toute l’entreprise, utilisateurs et paramètres compris', 'grh' => 'Sites, contrats, employés, import, planning et audit', 'planificateur' => 'Planning, modèles et exports ; le reste en lecture'] as $role => $help)
                        <label><input type="radio" name="role" value="{{ $role }}" @checked(old('role') === $role) required>{{ $roles[$role] }}<small>{{ $help }}</small></label>
                    @endforeach
                </fieldset>
                @error('role')<p class="rh-error rh-wide">{{ $message }}</p>@enderror
            </x-section>
        </div>
        <x-actions note="Le lien d’activation s’affichera aussi à l’écran, une seule fois.">
            <x-link-button :href="route('settings.users.index')">Retour</x-link-button>
            <x-button>Envoyer l’invitation</x-button>
        </x-actions>
    </x-form>
@endsection
