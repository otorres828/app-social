<?php

namespace App\Exceptions;

class ClubOfflineException extends ClubException
{
    public function __construct(string $message = 'Sin conexión. Este contenido todavía no está guardado. Conéctate para cargarlo.')
    {
        parent::__construct($message);
    }
}
