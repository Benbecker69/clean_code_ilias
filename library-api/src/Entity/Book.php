<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\BookRepository;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank(message: 'The title cannot be blank')]
    #[Assert\Length(
        min: 1,
        max: 255,
        minMessage: 'The title must be at least {{ limit }} characters long',
        maxMessage: 'The title cannot be longer than {{ limit }} characters'
    )]
    private string $title;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank(message: 'The author cannot be blank')]
    #[Assert\Length(
        min: 1,
        max: 255,
        minMessage: 'The author must be at least {{ limit }} characters long',
        maxMessage: 'The author cannot be longer than {{ limit }} characters'
    )]
    private string $author;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $category = null;

    #[ORM\Column(type: 'string', length: 20, unique: true, nullable: true)]
    private ?string $isbn = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $publishedYear = null;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    #[ORM\OneToMany(targetEntity: Loan::class, mappedBy: 'book', cascade: ['persist'], orphanRemoval: true)]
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

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function setAuthor(string $author): self
    {
        $this->author = $author;
        return $this;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function setCategory(?string $category): self
    {
        $this->category = $category;
        return $this;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(?string $isbn): self
    {
        $this->isbn = $isbn;
        return $this;
    }

    public function getPublishedYear(): ?int
    {
        return $this->publishedYear;
    }

    public function setPublishedYear(?int $publishedYear): self
    {
        $this->publishedYear = $publishedYear;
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
            $loan->setBook($this);
        }

        return $this;
    }

    public function removeLoan(Loan $loan): self
    {
        if ($this->loans->removeElement($loan)) {
            if ($loan->getBook() === $this) {
                // Optionally set to null if needed
            }
        }

        return $this;
    }

    /**
     * Check if the book is currently available (not borrowed)
     */
    public function isAvailable(): bool
    {
        foreach ($this->loans as $loan) {
            if ($loan->getStatus() === Loan::STATUS_BORROWED || $loan->getStatus() === Loan::STATUS_OVERDUE) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get the current active loan (if any)
     */
    public function getCurrentLoan(): ?Loan
    {
        foreach ($this->loans as $loan) {
            if ($loan->getStatus() === Loan::STATUS_BORROWED || $loan->getStatus() === Loan::STATUS_OVERDUE) {
                return $loan;
            }
        }

        return null;
    }
}
