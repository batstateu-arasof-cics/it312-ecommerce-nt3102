<?php

namespace Tests\Feature\Inventory;

use App\Contracts\InventoryServiceInterface;
use App\Events\OrderCancelled;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreStockOnCancelTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_cancelling_an_order_restores_stock_and_records_movement(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $products = Product::take(2)->get();
        $firstStockBefore = $products[0]->stock;
        $secondStockBefore = $products[1]->stock;

        $this->actingAs($customer)->post(route('cart.add', $products[0]), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('cart.add', $products[1]), ['quantity' => 3]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->assertSame($firstStockBefore - 2, $products[0]->fresh()->stock);
        $this->assertSame($secondStockBefore - 3, $products[1]->fresh()->stock);

        OrderCancelled::dispatch($order);

        $this->assertSame($firstStockBefore, $products[0]->fresh()->stock);
        $this->assertSame($secondStockBefore, $products[1]->fresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $products[0]->id,
            'order_id' => $order->id,
            'change' => 2,
            'reason' => 'cancel',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $products[1]->id,
            'order_id' => $order->id,
            'change' => 3,
            'reason' => 'cancel',
        ]);
    }

    public function test_restore_stock_only_runs_once_per_order(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();
        $stockBefore = $product->stock;

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        OrderCancelled::dispatch($order);
        OrderCancelled::dispatch($order);
        app(InventoryServiceInterface::class)->restoreStock($order);

        $this->assertSame($stockBefore, $product->fresh()->stock);
        $this->assertSame(
            1,
            StockMovement::where('order_id', $order->id)->where('reason', 'cancel')->count()
        );
    }
}
