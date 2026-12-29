<?php

namespace Tests\Feature\Dashboard;

use App\Contracts\ReportServiceInterface;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AverageOrderValueTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_average_order_value_handles_zero_and_multiple_orders(): void
    {
        $reports = app(ReportServiceInterface::class);
        $this->assertEquals(0.0, $reports->salesSummary()['average_order_value']);

        $customer = User::where('email', 'customer@shop.test')->first();
        $admin = User::where('email', 'admin@shop.test')->first();

        Order::create([
            'user_id' => $customer->id,
            'status' => Order::COMPLETED,
            'subtotal' => 400,
            'discount' => 0,
            'shipping_fee' => 100,
            'total' => 500,
            'payment_method' => 'cod',
        ]);

        Order::create([
            'user_id' => $customer->id,
            'status' => Order::PAID,
            'subtotal' => 200,
            'discount' => 0,
            'shipping_fee' => 100,
            'total' => 300,
            'payment_method' => 'cod',
        ]);

        $summary = $reports->salesSummary();
        $this->assertEquals(400.0, $summary['average_order_value']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Average order value')
            ->assertSee('₱400.00');
    }
}