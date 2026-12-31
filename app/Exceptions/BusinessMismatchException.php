<?php

namespace App\Exceptions;

use LogicException;

/**
 * Tentative d'écrire une donnée dans une autre entreprise que l'entreprise active.
 */
class BusinessMismatchException extends LogicException
{
    public function __construct()
    {
        parent::__construct("La donnée n'appartient pas à l'entreprise active.");
    }
}
