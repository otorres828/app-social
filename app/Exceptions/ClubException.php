<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;

class ClubException extends Exception implements ShouldntReport
{
    public function __construct(string $message, public bool $reauthenticate = false, public bool $changePassword = false)
    {
        parent::__construct($message);
    }
}
