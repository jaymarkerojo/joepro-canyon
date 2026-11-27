<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\Review;
use App\Models\ReviewReply;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Review::with('package', 'tourist', 'replies.operator')->latest()->paginate(15);

        return view('reviews.index', compact('reviews'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'booking_id' => ['required', 'exists:bookings,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $booking = auth()->user()->touristBookings()->with('package')->findOrFail($data['booking_id']);

        abort_unless(
            $booking->status === 'completed' && $booking->booking_date->lte(today()),
            422,
            'You can review this adventure only after it has been completed.'
        );

        abort_if($booking->reviews()->exists(), 422, 'A review already exists for this booking.');

        $review = Review::create([
            'booking_id' => $booking->id,
            'tourist_id' => auth()->id(),
            'package_id' => $booking->package_id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        Notification::create([
            'user_id' => $booking->operator_id,
            'title' => 'New review',
            'message' => 'A tourist reviewed '.$booking->package->title.'.',
            'type' => 'review',
            'link' => route('reviews.index'),
        ]);

        return back()->with('success', 'Review submitted.');
    }

    public function update(Request $request, Review $review)
    {
        abort_unless($review->tourist_id === auth()->id(), 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $review->update($data);

        return back()->with('success', 'Review updated.');
    }

    public function destroy(Review $review)
    {
        abort_unless($review->tourist_id === auth()->id(), 403);

        $review->delete();

        return back()->with('success', 'Review deleted.');
    }

    public function reply(Request $request, Review $review)
    {
        $this->requireRole('operator');

        $package = $review->package;
        abort_unless($package->operator_id === auth()->id(), 403);

        $data = $request->validate(['reply' => ['required', 'string', 'max:2000']]);

        ReviewReply::create([
            'review_id' => $review->id,
            'operator_id' => auth()->id(),
            'reply' => $data['reply'],
        ]);

        Notification::create([
            'user_id' => $review->tourist_id,
            'title' => 'Operator replied to your review',
            'message' => 'The operator replied to your review for '.$package->title.'.',
            'type' => 'review',
            'link' => route('reviews.index'),
        ]);

        return back()->with('success', 'Reply posted.');
    }
}
