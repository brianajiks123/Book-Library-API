<?php

namespace Tests\Feature;

use App\Exceptions\Handler;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected $baseUrl = '/api/categories';

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(
            \Illuminate\Contracts\Debug\ExceptionHandler::class,
            new Handler($this->app)
        );
    }

    // Test listing all categories.
    public function test_can_list_all_categories()
    {
        $categories = Category::factory()->count(3)->create();

        $response = $this->getJson($this->baseUrl);

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'name',
                        'created_at',
                        'updated_at',
                    ],
                ],
            ])
            ->assertJsonFragment([
                'name' => $categories->first()->name,
            ]);
    }

    // Test creating a new category.
    public function test_can_create_category()
    {
        $data = ['name' => 'Fiction'];

        $response = $this->postJson($this->baseUrl, $data);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonFragment($data);

        $this->assertDatabaseHas('categories', $data);
    }

    // Test creating a category with duplicate name fails.
    public function test_cannot_create_category_with_duplicate_name()
    {
        $existingCategory = Category::factory()->create(['name' => 'Fiction']);
        $data = ['name' => 'Fiction'];

        $response = $this->postJson($this->baseUrl, $data);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['name'])
            ->assertJsonFragment([
                'errors' => [
                    'name' => ['The name has already been taken.'],
                ],
            ]);

        $this->assertDatabaseCount('categories', 1);
    }

    // Test showing a specific category.
    public function test_can_show_category()
    {
        $category = Category::factory()->create();

        $response = $this->getJson("{$this->baseUrl}/{$category->id}");

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonFragment([
                'id' => $category->id,
                'name' => $category->name,
            ]);
    }

    // Test showing a non-existent category.
    public function test_cannot_show_nonexistent_category()
    {
        $response = $this->getJson("{$this->baseUrl}/999");

        $response->assertNotFound()
            ->assertJsonFragment([
                'message' => 'No query results for model [App\Models\Category] 999',
            ]);
    }

    // Test updating a category.
    public function test_can_update_category()
    {
        $category = Category::factory()->create(['name' => 'Old Name']);
        $data = ['name' => 'New Name'];

        $response = $this->putJson("{$this->baseUrl}/{$category->id}", $data);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'created_at',
                    'updated_at',
                ],
            ])
            ->assertJsonFragment($data);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'New Name',
        ]);
    }

    // Test deleting a category.
    public function test_can_delete_category()
    {
        $category = Category::factory()->create();

        $response = $this->deleteJson("{$this->baseUrl}/{$category->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseCount('categories', 0);
    }

    // Test deleting a non-existent category.
    public function test_cannot_delete_nonexistent_category()
    {
        $response = $this->deleteJson("{$this->baseUrl}/999");

        $response->assertNotFound()
            ->assertJsonFragment([
                'message' => 'No query results for model [App\Models\Category] 999',
            ]);
    }
}
