<?php

use App\Facades\Borrowing;
use App\Models\Book;
use App\Models\User;

if (! function_exists('borrowBook')) {
    function borrowBook(Book $book, User $user)
    {
        return Borrowing::borrowBook($book, $user);
    }
}

if (! function_exists('json')){
    function json($data, $status = 200)
    {
        return response()->json($data, $status);
    }
}

if (! function_exists('formatCents')){
    function formatCents(int $cents): string
    {
        return '$' . number_format($cents / 100, 2);
    }
}