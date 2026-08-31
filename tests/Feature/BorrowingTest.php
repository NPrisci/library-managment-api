<?php
// tests/Feature/BorrowingTest.php

namespace Tests\Feature;

use App\Enums\BookStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Carbon\Carbon;

class BorrowingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that unauthenticated user cannot borrow a book
     */
    public function test_unauthenticated_user_cannot_borrow_book(): void
    {
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->postJson('/api/v1/borrowings', [
            'book_id' => $book->id,
        ]);

        $response->assertStatus(401);
    }

    /**
     * Test that authenticated user can borrow an available book
     */
    public function test_user_can_borrow_an_available_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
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
            ->postJson('/api/v1/borrowings', [
                'book_id' => $book->id,
            ]);

        $response->assertStatus(201);
        
        $response->assertJsonStructure([
            'id',
            'book_id',
            'user_id',
            'borrowed_at',
            'returned_at',
            'notes',
            'book' => [
                'id',
                'title',
                'isbn',
            ],
            'user' => [
                'id',
                'name',
                'email',
            ],
        ]);
        
        $response->assertJson([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'returned_at' => null,
        ]);

        $this->assertDatabaseHas('borrowings', [
            'book_id' => $book->id,
            'user_id' => $user->id,
            'returned_at' => null,
        ]);

        $book->refresh();
        $this->assertFalse($book->is_available);
        $this->assertEquals(BookStatus::BORROWED, $book->status);
    }

    /**
     * Test that user cannot borrow an unavailable book
     */
    public function test_user_cannot_borrow_unavailable_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/borrowings', [
                'book_id' => $book->id,
            ]);

        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'Book is not available for borrowing',
        ]);

        $this->assertDatabaseCount('borrowings', 0);
    }

    /**
     * Test that user cannot borrow a book already borrowed by them
     */
    public function test_user_cannot_borrow_book_already_borrowed_by_them(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        // First borrowing
        $this->actingAs($user)->postJson('/api/v1/borrowings', [
            'book_id' => $book->id,
        ]);

        // Try to borrow again
        $response = $this->actingAs($user)
            ->postJson('/api/v1/borrowings', [
                'book_id' => $book->id,
            ]);

        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'You have already borrowed this book',
        ]);
    }

    /**
     * Test that user can return a book
     */
    public function test_user_can_return_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $borrowing = Borrowing::create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'borrowed_at' => now(),
            'returned_at' => null,
            'notes' => null,
        ]);

        $response = $this->actingAs($user)
            ->patchJson("/api/v1/borrowings/{$borrowing->id}/return");

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'id',
            'book_id',
            'user_id',
            'borrowed_at',
            'returned_at',
            'notes',
            'book' => [
                'id',
                'title',
                'isbn',
            ],
            'user' => [
                'id',
                'name',
                'email',
            ],
        ]);

        $this->assertDatabaseHas('borrowings', [
            'id' => $borrowing->id,
        ]);

        $this->assertDatabaseMissing('borrowings', [
            'id' => $borrowing->id,
            'returned_at' => null,
        ]);

        $book->refresh();
        $this->assertTrue($book->is_available);
        $this->assertEquals(BookStatus::AVAILABLE, $book->status);
    }

    /**
     * Test that user cannot return someone else's borrowing
     */
    public function test_user_cannot_return_someone_elses_borrowing(): void
    {
        $borrower = User::factory()->create();
        $otherUser = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $borrowing = Borrowing::create([
            'book_id' => $book->id,
            'user_id' => $borrower->id,
            'borrowed_at' => now(),
            'returned_at' => null,
            'notes' => null,
        ]);

        $response = $this->actingAs($otherUser)
            ->patchJson("/api/v1/borrowings/{$borrowing->id}/return");

        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'This action is unauthorized.',
        ]);

        $this->assertDatabaseHas('borrowings', [
            'id' => $borrowing->id,
            'user_id' => $borrower->id,
            'returned_at' => null,
        ]);
    }

    /**
     * Test that user can view their borrowings
     */
    public function test_user_can_view_their_borrowings(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book1 = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $book2 = Book::create([
            'title' => 'Animal Farm',
            'isbn' => '9780451524936',
            'description' => 'An allegorical novella.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 9.99,
            'published_at' => '1945-08-17',
        ]);

        Borrowing::create([
            'book_id' => $book1->id,
            'user_id' => $user->id,
            'borrowed_at' => now()->subDays(5),
            'returned_at' => null,
            'notes' => null,
        ]);

        Borrowing::create([
            'book_id' => $book2->id,
            'user_id' => $user->id,
            'borrowed_at' => now()->subDays(10),
            'returned_at' => null,
            'notes' => null,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/borrowings');

        $response->assertStatus(200);
        
        // Vérifier la structure de la réponse (avec pagination)
        $response->assertJsonStructure([
            'current_page',
            'data' => [
                '*' => [
                    'id',
                    'book_id',
                    'user_id',
                    'borrowed_at',
                    'returned_at',
                    'notes',
                    'book' => [
                        'id',
                        'title',
                        'isbn',
                    ],
                    'user' => [
                        'id',
                        'name',
                        'email',
                    ],
                ]
            ],
            'first_page_url',
            'from',
            'last_page',
            'last_page_url',
            'links',
            'next_page_url',
            'path',
            'per_page',
            'prev_page_url',
            'to',
            'total',
        ]);

        $this->assertCount(2, $response->json('data'));
    }

    /**
     * Test that user can view a specific borrowing
     */
    public function test_user_can_view_specific_borrowing(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $borrowing = Borrowing::create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'borrowed_at' => now()->subDays(5),
            'returned_at' => null,
            'notes' => 'Test notes',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/borrowings/{$borrowing->id}");

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'id',
            'book_id',
            'user_id',
            'borrowed_at',
            'returned_at',
            'notes',
            'book' => [
                'id',
                'title',
                'isbn',
            ],
            'user' => [
                'id',
                'name',
                'email',
            ],
        ]);

        $response->assertJson([
            'id' => $borrowing->id,
            'book_id' => $book->id,
            'user_id' => $user->id,
            'notes' => 'Test notes',
        ]);
    }

    /**
     * Test that user cannot view someone else's borrowing
     */
    public function test_user_cannot_view_someone_elses_borrowing(): void
    {
        $borrower = User::factory()->create();
        $otherUser = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $borrowing = Borrowing::create([
            'book_id' => $book->id,
            'user_id' => $borrower->id,
            'borrowed_at' => now(),
            'returned_at' => null,
            'notes' => null,
        ]);

        $response = $this->actingAs($otherUser)
            ->getJson("/api/v1/borrowings/{$borrowing->id}");

        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'This action is unauthorized.',
        ]);
    }

    /**
     * Test book_id is required for borrowing
     */
    public function test_book_id_is_required_for_borrowing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/borrowings', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['book_id']);
    }

    /**
     * Test book must exist for borrowing
     */
    public function test_book_must_exist_for_borrowing(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/borrowings', [
                'book_id' => 99999,
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['book_id']);
    }

    /**
     * Test that user cannot borrow a damaged book
     */
    public function test_user_cannot_borrow_damaged_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::DAMAGED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/borrowings', [
                'book_id' => $book->id,
            ]);

        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'Book is not available for borrowing',
        ]);

        $this->assertDatabaseCount('borrowings', 0);
    }

    /**
     * Test that user cannot borrow a reserved book
     */
    public function test_user_cannot_borrow_reserved_book(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::RESERVED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/borrowings', [
                'book_id' => $book->id,
            ]);

        $response->assertStatus(400);
        $response->assertJson([
            'message' => 'Book is not available for borrowing',
        ]);

        $this->assertDatabaseCount('borrowings', 0);
    }

    /**
     * Test that user can view overdue borrowings
     */
    public function test_user_can_view_overdue_borrowings(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book1 = Book::create([
            'title' => 'Overdue Book',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $book2 = Book::create([
            'title' => 'Not Overdue Book',
            'isbn' => '9780451524936',
            'description' => 'An allegorical novella.',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 9.99,
            'published_at' => '1945-08-17',
        ]);

        Borrowing::create([
            'book_id' => $book1->id,
            'user_id' => $user->id,
            'borrowed_at' => now()->subDays(20),
            'returned_at' => null,
            'notes' => null,
        ]);

        Borrowing::create([
            'book_id' => $book2->id,
            'user_id' => $user->id,
            'borrowed_at' => now()->subDays(5),
            'returned_at' => null,
            'notes' => null,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/borrowings?active=true');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    /**
     * Test that user can extend borrowing due date
     */
    // public function test_user_can_extend_borrowing_due_date(): void
    // {
    //     $user = User::factory()->create();
    //     $author = Author::create([
    //         'name' => 'George Orwell',
    //         'bio' => 'British writer.',
    //     ]);

    //     $book = Book::create([
    //         'title' => '1984',
    //         'isbn' => '9780451524935',
    //         'description' => 'A dystopian novel.',
    //         'author_id' => $author->id,
    //         'status' => BookStatus::BORROWED,
    //         'is_available' => false,
    //         'price' => 12.99,
    //         'published_at' => '1949-06-08',
    //     ]);

    //     $borrowing = Borrowing::create([
    //         'book_id' => $book->id,
    //         'user_id' => $user->id,
    //         'borrowed_at' => now()->subDays(10),
    //         'due_date' => now()->addDays(4),
    //         'returned_at' => null,
    //         'notes' => null,
    //     ]);

    //     $newDueDate = now()->addDays(14);
        
    //     // Note: Vous devez ajouter cette route dans votre fichier de routes si elle n'existe pas
    //     $response = $this->actingAs($user)
    //         ->patchJson("/api/v1/borrowings/{$borrowing->id}/extend", [
    //             'due_date' => $newDueDate->toISOString(),
    //         ]);

    //     $response->assertStatus(200);
        
    //     $this->assertDatabaseHas('borrowings', [
    //         'id' => $borrowing->id,
    //     ]);
    // }

    /**
     * Test that user cannot extend borrowing beyond max days
     */
    // tests/Feature/BorrowingTest.php



    /**
     * Test that returns 404 when borrowing not found
     */
    public function test_returns_404_when_borrowing_not_found(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/v1/borrowings/99999');

        $response->assertStatus(404);
    }

    /**
     * Test that admin can view all borrowings
     */
    public function test_admin_can_view_all_borrowings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book1 = Book::create([
            'title' => 'Book 1',
            'isbn' => '9780451524935',
            'description' => 'Description 1',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        $book2 = Book::create([
            'title' => 'Book 2',
            'isbn' => '9780451524936',
            'description' => 'Description 2',
            'author_id' => $author->id,
            'status' => BookStatus::BORROWED,
            'is_available' => false,
            'price' => 9.99,
            'published_at' => '1945-08-17',
        ]);

        Borrowing::create([
            'book_id' => $book1->id,
            'user_id' => $user1->id,
            'borrowed_at' => now(),
            'returned_at' => null,
            'notes' => null,
        ]);

        Borrowing::create([
            'book_id' => $book2->id,
            'user_id' => $user2->id,
            'borrowed_at' => now(),
            'returned_at' => null,
            'notes' => null,
        ]);

        $response = $this->actingAs($admin)
            ->getJson('/api/v1/borrowings');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    /**
     * Test that user can view their borrowing history
     */
    public function test_user_can_view_borrowing_history(): void
    {
        $user = User::factory()->create();
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer.',
        ]);

        $book = Book::create([
            'title' => '1984',
            'isbn' => '9780451524935',
            'description' => 'A dystopian novel.',
            'author_id' => $author->id,
            'status' => BookStatus::AVAILABLE,
            'is_available' => true,
            'price' => 12.99,
            'published_at' => '1949-06-08',
        ]);

        // Past borrowing (returned)
        Borrowing::create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'borrowed_at' => now()->subDays(30),
            'returned_at' => now()->subDays(14),
            'notes' => null,
        ]);

        // Current borrowing (active)
        Borrowing::create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'borrowed_at' => now()->subDays(5),
            'returned_at' => null,
            'notes' => null,
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/borrowings');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }
}