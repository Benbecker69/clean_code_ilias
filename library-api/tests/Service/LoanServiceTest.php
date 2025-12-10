<?php

namespace App\Tests\Service;

use App\Entity\Book;
use App\Entity\Loan;
use App\Entity\User;
use App\Exception\BookNotAvailableException;
use App\Exception\UserMaxLoansReachedException;
use App\Repository\LoanRepository;
use App\Service\LoanService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class LoanServiceTest extends TestCase
{
    private LoanService $loanService;
    private EntityManagerInterface $entityManager;
    private LoanRepository $loanRepository;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->loanRepository = $this->createMock(LoanRepository::class);

        $this->loanService = new LoanService(
            $this->loanRepository,
            $this->entityManager
        );
    }

    public function testBorrowBookSuccess(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('Clean Code');
        $book->setAuthor('Robert Martin');

        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        // Act
        $loan = $this->loanService->borrowBook($book, $user);

        // Assert
        $this->assertInstanceOf(Loan::class, $loan);
        $this->assertEquals($book, $loan->getBook());
        $this->assertEquals($user, $loan->getUser());
        $this->assertEquals(Loan::STATUS_BORROWED, $loan->getStatus());
        $this->assertNotNull($loan->getBorrowedAt());
        $this->assertNotNull($loan->getDueDate());
    }

    public function testBookIsAvailableWhenNoLoans(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('1984');
        $book->setAuthor('George Orwell');

        // Act & Assert
        $this->assertTrue($book->isAvailable());
    }

    public function testUserCanBorrowBooksWhenUnderLimit(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');
        $user->setMaxBooksAllowed(3);

        // Act & Assert - No loans yet
        $this->assertTrue($user->canBorrowBooks());
        $this->assertEquals(0, $user->getActiveLoanCount());
    }

    public function testLoanHasCorrectDefaultStatus(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('Clean Code');
        $book->setAuthor('Robert Martin');

        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        $loan = new Loan();
        $loan->setBook($book);
        $loan->setUser($user);

        // Act & Assert
        $this->assertEquals(Loan::STATUS_BORROWED, $loan->getStatus());
        $this->assertNotNull($loan->getBorrowedAt());
        $this->assertNotNull($loan->getDueDate());
    }

    public function testCalculateLateFeeWithNoDelay(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('Clean Code');
        $book->setAuthor('Robert Martin');

        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        $loan = new Loan();
        $loan->setBook($book);
        $loan->setUser($user);

        // Act - Return on time
        $loan->markAsReturned();

        // Assert
        $this->assertEquals(0.0, $loan->getLateFee());
        $this->assertEquals(0, $loan->getDaysLate());
        $this->assertEquals(Loan::STATUS_RETURNED, $loan->getStatus());
    }

    public function testCalculateLateFeeWithDelay(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('Clean Code');
        $book->setAuthor('Robert Martin');

        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        $loan = new Loan();
        $loan->setBook($book);
        $loan->setUser($user);

        // Simulate 5 days late
        $borrowedAt = new \DateTime('-19 days');
        $dueDate = new \DateTime('-5 days');

        $reflection = new \ReflectionClass($loan);

        $borrowedAtProperty = $reflection->getProperty('borrowedAt');
        $borrowedAtProperty->setAccessible(true);
        $borrowedAtProperty->setValue($loan, $borrowedAt);

        $dueDateProperty = $reflection->getProperty('dueDate');
        $dueDateProperty->setAccessible(true);
        $dueDateProperty->setValue($loan, $dueDate);

        // Act
        $loan->markAsReturned();

        // Assert
        $this->assertEquals(2.50, $loan->getLateFee()); // 5 days * 0.50€
        $this->assertEquals(5, $loan->getDaysLate());
        $this->assertEquals(Loan::STATUS_RETURNED, $loan->getStatus());
    }

    public function testIsOverdueWhenLate(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('Clean Code');
        $book->setAuthor('Robert Martin');

        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        $loan = new Loan();
        $loan->setBook($book);
        $loan->setUser($user);

        // Set due date in the past
        $reflection = new \ReflectionClass($loan);
        $dueDateProperty = $reflection->getProperty('dueDate');
        $dueDateProperty->setAccessible(true);
        $dueDateProperty->setValue($loan, new \DateTime('-3 days'));

        // Act & Assert
        $this->assertTrue($loan->isOverdue());
    }

    public function testIsOverdueWhenOnTime(): void
    {
        // Arrange
        $book = new Book();
        $book->setTitle('Clean Code');
        $book->setAuthor('Robert Martin');

        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        $loan = new Loan();
        $loan->setBook($book);
        $loan->setUser($user);

        // Due date is in the future (default behavior)
        // Act & Assert
        $this->assertFalse($loan->isOverdue());
    }
}
