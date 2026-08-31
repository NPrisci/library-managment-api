<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuthorRequest;
use App\Http\Requests\UpdateAuthorRequest;
use App\Http\Resources\AuthorResource;
use App\Http\Resources\CustomPaginationCollection;
use App\Models\Author;
use Illuminate\Http\Request;

class AuthorController extends Controller
{
    public function inde()
    {
        $authors = Author::withCount('books')
            ->paginate(10);

        return new CustomPaginationCollection($authors);
    }

    public function index(Request $request)
    {
        $query = Author::withCount('books');

        if ($request->boolean('with_trashed')) {
            $query->withTrashed();
        }

        if ($request->filled('filter.name')) {
            $query->where(
                'name',
                'like',
                '%' . $request->input('filter.name') . '%'
            );
        }

        $sort = $request->input('sort', 'id');

        $allowedSorts = [
            'id',
            'name',
            'created_at',
            'updated_at',
        ];

        if (in_array($sort, $allowedSorts, true)) {
            $query->orderBy($sort);
        }

        $perPage = $request->integer('per_page', 10);

        $authors = $query->paginate($perPage);

        return AuthorResource::collection($authors);
    }

    public function store(StoreAuthorRequest $request)
    {
        $author = Author::create($request->validated());

        return (new AuthorResource($author))
            ->response()
            ->setStatusCode(201);
    }

    public function show($id)
    {
        $author = Author::find($id);

        if (!$author) {
            return response()->json([
                'message' => 'Author not found',
            ], 404);
        }

        $author->loadCount('books');

        return new AuthorResource($author);
    }

    public function update(UpdateAuthorRequest $request, Author $author)
    {
        $author->update($request->validated());

        $author->loadCount('books');

        return new AuthorResource($author);
    }

    public function destroy(Author $author)
    {
        $author->delete();

        return response()->noContent();
    }

    public function restore($id)
    {
        $author = Author::withTrashed()->find($id);

        if (!$author) {
            return response()->json([
                'message' => 'Author not found',
            ], 404);
        }

        $author->restore();

        $author->loadCount('books');

        return new AuthorResource($author);
    }
}
