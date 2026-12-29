<?php

namespace Tests\Feature\Payments;

use App\Events\PaymentConfirmed;
use App\Models\User;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class WebhookSignatureTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function onlinePayment(string $reference = 'cs_test123'): Payment
    {
        $customer = User::where('email', 'customer@shop.test')->first();

        $order = Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 500,
            'discount' => 0,
            'shipping_fee' => 150,
            'total' => 650,
            'payment_method' => 'online',
        ]);

        return Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => 650,
            'gateway_reference' => $reference,
            'checkout_url' => 'http://localhost:9000/pay/'.$reference,
        ]);
    }

    private function webhookBody(string $type, string $reference): string
    {
        return json_encode([
            'type' => $type,
            'data' => ['id' => $reference, 'reference' => 'PAY-1', 'amount' => 650.0, 'status' => $type === 'checkout.paid' ? 'paid' : 'failed'],
        ]);
    }

    private function sign(string $body): string
    {
        return hash_hmac('sha256', $body, config('services.payment_gateway.webhook_secret'));
    }

    private function postWebhook(string $body, ?string $signature)
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];

        if ($signature !== null) {
            $server['HTTP_X_MOCK_SIGNATURE'] = $signature;
        }

        return $this->call('POST', route('payments.webhook'), [], [], [], $server, $body);
    }

    public function test_webhook_with_a_valid_signature_is_accepted(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $this->onlinePayment();
        $body = $this->webhookBody('checkout.paid', 'cs_test123');

        $this->postWebhook($body, $this->sign($body))
            ->assertOk()
            ->assertJson(['received' => true]);
    }

    public function test_webhook_with_an_invalid_signature_is_rejected(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $payment = $this->onlinePayment();
        $body = $this->webhookBody('checkout.paid', 'cs_test123');

        $this->postWebhook($body, 'not-the-real-signature')->assertUnauthorized();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }

    public function test_webhook_without_a_signature_is_rejected(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $payment = $this->onlinePayment();

        $this->postWebhook($this->webhookBody('checkout.paid', 'cs_test123'), null)->assertUnauthorized();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }

    public function test_webhook_whose_body_was_changed_after_signing_is_rejected(): void
    {
        Event::fake([PaymentConfirmed::class]);
        $payment = $this->onlinePayment();
        $signature = $this->sign($this->webhookBody('checkout.failed', 'cs_test123'));

        $this->postWebhook($this->webhookBody('checkout.paid', 'cs_test123'), $signature)->assertUnauthorized();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        Event::assertNotDispatched(PaymentConfirmed::class);
    }
}
