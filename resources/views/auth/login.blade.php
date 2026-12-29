@extends('layouts.base')

@section('title', 'Connexion')

@section('body')
    <main class="rh-login">
        <section class="rh-login__brand">
            <strong>{{ config('app.name') }}</strong>
            <div class="rh-login__week" aria-hidden="true">
                <i class="g"></i><i class="g"></i><i class="g"></i><i></i><i class="g"></i><i></i><i></i><i class="b"></i><i class="b"></i><i></i><i class="g w"></i><i></i><i></i><i></i><i class="g"></i><i class="o"></i><i class="g w"></i><i></i><i></i><i class="b"></i><i></i><i class="g w"></i><i></i><i class="g"></i><i class="g"></i>
            </div>
            <p>Les plannings de toutes vos équipes, site par site.</p>
        </section>
        <form class="rh-login__form" method="post" action="{{ route('login.store') }}">
            @csrf
            <div>
                <h1 class="rh-title">Se connecter</h1>
                <span class="rh-meta">Accédez à l’espace de votre entreprise.</span>
            </div>
            <x-field name="email" label="E-mail" type="email" autocomplete="username" required autofocus />
            <x-field name="password" label="Mot de passe" type="password" autocomplete="current-password" required />
            <button type="submit" class="rh-btn rh-btn--primary">Se connecter</button>
        </form>
    </main>
@endsection
