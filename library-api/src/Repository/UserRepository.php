<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Loan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Find a user by email
     */
    public function findByEmail(string $email): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('LOWER(u.email) = LOWER(:email)')
            ->setParameter('email', $email)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find all users with overdue loans
     *
     * @return User[]
     */
    public function findUsersWithOverdueLoans(): array
    {
        return $this->createQueryBuilder('u')
            ->innerJoin('u.loans', 'l')
            ->where('l.status = :overdueStatus')
            ->setParameter('overdueStatus', Loan::STATUS_OVERDUE)
            ->groupBy('u.id')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find users who have active loans
     *
     * @return User[]
     */
    public function findUsersWithActiveLoans(): array
    {
        return $this->createQueryBuilder('u')
            ->innerJoin('u.loans', 'l')
            ->where('l.status IN (:activeStatuses)')
            ->setParameter('activeStatuses', [Loan::STATUS_BORROWED, Loan::STATUS_OVERDUE])
            ->groupBy('u.id')
            ->getQuery()
            ->getResult();
    }

    public function save(User $user, bool $flush = false): void
    {
        $this->getEntityManager()->persist($user);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(User $user, bool $flush = false): void
    {
        $this->getEntityManager()->remove($user);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
