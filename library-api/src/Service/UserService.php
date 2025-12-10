<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Exception\UserNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

class UserService
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
        private ValidatorInterface $validator
    ) {
    }

    /**
     * Create a new user
     */
    public function createUser(array $data): User
    {
        $user = new User();
        $user->setName($data['name']);
        $user->setEmail($data['email']);

        if (isset($data['maxBooksAllowed'])) {
            $user->setMaxBooksAllowed((int) $data['maxBooksAllowed']);
        }

        // Validate the user entity
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            throw new ValidationFailedException($user, $errors);
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /**
     * Get a user by ID
     */
    public function getUserById(int $id): User
    {
        $user = $this->userRepository->find($id);

        if (!$user) {
            throw new UserNotFoundException($id);
        }

        return $user;
    }

    /**
     * Get a user by email
     */
    public function getUserByEmail(string $email): ?User
    {
        return $this->userRepository->findByEmail($email);
    }

    /**
     * Get all users
     *
     * @return User[]
     */
    public function getAllUsers(): array
    {
        return $this->userRepository->findAll();
    }

    /**
     * Get users with overdue loans
     *
     * @return User[]
     */
    public function getUsersWithOverdueLoans(): array
    {
        return $this->userRepository->findUsersWithOverdueLoans();
    }

    /**
     * Get statistics for a user
     */
    public function getUserStatistics(User $user): array
    {
        return [
            'totalLoans' => count($user->getLoans()),
            'activeLoans' => $user->getActiveLoanCount(),
            'overdueLoans' => count($user->getOverdueLoans()),
            'totalLateFees' => $user->getTotalLateFees(),
            'canBorrowBooks' => $user->canBorrowBooks(),
            'maxBooksAllowed' => $user->getMaxBooksAllowed(),
        ];
    }

    /**
     * Update a user
     */
    public function updateUser(User $user, array $data): User
    {
        if (isset($data['name'])) {
            $user->setName($data['name']);
        }

        if (isset($data['email'])) {
            $user->setEmail($data['email']);
        }

        if (isset($data['maxBooksAllowed'])) {
            $user->setMaxBooksAllowed((int) $data['maxBooksAllowed']);
        }

        // Validate the user entity
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            throw new ValidationFailedException($user, $errors);
        }

        $this->entityManager->flush();

        return $user;
    }

    /**
     * Delete a user (only if no active loans)
     */
    public function deleteUser(User $user): void
    {
        // Check if user has active loans
        if ($user->getActiveLoanCount() > 0) {
            throw new \RuntimeException('Cannot delete a user with active loans');
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }
}
