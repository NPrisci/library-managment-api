<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that unauthenticated users cannot access authors
     */
    public function test_unauthenticated_user_cannot_access_authors(): void
    {
        $response = $this->getJson('/api/v1/authors');
        $response->assertStatus(401);
    }

    /**
     * Test that unauthenticated user cannot create an author
     */
    public function test_unauthenticated_user_cannot_create_author(): void
    {
        $response = $this->postJson('/api/v1/authors', [
            'name' => 'George Orwell',
            'bio' => 'British writer and journalist.',
        ]);
        $response->assertStatus(401);
    }

    /**
     * Test that authenticated user can list all authors
     */
    public function test_authenticated_user_can_list_authors(): void
    {
        $user = User::factory()->create();
        
        $author1 = Author::create([
            'name' => 'Author One',
            'bio' => 'Biography One',
        ]);
        
        $author2 = Author::create([
            'name' => 'Author Two',
            'bio' => 'Biography Two',
        ]);
        
        $author3 = Author::create([
            'name' => 'Author Three',
            'bio' => 'Biography Three',
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/authors');

        $response->assertStatus(200);
        
        // Test structure
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'bio', 'created_at', 'updated_at']
            ]
        ]);

        // Test content
        $response->assertJson([
            'data' => [
                [
                    'id' => $author1->id,
                    'name' => 'Author One',
                    'bio' => 'Biography One',
                ],
                [
                    'id' => $author2->id,
                    'name' => 'Author Two',
                    'bio' => 'Biography Two',
                ],
                [
                    'id' => $author3->id,
                    'name' => 'Author Three',
                    'bio' => 'Biography Three',
                ],
            ],
        ]);
    }

    /**
     * Test that authenticated user can create an author
     */
    public function test_authenticated_user_can_create_author(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/authors', [
                'name' => 'George Orwell',
                'bio' => 'British writer and journalist.',
            ]);

        $response->assertStatus(201);
        
        $response->assertJsonStructure([
            'data' => ['id', 'name', 'bio', 'created_at', 'updated_at']
        ]);
        
        $response->assertJson([
            'data' => [
                'name' => 'George Orwell',
                'bio' => 'British writer and journalist.',
            ],
        ]);

        $this->assertDatabaseHas('authors', [
            'name' => 'George Orwell',
            'bio' => 'British writer and journalist.',
        ]);
    }

    /**
     * Test that authenticated user can view a specific author
     */
    public function test_authenticated_user_can_show_author(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'George Orwell',
            'bio' => 'British writer and journalist.',
        ]);

        $response = $this->actingAs($user)
            ->getJson("/api/v1/authors/{$author->id}");

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'data' => ['id', 'name', 'bio', 'created_at', 'updated_at']
        ]);
        
        $response->assertJson([
            'data' => [
                'id' => $author->id,
                'name' => 'George Orwell',
                'bio' => 'British writer and journalist.',
            ],
        ]);
    }

    /**
     * Test that authenticated user can update an author (PUT)
     */
    public function test_authenticated_user_can_update_author_with_put(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'Old Name',
            'bio' => 'Old biography',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/v1/authors/{$author->id}", [
                'name' => 'New Name',
                'bio' => 'Updated biography',
            ]);

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'data' => ['id', 'name', 'bio', 'created_at', 'updated_at']
        ]);
        
        $response->assertJson([
            'data' => [
                'id' => $author->id,
                'name' => 'New Name',
                'bio' => 'Updated biography',
            ],
        ]);

        $this->assertDatabaseHas('authors', [
            'id' => $author->id,
            'name' => 'New Name',
            'bio' => 'Updated biography',
        ]);
    }

    /**
     * Test that authenticated user can partially update an author (PATCH)
     */
    public function test_authenticated_user_can_partially_update_author_with_patch(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'Original Name',
            'bio' => 'Original biography',
        ]);

        $response = $this->actingAs($user)
            ->patchJson("/api/v1/authors/{$author->id}", [
                'name' => 'Updated Name Only',
            ]);

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('authors', [
            'id' => $author->id,
            'name' => 'Updated Name Only',
            'bio' => 'Original biography', // Unchanged
        ]);
    }

    /**
     * Test that authenticated user can delete (soft delete) an author
     */
    public function test_authenticated_user_can_delete_author(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'Author To Delete',
            'bio' => 'Biography',
        ]);

        $response = $this->actingAs($user)
            ->deleteJson("/api/v1/authors/{$author->id}");

        $response->assertStatus(204);

        $this->assertSoftDeleted('authors', [
            'id' => $author->id,
        ]);
    }

    /**
     * Test that author name is required for creation
     */
    public function test_author_name_is_required(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/authors', [
                'bio' => 'Biography',
            ]);

        $response->assertStatus(422);
        
        $response->assertJson([
            'message' => 'Validation failed',
        ]);
        
        $response->assertJsonValidationErrors([
            'name',
        ]);
    }

    /**
     * Test that author name is required for update
     */
    public function test_author_name_is_required_for_update(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'Existing Name',
            'bio' => 'Existing biography',
        ]);

        $response = $this->actingAs($user)
            ->putJson("/api/v1/authors/{$author->id}", [
                'bio' => 'Updated biography',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /**
     * Test that author must have a unique name
     */
    public function test_author_name_must_be_unique(): void
    {
        $user = User::factory()->create();
        
        Author::create([
            'name' => 'Duplicate Name',
            'bio' => 'First author',
        ]);

        $response = $this->actingAs($user)
            ->postJson('/api/v1/authors', [
                'name' => 'Duplicate Name',
                'bio' => 'Second author with same name',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /**
     * Test that bio is optional
     */
    public function test_bio_is_optional(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/authors', [
                'name' => 'Author Without Bio',
            ]);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('authors', [
            'name' => 'Author Without Bio',
            'bio' => null,
        ]);
    }

    /**
     * Test that user can get deleted authors
     */
    public function test_can_include_deleted_authors(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'To Be Deleted',
            'bio' => 'Biography',
        ]);
        
        $author->delete();

        $response = $this->actingAs($user)
            ->getJson('/api/v1/authors?with_trashed=true');

        $response->assertStatus(200);
        
        $response->assertJson([
            'data' => [
                [
                    'id' => $author->id,
                    'name' => 'To Be Deleted',
                    'bio' => 'Biography',
                    'deleted_at' => $author->deleted_at->toISOString(),
                ],
            ],
        ]);
    }

    /**
     * Test that user can restore a deleted author
     */
    public function test_can_restore_deleted_author(): void
    {
        $user = User::factory()->create();
        
        $author = Author::create([
            'name' => 'To Be Restored',
            'bio' => 'Biography',
        ]);
        
        $author->delete();

        $response = $this->actingAs($user)
            ->patchJson("/api/v1/authors/{$author->id}/restore");

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('authors', [
            'id' => $author->id,
            'deleted_at' => null,
        ]);
    }

    /**
     * Test pagination on list endpoint
     */
    public function test_authors_list_is_paginated(): void
    {
        $user = User::factory()->create();
        
        // Create 15 authors
        for ($i = 1; $i <= 15; $i++) {
            Author::create([
                'name' => "Author {$i}",
                'bio' => "Biography {$i}",
            ]);
        }

        $response = $this->actingAs($user)
            ->getJson('/api/v1/authors?per_page=10');

        $response->assertStatus(200);
        
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'name', 'bio']
            ],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'from', 'last_page', 'path', 'per_page', 'to', 'total'],
        ]);
        
        $this->assertCount(10, $response->json('data'));
        $this->assertEquals(15, $response->json('meta.total'));
        $this->assertEquals(10, $response->json('meta.per_page'));
    }

    /**
     * Test sorting authors
     */
    public function test_authors_can_be_sorted(): void
    {
        $user = User::factory()->create();
        
        Author::create(['name' => 'Zebra Author', 'bio' => 'Zebra']);
        Author::create(['name' => 'Apple Author', 'bio' => 'Apple']);
        Author::create(['name' => 'Banana Author', 'bio' => 'Banana']);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/authors?sort=name');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        $this->assertEquals('Apple Author', $data[0]['name']);
        $this->assertEquals('Banana Author', $data[1]['name']);
        $this->assertEquals('Zebra Author', $data[2]['name']);
    }

    /**
     * Test filtering authors by name
     */
    public function test_authors_can_be_filtered_by_name(): void
    {
        $user = User::factory()->create();
        
        Author::create(['name' => 'George Orwell', 'bio' => 'British writer']);
        Author::create(['name' => 'Jane Austen', 'bio' => 'English novelist']);
        Author::create(['name' => 'George Bernard Shaw', 'bio' => 'Irish playwright']);

        $response = $this->actingAs($user)
            ->getJson('/api/v1/authors?filter[name]=George');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        
        $this->assertCount(2, $data);
        $this->assertEquals('George Orwell', $data[0]['name']);
        $this->assertEquals('George Bernard Shaw', $data[1]['name']);
    }

    /**
     * Test author not found
     */
    public function test_returns_404_when_author_not_found(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/v1/authors/99999');

        $response->assertStatus(404);
        $response->assertJson([
            'message' => 'Author not found',
        ]);
    }

    /**
     * Test that user cannot update non-existent author
     */
    public function test_cannot_update_non_existent_author(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->putJson('/api/v1/authors/99999', [
                'name' => 'New Name',
                'bio' => 'New bio',
            ]);

        $response->assertStatus(404);
    }

    /**
     * Test that user cannot delete non-existent author
     */
    public function test_cannot_delete_non_existent_author(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->deleteJson('/api/v1/authors/99999');

        $response->assertStatus(404);
    }
}