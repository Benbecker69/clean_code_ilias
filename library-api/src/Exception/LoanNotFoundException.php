<?php

namespace App\Exception;

class LoanNotFoundException extends \Exception
{
    public function __construct(int $loanId, \Throwable $previous = null)
    {
        parent::__construct("Loan with ID {$loanId} not found.", 404, $previous);
    }
}
