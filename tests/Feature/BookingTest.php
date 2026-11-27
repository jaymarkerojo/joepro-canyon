<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tourist_can_create_booking(): void
    {
        $operator = User::create([
            'role' => 'operator',
            'full_name' => 'Operator',
            'email' => 'op@example.com',
            'password_hash' => bcrypt('Password123!'),
            'status' => 'active',
        ]);

        $tourist = User::create([
            'role' => 'tourist',
            'full_name' => 'Tourist',
            'email' => 'tourist@example.com',
            'password_hash' => bcrypt('Password123!'),
            'status' => 'active',
        ]);

        $package = Package::create([
            'operator_id' => $operator->id,
            'title' => 'Test Canyon',
            'description' => 'Test',
            'location' => 'Cebu',
            'price' => 1000,
            'duration_hours' => 4,
            'max_guests' => 10,
            'difficulty' => 'moderate',
            'is_available' => true,
        ]);

        $package->availability()->create([
            'available_date' => now()->addDays(3)->toDateString(),
            'slots_total' => 10,
            'slots_booked' => 0,
        ]);

        $this->actingAs($tourist)
            ->post(route('bookings.store'), [
                'package_id' => $package->id,
                'booking_date' => now()->addDays(3)->toDateString(),
                'booking_time' => '07:00',
                'num_guests' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('bookings', [
            'tourist_id' => $tourist->id,
            'package_id' => $package->id,
            'num_guests' => 2,
            'status' => 'pending',
            'booking_time' => '07:00',
        ]);
    }

    public function test_booking_api_returns_the_created_booking(): void
    {
        $operator = User::create([
            'role' => 'operator',
            'full_name' => 'API Operator',
            'email' => 'api-operator@example.com',
            'password_hash' => bcrypt('Password123!'),
            'status' => 'active',
        ]);

        $tourist = User::create([
            'role' => 'tourist',
            'full_name' => 'API Tourist',
            'email' => 'api-tourist@example.com',
            'password_hash' => bcrypt('Password123!'),
            'status' => 'active',
        ]);

        $package = Package::create([
            'operator_id' => $operator->id,
            'title' => 'API Canyon',
            'location' => 'Cebu',
            'price' => 1200,
            'duration_hours' => 4,
            'max_guests' => 8,
            'difficulty' => 'moderate',
            'is_available' => true,
        ]);

        $date = now()->addDays(5)->toDateString();
        $package->availability()->create([
            'available_date' => $date,
            'slots_total' => 8,
            'slots_booked' => 0,
        ]);

        $this->actingAs($tourist)
            ->postJson('/api/bookings', [
                'package_id' => $package->id,
                'booking_date' => $date,
                'booking_time' => '08:30',
                'num_guests' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('booking.package.title', 'API Canyon')
            ->assertJsonPath('booking.num_guests', 2);
    }

    public function test_operator_can_reschedule_an_active_booking_to_an_available_date(): void
    {
        $operator = User::create([
            'role' => 'operator', 'full_name' => 'Schedule Operator', 'email' => 'schedule-operator@example.com',
            'password_hash' => bcrypt('Password123!'), 'status' => 'active',
        ]);
        $tourist = User::create([
            'role' => 'tourist', 'full_name' => 'Schedule Tourist', 'email' => 'schedule-tourist@example.com',
            'password_hash' => bcrypt('Password123!'), 'status' => 'active',
        ]);
        $package = Package::create([
            'operator_id' => $operator->id, 'title' => 'Weather-safe Tour', 'location' => 'Badian, Cebu',
            'price' => 2100, 'duration_hours' => 5, 'max_guests' => 10, 'difficulty' => 'moderate', 'is_available' => true,
        ]);
        $oldDate = today()->addDays(3)->toDateString();
        $newDate = today()->addDays(5)->toDateString();
        $package->availability()->create(['available_date' => $oldDate, 'slots_total' => 10, 'slots_booked' => 2]);
        $package->availability()->create(['available_date' => $newDate, 'slots_total' => 10, 'slots_booked' => 0]);
        $booking = Booking::create([
            'booking_ref' => 'CA-RESCHEDULE1', 'tourist_id' => $tourist->id, 'operator_id' => $operator->id,
            'package_id' => $package->id, 'booking_date' => $oldDate, 'booking_time' => '07:00',
            'num_guests' => 2, 'total_amount' => 4200, 'status' => 'pending',
        ]);

        $this->actingAs($operator)
            ->put(route('operator.bookings.reschedule', $booking), [
                'booking_date' => $newDate,
                'reason' => 'Typhoon safety advisory',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame($newDate, $booking->fresh()->booking_date->toDateString());
        $this->assertSame('pending', $booking->fresh()->status);
        $this->assertSame(0, $package->availability()->whereDate('available_date', $oldDate)->firstOrFail()->slots_booked);
        $this->assertSame(2, $package->availability()->whereDate('available_date', $newDate)->firstOrFail()->slots_booked);
        $this->assertDatabaseHas('notifications', ['user_id' => $tourist->id, 'title' => 'Booking date changed']);
    }
}
