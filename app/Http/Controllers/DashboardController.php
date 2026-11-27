<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Review;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $recentBookings = collect();
        $recentPayments = collect();

        if ($user->isOperator()) {
            $stats = [
                'packages' => Package::where('operator_id', $user->id)->count(),
                'bookings' => Booking::where('operator_id', $user->id)->count(),
                'pending' => Booking::where('operator_id', $user->id)->where('status', 'pending')->count(),
                'revenue' => Payment::whereHas('booking', fn ($q) => $q->where('operator_id', $user->id))
                    ->where('status', 'paid')->sum('amount'),
            ];
            $recentBookings = Booking::where('operator_id', $user->id)
                ->with('tourist', 'package', 'payments')
                ->latest()
                ->limit(6)
                ->get();
            $recentPayments = Payment::whereHas('booking', fn ($q) => $q->where('operator_id', $user->id))
                ->with('booking.tourist')
                ->latest()
                ->limit(5)
                ->get();
        } else {
            $stats = [
                'bookings' => Booking::where('tourist_id', $user->id)->count(),
                'pending' => Booking::where('tourist_id', $user->id)->where('status', 'pending')->count(),
                'paid' => Payment::whereHas('booking', fn ($q) => $q->where('tourist_id', $user->id))
                    ->where('status', 'paid')->sum('amount'),
                'reviews' => Review::where('tourist_id', $user->id)->count(),
            ];
            $recentBookings = Booking::where('tourist_id', $user->id)
                ->with('package', 'payments')
                ->latest()
                ->limit(4)
                ->get();
            $recentPayments = Payment::whereHas('booking', fn ($q) => $q->where('tourist_id', $user->id))
                ->with('booking.package')
                ->latest()
                ->limit(4)
                ->get();
        }

        return view('dashboard', compact('stats', 'recentBookings', 'recentPayments'));
    }
}
