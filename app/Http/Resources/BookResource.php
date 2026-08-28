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
            'id' =>$this->id,
            'title' => $this->title,
            'isbn' => $this->isbn,
            'description' => $this->description,
            'price_formatted' => '$' . number_format(
                $this-> price / 100 ,2
            ),
            'is_available' => $this->is_available,
            'status' => $this->status,
            'author' => AuthorResource::make(
                $this->whenLoaded('author')
            ),
            // 'categories' => BookCategoryResource::collection(
            //     $this->whenLoaded('categories')
            // ),
            'categories' => $this->whenLoaded('categories'),
            'published_at' => $this->published_at,
        ];
    }
}
