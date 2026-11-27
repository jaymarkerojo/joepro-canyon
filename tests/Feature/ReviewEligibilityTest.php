<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_tourist_cannot_review_an_adventure_that_is_not_completed(): void
    {
        [$tourist, $booking] = $this->booking('approved', today()->subDay());

        $this->actingAs($tourist)->post(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 5, 'comment' => 'Too early',
        ])->assertStatus(422);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_tourist_can_review_a_completed_past_adventure(): void
    {
        [$tourist, $booking] = $this->booking('completed', today()->subDay());

        $this->actingAs($tourist)->post(route('reviews.store'), [
            'booking_id' => $booking->id, 'rating' => 5, 'comment' => 'Great adventure',
        ])->assertRedirect();

        $this->assertDatabaseHas('reviews', ['booking_id' => $booking->id, 'rating' => 5]);
    }

    public function test_package_operator_can_reply_to_a_review(): void
    {
        [$tourist, $booking] = $this->booking('completed', today()->subDay());
        $review = Review::create([
            'booking_id' => $booking->id,
            'tourist_id' => $tourist->id,
            'package_id' => $booking->package_id,
            'rating' => 5,
            'comment' => 'Great adventure',
        ]);

        $this->actingAs($booking->operator)
            ->post(route('reviews.reply', $review), ['reply' => 'Thank you for choosing JoePro!'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('review_replies', [
            'review_id' => $review->id,
            'operator_id' => $booking->operator_id,
            'reply' => 'Thank you for choosing JoePro!',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $tourist->id,
            'title' => 'Operator replied to your review',
        ]);
    }

    private function booking(string $status, $date): array
    {
        $operator = User::create(['role' => 'operator', 'full_name' => 'Operator', 'email' => uniqid().'@operator.test', 'password_hash' => bcrypt('password'), 'status' => 'active']);
        $tourist = User::create(['role' => 'tourist', 'full_name' => 'Tourist', 'email' => uniqid().'@tourist.test', 'password_hash' => bcrypt('password'), 'status' => 'active']);
        $package = Package::create(['operator_id' => $operator->id, 'title' => 'Canyon Tour', 'location' => 'Cebu', 'price' => 1000, 'duration_hours' => 4, 'max_guests' => 10, 'difficulty' => 'moderate', 'is_available' => true]);
        $booking = Booking::create(['booking_ref' => 'CA-'.str()->upper(str()->random(10)), 'tourist_id' => $tourist->id, 'package_id' => $package->id, 'operator_id' => $operator->id, 'booking_date' => $date, 'num_guests' => 1, 'total_amount' => 1000, 'status' => $status]);

        return [$tourist, $booking];
    }
}
