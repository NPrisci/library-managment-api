<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'isbn' => $this->isbn,
            'description' => $this->description,
            'author_id' => $this->author_id,
            'price' => $this->price,
            'price_formatted' => '$' . number_format($this->price, 2),
            'is_available' => $this->is_available,
            'status' => $this->status?->value,
            'author' => $this->whenLoaded('author'),
            'categories' => $this->whenLoaded('categories'),
            // 'published_at' => $this->published_at?->toISOString(),
            'published_at' => $this->published_at?->format('Y-m-d'),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}