<?php

namespace Tests\Feature\Inventory;

use App\Events\StockLow;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class StockLowEventTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_stock_low_fires_when_order_drops_stock_to_threshold(): void
    {
        Event::fake([StockLow::class]);

        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();
        $product->update(['stock' => 7]);

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $this->assertSame(5, $product->fresh()->stock);

        Event::assertDispatched(StockLow::class, function (StockLow $event) use ($product) {
            return $event->product->id === $product->id && $event->product->stock === 5;
        });
    }

    public function test_stock_low_does_not_fire_when_stock_stays_above_threshold(): void
    {
        Event::fake([StockLow::class]);

        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();
        $product->update(['stock' => 25]);

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $this->assertSame(23, $product->fresh()->stock);

        Event::assertNotDispatched(StockLow::class);
    }

    public function test_stock_low_fires_only_for_low_stock_products_in_an_order(): void
    {
        Event::fake([StockLow::class]);

        $customer = User::where('email', 'customer@shop.test')->first();
        $products = Product::take(2)->get();
        $products[0]->update(['stock' => 25]);
        $products[1]->update(['stock' => 6]);

        $this->actingAs($customer)->post(route('cart.add', $products[0]), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('cart.add', $products[1]), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        Event::assertDispatchedTimes(StockLow::class, 1);
        Event::assertDispatched(StockLow::class, function (StockLow $event) use ($products) {
            return $event->product->id === $products[1]->id && $event->product->stock === 4;
        });
    }
}
