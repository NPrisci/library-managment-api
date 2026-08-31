<?php
// tests/Feature/BookTest.php

namespace Tests\Feature;

use App\Enums\BookStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class BookTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that unauthenticated users cannot access books
     */
    public function test_unauthenticated_user_cannot_access_books(): void
    {
        $response = $this->getJson('/api/v1/books');
        $response->assertStatus(401);
    }

    /**
     * Test that unauthenticated user cannot create a book
     */
    public function test_unauthenticated_user_cannot_create_book(): void
    {
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $response = $this->postJson('/api/v1/books', [
            'title' => '1984',
            'isbn' => '9780451524935',
            'author_id' => $author->id,
            'price' => 12.99,
        ]);
        $response->assertStatus(401);
    }

    /**
     * Test that authenticated user can list all books
     */
    public function test_authenticated_user_can_list_books(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        Book::create([
            'title' => 'Animal Farm',
            'isbn' => '2222222222222',
            'description' => 'An allegorical novella.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 9.99,
            'published_at' => '1945-08-17',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books');

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id', 
                    'title', 
                    'isbn', 
                    'description', 
                    'author_id', 
                    'status', 
                    'is_available', 
                    'price', 
                    'published_at',
                    'created_at', 
                    'updated_at'
                ]
            ],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
        ]);
    }

    /**
     * Test that authenticated user can create a book
     */
    public function test_authenticated_user_can_create_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'title' => '1984',
                'isbn' => '9780451524935',
                'description' => 'A dystopian novel by George Orwell.',
                'author_id' => $author->id,
                'status' => BookStatus::AVAILABLE->value,
                'is_available' => true,
                'price' => 12.99,
                'published_at' => '1949-06-08',
            ]);

        $response->assertStatus(201);
        
        $response->assertJsonStructure([
            'data' => [
                'id', 
                'title', 
                'isbn', 
                'description', 
                'author_id', 
                'status', 
                'is_available', 
                'price', 
                'published_at',
                'created_at', 
                'updated_at'
            ]
        ]);
        
        $response->assertJson([
            'data' => [
                'title' => '1984',
                'isbn' => '9780451524935',
                'description' => 'A dystopian novel by George Orwell.',
                'author_id' => $author->id,
                'status' => BookStatus::AVAILABLE->value,
                'is_available' => true,
                'price' => 12.99,
            ],
        ]);

        $this->assertDatabaseHas('books', [
            'title' => '1984',
            'isbn' => '9780451524935',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE->value,
            'price' => 1299,
        ]);
    }

    /**
     * Test that authenticated user can create a book with categories
     */
    public function test_can_create_book_with_categories(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $category1 = Category::create([
            'name' => 'Fiction',
            'slug' => 'fiction',
        ]);
        
        $category2 = Category::create([
            'name' => 'Dystopian',
            'slug' => 'dystopian',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'title' => '1984',
                'isbn' => '9780451524935',
                'description' => 'A dystopian novel.',
                'author_id' => $author->id,
                'status' => BookStatus::AVAILABLE->value,
                'is_available' => true,
                'price' => 12.99,
                'published_at' => '1949-06-08',
                'category_ids' => [
                    $category1->id,
                    $category2->id,
                ],
            ]);

        $response->assertStatus(201);

        $response->assertJson([
            'data' => [
                'title' => '1984',
                'isbn' => '9780451524935',
            ],
        ]);

        $book = Book::where('isbn', '9780451524935')->first();
        $this->assertNotNull($book);

        $this->assertDatabaseHas('book_category', [
            'book_id' => $book->id,
            'category_id' => $category1->id,
        ]);

        $this->assertDatabaseHas('book_category', [
            'book_id' => $book->id,
            'category_id' => $category2->id,
        ]);
    }

    /**
     * Test that authenticated user can show a specific book
     */
    public function test_authenticated_user_can_show_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        $book = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/books/{$book->id}");

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'data' => [
                'id', 'title', 'isbn', 'description', 'author_id', 
                'status', 'is_available', 'price', 'published_at',
                'created_at', 'updated_at'
            ]
        ]);
        
        $response->assertJson([
            'data' => [
                'id' => $book->id,
                'title' => '1984',
                'isbn' => '1111111111111',
                'author_id' => $author->id,
                'status' => BookStatus::AVAILABLE->value,
                'is_available' => true,
                'price' => 12.99,
            ],
        ]);
    }

    /**
     * Test that authenticated user can update a book
     */
    public function test_authenticated_user_can_update_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        $book = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/v1/books/{$book->id}", [
                'title' => 'Nineteen Eighty-Four',
                'isbn' => '1111111111111',
                'description' => 'A dystopian social science fiction novel.',
                'author_id' => $author->id,
                'status' => BookStatus::BORROWED->value,
                'is_available' => false,
                'price' => 14.99,
                'published_at' => '1949-06-08',
            ]);

        $response->assertStatus(200);
        
        $response->assertJson([
            'data' => [
                'id' => $book->id,
                'title' => 'Nineteen Eighty-Four',
                'isbn' => '1111111111111',
                'author_id' => $author->id,
                'status' => BookStatus::BORROWED->value,
                'is_available' => false,
                'price' => 14.99,
            ],
        ]);

        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Nineteen Eighty-Four',
            'status' => BookStatus::BORROWED->value,
            'is_available' => 0,
            'price' => 1499,
        ]);
    }

    /**
     * Test that authenticated user can partially update a book
     */
    public function test_authenticated_user_can_partially_update_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        $book = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->patchJson("/api/v1/books/{$book->id}", [
                'title' => 'Nineteen Eighty-Four',
                'status' => BookStatus::RESERVED->value,
            ]);

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'title' => 'Nineteen Eighty-Four',
            'status' => BookStatus::RESERVED->value,
            'is_available' => 1,
            'price' => 1299,
        ]);
    }

    /**
     * Test that authenticated user can delete a book
     */
    public function test_authenticated_user_can_delete_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        $book = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/v1/books/{$book->id}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('books', [
    'id' => $book->id,
]);
    }

    /**
     * Test can filter books by availability
     */
    public function test_can_filter_books_by_availability(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $availableBook = Book::create([
            'title' => 'Available Book',
            'isbn' => '1111111111111',
            'description' => 'An available book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        Book::create([
            'title' => 'Unavailable Book',
            'isbn' => '2222222222222',
            'description' => 'An unavailable book.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 15.99,
            'published_at' => '1950-01-01',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?available=1');

        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $availableBook->id,
        ]);

        $data = $response->json('data');
        $titles = array_column($data, 'title');
        $this->assertNotContains('Unavailable Book', $titles);
    }

    /**
     * Test can filter books by status
     */
    public function test_can_filter_books_by_status(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        Book::create([
            'title' => 'Available Book',
            'isbn' => '1111111111111',
            'description' => 'An available book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $borrowedBook = Book::create([
            'title' => 'Borrowed Book',
            'isbn' => '2222222222222',
            'description' => 'A borrowed book.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 15.99,
            'published_at' => '1950-01-01',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?status=borrowed');

        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $borrowedBook->id,
        ]);

        $data = $response->json('data');
        $ids = array_column($data, 'id');
        
        // Vérifier que seul le livre emprunté est présent (1 résultat)
        $this->assertCount(1, $data);
        $this->assertEquals($borrowedBook->id, $data[0]['id']);
    }

    /**
     * Test can filter books by author
     */
    public function test_can_filter_books_by_author(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $otherAuthor = Author::create([
            'name' => 'Victor Hugo',
            'bio' => 'French writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '3333333333333',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        Book::create([
            'title' => 'Les Misérables',
            'isbn' => '4444444444444',
            'description' => 'A French historical novel.',
            'author_id' => $otherAuthor->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 18.99,
            'published_at' => '1862-01-01',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/books?author_id={$author->id}");

        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $book->id,
        ]);

        $data = $response->json('data');
        $titles = array_column($data, 'title');
        $this->assertNotContains('Les Misérables', $titles);
    }

    /**
     * Test can filter books by category
     */
    public function test_can_filter_books_by_category(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $category1 = Category::create([
            'name' => 'Fiction',
            'slug' => 'fiction',
        ]);
        
        $category2 = Category::create([
            'name' => 'Non-Fiction',
            'slug' => 'non-fiction',
        ]);

        $book1 = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);
        $book1->categories()->attach($category1);

        $book2 = Book::create([
            'title' => 'The Art of War',
            'isbn' => '2222222222222',
            'description' => 'An ancient Chinese military treatise.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 9.99,
            'published_at' => '1949-06-08',
        ]);
        $book2->categories()->attach($category2);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/books?category_id={$category1->id}");

        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $book1->id,
        ]);

        $data = $response->json('data');
        $ids = array_column($data, 'id');
        $this->assertNotContains($book2->id, $ids);
    }

    /**
     * Test can search books by title
     */
    public function test_can_search_books_by_title(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book1 = Book::create([
            'title' => 'The Great Gatsby',
            'isbn' => '1111111111111',
            'description' => 'A novel about the American dream.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 10.99,
            'published_at' => '1925-04-10',
        ]);

        Book::create([
            'title' => '1984',
            'isbn' => '2222222222222',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?search=Great');

        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $book1->id,
        ]);

        $data = $response->json('data');
        $ids = array_column($data, 'id');
        $this->assertCount(1, $data);
    }

    /**
     * Test can sort books
     */
    public function test_can_sort_books(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        Book::create([
            'title' => 'Zebra Book',
            'isbn' => '1111111111111',
            'description' => 'A book about zebras.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 10.99,
            'published_at' => '2024-01-01',
        ]);

        Book::create([
            'title' => 'Apple Book',
            'isbn' => '2222222222222',
            'description' => 'A book about apples.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 9.99,
            'published_at' => '2024-01-02',
        ]);

        Book::create([
            'title' => 'Banana Book',
            'isbn' => '3333333333333',
            'description' => 'A book about bananas.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 8.99,
            'published_at' => '2024-01-03',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?sort=title');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        $this->assertEquals('Apple Book', $data[0]['title']);
        $this->assertEquals('Banana Book', $data[1]['title']);
        $this->assertEquals('Zebra Book', $data[2]['title']);
    }

    /**
     * Test can sort books by price
     */
    public function test_can_sort_books_by_price(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        Book::create([
            'title' => 'Expensive Book',
            'isbn' => '1111111111111',
            'description' => 'An expensive book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 29.99,
            'published_at' => '2024-01-01',
        ]);

        Book::create([
            'title' => 'Cheap Book',
            'isbn' => '2222222222222',
            'description' => 'A cheap book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 5.99,
            'published_at' => '2024-01-02',
        ]);

        Book::create([
            'title' => 'Mid Price Book',
            'isbn' => '3333333333333',
            'description' => 'A mid price book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 15.99,
            'published_at' => '2024-01-03',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?sort=price');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        $this->assertEquals(5.99, $data[0]['price']);
        $this->assertEquals(15.99, $data[1]['price']);
        $this->assertEquals(29.99, $data[2]['price']);
    }

    /**
     * Test book title is required
     */
    public function test_book_title_is_required(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'isbn' => '9780451524935',
                'author_id' => $author->id,
                'price' => 12.99,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['title']);
    }

    /**
     * Test ISBN is required and must be unique
     */
    public function test_isbn_is_required_and_must_be_unique(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'title' => 'Another Book',
                'isbn' => '9780451524935',
                'author_id' => $author->id,
                'price' => 12.99,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['isbn']);
    }

    /**
     * Test author_id is required and must exist
     */
    public function test_author_id_is_required_and_must_exist(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'title' => '1984',
                'isbn' => '9780451524935',
                'price' => 12.99,
                'author_id' => 99999,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['author_id']);
    }

    /**
     * Test price must be numeric and positive
     */
    public function test_price_must_be_numeric_and_positive(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'title' => '1984',
                'isbn' => '9780451524935',
                'author_id' => $author->id,
                'price' => -10.99,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['price']);
    }

    /**
     * Test status must be valid enum value
     */
    public function test_status_must_be_valid_enum_value(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'title' => '1984',
                'isbn' => '9780451524935',
                'author_id' => $author->id,
                'price' => 12.99,
                'status' => 'invalid_status',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['status']);
    }

    /**
     * Test published_at must be valid date
     */
    public function test_published_at_must_be_valid_date(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/books', [
                'title' => '1984',
                'isbn' => '9780451524935',
                'author_id' => $author->id,
                'price' => 12.99,
                'published_at' => 'invalid-date',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['published_at']);
    }

    /**
     * Test book not found
     */
    public function test_returns_404_when_book_not_found(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books/99999');

        $response->assertStatus(404);
        $response->assertJsonStructure([
            'message'
        ]);
    }

    /**
     * Test can update book categories
     */
    public function test_can_update_book_categories(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        $category1 = Category::create([
            'name' => 'Fiction',
            'slug' => 'fiction',
        ]);
        
        $category2 = Category::create([
            'name' => 'Dystopian',
            'slug' => 'dystopian',
        ]);
        
        $category3 = Category::create([
            'name' => 'Classic',
            'slug' => 'classic',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);
        
        $book->categories()->attach([$category1->id, $category2->id]);

        $response = $this->actingAs($user)
            ->putJson("/api/v1/books/{$book->id}", [
                'title' => $book->title,
                'isbn' => $book->isbn,
                'author_id' => $author->id,
                'price' => 12.99,
                'status' => BookStatus::AVAILABLE->value,
                'is_available' => true,
                'published_at' => '1949-06-08',
                'category_ids' => [$category2->id, $category3->id],
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('book_category', [
            'book_id' => $book->id,
            'category_id' => $category1->id,
        ]);

        $this->assertDatabaseHas('book_category', [
            'book_id' => $book->id,
            'category_id' => $category2->id,
        ]);
        
        $this->assertDatabaseHas('book_category', [
            'book_id' => $book->id,
            'category_id' => $category3->id,
        ]);
    }

    /**
     * Test can get book with author relationship
     */
    public function test_can_get_book_with_author(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        $book = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/books/{$book->id}");

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'data' => [
                'id', 'title', 'author' => ['id', 'name', 'bio']
            ]
        ]);
    }

    /**
     * Test can get book with categories relationship
     */
    public function test_can_get_book_with_categories(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);
        
        $category = Category::create([
            'name' => 'Fiction',
            'slug' => 'fiction',
        ]);
        
        $book = Book::create([
            'title' => '1984',
            'isbn' => '1111111111111',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);
        $book->categories()->attach($category);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/books/{$book->id}");

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'data' => [
                'id', 'title', 'categories' => [
                    '*' => ['id', 'name', 'slug']
                ]
            ]
        ]);
    }

    /**
     * Test can filter books by multiple statuses
     */
    public function test_can_filter_books_by_multiple_statuses(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $availableBook = Book::create([
            'title' => 'Available Book',
            'isbn' => '1111111111111',
            'description' => 'An available book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $borrowedBook = Book::create([
            'title' => 'Borrowed Book',
            'isbn' => '2222222222222',
            'description' => 'A borrowed book.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 15.99,
            'published_at' => '1950-01-01',
        ]);

        $reservedBook = Book::create([
            'title' => 'Reserved Book',
            'isbn' => '3333333333333',
            'description' => 'A reserved book.',
            'author_id' => $author->id,
            'status' => BookStatus::RESERVED,
            'is_available' => false,
            'price' => 14.99,
            'published_at' => '1950-02-01',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?status[]=available&status[]=reserved');

        $response->assertStatus(200);

        $data = $response->json('data');
        $ids = array_column($data, 'id');
        
        $this->assertContains($availableBook->id, $ids);
        $this->assertContains($reservedBook->id, $ids);
        $this->assertNotContains($borrowedBook->id, $ids);
    }

    /**
     * Test can filter books by price range
     */
    public function test_can_filter_books_by_price_range(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        Book::create([
            'title' => 'Cheap Book',
            'isbn' => '1111111111111',
            'description' => 'A cheap book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 5.99,
            'published_at' => '2024-01-01',
        ]);

        Book::create([
            'title' => 'Mid Price Book',
            'isbn' => '2222222222222',
            'description' => 'A mid price book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 15.99,
            'published_at' => '2024-01-02',
        ]);

        Book::create([
            'title' => 'Expensive Book',
            'isbn' => '3333333333333',
            'description' => 'An expensive book.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 29.99,
            'published_at' => '2024-01-03',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?min_price=10&max_price=20');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        $this->assertCount(1, $data);
        $this->assertEquals('Mid Price Book', $data[0]['title']);
        $this->assertEquals(15.99, $data[0]['price']);
    }

    /**
     * Test can paginate books
     */
    public function test_can_paginate_books(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        for ($i = 1; $i <= 15; $i++) {
            Book::create([
                'title' => "Book {$i}",
                'isbn' => str_pad($i, 13, '0', STR_PAD_LEFT),
                'description' => "Description for book {$i}",
                'author_id' => $author->id,
                'status' => BookStatus::AVAILABLE,
                'is_available' => true,
                'price' => 10.99,
                'published_at' => '2024-01-01',
            ]);
        }

        $response = $this->actingAs($user)
            ->getJson('/api/v1/books?per_page=5&page=2');

        $response->assertStatus(200);
        
        $this->assertCount(5, $response->json('data'));
        $this->assertEquals(2, $response->json('meta.current_page'));
        $this->assertEquals(5, $response->json('meta.per_page'));
        $this->assertEquals(15, $response->json('meta.total'));
        $this->assertEquals(3, $response->json('meta.last_page'));
    }
}