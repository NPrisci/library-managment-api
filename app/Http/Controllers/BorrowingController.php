<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrowing;
use App\Services\BorrowingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class BorrowingController extends Controller
{
    public function __construct(
        private BorrowingService $borrowingService
    ) {}

    /**
     * GET /api/v1/borrowings
     */
    public function index(Request $request): JsonResponse
    {
        $query = Borrowing::query()
            ->with(['book', 'user']);

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->boolean('active')) {
            $query->whereNull('returned_at');
        }

        $borrowings = $query
            ->latest('borrowed_at')
            ->paginate(10);

        return response()->json($borrowings, 200);
    }

    /**
     * POST /api/v1/borrowings
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'book_id' => [
                'required',
                'integer',
                'exists:books,id',
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $book = Book::findOrFail($request->book_id);
            $user = $request->user();

            $borrowing = $this->borrowingService->borrowBook($book, $user);
            $borrowing->load(['book', 'user']);

            return response()->json($borrowing, 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * GET /api/v1/borrowings/{id}
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        $borrowing = Borrowing::with(['book', 'user'])->find($id);

        if (!$borrowing) {
            return response()->json([
                'message' => 'Borrowing not found',
            ], 404);
        }

        if ($borrowing->user_id !== $user->id) {
            return response()->json([
                'message' => 'This action is unauthorized.',
            ], 403);
        }

        return response()->json($borrowing, 200);
    }

    /**
     * PATCH /api/v1/borrowings/{borrowing}/return
     */

    public function returnBook(Request $request, Borrowing $borrowing): JsonResponse
    {
        $this->authorize('returnBook', $borrowing);

        try {
            $borrowing = $this->borrowingService->returnBook($borrowing);

            $borrowing->load(['book', 'user']);

            return response()->json($borrowing, 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

}
