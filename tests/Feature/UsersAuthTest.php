<?php

namespace Tests\Feature\Users;

use App\Contracts\UserServiceInterface;
use App\Models\User;
use App\Modules\Users\Models\Address;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class UsersAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $email = null): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email ?? 'user'.uniqid().'@shop.test',
            'password' => Hash::make('password'),
            'role' => 'customer',
        ]);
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
        $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@shop.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('catalog.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'new@shop.test', 'role' => 'customer']);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $this->makeUser('taken@shop.test');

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

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $this->actingAs($this->makeUser())->post('/logout')->assertRedirect();

        $this->assertGuest();
    }

    public function test_forgot_password_sends_reset_notification(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = $this->makeUser();
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'brandnew123',
            'password_confirmation' => 'brandnew123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brandnew123', $user->fresh()->password));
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
        $address = Address::create($this->addressData(['user_id' => $owner->id, 'is_default' => true]));

        $this->actingAs($this->makeUser())
            ->get(route('account.addresses.edit', $address))
            ->assertForbidden();
    }

    public function test_user_can_delete_own_address(): void
    {
        $user = $this->makeUser();
        $address = Address::create($this->addressData(['user_id' => $user->id, 'is_default' => true]));

        $this->actingAs($user)->delete(route('account.addresses.destroy', $address))->assertRedirect();

        $this->assertDatabaseMissing('addresses', ['id' => $address->id]);
    }

    public function test_get_default_address_returns_default_then_null_when_none(): void
    {
        $user = $this->makeUser();
        $service = app(UserServiceInterface::class);

        $this->assertNull($service->getDefaultAddress($user->id));

        $default = Address::create($this->addressData(['user_id' => $user->id, 'is_default' => true]));
        Address::create($this->addressData(['user_id' => $user->id, 'is_default' => false]));

        $this->assertSame($default->id, $service->getDefaultAddress($user->id)->id);
    }
}
