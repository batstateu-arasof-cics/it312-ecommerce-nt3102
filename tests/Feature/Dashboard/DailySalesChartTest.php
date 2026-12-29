<?php

namespace Tests\Feature\Dashboard;

use App\Contracts\ReportServiceInterface;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailySalesChartTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function makeOrder(User $customer, string $status, float $total, $date): void
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => $total - 100,
            'discount' => 0,
            'shipping_fee' => 100,
            'total' => $total,
            'payment_method' => 'cod',
        ]);
        $order->created_at = $date;
        $order->save();
    }

    public function test_daily_sales_groups_by_day_and_excludes_cancelled(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $admin = User::where('email', 'admin@shop.test')->first();

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $this->makeOrder($customer, Order::COMPLETED, 500, now());
        $this->makeOrder($customer, Order::PAID, 300, now());
        $this->makeOrder($customer, Order::PAID, 200, now()->subDay());
        $this->makeOrder($customer, Order::CANCELLED, 900, now());

        $daily = collect(app(ReportServiceInterface::class)->salesSummary()['daily_sales'])
            ->keyBy('date');

        $this->assertEquals(800.0, $daily[$today]['total']);
        $this->assertEquals(200.0, $daily[$yesterday]['total']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('dailySalesChart');
    }
}