<?php

namespace App\Exports;

use App\Services\Reports\Report;
use App\Support\SpreadsheetCell;
use DateTimeInterface;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Feuille avec l'entreprise, la portée et la période en tête. Tout texte est
 * écrit comme du texte : aucune formule ne peut venir d'une donnée.
 */
class ReportSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    private const HEADER_ROW = 5;

    /**
     * @param  list<string>  $headings
     * @param  list<list<string|int|float|DateTimeInterface>>  $lines
     */
    public function __construct(
        private readonly string $title,
        private readonly Report $report,
        private readonly string $generatedAt,
        private readonly array $headings,
        private readonly array $lines,
    ) {}

    public function title(): string
    {
        return $this->title;
    }

    /**
     * @return list<list<string|int|float|DateTimeInterface>>
     */
    public function array(): array
    {
        return [
            [$this->report->business->name],
            [$this->report->scope().', '.$this->report->period->label()],
            ["Généré le {$this->generatedAt}"],
            [''],
            $this->headings,
            ...$this->lines,
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit(SpreadsheetCell::safe($value), DataType::TYPE_STRING);

            return true;
        }

        if ($value instanceof DateTimeInterface) {
            $cell->setValueExplicit(Date::PHPToExcel($value->format('Y-m-d')), DataType::TYPE_NUMERIC);
            $cell->getStyle()->getNumberFormat()->setFormatCode('dd/mm/yyyy');

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet): void
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle(self::HEADER_ROW.':'.self::HEADER_ROW)->getFont()->setBold(true);
        $sheet->freezePane('A'.(self::HEADER_ROW + 1));

        if ($this->lines !== []) {
            $sheet->setAutoFilter('A'.self::HEADER_ROW.':'.$sheet->getHighestColumn().$sheet->getHighestRow());
        }
    }
}
