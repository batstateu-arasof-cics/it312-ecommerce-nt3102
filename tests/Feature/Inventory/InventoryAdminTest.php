<?php

namespace Tests\Feature\Inventory;

use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InventoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customers_cannot_open_admin_inventory_pages(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();

        $this->actingAs($customer)->get(route('admin.inventory.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.inventory.history', $product))->assertForbidden();
        $this->actingAs($customer)->post(route('admin.inventory.adjust', $product), [
            'reason' => 'restock',
            'change' => 5,
        ])->assertForbidden();
    }

    public function test_admin_can_restock_a_product(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $product = Product::first();
        $stockBefore = $product->stock;

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $product), [
                'reason' => 'restock',
                'change' => 12,
            ])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame($stockBefore + 12, $product->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'change' => 12,
            'reason' => 'restock',
        ]);
    }

    public function test_admin_can_apply_manual_adjustment_with_reason_and_fires_stock_low(): void
    {
        Event::fake([StockLow::class]);

        $admin = User::where('email', 'admin@shop.test')->first();
        $product = Product::first();
        $product->update(['stock' => 7]);

        $this->actingAs($admin)
            ->post(route('admin.inventory.adjust', $product), [
                'reason' => 'adjustment',
                'change' => -3,
                'note' => 'Damaged in storage',
            ])
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertSame(4, $product->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'user_id' => $admin->id,
            'change' => -3,
            'reason' => 'adjustment',
            'note' => 'Damaged in storage',
        ]);

        Event::assertDispatched(StockLow::class, fn (StockLow $event) => $event->product->id === $product->id);
    }

    public function test_manual_adjustment_requires_note_and_cannot_go_below_zero(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $product = Product::first();
        $product->update(['stock' => 3]);

        $this->actingAs($admin)
            ->from(route('admin.inventory.index'))
            ->post(route('admin.inventory.adjust', $product), [
                'reason' => 'adjustment',
                'change' => -1,
            ])
            ->assertSessionHasErrors('note');

        $this->actingAs($admin)
            ->from(route('admin.inventory.index'))
            ->post(route('admin.inventory.adjust', $product), [
                'reason' => 'adjustment',
                'change' => -5,
                'note' => 'Counting mistake',
            ])
            ->assertSessionHasErrors('change');

        $this->assertSame(3, $product->fresh()->stock);
    }

    public function test_admin_can_view_product_stock_history(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $product = Product::first();

        $this->actingAs($admin)->post(route('admin.inventory.adjust', $product), [
            'reason' => 'adjustment',
            'change' => 4,
            'note' => 'Audit recount',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.inventory.history', $product))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('+4')
            ->assertSee('Audit recount')
            ->assertSee($admin->name);
    }
}
