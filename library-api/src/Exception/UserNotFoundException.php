<?php

namespace App\Exception;

class UserNotFoundException extends \Exception
{
    public function __construct(int $userId, \Throwable $previous = null)
    {
        parent::__construct("User with ID {$userId} not found.", 404, $previous);
    }

    public static function withEmail(string $email, \Throwable $previous = null): self
    {
        $exception = new self(0, $previous);
        $exception->message = "User with email '{$email}' not found.";
        return $exception;
    }
}
