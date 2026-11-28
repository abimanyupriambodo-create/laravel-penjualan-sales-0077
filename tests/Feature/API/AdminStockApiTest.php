<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminStockApiTest extends TestCase
{
    use RefreshDatabase;

    private function createProducts(): void
    {
        $category = Category::create([
            'name' => 'Elektronik',
            'slug' => 'elektronik',
        ]);

        Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-LOW',
            'name' => 'Kabel USB',
            'slug' => 'kabel-usb',
            'description' => 'Stok menipis',
            'price' => 25000,
            'stock' => 3,
            'is_active' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'sku' => 'SKU-OK',
            'name' => 'Mouse Wireless',
            'slug' => 'mouse-wireless',
            'description' => 'Stok aman',
            'price' => 150000,
            'stock' => 20,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_view_product_stock_and_summary(): void
    {
        $admin = User::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin, ['admin']);
        $this->createProducts();

        $response = $this->getJson('/api/v1/admin/stock');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'sku', 'name', 'category', 'stock', 'is_active', 'is_low_stock'],
                ],
                'summary' => ['total_products', 'total_stock', 'low_stock_count', 'low_stock_threshold'],
            ])
            ->assertJsonPath('data.0.sku', 'SKU-LOW')
            ->assertJsonPath('data.0.is_low_stock', true)
            ->assertJsonPath('summary.total_products', 2)
            ->assertJsonPath('summary.total_stock', 23)
            ->assertJsonPath('summary.low_stock_count', 1);
    }

    public function test_customer_cannot_view_product_stock(): void
    {
        $customer = User::create([
            'name' => 'Pelanggan',
            'email' => 'customer@example.com',
            'password' => 'password123',
            'role' => 'customer',
        ]);

        Sanctum::actingAs($customer, ['customer']);
        $this->createProducts();

        $this->getJson('/api/v1/admin/stock')->assertForbidden();
    }

    public function test_guest_cannot_view_product_stock(): void
    {
        $this->getJson('/api/v1/admin/stock')->assertUnauthorized();
    }
}