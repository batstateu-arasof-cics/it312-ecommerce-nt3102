<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaymentsReturnPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    #[DataProvider('returnPages')]
    public function test_order_owner_can_view_each_return_page_with_order_number_and_payment_status(
        string $routeName,
        string $status,
    ): void {
        [$user, $order, $payment] = $this->createOnlinePayment($status);

        $this->actingAs($user)
            ->get(route($routeName, ['checkout_id' => $payment->gateway_reference]))
            ->assertOk()
            ->assertSee($order->number())
            ->assertSee($status);
    }

    #[DataProvider('returnPages')]
    public function test_another_logged_in_user_cannot_view_each_return_page(
        string $routeName,
        string $status,
    ): void {
        [, , $payment] = $this->createOnlinePayment($status);

        $this->actingAs(User::factory()->create())
            ->get(route($routeName, ['checkout_id' => $payment->gateway_reference]))
            ->assertNotFound();
    }

    #[DataProvider('returnPages')]
    public function test_each_return_page_requires_a_checkout_id(string $routeName, string $status): void
    {
        [$user] = $this->createOnlinePayment($status);

        $this->actingAs($user)
            ->get(route($routeName))
            ->assertNotFound();
    }

    #[DataProvider('returnPages')]
    public function test_guest_is_redirected_to_login_for_each_return_page(string $routeName, string $status): void
    {
        [, , $payment] = $this->createOnlinePayment($status);

        $this->get(route($routeName, ['checkout_id' => $payment->gateway_reference]))
            ->assertRedirect(route('login'));
    }

    public function test_success_page_says_confirmation_is_pending_for_a_pending_payment(): void
    {
        [$user, , $payment] = $this->createOnlinePayment(Payment::PENDING);

        $this->actingAs($user)
            ->get(route('payments.success', ['checkout_id' => $payment->gateway_reference]))
            ->assertOk()
            ->assertSee('Payment confirmation is pending.');
    }

    public static function returnPages(): array
    {
        return [
            'success page' => ['payments.success', Payment::PAID],
            'failed page' => ['payments.failed', Payment::FAILED],
        ];
    }

    /**
     * @return array{User, Order, Payment}
     */
    private function createOnlinePayment(string $status): array
    {
        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id,
            'status' => Order::PENDING,
            'subtotal' => 100,
            'total' => 100,
            'payment_method' => 'online',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => $status,
            'amount' => 100,
            'gateway_reference' => 'checkout-'.$order->id,
        ]);

        return [$user, $order, $payment];
    }
}
