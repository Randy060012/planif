<?php

namespace App\Exceptions;

use DomainException;

/**
 * Fichier ou étape d'import refusé. Le message est destiné à l'utilisateur.
 */
class ImportRejected extends DomainException {}
