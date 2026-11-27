<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayMongoCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_tourist_can_open_a_paymongo_checkout_session(): void
    {
        [$tourist, $booking] = $this->bookingFixture();
        config(['services.paymongo.secret_key' => 'sk_test_example']);

        Http::fake([
            'api.paymongo.com/v2/checkout_sessions' => Http::response([
                'data' => [
                    'id' => 'cs_test_123',
                    'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/test/123'],
                ],
            ], 200),
        ]);

        $this->actingAs($tourist)
            ->post(route('payments.checkout', $booking))
            ->assertRedirect('https://checkout.paymongo.com/test/123');

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'checkout_session_id' => 'cs_test_123',
            'provider' => 'paymongo',
            'status' => 'pending',
        ]);

        Http::assertSent(fn ($request) => $request['data']['attributes']['reference_number'] === $booking->booking_ref
            && $request['data']['attributes']['line_items'][0]['amount'] === 210000);
    }

    public function test_signed_webhook_marks_payment_as_paid_only_once(): void
    {
        [, $booking] = $this->bookingFixture();
        config(['services.paymongo.webhook_secret' => 'whsec_test_example']);

        Payment::create([
            'booking_id' => $booking->id,
            'amount' => $booking->total_amount,
            'method' => 'paymongo',
            'provider' => 'paymongo',
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'data' => ['attributes' => [
                'type' => 'payment.paid',
                'data' => [
                    'id' => 'pay_test_123',
                    'attributes' => [
                        'description' => 'JoePro booking '.$booking->booking_ref,
                        'amount' => 210000,
                        'currency' => 'PHP',
                        'source' => ['type' => 'gcash'],
                    ],
                ],
            ]],
        ], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test_example');
        $headers = ['Paymongo-Signature' => "t={$timestamp},te={$signature}"];

        $this->call('POST', route('webhooks.paymongo'), [], [], [], $this->transformHeadersToServerVars($headers), $payload)
            ->assertOk();
        $this->call('POST', route('webhooks.paymongo'), [], [], [], $this->transformHeadersToServerVars($headers), $payload)
            ->assertOk();

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'provider_reference' => 'pay_test_123',
            'method' => 'gcash',
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_tourist_can_check_their_payment_status(): void
    {
        [$tourist, $booking] = $this->bookingFixture();
        Payment::create([
            'booking_id' => $booking->id,
            'amount' => $booking->total_amount,
            'method' => 'gcash',
            'provider' => 'paymongo',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($tourist)
            ->getJson(route('payments.status', $booking))
            ->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('method', 'gcash');
    }

    public function test_valid_signed_webhook_uses_the_configured_clock_tolerance(): void
    {
        [, $booking] = $this->bookingFixture();
        config([
            'services.paymongo.webhook_secret' => 'whsec_test_example',
            'services.paymongo.webhook_tolerance' => 43200,
        ]);

        Payment::create([
            'booking_id' => $booking->id,
            'amount' => $booking->total_amount,
            'method' => 'paymongo',
            'provider' => 'paymongo',
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'data' => ['attributes' => [
                'type' => 'payment.paid',
                'data' => [
                    'id' => 'pay_delayed_test',
                    'attributes' => [
                        'description' => 'JoePro booking '.$booking->booking_ref,
                        'amount' => 210000,
                        'currency' => 'PHP',
                        'source' => ['type' => 'gcash'],
                    ],
                ],
            ]],
        ], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->subHours(7)->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test_example');

        $this->call('POST', route('webhooks.paymongo'), [], [], [], $this->transformHeadersToServerVars([
            'Paymongo-Signature' => "t={$timestamp},te={$signature},li=",
        ]), $payload)->assertOk();

        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'provider_reference' => 'pay_delayed_test',
            'status' => 'paid',
        ]);
    }

    private function bookingFixture(): array
    {
        $operator = User::create(['role' => 'operator', 'full_name' => 'JoePro Operator', 'email' => 'operator@paymongo.test', 'password_hash' => bcrypt('password'), 'status' => 'active']);
        $tourist = User::create(['role' => 'tourist', 'full_name' => 'Paying Tourist', 'email' => 'tourist@paymongo.test', 'password_hash' => bcrypt('password'), 'status' => 'active']);
        $package = Package::create(['operator_id' => $operator->id, 'title' => 'Standard Package', 'location' => 'Badian, Cebu', 'price' => 2100, 'duration_hours' => 5, 'max_guests' => 15, 'difficulty' => 'moderate', 'is_available' => true]);
        $booking = Booking::create(['booking_ref' => 'CA-PAYMONGO1', 'tourist_id' => $tourist->id, 'operator_id' => $operator->id, 'package_id' => $package->id, 'booking_date' => today()->addWeek(), 'num_guests' => 1, 'total_amount' => 2100, 'status' => 'pending']);

        return [$tourist, $booking];
    }
}
