@extends('layouts.app')

@section('title', "Choix de l'entreprise")

@section('content')
    <div class="rh-head">
        <div>
            <h1 class="rh-title">Choisir une entreprise</h1>
            <span class="rh-meta">Vous pourrez en changer à tout moment depuis l’en-tête.</span>
        </div>
    </div>

    @error('business')
        <div class="rh-alert rh-alert--danger" role="alert">{{ $message }}</div>
    @enderror

    @if ($businesses->isEmpty())
        <div class="rh-card rh-empty">
            <p>Votre compte n’est rattaché à aucune entreprise. Contactez un responsable.</p>
        </div>
    @else
        <form class="app-choices" method="post" action="{{ route('business.activate') }}">
            @csrf
            @foreach ($businesses as $business)
                <button type="submit" name="business" value="{{ $business->id }}" class="rh-card rh-site app-choice" @if ($business->is($current)) aria-current="true" @endif>
                    <span class="rh-section">{{ $business->name }}</span>
                    <span class="rh-row">
                        <span class="rh-meta">{{ $business->sector ?? 'Secteur non renseigné' }}</span>
                        @if ($business->is($current))
                            <span class="rh-badge rh-badge--success"><span aria-hidden="true">✓</span><span>Active</span></span>
                        @endif
                        @unless ($business->is_active)
                            <span class="rh-badge">Désactivée</span>
                        @endunless
                    </span>
                </button>
            @endforeach
        </form>
    @endif
@endsection
