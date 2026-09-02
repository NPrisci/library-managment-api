<?php

namespace App\Services;

use App\Enums\BookStatus;
use App\Events\BookBorrowed;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Exception;
use RuntimeException;
use Illuminate\Support\Facades\DB;

class BorrowingService
{
    public function borrowBook(Book $book, User $user): Borrowing
    {
        return DB::transaction(function () use ($book, $user) {
            // Vérifier d'abord si l'utilisateur a déjà emprunté ce livre
            $existingBorrowing = Borrowing::where('book_id', $book->id)
                ->where('user_id', $user->id)
                ->whereNull('returned_at')
                ->first();

            if ($existingBorrowing) {
                throw new Exception('You have already borrowed this book');
            }

            // Ensuite vérifier si le livre est disponible
            if ($book->status !== BookStatus::AVAILABLE || !$book->is_available) {
                throw new Exception('Book is not available for borrowing');
            }

                $borrowing = Borrowing::create([
                    'book_id' => $book->id,
                    'user_id' => $user->id,
                    'borrowed_at' => now(),
                    'returned_at' => null,
                    'notes' => null,
                ]);

                $book->update([
                    'status' => BookStatus::BORROWED,
                    'is_available' => false,
                ]);

                BookBorrowed::dispatch(
                    $book->id,
                    $user->id,
                    $borrowing->borrowed_at
                );

                return $borrowing;

        });
    }

    public function returnBook(Borrowing $borrowing): Borrowing
    {
        return DB::transaction(function () use ($borrowing) {
            if ($borrowing->returned_at !== null) {
                throw new Exception('Book has already been returned');
            }

            return DB::transaction(function () use ($borrowing) {
                $borrowing->update([
                    'returned_at' => now(),
                ]);

                $borrowing->book->update([
                    'status' => BookStatus::AVAILABLE,
                    'is_available' => true,
                ]);

                return $borrowing->fresh();
            });
        });
    }
}
