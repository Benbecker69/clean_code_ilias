<?php

namespace App\Repository;

use App\Entity\Loan;
use App\Entity\User;
use App\Entity\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Loan>
 */
class LoanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Loan::class);
    }

    /**
     * Find all active loans for a specific user
     *
     * @return Loan[]
     */
    public function findActiveByUser(User $user): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.user = :user')
            ->andWhere('l.status IN (:activeStatuses)')
            ->setParameter('user', $user)
            ->setParameter('activeStatuses', [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE])
            ->orderBy('l.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find the active loan for a specific book (if any)
     */
    public function findActiveByBook(Book $book): ?Loan
    {
        return $this->createQueryBuilder('l')
            ->where('l.book = :book')
            ->andWhere('l.status IN (:activeStatuses)')
            ->setParameter('book', $book)
            ->setParameter('activeStatuses', [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Count active loans for a user
     */
    public function countActiveLoansByUser(User $user): int
    {
        return (int) $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.user = :user')
            ->andWhere('l.status IN (:activeStatuses)')
            ->setParameter('user', $user)
            ->setParameter('activeStatuses', [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE])
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find all overdue loans
     *
     * @return Loan[]
     */
    public function findOverdueLoans(): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.dueDate < :now')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('now', new \DateTime())
            ->orderBy('l.dueDate', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all loans for a specific user (including returned)
     *
     * @return Loan[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.user = :user')
            ->setParameter('user', $user)
            ->orderBy('l.borrowedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all loans for a specific book (including returned)
     *
     * @return Loan[]
     */
    public function findByBook(Book $book): array
    {
        return $this->createQueryBuilder('l')
            ->where('l.book = :book')
            ->setParameter('book', $book)
            ->orderBy('l.borrowedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function save(Loan $loan, bool $flush = false): void
    {
        $this->getEntityManager()->persist($loan);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Loan $loan, bool $flush = false): void
    {
        $this->getEntityManager()->remove($loan);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
