<?php

namespace Tests\Feature\Dashboard;

use App\Contracts\ReportServiceInterface;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_sales_summary_calculates_average_order_value_and_daily_sales(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->createOrderAt($customer, 400, Order::COMPLETED, '2026-02-10');
        $this->createOrderAt($customer, 600, Order::PAID, '2026-02-10');
        $this->createOrderAt($customer, 500, Order::COMPLETED, '2026-02-12');
        $this->createOrderAt($customer, 999, Order::CANCELLED, '2026-02-12');

        $summary = app(ReportServiceInterface::class)->salesSummary('2026-02-01', '2026-02-28');

        $this->assertEquals(1500.0, $summary['total_sales']);
        $this->assertSame(3, $summary['order_count']);
        $this->assertEquals(500.0, $summary['average_order_value']);
        $this->assertSame([
            ['date' => '2026-02-10', 'total' => 1000.0],
            ['date' => '2026-02-12', 'total' => 500.0],
        ], $summary['daily_sales']);
    }

    public function test_sales_summary_compares_with_previous_period(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        // Previous period: 2026-02-01 to 2026-02-10 (10 days) = 1000
        $this->createOrderAt($customer, 1000, Order::COMPLETED, '2026-02-05');

        // Current period: 2026-02-11 to 2026-02-20 (10 days) = 1500 (+50%)
        $this->createOrderAt($customer, 1500, Order::PAID, '2026-02-15');

        $summary = app(ReportServiceInterface::class)->salesSummary('2026-02-11', '2026-02-20');

        $this->assertEquals(1000.0, $summary['previous_total_sales']);
        $this->assertEquals(50.0, $summary['sales_change_percent']);
    }

    public function test_dashboard_renders_average_order_value_and_daily_sales_chart(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->createOrderAt($customer, 800, Order::PAID, now()->toDateString());
        $this->createOrderAt($customer, 400, Order::COMPLETED, now()->toDateString());

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Average order value')
            ->assertSee('₱600.00')
            ->assertSee('Daily sales')
            ->assertSee('dailySalesChart');
    }

    private function createOrderAt(User $customer, float $total, string $status, string $date): Order
    {
        $order = Order::create([
            'user_id' => $customer->id,
            'status' => $status,
            'subtotal' => $total,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => $total,
            'payment_method' => 'cod',
        ]);

        $timestamp = Carbon::parse($date)->setTime(12, 0);
        $order->forceFill([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->save();

        return $order;
    }
}
