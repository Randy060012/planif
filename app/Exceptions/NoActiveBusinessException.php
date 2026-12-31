<?php

namespace App\Exceptions;

use LogicException;

/**
 * Une donnée d'entreprise est demandée sans entreprise active : on échoue au
 * lieu de renvoyer les données de toutes les entreprises.
 */
class NoActiveBusinessException extends LogicException
{
    public function __construct()
    {
        parent::__construct('Aucune entreprise active.');
    }
}
