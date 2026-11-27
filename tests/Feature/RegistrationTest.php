<?php

namespace Tests\Feature;

use App\Models\RegistrationVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_data_is_encrypted_and_can_be_read_back(): void
    {
        Mail::fake();

        $response = $this->post(route('register.store'), [
            'first_name' => 'New',
            'last_name' => 'Tourist',
            'email' => 'new-tourist@gmail.com',
            'phone' => '09123456789',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('register.verify', [
            'email' => 'new-tourist@gmail.com',
        ]));

        $verification = RegistrationVerification::where('email', 'new-tourist@gmail.com')->firstOrFail();

        $this->assertSame('New Tourist', $verification->registration_data['full_name']);
        $this->assertSame('New', $verification->registration_data['first_name']);
        $this->assertSame('Tourist', $verification->registration_data['last_name']);
        $this->assertSame('09123456789', $verification->registration_data['phone']);
        $this->assertNotSame('Password123!', $verification->registration_data['password_hash']);
    }
}
