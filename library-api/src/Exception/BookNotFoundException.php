<?php

namespace App\Exception;

class BookNotFoundException extends \Exception
{
    public function __construct(int $bookId, \Throwable $previous = null)
    {
        parent::__construct("Book with ID {$bookId} not found.", 404, $previous);
    }

    public static function withTitle(string $title, \Throwable $previous = null): self
    {
        $exception = new self(0, $previous);
        $exception->message = "Book with title '{$title}' not found.";
        return $exception;
    }
}
