{{-- Étapes de l'import. Attend $step, de 1 à 5. --}}
<section class="rh-card app-pad">
    <ol class="rh-steps">
        @foreach (['Dépôt', 'Colonnes', 'Valeurs', 'Aperçu', 'Confirmation'] as $index => $name)
            <li @class(['is-done' => $index + 1 < $step]) @if ($index + 1 === $step) aria-current="step" @endif><b>{{ $index + 1 < $step ? '✓' : $index + 1 }}</b>{{ $name }}</li>
        @endforeach
    </ol>
</section>
