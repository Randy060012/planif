@extends('layouts.base')

@section('body')
    <main class="rh-login">
        <section class="rh-login__brand">
            <strong>{{ config('app.name') }}</strong>
            <div class="rh-login__week" aria-hidden="true">
                <i class="g"></i><i class="g"></i><i class="g"></i><i></i><i class="g"></i><i></i><i></i><i class="b"></i><i class="b"></i><i></i><i class="g w"></i><i></i><i></i><i></i><i class="g"></i><i class="o"></i><i class="g w"></i><i></i><i></i><i class="b"></i><i></i><i class="g w"></i><i></i><i class="g"></i><i class="g"></i>
            </div>
            <p>Les plannings de toutes vos équipes, site par site.</p>
        </section>
        <div class="rh-login__form">
            @if (session('notice'))
                <div class="rh-alert rh-alert--success" role="status"><span aria-hidden="true">✓</span><div>{{ session('notice') }}</div></div>
            @endif
            @yield('content')
        </div>
    </main>
@endsection
