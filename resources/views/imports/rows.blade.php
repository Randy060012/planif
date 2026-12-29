{{-- Table des lignes, traitée par le serveur. Attend $import et $statuses. --}}
<div class="rh-card rh-fill">
    <table class="rh-table" id="lignes" data-table data-url="{{ route('imports.data', $import) }}" data-recherche="Nom, matricule ou site" aria-label="Lignes du fichier">
        <thead>
            <tr>
                <th scope="col" class="is-num">Ligne</th>
                <th scope="col">Matricule</th>
                <th scope="col">Nom</th>
                <th scope="col" data-filter="Site" data-values="{{ implode('|', $import->mapping['distinct']['home_site'] ?? []) }}">Site</th>
                <th scope="col" data-orderable="false">Contrat</th>
                <th scope="col" data-filter="Résultat" data-values="{{ collect($statuses)->map(fn ($status) => $status->badge()[0])->join('|') }}">Résultat</th>
                <th scope="col" data-orderable="false" class="app-wrap">Motif</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>
<noscript><div class="rh-alert rh-alert--warning">Cette liste a besoin de JavaScript.</div></noscript>
