<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_name_and_phone_without_entering_password(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->put(route('account.update'), [
                'first_name' => 'Updated',
                'last_name' => 'Tourist',
                'phone' => '09998887777',
                'email' => $user->email,
                'password' => null,
                'password_confirmation' => null,
                'current_password' => null,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'full_name' => 'Updated Tourist',
            'phone' => '09998887777',
        ]);
    }

    public function test_changing_password_requires_the_correct_current_password(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->put(route('account.update'), [
                'first_name' => 'Original',
                'last_name' => 'Tourist',
                'email' => $user->email,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
                'current_password' => 'wrong-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('account.update'), [
                'first_name' => 'Original',
                'last_name' => 'Tourist',
                'email' => $user->email,
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
                'current_password' => 'Password123!',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password_hash));
    }

    public function test_user_can_update_email_with_their_profile_details(): void
    {
        $user = $this->user();

        $this->actingAs($user)
            ->put(route('account.update'), [
                'first_name' => 'Updated',
                'last_name' => 'Email',
                'phone' => '09171234567',
                'email' => 'updated-email@example.com',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'updated-email@example.com',
            'full_name' => 'Updated Email',
        ]);
    }

    private function user(): User
    {
        return User::create([
            'role' => 'tourist',
            'full_name' => 'Original Tourist',
            'email' => 'account-update@example.com',
            'password_hash' => Hash::make('Password123!'),
            'status' => 'active',
        ]);
    }
}
