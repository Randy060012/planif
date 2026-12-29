<?php

namespace App\Services\Import;

use App\Enums\EmployeeStatus;
use App\Enums\ImportField;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;

/**
 * Transforme une ligne du fichier en données d'employé. Un même objet traite
 * toutes les lignes d'un fichier ; il ne lit rien en base.
 */
final class RowNormalizer
{
    private const LENGTHS = ['matricule' => 40, 'last_name' => 100, 'first_name' => 100, 'email' => 190];

    /**
     * @param  array<int, string>  $columns  colonne => champ
     * @param  array<string, array<array-key, string>>  $values  champ => valeur du fichier => identifiant, « new » ou vide
     * @param  array<string, array<int|string, string>>  $options  champ => identifiants acceptés
     */
    public function __construct(
        private readonly array $columns,
        private readonly array $values,
        private readonly array $options,
        private readonly string $phonePrefix,
        private readonly bool $stripLeadingZero,
    ) {}

    /**
     * @param  list<string>  $cells
     * @return array{data: array<string, mixed>, errors: list<string>, warnings: list<string>}
     */
    public function normalize(array $cells): array
    {
        $raw = array_fill_keys(array_column(ImportField::cases(), 'value'), '');

        foreach ($this->columns as $column => $field) {
            $raw[$field] = ImportText::clean($cells[$column] ?? '');
        }

        [$errors, $warnings] = [[], []];

        foreach (ImportField::required() as $field) {
            if ($raw[$field->value] === '') {
                $errors[] = "{$field->label()} manquant.";
            }
        }

        foreach (self::LENGTHS as $field => $length) {
            if ($field !== 'email' && mb_strlen($raw[$field]) > $length) {
                $errors[] = ImportField::from($field)->label()." trop long ({$length} caractères maximum).";
            }
        }

        $phone = $raw['phone'] === '' ? null : PhoneNumber::normalize($raw['phone'], $this->phonePrefix, $this->stripLeadingZero);

        if ($raw['phone'] !== '' && $phone === null) {
            $warnings[] = 'Téléphone invalide, non importé.';
        }

        $email = $raw['email'] === '' ? null : mb_strtolower($raw['email']);

        if ($email !== null && (mb_strlen($email) > self::LENGTHS['email'] || filter_var($email, FILTER_VALIDATE_EMAIL) === false)) {
            $email = null;
            $warnings[] = 'E-mail invalide, non importé.';
        }

        $dates = [];

        foreach ([ImportField::StartDate, ImportField::EndDate] as $field) {
            $dates[$field->value] = $this->date($raw[$field->value]);

            if ($raw[$field->value] !== '' && $dates[$field->value] === null) {
                $errors[] = "{$field->label()} illisible.";
            }
        }

        if ($raw['start_date'] === '') {
            $warnings[] = 'Date de début absente : la date du jour pour un nouvel employé.';
        }

        if ($dates['start_date'] && $dates['end_date'] && $dates['end_date'] < $dates['start_date']) {
            $errors[] = 'Date de fin avant la date de début.';
        }

        $site = $this->match(ImportField::HomeSite, $raw['home_site'], $errors);
        $newSite = $site === ColumnMappingService::NEW_SITE;

        return [
            'data' => [
                'matricule' => $raw['matricule'] === '' ? null : $raw['matricule'],
                'last_name' => $raw['last_name'],
                'first_name' => $raw['first_name'],
                'phone' => $phone,
                'email' => $email,
                'home_site_id' => $site === null || $newSite ? null : (int) $site,
                'new_site' => $newSite ? $raw['home_site'] : null,
                'contract_type_id' => ($contract = $this->match(ImportField::ContractType, $raw['contract_type'], $errors)) === null ? null : (int) $contract,
                'start_date' => $dates['start_date'],
                'end_date' => $dates['end_date'],
                'status' => $this->match(ImportField::Status, $raw['status'], $errors),
                // Lu par la table de l'aperçu : recherche sans accent ni majuscule.
                'search' => ImportText::key("{$raw['matricule']} {$raw['last_name']} {$raw['first_name']} {$raw['home_site']}"),
                'site' => $raw['home_site'],
                'contract' => $raw['contract_type'],
            ],
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  list<string>  $errors
     */
    private function match(ImportField $field, string $raw, array &$errors): ?string
    {
        if ($raw === '') {
            return null;
        }

        $value = (string) ($this->values[$field->value][$raw] ?? '');

        if (($field === ImportField::HomeSite && $value === ColumnMappingService::NEW_SITE) || array_key_exists($value, $this->options[$field->value])) {
            return $value;
        }

        $errors[] = "{$field->label()} « {$raw} » non associé.";

        return null;
    }

    /** Accepte jj/mm/aaaa, aaaa-mm-jj et le numéro de série d'Excel. */
    private function date(string $raw): ?string
    {
        if (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $raw, $part) === 1) {
            [$day, $month, $year] = [(int) $part[1], (int) $part[2], (int) $part[3]];
        } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T]00:00(?::00)?)?$/', $raw, $part) === 1) {
            [$year, $month, $day] = [(int) $part[1], (int) $part[2], (int) $part[3]];
        } elseif (preg_match('/^\d{5}$/', $raw) === 1) {
            // Jours écoulés depuis le 30 décembre 1899.
            [$year, $month, $day] = array_map('intval', explode('-', CarbonImmutable::parse('1899-12-30')->addDays((int) $raw)->toDateString()));
        } else {
            return null;
        }

        return $year >= 1950 && $year <= 2100 && checkdate($month, $day, $year) ? sprintf('%04d-%02d-%02d', $year, $month, $day) : null;
    }

    /** Valeurs d'un nouvel employé quand le fichier ne les donne pas. */
    public static function defaults(string $today): array
    {
        return ['start_date' => $today, 'status' => EmployeeStatus::Active->value];
    }
}
