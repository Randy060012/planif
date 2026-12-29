{{-- Mise en page des pages connectées. Le menu latéral arrive en phase 2. --}}
@extends('layouts.base')

@section('body')
    <div class="app-page">
        <header class="rh-top">
            <div class="rh-row">
                @yield('business')
            </div>
            <div class="rh-row">
                <span class="rh-meta rh-only-large">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rh-btn rh-btn--secondary"><x-icon name="log-out" />Déconnexion</button>
                </form>
            </div>
        </header>
        <main class="rh-main">
            @yield('content')
        </main>
    </div>
@endsection
