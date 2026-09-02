<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuthorRequest;
use App\Http\Requests\UpdateAuthorRequest;
use App\Http\Resources\AuthorResource;
use App\Http\Resources\CustomPaginationCollection;
use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthorController extends Controller
{
    protected array $allowedSorts = ['id', 'name', 'created_at', 'updated_at'];

    /**
     * Display a listing of authors.
     */
    public function index(Request $request)
    {
        try {
            $query = Author::withCount('books');

            if ($request->boolean('with_trashed')) {
                $query->withTrashed();
            }

            if ($request->filled('filter.name')) {
                $query->where('name', 'like', '%' . $request->input('filter.name') . '%');
            }

            $sort = $request->input('sort', 'id');
            $direction = $request->input('direction', 'asc');
            $direction = in_array($direction, ['asc', 'desc'], true) ? $direction : 'asc';

            if (in_array($sort, $this->allowedSorts, true)) {
                $query->orderBy($sort, $direction);
            }

            $perPage = $request->integer('per_page', 15);
            $perPage = min(max($perPage, 1), 100);

            $authors = $query->paginate($perPage);

            return new CustomPaginationCollection($authors);
        } catch (\Exception $e) {
            Log::error('Error in AuthorController@index: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error retrieving authors',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Store a newly created author.
     */
    public function store(StoreAuthorRequest $request)
    {
        try {
            $validated = $request->validated();

            $author = Author::create($validated);

            return (new AuthorResource($author))
                ->response()
                ->setStatusCode(201);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Error in AuthorController@store: ' . $e->getMessage());
            Log::error('Trace: ' . $e->getTraceAsString());

            return response()->json([
                'message' => 'Error creating author',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Display the specified author.
     */
    public function show(int $id)
    {
        try {
            $author = Author::with('books')->withCount('books')->findOrFail($id);
            return new AuthorResource($author);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Author not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error in AuthorController@show: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error retrieving author',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Update the specified author.
     */
    public function update(UpdateAuthorRequest $request, Author $author)
    {
        try {
            $validated = $request->validated();

            $author->update($validated);
            $author->loadCount('books');

            return new AuthorResource($author);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Author not found',
            ], 404);
        } catch (\Throwable $e) {
            Log::error('Error in AuthorController@update: ' . $e->getMessage());
            Log::error('Trace: ' . $e->getTraceAsString());

            return response()->json([
                'message' => 'Error updating author',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Remove the specified author.
     */
    public function destroy(int $id)
    {
        try {
            $author = Author::findOrFail($id);
            $author->delete();
            return response()->noContent();
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Author not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error in AuthorController@destroy: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error deleting author',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Restore the specified soft-deleted author.
     */
    public function restore(int $id)
    {
        try {
            $author = Author::withTrashed()->findOrFail($id);

            if (!$author->trashed()) {
                return response()->json([
                    'message' => 'Author is not deleted'
                ], 400);
            }

            $author->restore();
            $author->loadCount('books');
            return new AuthorResource($author);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Author not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error in AuthorController@restore: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error restoring author',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
