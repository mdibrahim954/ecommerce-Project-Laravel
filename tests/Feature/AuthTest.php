<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_register_as_a_customer(): void
    {
        $this->post('/register', [
            'name' => 'Sadia Rahman', 'email' => 'sadia@example.com', 'phone' => '01712345678',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1', 'role' => 'admin',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertFalse(User::query()->firstWhere('email', 'sadia@example.com')->isStaff());
    }

    public function test_registration_rejects_a_taken_email_and_bad_phone(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => 'A', 'email' => 'taken@example.com', 'phone' => '123',
            'password' => 'secret123', 'password_confirmation' => 'secret123', 'terms' => '1',
        ])->assertSessionHasErrors(['email', 'phone']);
    }

    public function test_customer_can_sign_in_with_email_or_phone(): void
    {
        $user = User::factory()->create();

        foreach ([$user->email, $user->phone] as $login) {
            $this->post('/login', ['login' => $login, 'password' => 'password'])->assertRedirect(route('account.dashboard'));
            $this->post('/logout')->assertRedirect(route('home'));
        }
    }

    public function test_admin_lands_on_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post('/login', ['login' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_password_is_refused_and_throttled(): void
    {
        $user = User::factory()->create();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', ['login' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('login');
        }

        $this->post('/login', ['login' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_deactivated_customer_cannot_sign_in_and_is_signed_out(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->actingAs($user)->get('/account')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_can_be_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('login'));

        $this->post('/login', ['login' => $user->email, 'password' => 'newpass123']);
        $this->assertAuthenticatedAs($user);
    }
}
