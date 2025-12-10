<?php

namespace App\Controller;

use App\Service\LoanService;
use App\Service\BookService;
use App\Service\UserService;
use App\Exception\BookNotFoundException;
use App\Exception\BookNotAvailableException;
use App\Exception\UserNotFoundException;
use App\Exception\UserMaxLoansReachedException;
use App\Exception\LoanNotFoundException;
use App\Exception\InvalidLoanOperationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/loans')]
class LoanController extends AbstractController
{
    public function __construct(
        private LoanService $loanService,
        private BookService $bookService,
        private UserService $userService
    ) {
    }

    /**
     * Borrow a book
     */
    #[Route('/borrow', methods: ['POST'])]
    public function borrow(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!isset($data['bookId']) || !isset($data['userId'])) {
                return new JsonResponse([
                    'error' => 'Missing required fields: bookId and userId are required'
                ], Response::HTTP_BAD_REQUEST);
            }

            $book = $this->bookService->getBookById((int) $data['bookId']);
            $user = $this->userService->getUserById((int) $data['userId']);

            $loan = $this->loanService->borrowBook($book, $user);

            return new JsonResponse([
                'message' => 'Book borrowed successfully',
                'loan' => [
                    'id' => $loan->getId(),
                    'book' => [
                        'id' => $book->getId(),
                        'title' => $book->getTitle(),
                    ],
                    'user' => [
                        'id' => $user->getId(),
                        'name' => $user->getName(),
                    ],
                    'borrowedAt' => $loan->getBorrowedAt()->format('Y-m-d H:i:s'),
                    'dueDate' => $loan->getDueDate()->format('Y-m-d H:i:s'),
                    'status' => $loan->getStatus(),
                ]
            ], Response::HTTP_CREATED);
        } catch (BookNotFoundException | UserNotFoundException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        } catch (BookNotAvailableException | UserMaxLoansReachedException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Return a book
     */
    #[Route('/{id}/return', methods: ['POST'])]
    public function returnBook(int $id): JsonResponse
    {
        try {
            $loan = $this->loanService->getLoanById($id);
            $this->loanService->returnBook($loan);

            return new JsonResponse([
                'message' => 'Book returned successfully',
                'loan' => [
                    'id' => $loan->getId(),
                    'returnedAt' => $loan->getReturnedAt()?->format('Y-m-d H:i:s'),
                    'lateFee' => $loan->getLateFee(),
                    'daysLate' => $loan->getDaysLate(),
                    'status' => $loan->getStatus(),
                ]
            ]);
        } catch (LoanNotFoundException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        } catch (InvalidLoanOperationException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Get all active loans for a user
     */
    #[Route('/user/{userId}', methods: ['GET'])]
    public function getUserLoans(int $userId): JsonResponse
    {
        try {
            $user = $this->userService->getUserById($userId);
            $loans = $this->loanService->getActiveLoansForUser($user);

            $loansData = array_map(function ($loan) {
                return [
                    'id' => $loan->getId(),
                    'book' => [
                        'id' => $loan->getBook()->getId(),
                        'title' => $loan->getBook()->getTitle(),
                    ],
                    'borrowedAt' => $loan->getBorrowedAt()->format('Y-m-d H:i:s'),
                    'dueDate' => $loan->getDueDate()->format('Y-m-d H:i:s'),
                    'status' => $loan->getStatus(),
                    'isOverdue' => $loan->isOverdue(),
                    'daysLate' => $loan->getDaysLate(),
                ];
            }, $loans);

            return new JsonResponse([
                'user' => [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                ],
                'loans' => $loansData,
                'total' => count($loansData)
            ]);
        } catch (UserNotFoundException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Get all overdue loans
     */
    #[Route('/overdue', methods: ['GET'])]
    public function getOverdueLoans(): JsonResponse
    {
        $loans = $this->loanService->getOverdueLoans();

        $loansData = array_map(function ($loan) {
            return [
                'id' => $loan->getId(),
                'book' => [
                    'id' => $loan->getBook()->getId(),
                    'title' => $loan->getBook()->getTitle(),
                ],
                'user' => [
                    'id' => $loan->getUser()->getId(),
                    'name' => $loan->getUser()->getName(),
                ],
                'dueDate' => $loan->getDueDate()->format('Y-m-d H:i:s'),
                'daysLate' => $loan->getDaysLate(),
                'lateFee' => $loan->calculateLateFee(),
            ];
        }, $loans);

        return new JsonResponse([
            'overdueLoans' => $loansData,
            'total' => count($loansData)
        ]);
    }
}
