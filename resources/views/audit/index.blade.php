@extends('layouts.app')

@section('title', 'Audit')

@section('content')
    <x-head title="Journal d’audit" subtitle="Toutes les actions de l’entreprise, avec leur auteur. Lecture seule." />
    <div class="rh-card rh-fill">
        <table class="rh-table" data-table data-url="{{ route('audit.data') }}" data-recherche="Employé, site ou valeur" aria-label="Journal d’audit">
            <thead>
                <tr>
                    <th scope="col">Date</th>
                    <th scope="col" data-orderable="false" data-filter="Utilisateur" data-values="{{ $users->join('|') }}">Utilisateur</th>
                    <th scope="col" data-orderable="false" data-filter="Action" data-values="{{ $actions->join('|') }}">Action</th>
                    <th scope="col" data-orderable="false" data-filter="Objet" data-values="{{ $entities->join('|') }}">Objet</th>
                    <th scope="col" data-orderable="false">Concerne</th>
                    <th scope="col" data-orderable="false" class="app-wrap">Changement</th>
                    <th scope="col" data-orderable="false">Adresse IP</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <noscript><div class="rh-alert rh-alert--warning">Cette liste a besoin de JavaScript.</div></noscript>
@endsection
