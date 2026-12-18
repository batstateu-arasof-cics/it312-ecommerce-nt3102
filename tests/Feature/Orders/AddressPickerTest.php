<?php

namespace Tests\Feature\Orders;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Orders\Models\Order;
use App\Modules\Users\Models\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressPickerTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_checkout_allows_picking_a_saved_address(): void
    {
        $customer = User::where('email', 'customer@shop.test')->first();
        $product = Product::first();

        Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Home Recipient',
            'phone' => '09171111111',
            'street' => '123 Home St',
            'barangay' => 'Brgy Uno',
            'city' => 'Nasugbu',
            'province' => 'Batangas',
            'postal_code' => '4231',
            'is_default' => true,
        ]);

        $office = Address::create([
            'user_id' => $customer->id,
            'recipient' => 'Office Recipient',
            'phone' => '09172222222',
            'street' => '456 Office Ave',
            'barangay' => 'Brgy Dos',
            'city' => 'Lipa',
            'province' => 'Batangas',
            'postal_code' => '4217',
            'is_default' => false,
        ]);

        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 1]);

        $this->actingAs($customer)
            ->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Home Recipient')
            ->assertSee('Office Recipient');

        $this->actingAs($customer)
            ->post(route('checkout.store'), [
                'payment_method' => 'cod',
                'address_id' => $office->id,
            ])
            ->assertRedirect(route('orders.index'));

        $order = Order::where('user_id', $customer->id)->latest()->firstOrFail();
        $this->assertSame($office->id, $order->address_id);
        $this->assertStringContainsString('456 Office Ave', $order->shipping_address);
    }
}
