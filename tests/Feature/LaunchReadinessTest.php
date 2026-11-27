<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_read_reviews_but_cannot_create_them(): void
    {
        $this->get(route('reviews.index'))->assertOk();
        $this->post(route('reviews.store'), [])->assertRedirect(route('login'));
    }

    public function test_https_proxy_requests_generate_https_asset_urls(): void
    {
        $response = $this->withHeaders([
            'Host' => 'joepro.example.test',
            'X-Forwarded-Host' => 'joepro.example.test',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443',
        ])->get('/');

        $response->assertOk()
            ->assertSee('https://joepro.example.test/build/assets/', false)
            ->assertDontSee('http://joepro.example.test/build/assets/', false);
    }

    public function test_hidden_packages_are_not_exposed_by_pages_or_api(): void
    {
        [$operator] = $this->users();
        $package = $this->package($operator, false);

        $this->get(route('packages.show', $package))->assertNotFound();
        $this->getJson('/api/packages/'.$package->id)->assertNotFound();
        $this->getJson('/api/packages/'.$package->id.'/availability')->assertNotFound();
    }

    public function test_package_details_render_for_logged_in_tourists_and_operators(): void
    {
        [$operator, $tourist] = $this->users();
        $package = $this->package($operator);

        $this->actingAs($tourist)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('Book with JoePro');

        $this->actingAs($operator)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertDontSee('Book with JoePro');
    }

    public function test_paid_booking_cannot_be_edited(): void
    {
        [$operator, $tourist] = $this->users();
        $booking = $this->booking($operator, $tourist, 'approved');
        Payment::create([
            'booking_id' => $booking->id,
            'amount' => $booking->total_amount,
            'method' => 'gcash',
            'provider' => 'paymongo',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($tourist)
            ->put(route('bookings.update', $booking), [
                'booking_date' => $booking->booking_date->format('Y-m-d'),
                'booking_time' => '07:00',
                'num_guests' => 1,
            ])
            ->assertStatus(422);

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'approved']);
    }

    public function test_operator_cannot_complete_an_unpaid_booking(): void
    {
        [$operator, $tourist] = $this->users();
        $booking = $this->booking($operator, $tourist, 'approved', today());

        $this->actingAs($operator)
            ->post(route('operator.bookings.complete', $booking))
            ->assertStatus(422);

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'approved']);
    }

    public function test_a_late_failed_webhook_does_not_reverse_a_paid_payment(): void
    {
        [$operator, $tourist] = $this->users();
        $booking = $this->booking($operator, $tourist);
        $payment = Payment::create([
            'booking_id' => $booking->id,
            'amount' => $booking->total_amount,
            'method' => 'gcash',
            'provider' => 'paymongo',
            'provider_reference' => 'pay_already_paid',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        config(['services.paymongo.webhook_secret' => 'whsec_capstone_test']);

        $payload = json_encode(['data' => ['attributes' => [
            'type' => 'payment.failed',
            'data' => ['id' => 'pay_already_paid', 'attributes' => ['source' => ['type' => 'gcash']]],
        ]]], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_capstone_test');

        $this->call('POST', route('webhooks.paymongo'), [], [], [], $this->transformHeadersToServerVars([
            'Paymongo-Signature' => "t={$timestamp},te={$signature}",
        ]), $payload)->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
    }

    private function users(): array
    {
        $operator = User::create(['role' => 'operator', 'full_name' => 'Operator', 'email' => 'operator@ready.test', 'password_hash' => bcrypt('Password123!'), 'status' => 'active']);
        $tourist = User::create(['role' => 'tourist', 'full_name' => 'Tourist', 'email' => 'tourist@ready.test', 'password_hash' => bcrypt('Password123!'), 'status' => 'active']);

        return [$operator, $tourist];
    }

    private function package(User $operator, bool $available = true): Package
    {
        return Package::create(['operator_id' => $operator->id, 'title' => 'Capstone Package', 'location' => 'Badian, Cebu', 'price' => 2100, 'duration_hours' => 5, 'max_guests' => 15, 'difficulty' => 'moderate', 'is_available' => $available]);
    }

    private function booking(User $operator, User $tourist, string $status = 'approved', $date = null): Booking
    {
        $package = $this->package($operator);

        return Booking::create(['booking_ref' => 'CA-READY'.str()->random(4), 'tourist_id' => $tourist->id, 'operator_id' => $operator->id, 'package_id' => $package->id, 'booking_date' => $date ?? today()->addWeek(), 'num_guests' => 1, 'total_amount' => 2100, 'status' => $status]);
    }
}
