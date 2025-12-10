<?php

namespace App\Tests\Service;

use App\Entity\User;
use App\Exception\UserNotFoundException;
use App\Repository\UserRepository;
use App\Service\UserService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Validator\ConstraintViolationList;

class UserServiceTest extends TestCase
{
    private UserService $userService;
    private UserRepository $userRepository;
    private EntityManagerInterface $entityManager;
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->validator = $this->createMock(ValidatorInterface::class);

        $this->userService = new UserService(
            $this->userRepository,
            $this->entityManager,
            $this->validator
        );
    }

    public function testCreateUserSuccess(): void
    {
        // Arrange
        $data = [
            'name' => 'Alice Dupont',
            'email' => 'alice@example.com',
            'maxBooksAllowed' => 3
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
        $user = $this->userService->createUser($data);

        // Assert
        $this->assertInstanceOf(User::class, $user);
        $this->assertEquals('Alice Dupont', $user->getName());
        $this->assertEquals('alice@example.com', $user->getEmail());
        $this->assertEquals(3, $user->getMaxBooksAllowed());
    }

    public function testGetUserByIdSuccess(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Bob Martin');
        $user->setEmail('bob@example.com');

        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($user);

        // Act
        $result = $this->userService->getUserById(1);

        // Assert
        $this->assertSame($user, $result);
    }

    public function testGetUserByIdNotFound(): void
    {
        // Arrange
        $this->userRepository
            ->expects($this->once())
            ->method('find')
            ->with(999)
            ->willReturn(null);

        // Assert
        $this->expectException(UserNotFoundException::class);
        $this->expectExceptionMessage('User with ID 999 not found');

        // Act
        $this->userService->getUserById(999);
    }

    public function testGetUserByEmail(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        $this->userRepository
            ->expects($this->once())
            ->method('findByEmail')
            ->with('alice@example.com')
            ->willReturn($user);

        // Act
        $result = $this->userService->getUserByEmail('alice@example.com');

        // Assert
        $this->assertSame($user, $result);
    }

    public function testGetAllUsers(): void
    {
        // Arrange
        $users = [
            $this->createUserMock('Alice', 'alice@example.com'),
            $this->createUserMock('Bob', 'bob@example.com')
        ];

        $this->userRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn($users);

        // Act
        $result = $this->userService->getAllUsers();

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals($users, $result);
    }

    public function testGetUserStatistics(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');
        $user->setMaxBooksAllowed(3);

        // Act
        $stats = $this->userService->getUserStatistics($user);

        // Assert
        $this->assertIsArray($stats);
        $this->assertArrayHasKey('totalLoans', $stats);
        $this->assertArrayHasKey('activeLoans', $stats);
        $this->assertArrayHasKey('overdueLoans', $stats);
        $this->assertArrayHasKey('totalLateFees', $stats);
        $this->assertArrayHasKey('canBorrowBooks', $stats);
        $this->assertArrayHasKey('maxBooksAllowed', $stats);

        $this->assertEquals(0, $stats['totalLoans']);
        $this->assertEquals(0, $stats['activeLoans']);
        $this->assertEquals(0, $stats['overdueLoans']);
        $this->assertEquals(0.0, $stats['totalLateFees']);
        $this->assertTrue($stats['canBorrowBooks']);
        $this->assertEquals(3, $stats['maxBooksAllowed']);
    }

    public function testDeleteUserSuccess(): void
    {
        // Arrange
        $user = $this->createMock(User::class);
        $user->method('getActiveLoanCount')->willReturn(0);

        $this->entityManager
            ->expects($this->once())
            ->method('remove')
            ->with($user);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $this->userService->deleteUser($user);

        // Assert - No exception thrown
        $this->assertTrue(true);
    }

    public function testDeleteUserWithActiveLoans(): void
    {
        // Arrange
        $user = $this->createMock(User::class);
        $user->method('getActiveLoanCount')->willReturn(2);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot delete a user with active loans');

        // Act
        $this->userService->deleteUser($user);
    }

    public function testUpdateUser(): void
    {
        // Arrange
        $user = new User();
        $user->setName('Alice');
        $user->setEmail('alice@example.com');

        $updateData = [
            'name' => 'Alice Dupont',
            'maxBooksAllowed' => 5
        ];

        $this->validator
            ->expects($this->once())
            ->method('validate')
            ->willReturn(new ConstraintViolationList());

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        // Act
        $result = $this->userService->updateUser($user, $updateData);

        // Assert
        $this->assertEquals('Alice Dupont', $result->getName());
        $this->assertEquals(5, $result->getMaxBooksAllowed());
        $this->assertEquals('alice@example.com', $result->getEmail()); // Unchanged
    }

    private function createUserMock(string $name, string $email): User
    {
        $user = new User();
        $user->setName($name);
        $user->setEmail($email);
        return $user;
    }
}
