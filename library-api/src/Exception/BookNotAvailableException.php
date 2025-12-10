<?php

namespace App\Exception;

class BookNotAvailableException extends \Exception
{
    public function __construct(string $bookTitle, \Throwable $previous = null)
    {
        parent::__construct("The book '{$bookTitle}' is not available for borrowing.", 400, $previous);
    }
}
