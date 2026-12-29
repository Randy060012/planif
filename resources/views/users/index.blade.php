@extends('layouts.app')

@section('title', 'Utilisateurs')

@section('content')
    <x-head title="Utilisateurs" subtitle="Équipe de l’entreprise active">
        <x-link-button :href="route('settings.edit')">Paramètres</x-link-button>
        <x-link-button :href="route('settings.users.create')" kind="primary" icon="plus" data-modal>Inviter</x-link-button>
    </x-head>
    @if ($invitations->isNotEmpty())
        <section class="rh-card rh-box">
            <h2 class="rh-section">Invitations en attente</h2>
            <ul class="rh-list">
                @foreach ($invitations as $invitation)
                    <li>
                        <span><b>{{ $invitation->user->name }}</b> <span class="rh-meta">{{ $invitation->email }} · {{ $invitation->role->label() }}</span></span>
                        <span class="rh-row">
                            @if ($invitation->expires_at->isPast())<x-badge kind="warning" symbol="▲">Expirée</x-badge>@else<span class="rh-meta">Expire {{ $invitation->expires_at->locale('fr')->diffForHumans() }}</span>@endif
                            <x-form :action="route('settings.users.resend', $invitation)"><button type="submit" class="rh-link">Renvoyer</button></x-form>
                            <x-form :action="route('settings.users.revoke', $invitation)" method="delete" data-confirm="Annuler cette invitation ?" data-confirm-text="Le lien déjà transmis ne fonctionnera plus." data-confirm-button="Annuler l’invitation"><button type="submit" class="rh-link">Annuler</button></x-form>
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
    <div class="rh-card rh-fill">
        <table class="rh-table" data-table data-memoire="utilisateurs-{{ app(App\Services\BusinessContext::class)->id() }}" data-recherche="Nom ou e-mail">
            <thead><tr><th scope="col">Nom</th><th scope="col">E-mail</th><th scope="col" data-filter="Rôle">Rôle</th><th scope="col" data-filter="Statut">Statut</th><th scope="col" data-orderable="false" class="is-num"><span class="rh-sr">Actions</span></th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    @php($isSelf = $user->is(auth()->user()))
                    <tr>
                        <th scope="row" data-label="Nom">{{ $user->name }}{{ $isSelf ? ' (vous)' : '' }}</th>
                        <td data-label="E-mail">{{ $user->email }}</td>
                        <td data-label="Rôle" data-search="{{ $user->pivot->role->label() }}" data-order="{{ $user->pivot->role->label() }}">
                            @if (! $isSelf && auth()->user()->can('update', $user))
                                <x-form class="rh-row" :action="route('settings.users.role', $user)" method="put" data-autosubmit>
                                    <label class="rh-sr" for="role-{{ $user->id }}">Rôle de {{ $user->name }}</label>
                                    <select class="rh-input" id="role-{{ $user->id }}" name="role">
                                        @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected($user->pivot->role->value === $value)>{{ $label }}</option>@endforeach
                                    </select>
                                    <button type="submit" class="rh-link" data-nojs>Enregistrer</button>
                                </x-form>
                            @else
                                {{ $user->pivot->role->label() }}
                            @endif
                        </td>
                        <td data-label="Statut" data-search="{{ $user->is_active ? 'Actif' : 'Inactif' }}"><x-active-badge :active="$user->is_active" /></td>
                        <td>
                            @unless ($isSelf)
                                <div class="app-row-actions">
                                    @can('manageAccount', $user)
                                        @if ($user->is_active)
                                            <x-form :action="route('settings.users.reset-link', $user)"><button type="submit" class="rh-link">Lien de réinitialisation</button></x-form>
                                        @endif
                                        <x-form :action="route('settings.users.status', $user)" method="put" :data-confirm="$user->is_active ? 'Désactiver le compte de '.$user->name.' ?' : 'Réactiver le compte de '.$user->name.' ?'" :data-confirm-text="$user->is_active ? 'Cette personne ne pourra plus se connecter et ses sessions seront fermées.' : 'Cette personne pourra de nouveau se connecter.'"><button type="submit" class="rh-link">{{ $user->is_active ? 'Désactiver' : 'Réactiver' }}</button></x-form>
                                    @endcan
                                    @can('update', $user)
                                        <x-form :action="route('settings.users.detach', $user)" method="delete" :data-confirm="'Retirer '.$user->name.' de l’entreprise ?'" data-confirm-text="Son compte reste actif dans ses autres entreprises." data-confirm-button="Retirer"><button type="submit" class="rh-link">Retirer</button></x-form>
                                    @endcan
                                </div>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
