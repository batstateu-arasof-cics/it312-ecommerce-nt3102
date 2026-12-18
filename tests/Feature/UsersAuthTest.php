<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Users\Models\Address;
use App\Contracts\UserServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsersAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attrs = []): User
    {
        return User::factory()->create($attrs + ['password' => Hash::make('password')]);
    }

    private function addressData(array $overrides = []): array
    {
        return $overrides + [
            'recipient' => 'Juan Dela Cruz',
            'phone' => '09171234567',
            'street' => '123 Main St',
            'barangay' => 'Barangay 1',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'region' => 'NCR',
            'postal_code' => '1000',
        ];
    }

    public function test_user_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@shop.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@shop.test', 'role' => 'customer']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $this->makeUser(['email' => 'taken@shop.test']);

        $this->post('/register', [
            'name' => 'Other',
            'email' => 'taken@shop.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/logout')->assertRedirect();

        $this->assertGuest();
    }

    public function test_first_address_becomes_default(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/account/addresses', $this->addressData())
            ->assertRedirect(route('account.addresses.index'));

        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'is_default' => true]);
    }

    public function test_user_can_set_a_different_default_address(): void
    {
        $user = $this->makeUser();
        $first = Address::create($this->addressData(['user_id' => $user->id, 'is_default' => true]));
        $second = Address::create($this->addressData(['user_id' => $user->id, 'is_default' => false]));

        $this->actingAs($user)->patch(route('account.addresses.default', $second))->assertRedirect();

        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
    }

    public function test_user_cannot_edit_another_users_address(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $address = Address::create($this->addressData(['user_id' => $owner->id, 'is_default' => true]));

        $this->actingAs($other)->get(route('account.addresses.edit', $address))->assertForbidden();
    }

    public function test_user_can_delete_own_address(): void
    {
        $user = $this->makeUser();
        $address = Address::create($this->addressData(['user_id' => $user->id, 'is_default' => true]));

        $this->actingAs($user)->delete(route('account.addresses.destroy', $address))->assertRedirect();

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_get_default_address_returns_default_then_newest(): void
    {
        $user = $this->makeUser();
        $service = app(UserServiceInterface::class);

        $this->assertNull($service->getDefaultAddress($user->id));

        $default = Address::create($this->addressData(['user_id' => $user->id, 'is_default' => true]));
        Address::create($this->addressData(['user_id' => $user->id, 'is_default' => false]));

        $this->assertSame($default->id, $service->getDefaultAddress($user->id)->id);
    }

    public function test_profile_can_be_updated_with_new_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->put('/account', [
            'name' => 'Updated Name',
            'email' => $user->email,
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Updated Name', $user->fresh()->name);
        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }
}
