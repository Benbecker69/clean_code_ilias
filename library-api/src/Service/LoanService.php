<?php

namespace App\Service;

use App\Entity\Loan;
use App\Entity\Book;
use App\Entity\User;
use App\Repository\LoanRepository;
use App\Exception\BookNotAvailableException;
use App\Exception\UserMaxLoansReachedException;
use App\Exception\LoanNotFoundException;
use App\Exception\InvalidLoanOperationException;
use Doctrine\ORM\EntityManagerInterface;

class LoanService
{
    public function __construct(
        private LoanRepository $loanRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Borrow a book (SRP: Single Responsibility Principle)
     * This method encapsulates ALL business logic for borrowing
     */
    public function borrowBook(Book $book, User $user): Loan
    {
        // Verification 1: Is the book available?
        if (!$book->isAvailable()) {
            throw new BookNotAvailableException($book->getTitle());
        }

        // Verification 2: Can the user borrow more books?
        if (!$user->canBorrowBooks()) {
            throw new UserMaxLoansReachedException(
                $user->getName(),
                $user->getMaxBooksAllowed()
            );
        }

        // Create the loan
        $loan = new Loan();
        $loan->setBook($book);
        $loan->setUser($user);

        // Persist and flush
        $this->entityManager->persist($loan);
        $this->entityManager->flush();

        return $loan;
    }

    /**
     * Return a book
     * Calculates late fees if overdue
     */
    public function returnBook(Loan $loan): Loan
    {
        // Verification: Is the loan still active?
        if ($loan->getReturnedAt() !== null) {
            throw new InvalidLoanOperationException('This loan has already been returned');
        }

        // Mark as returned (this also calculates late fees)
        $loan->markAsReturned();

        // Persist changes
        $this->entityManager->flush();

        return $loan;
    }

    /**
     * Get a loan by ID
     */
    public function getLoanById(int $id): Loan
    {
        $loan = $this->loanRepository->find($id);

        if (!$loan) {
            throw new LoanNotFoundException($id);
        }

        return $loan;
    }

    /**
     * Get all active loans for a user
     *
     * @return Loan[]
     */
    public function getActiveLoansForUser(User $user): array
    {
        return $this->loanRepository->findActiveByUser($user);
    }

    /**
     * Get all loans (history) for a user
     *
     * @return Loan[]
     */
    public function getLoanHistoryForUser(User $user): array
    {
        return $this->loanRepository->findByUser($user);
    }

    /**
     * Get all overdue loans in the system
     *
     * @return Loan[]
     */
    public function getOverdueLoans(): array
    {
        return $this->loanRepository->findOverdueLoans();
    }

    /**
     * Check if a specific book is currently borrowed
     */
    public function isBookCurrentlyBorrowed(Book $book): bool
    {
        $activeLoan = $this->loanRepository->findActiveByBook($book);
        return $activeLoan !== null;
    }

    /**
     * Get the current loan for a book (if any)
     */
    public function getCurrentLoanForBook(Book $book): ?Loan
    {
        return $this->loanRepository->findActiveByBook($book);
    }

    /**
     * Calculate total late fees for a user
     */
    public function calculateTotalLateFeesForUser(User $user): float
    {
        return $user->getTotalLateFees();
    }

    /**
     * Update overdue statuses for all active loans
     * This method should be called periodically (e.g., daily cron job)
     *
     * @return int Number of loans marked as overdue
     */
    public function updateOverdueStatuses(): int
    {
        $activeLoans = $this->loanRepository->findBy([
            'status' => [Loan::STATUS_BORROWED]
        ]);

        $count = 0;

        foreach ($activeLoans as $loan) {
            if ($loan->isOverdue()) {
                $loan->setStatus(Loan::STATUS_OVERDUE);
                $count++;
            }
        }

        if ($count > 0) {
            $this->entityManager->flush();
        }

        return $count;
    }
}
