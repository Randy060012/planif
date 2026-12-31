@extends('layouts.guest')

@section('title', 'Mot de passe oublié')

@section('content')
    <div>
        <h1 class="rh-title">Mot de passe oublié</h1>
        <span class="rh-meta">Saisissez votre adresse : vous recevrez un lien pour choisir un nouveau mot de passe.</span>
    </div>
    <x-form :action="route('password.email')" global class="app-guest-form">
        <x-field name="email" label="E-mail" type="email" autocomplete="username" required autofocus />
        <x-button>Envoyer le lien</x-button>
    </x-form>
    <a class="rh-link app-center" href="{{ route('login') }}">Retour à la connexion</a>
@endsection
