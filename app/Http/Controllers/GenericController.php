<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

abstract class GenericController extends Controller
{
    protected string $modelClass;
    protected string $resourceClass;

    public function index(): JsonResponse
    {
        $items = ($this->modelClass)::query()
            ->paginate(10);

        return response()->json(
            $this->resourceClass::collection($items)
        );
    }

    public function show(int $id): JsonResponse
    {
        $model = ($this->modelClass)::findOrFail($id);

        return response()->json(
            new $this->resourceClass($model)
        );
    }

    protected function createModel(array $data): Model
    {
        return ($this->modelClass)::create($data);
    }

    protected function updateModel(
        int $id,
        array $data
    ): Model {
        $model = ($this->modelClass)::findOrFail($id);

        $model->update($data);

        return $model;
    }

    protected function deleteModel(int $id): void
    {
        $model = ($this->modelClass)::findOrFail($id);

        $model->delete();
    }
}