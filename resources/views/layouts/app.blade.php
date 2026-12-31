@extends('layouts.base')

@section('body')
    <a class="rh-sr app-skip" href="#contenu">Aller au contenu</a>
    <div class="rh-shell" data-shell>
        <nav @class(['rh-nav', 'rh-nav--rail' => ! $menuIsOpen]) aria-label="Menu principal" data-nav>
            <div class="rh-nav__top">
                <b>{{ config('app.name') }}</b>
                <button type="button" class="rh-icon-btn app-nav-toggle" data-nav-toggle aria-label="{{ $menuIsOpen ? 'Replier le menu' : 'Déplier le menu' }}"><x-icon name="chevrons-right" /></button>
            </div>
            @foreach ($menu as $item)
                <a href="{{ $item['url'] }}" title="{{ $item['label'] }}" @if ($item['current']) aria-current="page" @endif><x-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span></a>
            @endforeach
            <form class="app-logout" method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Déconnexion"><x-icon name="log-out" /><span>Déconnexion</span></button>
            </form>
        </nav>
        <div>
            <header class="rh-top">
                <div class="rh-row">
                    <button type="button" class="rh-round rh-menu-btn" data-menu aria-label="Ouvrir le menu" aria-expanded="false"><x-icon name="menu" /></button>
                    @if ($activeBusiness && $availableBusinesses->count() > 1)
                        <details class="app-dropdown" data-dropdown>
                            <summary class="rh-switch"><x-icon name="building-2" /><span class="rh-sr">Entreprise active :</span>{{ $activeBusiness->name }}<x-icon name="chevron-down" /></summary>
                            <form method="post" action="{{ route('business.activate') }}">
                                @csrf
                                <ul class="rh-card rh-menu">
                                    @foreach ($availableBusinesses as $business)
                                        <li><button type="submit" name="business" value="{{ $business->id }}" @if ($business->is($activeBusiness)) aria-current="true" @endif>@if ($business->is($activeBusiness))✓ @endif{{ $business->name }}<br><span class="rh-meta">{{ $business->sector ?? 'Secteur non renseigné' }}{{ $business->is_active ? '' : ' · désactivée' }}</span></button></li>
                                    @endforeach
                                </ul>
                            </form>
                        </details>
                    @elseif ($activeBusiness)
                        <span class="rh-switch app-static"><x-icon name="building-2" />{{ $activeBusiness->name }}</span>
                    @endif
                </div>
                <div class="rh-row">
                    <span class="rh-meta rh-only-large">{{ auth()->user()->name }}{{ $roleLabel ? ', '.$roleLabel : '' }}</span>
                    <span class="rh-avatar" aria-hidden="true">{{ $initials }}</span>
                </div>
            </header>
            <main class="rh-main" id="contenu">
                <x-flash />
                @yield('content')
            </main>
        </div>
    </div>
@endsection
