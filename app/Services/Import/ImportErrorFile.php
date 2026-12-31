<?php

namespace App\Services\Import;

use App\Enums\ImportRowStatus;
use App\Models\Import;
use App\Support\SpreadsheetCell;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lignes en erreur : numéro, motif, puis les données d'origine à corriger.
 */
class ImportErrorFile
{
    public function download(Import $import): StreamedResponse
    {
        $rows = $import->rows()->where('status', ImportRowStatus::Error)->orderBy('row_number')->get();
        $headers = $import->mapping['headers'] ?? [];

        return response()->streamDownload(function () use ($rows, $headers): void {
            $output = fopen('php://output', 'w');
            // Marque UTF-8 : Excel affiche alors les accents.
            fwrite($output, "\u{FEFF}");
            $this->line($output, ['Ligne', 'Motif', ...$headers]);

            foreach ($rows as $row) {
                $this->line($output, [(string) $row->row_number, implode(' ', $row->messages), ...array_map(fn (string $header) => (string) ($row->raw_data[$header] ?? ''), $headers)]);
            }

            fclose($output);
        }, "erreurs-import-{$import->id}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $output
     * @param  list<string>  $cells
     */
    private function line($output, array $cells): void
    {
        fputcsv($output, array_map(SpreadsheetCell::safe(...), $cells), ';', '"', '');
    }
}
