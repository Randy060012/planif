@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
    <div class="rh-head">
        <div>
            <h1 class="rh-title">Tableau de bord</h1>
            <span class="rh-meta">{{ $business->name }}</span>
        </div>
    </div>

    @unless ($business->is_active)
        <div class="rh-alert rh-alert--warning" role="status">Cette entreprise est désactivée : ses données restent consultables, mais aucune affectation ne peut être ajoutée.</div>
    @endunless

    <section class="rh-card rh-box">
        <h2 class="rh-section">Entreprise active</h2>
        <ul class="rh-list">
            <li><span>Secteur</span><b>{{ $business->sector ?? 'Non renseigné' }}</b></li>
            <li><span>Fuseau horaire</span><b>{{ $business->timezone }}</b></li>
            <li><span>Votre rôle</span><b>{{ $role?->label() ?? 'Propriétaire' }}</b></li>
        </ul>
    </section>
@endsection
