<?php

namespace App\Tests\Service;

use App\Entity\Book;
use App\Exception\BookNotFoundException;
use App\Repository\BookRepository;
use App\Service\BookService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationList;

class BookServiceTest extends TestCase
{
    private BookService $bookService;
    private BookRepository $bookRepository;
    private EntityManagerInterface $entityManager;
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->bookRepository = $this->createMock(BookRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);

        $this->bookService = new BookService(
            $this->bookRepository,
            $this->entityManager,
            $this->validator
        );
    }

    public function testCreateBookSuccess(): void
    {
        // Arrange
        $data = [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'category' => 'Technology',
            'publishedYear' => 2008
        ];

        $this->validator
            ->expects($this->once())
            ->method('validate')
            ->willReturn(new ConstraintViolationList());

        $this->entityManager
            ->expects($this->once())
            ->method('persist');

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $book = $this->bookService->createBook($data);

        // Assert
        $this->assertInstanceOf(Book::class, $book);
        $this->assertEquals('Clean Code', $book->getTitle());
        $this->assertEquals('Robert C. Martin', $book->getAuthor());
        $this->assertEquals('Technology', $book->getCategory());
        $this->assertEquals(2008, $book->getPublishedYear());
    }

    public function testGetBookByIdSuccess(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('1984');
        $book->setAuthor('George Orwell');

        $this->bookRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($book);

        // Act
        $result = $this->bookService->getBookById(1);

        // Assert
        $this->assertSame($book, $result);
    }

    public function testGetBookByIdNotFound(): void
    {
        // Arrange
        $this->bookRepository
            ->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        // Assert
        $this->expectException(BookNotFoundException::class);
        $this->expectExceptionMessage('Book with ID 999 not found');

        // Act
        $this->bookService->getBookById(999);
    }

    public function testGetAllBooks(): void
    {
        // Arrange
        $books = [
            $this->createBookMock('Clean Code', 'Robert Martin'),
            $this->createBookMock('1984', 'George Orwell')
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn($books);

        // Act
        $result = $this->bookService->getAllBooks();

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals($books, $result);
    }

    public function testGetAvailableBooks(): void
    {
        // Arrange
        $availableBooks = [
            $this->createBookMock('Clean Code', 'Robert Martin'),
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('findAvailableBooks')
            ->willReturn($availableBooks);

        // Act
        $result = $this->bookService->getAvailableBooks();

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals($availableBooks, $result);
    }

    public function testSearchBooks(): void
    {
        // Arrange
        $criteria = [
            'author' => 'Martin',
            'category' => 'Technology'
        ];

        $searchResults = [
            $this->createBookMock('Clean Code', 'Robert Martin'),
        ];

        $this->bookRepository
            ->expects($this->once())
            ->method('searchBooks')
            ->with($criteria)
            ->willReturn($searchResults);

        // Act
        $result = $this->bookService->searchBooks($criteria);

        // Assert
        $this->assertCount(1, $result);
        $this->assertEquals($searchResults, $result);
    }

    public function testDeleteBookSuccess(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('Clean Code');
        $book->setAuthor('Robert Martin');

        $this->entityManager
            ->expects($this->once())
            ->method('remove')
            ->with($book);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $this->bookService->deleteBook($book);

        // Assert - No exception thrown
        $this->assertTrue(true);
    }

    public function testDeleteBookWhenBorrowed(): void
    {
        // Arrange
        $book = $this->createMock(Book::class);
        $book->method('getTitle')->willReturn('Clean Code');
        $book->method('isAvailable')->willReturn(false);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot delete a book that is currently borrowed');

        // Act
        $this->bookService->deleteBook($book);
    }

    private function createBookMock(string $title, string $author): Book
    {
        $book = new Book();
        $book->setTitle($title);
        $book->setAuthor($author);
        return $book;
    }
}
