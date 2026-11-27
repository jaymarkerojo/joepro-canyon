<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_user_can_request_a_password_reset_link(): void
    {
        Mail::fake();

        $user = $this->makeTourist();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertNotNull($user->reset_token);
        $this->assertNotNull($user->reset_token_expiry);
        $this->assertTrue($user->reset_token_expiry->isFuture());
    }

    public function test_registered_user_can_reset_password_with_a_valid_link_token(): void
    {
        $user = $this->makeTourist();
        $token = Str::random(64);

        $user->update([
            'reset_token' => hash('sha256', $token),
            'reset_token_expiry' => now()->addHour(),
        ]);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'UpdatedPassword123!',
            'password_confirmation' => 'UpdatedPassword123!',
        ])->assertRedirect(route('login'));

        $user->refresh();

        $this->assertTrue(Hash::check('UpdatedPassword123!', $user->password_hash));
        $this->assertNull($user->reset_token);
    }

    private function makeTourist(): User
    {
        return User::create([
            'role' => 'tourist',
            'full_name' => 'Password Reset Tourist',
            'email' => 'password-reset@example.com',
            'password_hash' => Hash::make('Password123!'),
            'status' => 'active',
        ]);
    }
}
