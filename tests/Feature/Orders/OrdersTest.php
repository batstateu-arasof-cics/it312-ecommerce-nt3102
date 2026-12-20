<?php

namespace Tests\Feature\Orders;

use App\Contracts\OrderServiceInterface;
use App\Events\OrderCancelled;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use Tests\TestCase;

class OrdersTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customer_can_cancel_pending_order_and_dispatches_event(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        Event::fake([OrderCancelled::class]);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('success');

        $this->assertSame(Order::CANCELLED, $order->fresh()->status);
        Event::assertDispatched(OrderCancelled::class, fn (OrderCancelled $event) => $event->order->id === $order->id);
    }

    public function test_customer_cannot_cancel_another_customers_order(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $otherUser = User::factory()->create(['role' => 'customer']);
        $product = Product::first();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->actingAs($otherUser)
            ->post(route('orders.cancel', $order))
            ->assertForbidden();

        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_customer_cannot_cancel_non_pending_order(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();
        app(OrderServiceInterface::class)->updateStatus($order->id, Order::PAID);

        $this->actingAs($customer)
            ->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.index'))
            ->assertSessionHas('error');

        $this->assertSame(Order::PAID, $order->fresh()->status);
    }

    public function test_update_status_rejects_invalid_transition(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->actingAs($customer)->post(route('checkout.store'), ['payment_method' => 'cod']);

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->expectException(InvalidArgumentException::class);
        app(OrderServiceInterface::class)->updateStatus($order->id, Order::COMPLETED);
    }
}
