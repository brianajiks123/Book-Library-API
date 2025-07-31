<?php

namespace Tests\Feature;

use App\Exceptions\Handler;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    protected $baseUrl = '/api/books';

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(
            \Illuminate\Contracts\Debug\ExceptionHandler::class,
            new Handler($this->app)
        );
    }

    // Test listing all books with pagination.
    public function test_can_list_all_books_with_pagination()
    {
        $category = Category::factory()->create();
        Book::factory()->count(15)->create(['category_id' => $category->id]);

        $response = $this->getJson($this->baseUrl);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'author',
                        'publication_date',
                        'publisher',
                        'pages',
                        'category' => ['id', 'name'],
                    ],
                ],
                'links' => [
                    'first',
                    'last',
                    'prev',
                    'next',
                ],
                'meta' => [
                    'current_page',
                    'from',
                    'last_page',
                    'path',
                    'per_page',
                    'to',
                    'total',
                ],
            ])
            ->assertJsonCount(10, 'data')
            ->assertJsonFragment(['per_page' => 10]);
    }

    // Test filtering books by category.
    public function test_can_filter_books_by_category()
    {
        $category1 = Category::factory()->create(['name' => 'Fiction']);
        $category2 = Category::factory()->create(['name' => 'Non-Fiction']);
        $fictionBook = Book::factory()->create([
            'category_id' => $category1->id,
            'title' => 'Fiction Book',
        ]);
        Book::factory()->create([
            'category_id' => $category2->id,
            'title' => 'Non-Fiction Book',
        ]);

        $response = $this->getJson("{$this->baseUrl}?category_id={$category1->id}");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['title' => 'Fiction Book'])
            ->assertJsonMissing(['title' => 'Non-Fiction Book'])
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    // Test filtering books by search term.
    public function test_can_filter_books_by_search_term()
    {
        $category = Category::factory()->create();
        $book = Book::factory()->create([
            'category_id' => $category->id,
            'title' => 'Great Expectations',
            'author' => 'Charles Dickens',
            'publisher' => 'Penguin',
        ]);
        Book::factory()->create([
            'category_id' => $category->id,
            'title' => 'Another Book',
            'author' => 'Jane Doe',
            'publisher' => 'Random House',
        ]);

        $response = $this->getJson("{$this->baseUrl}?search=Dickens");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['title' => 'Great Expectations'])
            ->assertJsonMissing(['title' => 'Another Book'])
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    // Test filtering books by publication date.
    public function test_can_filter_books_by_publication_date()
    {
        $category = Category::factory()->create();
        $book2023 = Book::factory()->create([
            'category_id' => $category->id,
            'publication_date' => '2023-01-01',
        ]);
        Book::factory()->create([
            'category_id' => $category->id,
            'publication_date' => '2024-01-01',
        ]);

        $response = $this->getJson("{$this->baseUrl}?publication_date=2023-01-01");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonFragment(['publication_date' => '2023-01-01'])
            ->assertJsonMissing(['publication_date' => '2024-01-01'])
            ->assertJsonStructure(['data', 'links', 'meta']);
    }

    // Test creating a new book.
    public function test_can_create_book()
    {
        $category = Category::factory()->create();
        $data = [
            'title' => 'Test Book',
            'author' => 'John Doe',
            'publication_date' => '2023-01-01',
            'publisher' => 'Test Publisher',
            'pages' => 300,
            'category_id' => $category->id,
        ];

        $response = $this->postJson($this->baseUrl, $data);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'author',
                    'publication_date',
                    'publisher',
                    'pages',
                    'category' => ['id', 'name'],
                ],
            ])
            ->assertJsonFragment([
                'title' => $data['title'],
                'author' => $data['author'],
                'publication_date' => $data['publication_date'],
                'publisher' => $data['publisher'],
                'pages' => $data['pages'],
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                ],
            ]);

        $this->assertDatabaseHas('books', $data);
        $this->assertDatabaseCount('books', 1);
    }

    // Test creating a book with invalid data fails.
    public function test_cannot_create_book_with_invalid_data()
    {
        $response = $this->postJson($this->baseUrl, [
            'title' => '',
            'author' => '',
            'publication_date' => 'invalid-date',
            'publisher' => '',
            'pages' => -1,
            'category_id' => 999,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'title',
                'author',
                'publication_date',
                'publisher',
                'pages',
                'category_id',
            ])
            ->assertJsonFragment([
                'errors' => [
                    'title' => ['The title field is required.'],
                    'author' => ['The author field is required.'],
                    'publication_date' => ['The publication date field must be a valid date.'],
                    'publisher' => ['The publisher field is required.'],
                    'pages' => ['The pages field must be at least 0.'],
                    'category_id' => ['The selected category id is invalid.'],
                ],
            ]);

        $this->assertDatabaseCount('books', 0);
    }

    // Test showing a specific book.
    public function test_can_show_book()
    {
        $category = Category::factory()->create();
        $book = Book::factory()->create(['category_id' => $category->id]);

        $response = $this->getJson("{$this->baseUrl}/{$book->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'author',
                    'publication_date',
                    'publisher',
                    'pages',
                    'category' => ['id', 'name'],
                ],
            ])
            ->assertJsonFragment([
                'id' => $book->id,
                'title' => $book->title,
            ]);
    }

    // Test showing a non-existent book.
    public function test_cannot_show_nonexistent_book()
    {
        $response = $this->getJson("{$this->baseUrl}/999");

        $response->assertNotFound()
            ->assertJsonFragment([
                'message' => 'No query results for model [App\Models\Book] 999',
            ]);
    }

    // Test updating a book.
    public function test_can_update_book()
    {
        $category = Category::factory()->create();
        $book = Book::factory()->create(['category_id' => $category->id]);
        $data = [
            'title' => 'Updated Book',
            'author' => 'Jane Doe',
            'publication_date' => '2024-01-01',
            'publisher' => 'New Publisher',
            'pages' => 400,
            'category_id' => $category->id,
        ];

        $response = $this->putJson("{$this->baseUrl}/{$book->id}", $data);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'author',
                    'publication_date',
                    'publisher',
                    'pages',
                    'category' => ['id', 'name'],
                ],
            ])
            ->assertJsonFragment([
                'title' => $data['title'],
                'author' => $data['author'],
                'publication_date' => $data['publication_date'],
                'publisher' => $data['publisher'],
                'pages' => $data['pages'],
                'category' => [
                    'id' => $category->id,
                    'name' => $category->name,
                ],
            ]);

        $this->assertDatabaseHas('books', array_merge(['id' => $book->id], $data));
    }

    // Test deleting a book.
    public function test_can_delete_book()
    {
        $category = Category::factory()->create();
        $book = Book::factory()->create(['category_id' => $category->id]);

        $response = $this->deleteJson("{$this->baseUrl}/{$book->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('books', ['id' => $book->id]);
        $this->assertDatabaseCount('books', 0);
    }

    // Test deleting a non-existent book.
    public function test_cannot_delete_nonexistent_book()
    {
        $response = $this->deleteJson("{$this->baseUrl}/999");

        $response->assertNotFound()
            ->assertJsonFragment([
                'message' => 'No query results for model [App\Models\Book] 999',
            ]);
    }
}
