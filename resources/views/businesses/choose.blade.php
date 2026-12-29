@extends('layouts.app')

@section('title', $figures ? 'Mes entreprises' : "Choix de l'entreprise")

@section('content')
    <x-head :title="$figures ? 'Mes entreprises' : 'Choisir une entreprise'" subtitle="Cliquez sur une entreprise pour y travailler. Vous pourrez en changer à tout moment depuis l’en-tête.">
        @can('businesses.manage')<x-link-button :href="route('businesses.create')" kind="primary" icon="plus">Nouvelle entreprise</x-link-button>@endcan
    </x-head>
    @if ($businesses->isEmpty())
        <div class="rh-card rh-empty"><p>{{ auth()->user()->is_owner ? 'Aucune entreprise pour le moment. Créez la première.' : 'Votre compte n’est rattaché à aucune entreprise. Contactez un responsable.' }}</p></div>
    @else
        <x-business-cards :businesses="$businesses" :current="$current" :figures="$figures" />
    @endif
@endsection
