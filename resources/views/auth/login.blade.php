@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
    <div>
        <h1 class="rh-title">Se connecter</h1>
        <span class="rh-meta">Accédez à l’espace de votre entreprise.</span>
    </div>
    <x-form :action="route('login.store')" global class="app-guest-form">
        <x-field name="email" label="E-mail" type="email" autocomplete="username" required autofocus />
        <x-field name="password" label="Mot de passe" type="password" autocomplete="current-password" required />
        <x-button>Se connecter</x-button>
    </x-form>
    <a class="rh-link app-center" href="{{ route('password.request') }}">Mot de passe oublié ?</a>
@endsection
