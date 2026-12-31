@extends('layouts.guest')

@section('title', 'Choisir un mot de passe')

@section('content')
    <div>
        <h1 class="rh-title">Choisir un mot de passe</h1>
        <span class="rh-meta">10 caractères au minimum.</span>
    </div>
    <x-form :action="route('password.update', $token)" global class="app-guest-form">
        @if ($email !== '')
            <input type="hidden" name="email" value="{{ $email }}">
        @endif
        <x-field name="password" label="Mot de passe" type="password" autocomplete="new-password" minlength="10" required autofocus />
        <x-field name="password_confirmation" label="Confirmer le mot de passe" type="password" autocomplete="new-password" minlength="10" required />
        <x-button>Enregistrer</x-button>
    </x-form>
@endsection
