<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_management_pages_render(): void
    {
        $operator = User::create([
            'role' => 'operator', 'full_name' => 'Operator', 'email' => 'operator@example.com',
            'password_hash' => bcrypt('password'), 'status' => 'active',
        ]);
        $package = Package::create([
            'operator_id' => $operator->id, 'title' => 'Canyon Tour', 'location' => 'Cebu',
            'price' => 1500, 'duration_hours' => 4, 'max_guests' => 10,
            'difficulty' => 'moderate', 'is_available' => true,
        ]);

        $this->actingAs($operator)->get(route('operator.packages.index'))->assertOk();
        $this->actingAs($operator)->get(route('operator.packages.edit', $package))->assertOk();
        $this->actingAs($operator)->get(route('operator.packages.availability', $package))->assertOk();
        $this->actingAs($operator)->get(route('operator.bookings.index'))->assertOk();
        $this->actingAs($operator)->get(route('operator.reports'))->assertOk();
    }

    public function test_package_delete_action_is_not_shown_to_operator(): void
    {
        $operator = User::create([
            'role' => 'operator', 'full_name' => 'Operator', 'email' => 'delete@example.com',
            'password_hash' => bcrypt('password'), 'status' => 'active',
        ]);
        $package = Package::create([
            'operator_id' => $operator->id, 'title' => 'Delete Me', 'location' => 'Cebu',
            'price' => 1000, 'duration_hours' => 4, 'max_guests' => 10,
            'difficulty' => 'moderate', 'is_available' => true,
        ]);

        $this->actingAs($operator)
            ->get(route('operator.packages.index'))
            ->assertOk()
            ->assertDontSee('Delete package')
            ->assertDontSee('>Delete<', false);

        $this->assertDatabaseHas('packages', ['id' => $package->id]);
    }

    public function test_operator_can_delete_an_unused_schedule(): void
    {
        $operator = User::create([
            'role' => 'operator', 'full_name' => 'Operator', 'email' => 'schedule@example.com',
            'password_hash' => bcrypt('password'), 'status' => 'active',
        ]);
        $package = Package::create([
            'operator_id' => $operator->id, 'title' => 'Scheduled Tour', 'location' => 'Cebu',
            'price' => 1000, 'duration_hours' => 4, 'max_guests' => 10,
            'difficulty' => 'moderate', 'is_available' => true,
        ]);
        $schedule = $package->availability()->create([
            'available_date' => today()->addWeek(), 'slots_total' => 10, 'slots_booked' => 0,
        ]);

        $this->actingAs($operator)
            ->delete(route('operator.packages.availability.destroy', [$package, $schedule]))
            ->assertRedirect();

        $this->assertDatabaseMissing('package_availability', ['id' => $schedule->id]);
    }

    public function test_operator_can_add_an_available_date_to_own_package(): void
    {
        $operator = User::create([
            'role' => 'operator', 'full_name' => 'Operator', 'email' => 'dates@example.com',
            'password_hash' => bcrypt('password'), 'status' => 'active',
        ]);
        $package = Package::create([
            'operator_id' => $operator->id, 'title' => 'Date Test', 'location' => 'Badian, Cebu',
            'price' => 2100, 'duration_hours' => 4, 'max_guests' => 12,
            'difficulty' => 'moderate', 'is_available' => true,
        ]);
        $date = today()->addDays(5)->toDateString();

        $this->actingAs($operator)
            ->post(route('operator.packages.availability.store', $package), [
                'available_date' => $date,
                'slots_total' => 10,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($package->availability()
            ->whereDate('available_date', $date)
            ->where('slots_total', 10)
            ->where('slots_booked', 0)
            ->exists());
    }

    public function test_tourist_dashboard_renders(): void
    {
        $tourist = User::create([
            'role' => 'tourist', 'full_name' => 'Tourist', 'email' => 'no-dashboard@example.com',
            'password_hash' => bcrypt('password'), 'status' => 'active',
        ]);

        $this->actingAs($tourist)
            ->get(route('dashboard'))
            ->assertOk();
    }
}
