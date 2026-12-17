<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SalesReportTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customers_cannot_open_sales_report(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->actingAs($customer)
            ->get(route('admin.reports.sales'))
            ->assertForbidden();
    }

    public function test_sales_report_filters_orders_by_date_range(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $customer = User::where('email', 'customer@shop.test')->first();

        $oldOrder = $this->createOrderAt($customer, 500, Order::COMPLETED, '2026-01-05');
        $inRangeFirst = $this->createOrderAt($customer, 800, Order::PAID, '2026-02-10');
        $inRangeSecond = $this->createOrderAt($customer, 450, Order::COMPLETED, '2026-02-15');
        $cancelledInRange = $this->createOrderAt($customer, 999, Order::CANCELLED, '2026-02-12');
        $laterOrder = $this->createOrderAt($customer, 700, Order::PENDING, '2026-03-02');

        $response = $this->actingAs($admin)->get(route('admin.reports.sales', [
            'from' => '2026-02-01',
            'to' => '2026-02-28',
        ]));

        $response->assertOk()
            ->assertSee('Sales report')
            ->assertSee('₱1,250.00')
            ->assertSee($inRangeFirst->number())
            ->assertSee($inRangeSecond->number())
            ->assertDontSee($oldOrder->number())
            ->assertDontSee($cancelledInRange->number())
            ->assertDontSee($laterOrder->number());
    }

    public function test_sales_report_rejects_end_date_before_start_date(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();

        $this->actingAs($admin)
            ->from(route('admin.reports.sales'))
            ->get(route('admin.reports.sales', [
                'from' => '2026-02-20',
                'to' => '2026-02-10',
            ]))
            ->assertRedirect(route('admin.reports.sales'))
            ->assertSessionHasErrors('to');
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
