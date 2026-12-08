<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_pages_and_dashboard_protection(): void
    {
        $this->get('/register')->assertOk()->assertSee('Confirm password');
        $this->get('/login')->assertOk()->assertSee('Remember me');
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/logout')->assertMethodNotAllowed();
    }

    private function registration(): array
    {
        return [
            'name' => 'Taylor Reed',
            'email' => 'taylor@example.test',
            'password' => 'a long passphrase',
            'password_confirmation' => 'a long passphrase',
        ];
    }

    public function test_registration_authenticates_only_as_a_regular_user(): void
    {
        $input = $this->registration() + ['role' => UserRole::ADMIN_LEVEL_2->value];
        $this->post('/register', $input)->assertRedirect(route('dashboard'));
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertSame(UserRole::USER, $user->role);
        $this->assertTrue(Hash::check($input['password'], $user->password));
    }

    public function test_invalid_registration_and_duplicate_email_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->post('/register', ['name' => '', 'email' => 'invalid', 'password' => 'short'])
            ->assertSessionHasErrors(['name', 'email', 'password']);
        $input = $this->registration();
        $input['email'] = $user->email;
        unset($input['password_confirmation']);
        $this->post('/register', $input)->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public static function roles(): array
    {
        return array_map(fn (UserRole $role) => [$role], UserRole::cases());
    }

    #[DataProvider('roles')]
    public function test_each_role_uses_the_same_session_lifecycle(UserRole $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee($user->name);
        $this->get('/login')->assertRedirect(route('dashboard'));
        $this->get('/register')->assertRedirect(route('dashboard'));
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_failed_logins_are_generic_and_temporarily_throttled(): void
    {
        $user = User::factory()->create();
        foreach (['missing@example.test', $user->email] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => __('auth.failed')]);
        }

        for ($i = 1; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }

        $valid = ['email' => $user->email, 'password' => 'password'];
        $this->post('/login', $valid)->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', $valid)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
