<?php

namespace App\Enums;

/** Champ de l'application qu'une colonne d'un fichier peut remplir. */
enum ImportField: string
{
    case Matricule = 'matricule';
    case LastName = 'last_name';
    case FirstName = 'first_name';
    case Phone = 'phone';
    case Email = 'email';
    case HomeSite = 'home_site';
    case ContractType = 'contract_type';
    case StartDate = 'start_date';
    case EndDate = 'end_date';
    case Status = 'status';

    public function label(): string
    {
        return match ($this) {
            self::Matricule => 'Matricule',
            self::LastName => 'Nom',
            self::FirstName => 'Prénom',
            self::Phone => 'Téléphone',
            self::Email => 'E-mail',
            self::HomeSite => 'Site de rattachement',
            self::ContractType => 'Type de contrat',
            self::StartDate => 'Date de début',
            self::EndDate => 'Date de fin',
            self::Status => 'Statut',
        };
    }

    /**
     * @return list<self>
     */
    public static function required(): array
    {
        return [self::LastName, self::FirstName, self::HomeSite, self::ContractType];
    }

    /**
     * Champs dont chaque valeur du fichier est associée à une valeur de l'application.
     *
     * @return list<self>
     */
    public static function matched(): array
    {
        return [self::HomeSite, self::ContractType, self::Status];
    }
}
