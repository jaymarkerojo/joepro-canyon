<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = auth()->user()->notifications()->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    /** Small polling response for live tourist status and notification updates. */
    public function live()
    {
        $user = auth()->user();
        $notifications = $user->notifications()->latest()->limit(5)->get();

        $bookings = $user->isTourist()
            ? Booking::where('tourist_id', $user->id)
                ->with('payments:id,booking_id,status')
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (Booking $booking) => [
                    'id' => $booking->id,
                    'status' => $booking->status,
                    'payment_status' => $booking->payments->sortByDesc('id')->first()?->status ?? 'not_started',
                ])
                ->values()
            : collect();

        return response()->json([
            'unread_count' => $user->notifications()->where('is_read', false)->count(),
            'latest_notifications' => $notifications->map(fn (Notification $notification) => [
                'id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'link' => $notification->link,
                'is_read' => $notification->is_read,
            ])->values(),
            'bookings' => $bookings,
        ]);
    }

    public function read(Notification $notification)
    {
        abort_unless($notification->user_id === auth()->id(), 403);

        $notification->update(['is_read' => true]);

        return $notification->link
            ? redirect($notification->link)
            : back();
    }

    public function readAll()
    {
        auth()->user()->notifications()->where('is_read', false)->update(['is_read' => true]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function sendBookingUpdate(Request $request, Booking $booking)
    {
        $this->requireRole('operator');
        abort_unless($booking->operator_id === auth()->id(), 403);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:255'],
        ]);

        Notification::create([
            'user_id' => $booking->tourist_id,
            'title' => 'Update for '.$booking->booking_ref,
            'message' => $data['message'],
            'type' => 'booking',
            'link' => route('bookings.show', $booking),
        ]);

        return back()->with('success', 'Booking update sent to the tourist.');
    }
}
