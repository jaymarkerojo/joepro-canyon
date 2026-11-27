<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;

class ReportController extends Controller
{
    public function operator()
    {
        $this->requireRole('operator');

        $operatorId = auth()->id();

        $bookings = Booking::where('operator_id', $operatorId)
            ->with('package', 'tourist')
            ->latest()->paginate(20);

        $stats = [
            'bookings' => Booking::where('operator_id', $operatorId)->count(),
            'approved' => Booking::where('operator_id', $operatorId)->where('status', 'approved')->count(),
            'paid' => Payment::whereHas('booking', fn ($q) => $q->where('operator_id', $operatorId))
                ->where('status', 'paid')->sum('amount'),
        ];

        $payments = Payment::whereHas('booking', fn ($q) => $q->where('operator_id', $operatorId))
            ->with('booking.tourist', 'booking.package')
            ->latest()
            ->limit(50)
            ->get();

        return view('operator.reports', compact('bookings', 'payments', 'stats'));
    }
}
