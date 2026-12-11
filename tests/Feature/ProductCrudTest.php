<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_lists_and_searches_products(): void
    {
        Product::factory()->create(['name' => 'Blue Widget']);
        Product::factory()->create(['name' => 'Red Gadget']);

        $this->getJson('/api/products')->assertOk()->assertJsonPath('total', 2);
        $this->getJson('/api/products?search=Blue')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.name', 'Blue Widget');
    }

    public function test_store_creates_product(): void
    {
        $this->postJson('/api/products', ['name' => 'Gadget', 'price' => 9.99, 'quantity' => 3])
            ->assertCreated()->assertJsonPath('name', 'Gadget');
        $this->assertDatabaseHas('products', ['name' => 'Gadget', 'quantity' => 3]);
    }

    public function test_store_validates_input(): void
    {
        $this->postJson('/api/products', ['name' => '', 'price' => -1, 'quantity' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'price', 'quantity']);
    }

    public function test_show_returns_product_or_404(): void
    {
        $p = Product::factory()->create();
        $this->getJson("/api/products/{$p->id}")->assertOk()->assertJsonPath('name', $p->name);
        $this->getJson('/api/products/999999')->assertNotFound();
    }

    public function test_update_changes_product(): void
    {
        $p = Product::factory()->create();
        $this->putJson("/api/products/{$p->id}", ['name' => 'Renamed', 'price' => 1, 'quantity' => 1])
            ->assertOk()->assertJsonPath('name', 'Renamed');
        $this->assertSame('Renamed', $p->fresh()->name);
    }

    public function test_destroy_deletes_product(): void
    {
        $p = Product::factory()->create();
        $this->deleteJson("/api/products/{$p->id}")->assertNoContent();
        $this->assertModelMissing($p);
    }

    public function test_root_returns_api_info(): void
    {
        $this->getJson("/")->assertOk()->assertJsonStructure(["app", "api"]);
    }

    public function test_cors_allows_react_frontend_origin(): void
    {
        $this->getJson("/api/products", ["Origin" => "http://localhost:5173"])
            ->assertOk()->assertHeader("Access-Control-Allow-Origin", "http://localhost:5173");
    }
}
