<?php

namespace App\Exports;

use App\Enums\ImportField;
use App\Models\ContractType;
use App\Models\Site;
use App\Services\BusinessContext;
use App\Services\SettingsRepository;
use App\Support\Period;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Modèle Excel : les colonnes attendues et une ligne d'exemple à remplacer.
 */
class ImportTemplate extends StringValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithStyles, WithTitle
{
    public function __construct(
        private readonly BusinessContext $context,
        private readonly SettingsRepository $settings,
    ) {}

    public function title(): string
    {
        return 'Employés';
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            array_map(fn (ImportField $field) => $field->label(), ImportField::cases()),
            [
                $this->settings->get('matricule_format'),
                'Exemple',
                'Alex',
                $this->settings->get(SettingsRepository::PHONE_PREFIX).'555010101',
                'alex@example.com',
                Site::where('is_active', true)->orderBy('name')->first()->name ?? 'Site Nord',
                ContractType::where('is_active', true)->orderBy('name')->first()->name ?? 'CDI',
                Period::day(null, $this->context->business()->timezone)->format('d/m/Y'),
                '',
                'Actif',
            ],
        ];
    }

    public function styles(Worksheet $sheet): void
    {
        $sheet->getStyle('1:1')->getFont()->setBold(true);
        // Colonnes au format texte : Excel garde les zéros et le « + » des numéros.
        $sheet->getStyle('A:J')->getNumberFormat()->setFormatCode('@');
        $sheet->freezePane('A2');
    }
}
