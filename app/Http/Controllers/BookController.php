<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Book::with(['author', 'categories']);

        if ($request->has('available')){
            $query->available($request->boolean('available'));
        }

        if ($request->filled('author_id')) {
            $query->byAuthor($request->integer('author_id'));
        }

        if ($request->filled('category_id')){
            $query->byCategory($request->integer('category_id'));
        }

        $books = $query->paginate(10);

        return response()->json($books);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'isbn' =>['required', 'string', 'max:255', 'unique:books,isbn'],
            'author_id' =>['required', 'exists:authors,id'],
            'is_available' =>['required', 'boolean'],
            'published_at' =>['nulllable', 'date'],
            'price' =>['required', 'numeric', 'min:0'],
            'status' =>['required', 'in:available,borrowed,reserved,damaged'],
        ]);

        $book = Book::create($validated);

        return response()->json($book, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Book $book)
    {
        $book->load(['author', 'categories']);

        return response()->json($book);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Book $book)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'isbn' => [
                'required', 'string', 'max:255', 'unique:books,isbn' . $book->id,
            ],
            'author_id' => ['required', 'exists:authors,id'],
            'is_available' => ['required', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'price' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:available,borrowed,reserved,damaged'],
        ]);

        $book->update($validated);

        return response()->json($book);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Book $book)
    {
        $book->delete();

        return response()->json([
            'message' =>'Book deleted sucessfully',
        ]);
    }
}
