<?php

namespace App\Exception;

class UserMaxLoansReachedException extends \Exception
{
    public function __construct(string $userName, int $maxAllowed, \Throwable $previous = null)
    {
        parent::__construct(
            "User '{$userName}' has reached the maximum number of allowed loans ({$maxAllowed}).",
            400,
            $previous
        );
    }
}
