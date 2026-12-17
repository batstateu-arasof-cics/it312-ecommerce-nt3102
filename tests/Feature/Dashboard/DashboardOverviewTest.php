<?php

namespace Tests\Feature\Dashboard;

use App\Contracts\ReportServiceInterface;
use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customers_cannot_open_admin_dashboard(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_dashboard_shows_orders_by_status_and_top_five_products(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $customer = User::where('email', 'customer@shop.test')->first();
        $products = Product::take(6)->get();

        $this->createOrderWithItem($customer, $products[0], 6, Order::COMPLETED);
        $this->createOrderWithItem($customer, $products[1], 5, Order::PAID);
        $this->createOrderWithItem($customer, $products[2], 4, Order::SHIPPED);
        $this->createOrderWithItem($customer, $products[3], 3, Order::PENDING);
        $this->createOrderWithItem($customer, $products[4], 2, Order::PAID);
        $this->createOrderWithItem($customer, $products[5], 1, Order::COMPLETED);

        // Cancelled order should count in orders_by_status, but not in sales or top products
        $this->createOrderWithItem($customer, $products[5], 20, Order::CANCELLED);

        $summary = app(ReportServiceInterface::class)->salesSummary();

        $this->assertSame([
            Order::PENDING => 1,
            Order::PAID => 2,
            Order::SHIPPED => 1,
            Order::COMPLETED => 2,
            Order::CANCELLED => 1,
        ], $summary['orders_by_status']);

        $this->assertCount(5, $summary['top_products']);
        $this->assertSame($products[0]->id, $summary['top_products'][0]->product_id);
        $this->assertSame(6, (int) $summary['top_products'][0]->total_quantity);
        $this->assertNotContains($products[5]->id, $summary['top_products']->pluck('product_id')->all());

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Orders by status')
            ->assertSee('Top products')
            ->assertSee($products[0]->name)
            ->assertSee('6 sold')
            ->assertDontSee('20 sold')
            ->assertDontSee('1 sold');
    }

    private function createOrderWithItem(User $customer, Product $product, int $quantity, string $status): Order
    {
        $subtotal = (float) $product->price * $quantity;

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => $subtotal,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => $subtotal + 150,
            'payment_method' => 'cod',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => $quantity,
            'unit_price' => $product->price,
        ]);

        return $order;
    }
}
