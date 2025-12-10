<?php

namespace App\Controller;

use App\Service\BookService;
use App\Exception\BookNotFoundException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Response;

#[Route('/api/books')]
class BookController extends AbstractController
{
    public function __construct(
        private BookService $bookService
    ) {
    }

    /**
     * Create a new book
     */
    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);

            if (!isset($data['title']) || !isset($data['author'])) {
                return new JsonResponse([
                    'error' => 'Missing required fields: title and author are required'
                ], Response::HTTP_BAD_REQUEST);
            }

            $book = $this->bookService->createBook($data);

            return new JsonResponse([
                'message' => 'Book created successfully',
                'book' => [
                    'id' => $book->getId(),
                    'title' => $book->getTitle(),
                    'author' => $book->getAuthor(),
                    'category' => $book->getCategory(),
                    'isbn' => $book->getIsbn(),
                    'publishedYear' => $book->getPublishedYear(),
                    'available' => $book->isAvailable(),
                ]
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Get all books
     */
    #[Route('', methods: ['GET'])]
    public function getAll(Request $request): JsonResponse
    {
        // Check if we should filter by availability
        $available = $request->query->get('available');

        if ($available === 'true' || $available === '1') {
            $books = $this->bookService->getAvailableBooks();
        } else {
            $books = $this->bookService->getAllBooks();
        }

        $booksData = array_map(function ($book) {
            return [
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'category' => $book->getCategory(),
                'isbn' => $book->getIsbn(),
                'publishedYear' => $book->getPublishedYear(),
                'available' => $book->isAvailable(),
            ];
        }, $books);

        return new JsonResponse([
            'books' => $booksData,
            'total' => count($booksData)
        ]);
    }

    /**
     * Search books
     */
    #[Route('/search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $criteria = [];

        if ($request->query->has('title')) {
            $criteria['title'] = $request->query->get('title');
        }

        if ($request->query->has('author')) {
            $criteria['author'] = $request->query->get('author');
        }

        if ($request->query->has('category')) {
            $criteria['category'] = $request->query->get('category');
        }

        if ($request->query->has('isbn')) {
            $criteria['isbn'] = $request->query->get('isbn');
        }

        if ($request->query->has('publishedYear')) {
            $criteria['publishedYear'] = $request->query->get('publishedYear');
        }

        if ($request->query->has('available')) {
            $criteria['available'] = $request->query->get('available') === 'true';
        }

        $books = $this->bookService->searchBooks($criteria);

        $booksData = array_map(function ($book) {
            return [
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'category' => $book->getCategory(),
                'isbn' => $book->getIsbn(),
                'publishedYear' => $book->getPublishedYear(),
                'available' => $book->isAvailable(),
            ];
        }, $books);

        return new JsonResponse([
            'books' => $booksData,
            'total' => count($booksData)
        ]);
    }

    /**
     * Get a single book by ID
     */
    #[Route('/{id}', methods: ['GET'])]
    public function getOne(int $id): JsonResponse
    {
        try {
            $book = $this->bookService->getBookById($id);

            return new JsonResponse([
                'book' => [
                    'id' => $book->getId(),
                    'title' => $book->getTitle(),
                    'author' => $book->getAuthor(),
                    'category' => $book->getCategory(),
                    'isbn' => $book->getIsbn(),
                    'publishedYear' => $book->getPublishedYear(),
                    'available' => $book->isAvailable(),
                ]
            ]);
        } catch (BookNotFoundException $e) {
            return new JsonResponse([
                'error' => $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Delete a book
     */
    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        try {
            $book = $this->bookService->getBookById($id);
            $this->bookService->deleteBook($book);

            return new JsonResponse([
                'message' => 'Book deleted successfully'
            ]);
        } catch (BookNotFoundException $e) {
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
