<?php

namespace App\Services\Import;

use App\Exceptions\ImportRejected;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;
use ZipArchive;

/**
 * Lit un .xlsx ou un .csv en texte. Aucune formule n'est calculée : une cellule
 * « =1+1 » reste le texte « =1+1 ».
 */
class SpreadsheetReader
{
    private const CHUNK = 500;

    private const MAX_CELL = 500;

    /**
     * @throws ImportRejected fichier illisible, vide ou trop long
     */
    public function read(string $path, bool $csv, ?string $sheet, int $headerRow, int $maxRows): ImportSheet
    {
        [$sheets, $sheet, $lines] = $csv ? [['CSV'], 'CSV', $this->csv($path)] : $this->workbook($path, (string) $sheet, $headerRow);

        $headers = [];
        $rows = [];

        foreach ($lines as $number => $cells) {
            if ($number < $headerRow) {
                continue;
            }

            $cells = array_map(fn (string $cell) => mb_substr(ImportText::clean($cell), 0, self::MAX_CELL), array_slice($cells, 0, config('planning.import.max_columns')));

            if ($number === $headerRow) {
                $headers = $cells;

                continue;
            }

            if (implode('', $cells) === '') {
                continue;
            }

            $rows[$number] = $cells;

            if (count($rows) > $maxRows) {
                throw new ImportRejected("Le fichier dépasse {$maxRows} lignes. Découpez-le en plusieurs fichiers.");
            }
        }

        if (implode('', $headers) === '') {
            throw new ImportRejected("La ligne d'en-tête {$headerRow} est vide. Indiquez la ligne qui contient les titres des colonnes.");
        }

        if ($rows === []) {
            throw new ImportRejected("Aucune ligne sous l'en-tête. Vérifiez la feuille et la ligne d'en-tête.");
        }

        // Une colonne sans titre mais remplie reste visible ; une colonne vide disparaît.
        $width = max(array_map(fn (array $cells) => $this->width($cells), [$headers, ...$rows]));
        $fit = fn (array $cells) => array_slice(array_pad($cells, $width, ''), 0, $width);

        return new ImportSheet($sheets, $sheet, $this->headers($fit($headers)), array_map($fit, $rows));
    }

    /**
     * Contrôle du contenu, indépendant de l'extension annoncée.
     *
     * @throws ImportRejected
     */
    public function assertSafe(string $path, bool $csv): void
    {
        if ($csv) {
            $start = (string) file_get_contents($path, length: 4096);
            $utf16 = str_starts_with($start, "\xFF\xFE") || str_starts_with($start, "\xFE\xFF");

            if (! $utf16 && str_contains($start, "\0")) {
                throw new ImportRejected("Ce fichier n'est pas un CSV. Enregistrez votre liste au format Excel (.xlsx) ou CSV.");
            }

            return;
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true || $zip->locateName('xl/workbook.xml') === false) {
            throw new ImportRejected("Ce fichier n'est pas un classeur Excel lisible. Enregistrez-le de nouveau au format .xlsx ou CSV.");
        }

        $size = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            $size += $entry['size'];

            if (str_ends_with(strtolower($entry['name']), 'vbaproject.bin')) {
                throw new ImportRejected('Ce fichier contient des macros. Enregistrez-le au format Excel (.xlsx) ou CSV.');
            }
        }

        $zip->close();

        if ($size > config('planning.import.max_unpacked_mb') * 1024 * 1024) {
            throw new ImportRejected('Ce classeur est trop volumineux une fois ouvert. Gardez seulement la liste des employés.');
        }
    }

    /** Position de la dernière cellule remplie. */
    private function width(array $cells): int
    {
        return max(array_keys(array_filter($cells, fn (string $cell) => $cell !== ''))) + 1;
    }

    /**
     * Titres vides nommés d'après la colonne, doublons numérotés.
     *
     * @param  list<string>  $cells
     * @return list<string>
     */
    private function headers(array $cells): array
    {
        $names = [];

        foreach ($cells as $index => $cell) {
            $name = $cell === '' ? 'Colonne '.Coordinate::stringFromColumnIndex($index + 1) : mb_substr($cell, 0, 100);
            $unique = $name;

            for ($copy = 2; in_array($unique, $names, true); $copy++) {
                $unique = "{$name} ({$copy})";
            }

            $names[] = $unique;
        }

        return $names;
    }

    /**
     * @return iterable<int, list<string>>
     */
    private function csv(string $path): iterable
    {
        $content = (string) file_get_contents($path);

        $content = match (true) {
            str_starts_with($content, "\xEF\xBB\xBF") => substr($content, 3),
            str_starts_with($content, "\xFF\xFE") => mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16LE'),
            str_starts_with($content, "\xFE\xFF") => mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16BE'),
            mb_check_encoding($content, 'UTF-8') => $content,
            default => mb_convert_encoding($content, 'UTF-8', 'Windows-1252'),
        };
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $separator = $this->separator(strtok($content, "\n") ?: '');

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        for ($number = 1; ($cells = fgetcsv($stream, null, $separator, '"', '')) !== false; $number++) {
            yield $number => array_map('strval', $cells);
        }

        fclose($stream);
    }

    private function separator(string $line): string
    {
        $counts = array_combine([';', ',', "\t"], array_map(fn (string $separator) => substr_count($line, $separator), [';', ',', "\t"]));
        arsort($counts);

        return max($counts) === 0 ? ';' : array_key_first($counts);
    }

    /**
     * @return list<string>
     */
    public function sheetNames(string $path): array
    {
        return array_map('strval', array_keys($this->sheets($path)));
    }

    /**
     * @return array<string, int> feuille => nombre de lignes annoncé
     */
    private function sheets(string $path): array
    {
        try {
            return array_column((new Xlsx)->listWorksheetInfo($path), 'totalRows', 'worksheetName');
        } catch (Throwable) {
            throw new ImportRejected("Ce classeur n'est pas lisible. Enregistrez-le de nouveau au format .xlsx ou CSV.");
        }
    }

    /**
     * @return array{0: list<string>, 1: string, 2: iterable<int, list<string>>}
     */
    private function workbook(string $path, string $sheet, int $headerRow): array
    {
        $sheets = $this->sheets($path);

        if (! isset($sheets[$sheet])) {
            throw new ImportRejected("Cette feuille n'existe pas dans le fichier.");
        }

        return [array_map('strval', array_keys($sheets)), $sheet, $this->sheetRows($path, $sheet, $headerRow, (int) $sheets[$sheet])];
    }

    /**
     * Lecture par blocs de 500 lignes. Un classeur peut annoncer un million de
     * lignes mises en forme mais vides : quatre blocs vides de suite l'arrêtent.
     *
     * @return iterable<int, list<string>>
     */
    private function sheetRows(string $path, string $sheet, int $headerRow, int $total): iterable
    {
        $columns = config('planning.import.max_columns');
        $empty = 0;

        for ($first = $headerRow; $first <= $total && $empty < 4; $first += self::CHUNK) {
            $last = min($total, $first + self::CHUNK - 1);
            $reader = new Xlsx;
            $reader->setLoadSheetsOnly([$sheet]);
            $reader->setReadFilter(new RowWindow($first, $last, $columns));

            try {
                $workbook = $reader->load($path);
            } catch (Throwable) {
                throw new ImportRejected("Ce classeur n'est pas lisible. Enregistrez-le de nouveau au format .xlsx ou CSV.");
            }

            $worksheet = $workbook->getSheet(0);
            $width = min($columns, Coordinate::columnIndexFromString($worksheet->getHighestDataColumn()));
            $empty++;

            for ($row = $first; $row <= min($last, $worksheet->getHighestDataRow()); $row++) {
                $cells = [];

                for ($column = 1; $column <= $width; $column++) {
                    $cells[] = $worksheet->cellExists([$column, $row]) ? $this->text($worksheet->getCell([$column, $row])) : '';
                }

                if (implode('', $cells) !== '') {
                    $empty = 0;
                }

                yield $row => $cells;
            }

            // Rompt les références croisées entre feuilles et cellules.
            $workbook->disconnectWorksheets();
        }
    }

    private function text(Cell $cell): string
    {
        $value = $cell->getValue();

        if ($value instanceof RichText) {
            return $value->getPlainText();
        }

        if ($cell->getDataType() !== DataType::TYPE_NUMERIC) {
            return is_bool($value) ? ($value ? 'Oui' : 'Non') : (string) $value;
        }

        if (Date::isDateTime($cell)) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        // « 00042 » : le nombre 42 affiché avec des zéros garde ses zéros.
        if (preg_match('/^0{2,}$/', (string) $cell->getStyle()->getNumberFormat()->getFormatCode(), $zeros) === 1) {
            return str_pad((string) (int) $value, strlen($zeros[0]), '0', STR_PAD_LEFT);
        }

        return floor((float) $value) === (float) $value ? sprintf('%.0F', $value) : (string) $value;
    }
}
