@extends('layouts.guest')

@section('title', 'Lien expiré')

@section('content')
    <div>
        <h1 class="rh-title">Ce lien n’est plus valable</h1>
        <span class="rh-meta">Il a déjà servi ou il a expiré.</span>
    </div>
    @if ($isInvitation)
        <p>Demandez une nouvelle invitation à la personne qui gère les utilisateurs de votre entreprise. Si votre compte est déjà actif, connectez-vous.</p>
        <x-link-button :href="route('login')" kind="primary">Aller à la connexion</x-link-button>
    @else
        <x-link-button :href="route('password.request')" kind="primary">Refaire une demande</x-link-button>
    @endif
@endsection
