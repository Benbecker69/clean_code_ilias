<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(name: '`user`')]
#[UniqueEntity(fields: ['email'], message: 'This email is already registered')]
class User
{
    public const MAX_BOOKS_ALLOWED = 3;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank(message: 'The name cannot be blank')]
    #[Assert\Length(
        min: 2,
        max: 255,
        minMessage: 'The name must be at least {{ limit }} characters long',
        maxMessage: 'The name cannot be longer than {{ limit }} characters'
    )]
    private string $name;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    #[Assert\NotBlank(message: 'The email cannot be blank')]
    #[Assert\Email(message: 'The email "{{ value }}" is not a valid email')]
    private string $email;

    #[ORM\Column(type: 'integer')]
    private int $maxBooksAllowed = self::MAX_BOOKS_ALLOWED;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    #[ORM\OneToMany(targetEntity: Loan::class, mappedBy: 'user', cascade: ['persist'], orphanRemoval: true)]
    private Collection $loans;

    public function __construct()
    {
        $this->loans = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getMaxBooksAllowed(): int
    {
        return $this->maxBooksAllowed;
    }

    public function setMaxBooksAllowed(int $maxBooksAllowed): self
    {
        $this->maxBooksAllowed = $maxBooksAllowed;
        return $this;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    /**
     * @return Collection<int, Loan>
     */
    public function getLoans(): Collection
    {
        return $this->loans;
    }

    public function addLoan(Loan $loan): self
    {
        if (!$this->loans->contains($loan)) {
            $this->loans->add($loan);
            $loan->setUser($this);
        }

        return $this;
    }

    public function removeLoan(Loan $loan): self
    {
        if ($this->loans->removeElement($loan)) {
            if ($loan->getUser() === $this) {
                // Optionally set to null if needed
            }
        }

        return $this;
    }

    /**
     * Get all active loans (BORROWED or OVERDUE)
     *
     * @return Loan[]
     */
    public function getActiveLoans(): array
    {
        return $this->loans->filter(function (Loan $loan) {
            return in_array($loan->getStatus(), [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE]);
        })->toArray();
    }

    /**
     * Get count of active loans
     */
    public function getActiveLoanCount(): int
    {
        return count($this->getActiveLoans());
    }

    /**
     * Check if user can borrow more books
     */
    public function canBorrowBooks(): bool
    {
        return $this->getActiveLoanCount() < $this->maxBooksAllowed;
    }

    /**
     * Get all overdue loans for this user
     *
     * @return Loan[]
     */
    public function getOverdueLoans(): array
    {
        return $this->loans->filter(function (Loan $loan) {
            return $loan->getStatus() === Loan::STATUS_OVERDUE;
        })->toArray();
    }

    /**
     * Calculate total late fees for all loans
     */
    public function getTotalLateFees(): float
    {
        $total = 0.0;

        foreach ($this->loans as $loan) {
            $total += $loan->getLateFee();
        }

        return $total;
    }
}
