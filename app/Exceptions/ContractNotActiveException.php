<?php

namespace App\Exceptions;

use Exception;

class ContractNotActiveException extends Exception
{
    public function __construct(string $message = 'Contract is not active.')
    {
        parent::__construct($message);
    }
}
