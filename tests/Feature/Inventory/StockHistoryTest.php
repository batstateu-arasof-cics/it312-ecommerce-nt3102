<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_per_product_stock_history_page(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category-' . uniqid(),
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Item',
            'slug' => 'test-item-' . uniqid(),
            'price' => 100,
            'stock' => 25,
        ]);

        StockMovement::create([
            'product_id' => $product->id,
            'order_id' => null,
            'user_id' => $admin->id,
            'change' => 25,
            'reason' => 'restock',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.inventory.history', $product));

        $response->assertStatus(200);
        $response->assertSee('Test Item');
        $response->assertSee('restock');
        $response->assertSee('+25');
        $response->assertSee($admin->name);
    }
}