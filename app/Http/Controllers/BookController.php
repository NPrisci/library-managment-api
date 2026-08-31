<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookCollection;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with(['author', 'categories']);

        // Filtre par disponibilité
        if ($request->has('available')) {
            $query->where(
                'is_available',
                $request->boolean('available')
            );
        }

        // Filtre par auteur
        if ($request->filled('author_id')) {
            $query->where(
                'author_id',
                $request->integer('author_id')
            );
        }

        // Filtre par catégorie
        if ($request->filled('category_id')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where(
                    'categories.id',
                    $request->integer('category_id')
                );
            });
        }

        // Filtre par statut
        if ($request->filled('status')) {
            $statuses = $request->input('status');

            if (is_array($statuses)) {
                $query->whereIn('status', $statuses);
            } else {
                $query->where('status', $statuses);
            }
        }

        // Recherche par titre
        if ($request->filled('search')) {
            $query->where(
                'title',
                'LIKE',
                '%' . $request->search . '%'
            );
        }

        // Filtre par fourchette de prix
        // PriceCast stores prices as cents in the database.
        if ($request->filled('min_price')) {
    $query->where('price', '>=', (int) round($request->min_price * 100));
}

if ($request->filled('max_price')) {
    $query->where('price', '<=', (int) round($request->max_price * 100));
}


        // Tri
        $sortField = $request->input('sort', 'id');
        $sortDirection = $request->input('direction', 'asc');

        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = $request->input('per_page', 10);

        $books = $query->paginate($perPage);

        return new BookCollection($books);
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();

        $categoryIds = $data['category_ids'] ?? [];

        unset($data['category_ids']);

        $book = Book::create($data);

        $book->categories()->sync($categoryIds);

        $book->load(['author', 'categories']);

        return (new BookResource($book))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Book $book)
    {
        $book->load(['author', 'categories']);

        return new BookResource($book);
    }

    public function update(
        UpdateBookRequest $request,
        Book $book
    ) {
        $data = $request->validated();

        $categoryIds = $data['category_ids'] ?? null;

        unset($data['category_ids']);

        $book->update($data);

        if ($categoryIds !== null) {
            $book->categories()->sync($categoryIds);
        }

        $book->load(['author', 'categories']);

        return new BookResource($book);
    }

    public function destroy(Book $book)
    {
        $book->delete();

        return response()->noContent();
    }
}
