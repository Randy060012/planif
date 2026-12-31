<?php

namespace App\Enums;

/**
 * Rôle d'un utilisateur dans une entreprise. Le propriétaire n'est pas un rôle :
 * il est désigné par `users.is_owner`.
 */
enum Role: string
{
    case Admin = 'admin';
    case Grh = 'grh';
    case Planificateur = 'planificateur';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Grh => 'GRH',
            self::Planificateur => 'Planificateur',
        };
    }
}
