<?php

namespace App\Services\Import;

/**
 * Contenu lu d'une feuille : en-têtes et lignes non vides, tout en texte.
 */
final class ImportSheet
{
    /**
     * @param  list<string>  $sheets  feuilles du fichier
     * @param  list<string>  $headers  en-têtes, tous différents
     * @param  array<int, list<string>>  $rows  numéro de ligne du fichier => cellules
     */
    public function __construct(
        public readonly array $sheets,
        public readonly string $sheet,
        public readonly array $headers,
        public readonly array $rows,
    ) {}

    /**
     * Première valeur non vide de chaque colonne.
     *
     * @return list<string>
     */
    public function samples(): array
    {
        return array_map(function (int $column): string {
            foreach ($this->rows as $cells) {
                if ($cells[$column] !== '') {
                    return mb_substr($cells[$column], 0, 60);
                }
            }

            return '';
        }, array_keys($this->headers));
    }
}
