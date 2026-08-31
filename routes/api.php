<?php
// routes/api.php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowingController;
use App\Http\Controllers\CategoryController;

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('authors', AuthorController::class);
        Route::apiResource('books', BookController::class);
        Route::apiResource('categories', CategoryController::class);

        Route::patch('/authors/{author}/restore', [AuthorController::class, 'restore']);
        // Routes d'emprunt
        Route::get('/borrowings', [BorrowingController::class, 'index']);
        Route::post('/borrowings', [BorrowingController::class, 'store']);
        Route::get('/borrowings/{id}', [BorrowingController::class, 'show']);
        Route::patch('/borrowings/{borrowing}/return', [BorrowingController::class, 'returnBook']);
        Route::patch('/borrowings/{borrowing}/extend', [BorrowingController::class, 'extend']);
    });
});