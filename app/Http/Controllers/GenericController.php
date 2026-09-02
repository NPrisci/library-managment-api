<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Log;

abstract class GenericController extends Controller
{
    protected string $modelClass;
    protected ?string $resourceClass = null;
    protected array $allowedSorts = ['id', 'created_at', 'updated_at'];
    protected int $maxPerPage = 100;
    protected int $defaultPerPage = 15;

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $query = ($this->modelClass)::query();
            
            if ($request->filled('sort')) {
                $sort = $request->input('sort');
                $direction = $request->input('direction', 'asc');
                $direction = in_array($direction, ['asc', 'desc'], true) ? $direction : 'asc';
                
                if (in_array($sort, $this->getAllowedSorts(), true)) {
                    $query->orderBy($sort, $direction);
                }
            }
            
            $perPage = $request->integer('per_page', $this->defaultPerPage);
            $perPage = min(max($perPage, 1), $this->maxPerPage);
            
            $items = $query->paginate($perPage);
            
            if ($this->resourceClass) {
                return $this->resourceClass::collection($items);
            }
            
            return response()->json($items);
            
        } catch (\Exception $e) {
            Log::error('Error in ' . __CLASS__ . '@index: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error retrieving resources',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $model = $this->createModel($request->all());
            
            if ($this->resourceClass) {
                return (new $this->resourceClass($model))
                    ->response()
                    ->setStatusCode(201);
            }
            
            return response()->json($model, 201);
        } catch (\Exception $e) {
            Log::error('Error in ' . __CLASS__ . '@store: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error creating resource',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id)
    {
        try {
            $model = ($this->modelClass)::findOrFail($id);
            
            if ($this->resourceClass) {
                return new $this->resourceClass($model);
            }
            
            return response()->json($model);
            
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Resource not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error in ' . __CLASS__ . '@show: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error retrieving resource',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $id)
    {
        try {
            $model = $this->updateModel($id, $request->all());
            
            if ($this->resourceClass) {
                return new $this->resourceClass($model);
            }
            
            return response()->json($model);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Resource not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error in ' . __CLASS__ . '@update: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error updating resource',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        try {
            $this->deleteModel($id);
            return response()->noContent();
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Resource not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Error in ' . __CLASS__ . '@destroy: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error deleting resource',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Create a new model instance.
     */
    protected function createModel(array $data): Model
    {
        try {
            return ($this->modelClass)::create($data);
        } catch (\Exception $e) {
            Log::error('Error creating model: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Update an existing model instance.
     */
    protected function updateModel(int $id, array $data): Model
    {
        try {
            $model = ($this->modelClass)::findOrFail($id);
            $model->update($data);
            return $model;
        } catch (ModelNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error updating model: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Delete a model instance.
     */
    protected function deleteModel(int $id): void
    {
        try {
            $model = ($this->modelClass)::findOrFail($id);
            $model->delete();
        } catch (ModelNotFoundException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error deleting model: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get allowed sort fields.
     */
    protected function getAllowedSorts(): array
    {
        return $this->allowedSorts;
    }
}