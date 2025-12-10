<?php

namespace App\Exception;

class InvalidLoanOperationException extends \Exception
{
    public function __construct(string $message, \Throwable $previous = null)
    {
        parent::__construct($message, 400, $previous);
    }
}
