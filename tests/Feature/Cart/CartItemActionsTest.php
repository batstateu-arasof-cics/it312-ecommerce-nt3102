<?php

namespace Tests\Feature\Cart;

use App\Models\User;
use App\Modules\Cart\Models\CartItem;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartItemActionsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_customer_can_update_cart_item_quantity_when_stock_is_available(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => 4])
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'user_id' => $customer->id,
            'quantity' => 4,
        ]);
    }

    public function test_customer_cannot_update_cart_quantity_above_stock(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($customer)
            ->patch(route('cart.update', $item), ['quantity' => $product->stock + 1])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'quantity' => 2]);
    }

    public function test_customer_cannot_update_another_users_cart_item(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($otherCustomer)
            ->patch(route('cart.update', $item), ['quantity' => 3])
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'user_id' => $owner->id, 'quantity' => 2]);
    }

    public function test_customer_can_remove_their_cart_item(): void
    {
        $customer = User::where('email', 'customer@shop.test')->firstOrFail();
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($customer)
            ->delete(route('cart.remove', $item))
            ->assertRedirect(route('cart.index'));

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_customer_cannot_remove_another_users_cart_item(): void
    {
        $owner = User::where('email', 'customer@shop.test')->firstOrFail();
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $product = Product::firstOrFail();
        $item = CartItem::create([
            'user_id' => $owner->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $this->actingAs($otherCustomer)
            ->delete(route('cart.remove', $item))
            ->assertForbidden();

        $this->assertDatabaseHas('cart_items', ['id' => $item->id, 'user_id' => $owner->id, 'quantity' => 2]);
    }
}
