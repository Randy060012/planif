{{-- Page d'erreur : ni base de données, ni session, ni détail technique. --}}
@extends('layouts.base')

@section('body')
    <main class="app-error">
        <div class="rh-card rh-box">
            <span class="rh-meta">Erreur @yield('code')</span>
            <h1 class="rh-title">@yield('title')</h1>
            <p>@yield('message')</p>
            <a class="rh-btn rh-btn--primary" href="{{ url('/tableau-de-bord') }}">Retour au tableau de bord</a>
        </div>
    </main>
@endsection
