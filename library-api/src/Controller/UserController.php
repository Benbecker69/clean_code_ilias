<?php

namespace App\Controller;

use App\Service\UserService;
use App\Exception\UserNotFoundException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/users')]
class UserController extends AbstractController
{
    public function __construct(
        private UserService $userService
    ) {
    }

    /**
     * Create a new user
     */
    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!isset($data['name']) || !isset($data['email'])) {
                return new JsonResponse([
                    'error' => 'Missing required fields: name and email are required'
                ], Response::HTTP_BAD_REQUEST);
            }

            $user = $this->userService->createUser($data);

            return new JsonResponse([
                'message' => 'User created successfully',
                'user' => [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                    'email' => $user->getEmail(),
                    'maxBooksAllowed' => $user->getMaxBooksAllowed(),
                ]
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Get all users
     */
    #[Route('', methods: ['GET'])]
    public function getAll(): JsonResponse
    {
        $users = $this->userService->getAllUsers();

        $usersData = array_map(function ($user) {
            return [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'activeLoans' => $user->getActiveLoanCount(),
                'maxBooksAllowed' => $user->getMaxBooksAllowed(),
            ];
        }, $users);

        return new JsonResponse([
            'users' => $usersData,
            'total' => count($usersData)
        ]);
    }

    /**
     * Get a single user with statistics
     */
    #[Route('/{id}', methods: ['GET'])]
    public function getOne(int $id): JsonResponse
    {
        try {
            $user = $this->userService->getUserById($id);
            $stats = $this->userService->getUserStatistics($user);

            return new JsonResponse([
                'user' => [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                    'email' => $user->getEmail(),
                    'maxBooksAllowed' => $user->getMaxBooksAllowed(),
                ],
                'statistics' => $stats
            ]);
        } catch (UserNotFoundException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Delete a user
     */
    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        try {
            $user = $this->userService->getUserById($id);
            $this->userService->deleteUser($user);

            return new JsonResponse([
                'message' => 'User deleted successfully'
            ]);
        } catch (UserNotFoundException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        } catch (\RuntimeException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }
}
