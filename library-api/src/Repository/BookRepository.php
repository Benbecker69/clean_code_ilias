<?php

namespace App\Repository;

use App\Entity\Book;
use App\Entity\Loan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * Find all available books (not currently borrowed)
     *
     * @return Book[]
     */
    public function findAvailableBooks(): array
    {
        // Books that don't have any active loans (BORROWED or OVERDUE)
        return $this->createQueryBuilder('b')
            ->where('NOT EXISTS(
                SELECT 1 FROM App\Entity\Loan l
                WHERE l.book = b
                AND l.status IN (:activeStatuses)
            )')
            ->setParameter('activeStatuses', [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE])
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find books by author (case-insensitive partial match)
     *
     * @return Book[]
     */
    public function findByAuthor(string $author): array
    {
        return $this->createQueryBuilder('b')
            ->where('LOWER(b.author) LIKE LOWER(:author)')
            ->setParameter('author', '%' . $author . '%')
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find books by category
     *
     * @return Book[]
     */
    public function findByCategory(string $category): array
    {
        return $this->createQueryBuilder('b')
            ->where('LOWER(b.category) = LOWER(:category)')
            ->setParameter('category', $category)
            ->orderBy('b.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find a book by its title (exact match, case-insensitive)
     */
    public function findOneByTitle(string $title): ?Book
    {
        return $this->createQueryBuilder('b')
            ->where('LOWER(b.title) = LOWER(:title)')
            ->setParameter('title', $title)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Advanced search with multiple criteria
     *
     * @param array $criteria Keys: title, author, category, isbn, available
     * @return Book[]
     */
    public function searchBooks(array $criteria): array
    {
        $qb = $this->createQueryBuilder('b');

        if (isset($criteria['title']) && !empty($criteria['title'])) {
            $qb->andWhere('LOWER(b.title) LIKE LOWER(:title)')
                ->setParameter('title', '%' . $criteria['title'] . '%');
        }

        if (isset($criteria['author']) && !empty($criteria['author'])) {
            $qb->andWhere('LOWER(b.author) LIKE LOWER(:author)')
                ->setParameter('author', '%' . $criteria['author'] . '%');
        }

        if (isset($criteria['category']) && !empty($criteria['category'])) {
            $qb->andWhere('LOWER(b.category) = LOWER(:category)')
                ->setParameter('category', $criteria['category']);
        }

        if (isset($criteria['isbn']) && !empty($criteria['isbn'])) {
            $qb->andWhere('b.isbn = :isbn')
                ->setParameter('isbn', $criteria['isbn']);
        }

        if (isset($criteria['publishedYear']) && !empty($criteria['publishedYear'])) {
            $qb->andWhere('b.publishedYear = :publishedYear')
                ->setParameter('publishedYear', (int) $criteria['publishedYear']);
        }

        // Filter by availability
        if (isset($criteria['available']) && $criteria['available'] === true) {
            $qb->andWhere('NOT EXISTS(
                SELECT 1 FROM App\Entity\Loan l2
                WHERE l2.book = b
                AND l2.status IN (:activeStatuses)
            )')
            ->setParameter('activeStatuses', [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE]);
        }

        $qb->orderBy('b.title', 'ASC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Find the most borrowed books
     *
     * @return Book[]
     */
    public function findMostBorrowedBooks(int $limit = 10): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.loans', 'l')
            ->groupBy('b.id')
            ->orderBy('COUNT(l.id)', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function save(Book $book, bool $flush = false): void
    {
        $this->getEntityManager()->persist($book);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Book $book, bool $flush = false): void
    {
        $this->getEntityManager()->remove($book);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
