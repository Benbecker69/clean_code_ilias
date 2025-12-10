<?php

namespace App\Service;

use App\Entity\Book;
use App\Repository\BookRepository;
use App\Exception\BookNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

class BookService
{
    public function __construct(
        private BookRepository $bookRepository,
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator
    ) {
    }

    /**
     * Create a new book
     */
    public function createBook(array $data): Book
    {
        $book = new Book();
        $book->setTitle($data['title']);
        $book->setAuthor($data['author']);

        if (isset($data['category'])) {
            $book->setCategory($data['category']);
        }

        if (isset($data['isbn'])) {
            $book->setIsbn($data['isbn']);
        }

        if (isset($data['publishedYear'])) {
            $book->setPublishedYear((int) $data['publishedYear']);
        }

        // Validate the book entity
        $errors = $this->validator->validate($book);
        if (count($errors) > 0) {
            throw new ValidationFailedException($book, $errors);
        }

        $this->entityManager->persist($book);
        $this->entityManager->flush();

        return $book;
    }

    /**
     * Get a book by ID
     */
    public function getBookById(int $id): Book
    {
        $book = $this->bookRepository->find($id);

        if (!$book) {
            throw new BookNotFoundException($id);
        }

        return $book;
    }

    /**
     * Get a book by title
     */
    public function getBookByTitle(string $title): ?Book
    {
        return $this->bookRepository->findOneByTitle($title);
    }

    /**
     * Get all books
     *
     * @return Book[]
     */
    public function getAllBooks(): array
    {
        return $this->bookRepository->findAll();
    }

    /**
     * Get all available books (not currently borrowed)
     *
     * @return Book[]
     */
    public function getAvailableBooks(): array
    {
        return $this->bookRepository->findAvailableBooks();
    }

    /**
     * Search books with criteria
     *
     * @param array $criteria Keys: title, author, category, isbn, available
     * @return Book[]
     */
    public function searchBooks(array $criteria): array
    {
        return $this->bookRepository->searchBooks($criteria);
    }

    /**
     * Get books by author
     *
     * @return Book[]
     */
    public function getBooksByAuthor(string $author): array
    {
        return $this->bookRepository->findByAuthor($author);
    }

    /**
     * Get books by category
     *
     * @return Book[]
     */
    public function getBooksByCategory(string $category): array
    {
        return $this->bookRepository->findByCategory($category);
    }

    /**
     * Update a book
     */
    public function updateBook(Book $book, array $data): Book
    {
        if (isset($data['title'])) {
            $book->setTitle($data['title']);
        }

        if (isset($data['author'])) {
            $book->setAuthor($data['author']);
        }

        if (isset($data['category'])) {
            $book->setCategory($data['category']);
        }

        if (isset($data['isbn'])) {
            $book->setIsbn($data['isbn']);
        }

        if (isset($data['publishedYear'])) {
            $book->setPublishedYear((int) $data['publishedYear']);
        }

        // Validate the book entity
        $errors = $this->validator->validate($book);
        if (count($errors) > 0) {
            throw new ValidationFailedException($book, $errors);
        }

        $this->entityManager->flush();

        return $book;
    }

    /**
     * Delete a book (only if never borrowed or all loans returned)
     */
    public function deleteBook(Book $book): void
    {
        // Check if book has active loans
        if (!$book->isAvailable()) {
            throw new \RuntimeException('Cannot delete a book that is currently borrowed');
        }

        $this->entityManager->remove($book);
        $this->entityManager->flush();
    }
}
