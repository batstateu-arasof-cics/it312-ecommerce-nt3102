<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminMenuAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_dashboard_renders_admin_menu_partial(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin navigation')
            ->assertSee('Dashboard')
            ->assertSee('Export CSV');
    }

    public function test_customers_cannot_export_sales_csv(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $this->actingAs($customer)
            ->get(route('admin.reports.export'))
            ->assertForbidden();
    }

    public function test_admin_can_export_date_filtered_sales_csv(): void
    {
        $admin = User::where('email', 'admin@shop.test')->first();
        $customer = User::where('email', 'customer@shop.test')->first();

        $oldOrder = $this->createOrderAt($customer, 300, Order::COMPLETED, '2026-01-10');
        $includedOrder = $this->createOrderAt($customer, 850, Order::PAID, '2026-02-14');
        $cancelledOrder = $this->createOrderAt($customer, 999, Order::CANCELLED, '2026-02-15');

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'from' => '2026-02-01',
            'to' => '2026-02-28',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Order,Date,Customer,Status,Total', $csv);
        $this->assertStringContainsString($includedOrder->number(), $csv);
        $this->assertStringContainsString('850.00', $csv);
        $this->assertStringNotContainsString($oldOrder->number(), $csv);
        $this->assertStringNotContainsString($cancelledOrder->number(), $csv);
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
