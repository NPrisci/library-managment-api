<?php

namespace App\Models;

use App\Casts\PriceCast;
use App\Enums\BookStatus;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use SoftDeletes, LogsActivity;

    protected $fillable = [
        'title',
        'description',
        'isbn',
        'published_at',
        'author_id',
        'price',
        'status',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'published_at' => 'date:Y-m-d',
        'status' => BookStatus::class,
        'price' => PriceCast::class,
    ];

    
    public function scopeAvailable(Builder $query): void
    {
        $query->where('is_available', true);
    }

    public function scoopeByAuthor(Builder $query, $authorId): void
    {
        $query->where('author_id', $authorId);
    }

    public function scoopePublished(Builder $query):void
    {
        $query->whereNotNull('published_at');
    }

    public function author():BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function categories():BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class);
    }
}
