<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRestockTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customers_cannot_access_admin_inventory(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->actingAs($customer)
            ->get(route('admin.inventory.index'))
            ->assertForbidden();
    }

    public function test_admin_can_restock_product_and_record_movement(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $product = Product::first();
        $stockBefore = $product->stock;

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $product), ['quantity' => 15])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame($stockBefore + 15, $product->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'change' => 15,
            'reason' => 'restock',
        ]);
    }
}