<?php
// app/Http/Requests/UpdateBookRequest.php

namespace App\Http\Requests;

use App\Enums\BookStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bookId = $this->route('book') ? $this->route('book')->id : null;
        
        return [
            'title' => 'sometimes|required|string|max:255',
            'isbn' => 'sometimes|required|string|max:20|unique:books,isbn,' . $bookId,
            'description' => 'nullable|string',
            'author_id' => 'sometimes|required|exists:authors,id',
            'status' => ['nullable', new Enum(BookStatus::class)],
            'is_available' => 'boolean',
            'price' => 'sometimes|required|numeric|min:0',
            'published_at' => 'nullable|date',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:categories,id',
        ];
    }
}