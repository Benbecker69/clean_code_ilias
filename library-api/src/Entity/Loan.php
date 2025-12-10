<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Repository\LoanRepository;

#[ORM\Entity(repositoryClass: LoanRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Loan
{
    public const STATUS_BORROWED = 'BORROWED';
    public const STATUS_RETURNED = 'RETURNED';
    public const STATUS_OVERDUE = 'OVERDUE';

    public const DEFAULT_LOAN_DURATION_DAYS = 14;
    public const LATE_FEE_PER_DAY = 0.50;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'loans')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Book $book;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'loans')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $borrowedAt;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $dueDate;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?\DateTimeInterface $returnedAt = null;

    #[ORM\Column(type: 'float')]
    private float $lateFee = 0.0;

    #[ORM\Column(type: 'string', length: 20)]
    private string $status = self::STATUS_BORROWED;

    public function __construct()
    {
        $this->borrowedAt = new \DateTime();
        $this->dueDate = (new \DateTime())->modify('+' . self::DEFAULT_LOAN_DURATION_DAYS . ' days');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBook(): Book
    {
        return $this->book;
    }

    public function setBook(Book $book): self
    {
        $this->book = $book;
        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getBorrowedAt(): \DateTimeInterface
    {
        return $this->borrowedAt;
    }

    public function setBorrowedAt(\DateTimeInterface $borrowedAt): self
    {
        $this->borrowedAt = $borrowedAt;
        return $this;
    }

    public function getDueDate(): \DateTimeInterface
    {
        return $this->dueDate;
    }

    public function setDueDate(\DateTimeInterface $dueDate): self
    {
        $this->dueDate = $dueDate;
        return $this;
    }

    public function getReturnedAt(): ?\DateTimeInterface
    {
        return $this->returnedAt;
    }

    public function setReturnedAt(?\DateTimeInterface $returnedAt): self
    {
        $this->returnedAt = $returnedAt;
        return $this;
    }

    public function getLateFee(): float
    {
        return $this->lateFee;
    }

    public function setLateFee(float $lateFee): self
    {
        $this->lateFee = $lateFee;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;
        return $this;
    }

    /**
     * Check if the loan is currently overdue
     */
    public function isOverdue(): bool
    {
        if ($this->returnedAt !== null) {
            return false; // Already returned
        }

        return new \DateTime() > $this->dueDate;
    }

    /**
     * Calculate the number of days the book is late
     */
    public function getDaysLate(): int
    {
        if ($this->returnedAt !== null) {
            $returnDate = $this->returnedAt;
        } else {
            $returnDate = new \DateTime();
        }

        if ($returnDate <= $this->dueDate) {
            return 0;
        }

        $interval = $this->dueDate->diff($returnDate);
        return (int) $interval->days;
    }

    /**
     * Calculate and return the late fee based on days late
     */
    public function calculateLateFee(float $feePerDay = self::LATE_FEE_PER_DAY): float
    {
        $daysLate = $this->getDaysLate();
        return $daysLate * $feePerDay;
    }

    /**
     * Mark the loan as returned and calculate late fee
     */
    public function markAsReturned(): void
    {
        $this->returnedAt = new \DateTime();
        $this->lateFee = $this->calculateLateFee();
        $this->status = self::STATUS_RETURNED;
    }

    /**
     * Automatically update status before persisting
     */
    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function updateStatus(): void
    {
        if ($this->returnedAt !== null) {
            $this->status = self::STATUS_RETURNED;
        } elseif ($this->isOverdue()) {
            $this->status = self::STATUS_OVERDUE;
        } else {
            $this->status = self::STATUS_BORROWED;
        }
    }
}
