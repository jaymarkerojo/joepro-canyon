<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Notification;
use App\Models\Package;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function index()
    {
        $baseQuery = Booking::where('tourist_id', auth()->id())->with('package', 'payments');
        $upcomingBookings = (clone $baseQuery)->whereIn('status', ['pending', 'approved'])
            ->whereDate('booking_date', '>=', today())->orderBy('booking_date')->orderBy('booking_time')->get();
        $previousBookings = (clone $baseQuery)->where(function ($query) {
            $query->whereDate('booking_date', '<', today())
                ->orWhereIn('status', ['completed', 'cancelled', 'rejected']);
        })->latest()->get();

        return view('bookings.index', compact('upcomingBookings', 'previousBookings'));
    }

    public function show(Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id() || $booking->operator_id === auth()->id(), 403);

        $booking->load('package', 'tourist', 'operator.paymentSetting', 'payments', 'reviews');

        $booking->package->ensureBookingWindow();
        $touristRescheduleSlots = $this->rescheduleSlots($booking);

        return view('bookings.show', compact('booking', 'touristRescheduleSlots'));
    }

    public function create(Package $package)
    {
        abort_unless($package->is_available, 404);
        $package->ensureBookingWindow();

        $availability = $package->availability()
            ->where('available_date', '>=', today())
            ->where('is_blocked', false)
            ->whereColumn('slots_booked', '<', 'slots_total')
            ->orderBy('available_date')
            ->get();

        return view('bookings.create', compact('package', 'availability'));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->bookingRules());
        $data['notes'] = $this->formatSpecialRequests($data);
        $booking = $this->createBooking($data);

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking created successfully.');
    }

    public function edit(Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);
        abort_unless(in_array($booking->status, ['pending', 'approved'], true), 422, 'This booking can no longer be edited.');
        abort_if($booking->payments()->where('status', 'paid')->exists(), 422, 'A paid booking cannot be edited. Contact the operator to reschedule.');
        abort_if($booking->booking_date->isPast(), 422, 'Past bookings cannot be edited.');

        $availability = $booking->package->availability()
            ->where('available_date', '>=', today())
            ->where('is_blocked', false)
            ->orderBy('available_date')
            ->get();

        return view('bookings.edit', compact('booking', 'availability'));
    }

    public function update(Request $request, Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);
        abort_unless(in_array($booking->status, ['pending', 'approved'], true), 422, 'This booking can no longer be edited.');
        abort_if($booking->payments()->where('status', 'paid')->exists(), 422, 'A paid booking cannot be edited. Contact the operator to reschedule.');

        $data = $request->validate($this->bookingRules(includePackage: false));
        $data['notes'] = $this->formatSpecialRequests($data);

        DB::transaction(function () use ($booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $package = Package::lockForUpdate()->findOrFail($booking->package_id);

            $oldAvailability = $package->availability()
                ->whereDate('available_date', $booking->booking_date)
                ->lockForUpdate()->first();

            if ($oldAvailability) {
                $oldAvailability->decrement('slots_booked', min($booking->num_guests, $oldAvailability->slots_booked));
            }

            $newAvailability = $package->availability()
                ->whereDate('available_date', $data['booking_date'])
                ->lockForUpdate()->first();
            abort_unless($newAvailability, 422, 'No availability exists for this date.');

            $remainingSlots = $newAvailability->slots_total - $newAvailability->slots_booked;
            abort_if($data['num_guests'] > $remainingSlots, 422, 'Not enough slots are available.');
            $newAvailability->increment('slots_booked', $data['num_guests']);

            $transport = $this->resolveTransport($package, $data);
            $booking->update([
                'booking_date' => $data['booking_date'],
                'booking_time' => $data['booking_time'],
                'num_guests' => $data['num_guests'],
                'transport_vehicle' => $transport['vehicle'],
                'transport_trip' => $transport['trip'],
                'transport_fee' => $transport['fee'],
                'total_amount' => ($package->price * $data['num_guests']) + $transport['fee'],
                'notes' => $data['notes'] ?? null,
                // Editing an unpaid booking keeps it pending for payment.
                'status' => 'pending',
            ]);
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Booking details updated.');
    }

    public function operatorIndex(Request $request)
    {
        $this->requireRole('operator');

        $query = Booking::where('operator_id', auth()->id())
            // Cancellation is not part of the JoePro operator workflow.
            // Keep legacy records in the database but do not show them here.
            ->where('status', '!=', 'cancelled')
            ->with('package', 'tourist', 'payments');

        if (in_array($request->status, ['pending', 'approved', 'rejected', 'completed'], true)) {
            $query->where('status', $request->status);
        }

        $bookings = $query->latest()->paginate(15)->withQueryString();
        $statusCounts = Booking::where('operator_id', auth()->id())
            ->where('status', '!=', 'cancelled')
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('operator.bookings.index', compact('bookings', 'statusCounts'));
    }

    public function operatorShow(Booking $booking)
    {
        $this->requireRole('operator');
        abort_unless($booking->operator_id === auth()->id(), 403);

        $booking->load('package', 'tourist', 'payments');
        $booking->package->ensureBookingWindow();

        $rescheduleSlots = $this->rescheduleSlots($booking);

        return view('operator.bookings.show', compact('booking', 'rescheduleSlots'));
    }

    /** Move a booking to an available schedule when a tour cannot proceed, such as during a typhoon. */
    public function reschedule(Request $request, Booking $booking)
    {
        $this->requireRole('operator');
        abort_unless($booking->operator_id === auth()->id(), 403);
        abort_unless(in_array($booking->status, ['pending', 'approved'], true), 422, 'Only active bookings can be rescheduled.');
        abort_unless($booking->booking_date->isToday() || $booking->booking_date->isFuture(), 422, 'Past bookings cannot be rescheduled.');

        $data = $request->validate([
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        abort_if($data['booking_date'] === $booking->booking_date->toDateString(), 422, 'Choose a different available date.');

        DB::transaction(function () use ($booking, $data) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $package = Package::lockForUpdate()->findOrFail($booking->package_id);

            $oldSlot = $package->availability()
                ->whereDate('available_date', $booking->booking_date)
                ->lockForUpdate()
                ->first();
            $newSlot = $package->availability()
                ->whereDate('available_date', $data['booking_date'])
                ->where('is_blocked', false)
                ->lockForUpdate()
                ->first();

            abort_unless($newSlot, 422, 'The selected date is not available for this package.');
            abort_if($newSlot->remainingSlots() < $booking->num_guests, 422, 'There are not enough remaining slots on the selected date.');

            if ($oldSlot) {
                $oldSlot->decrement('slots_booked', min($booking->num_guests, $oldSlot->slots_booked));
            }
            $newSlot->increment('slots_booked', $booking->num_guests);

            $oldDate = $booking->booking_date->format('M d, Y');
            $booking->update(['booking_date' => $data['booking_date']]);

            Notification::create([
                'user_id' => $booking->tourist_id,
                'title' => 'Booking date changed',
                'message' => "Your JoePro booking was moved from {$oldDate} to ".Carbon::parse($data['booking_date'])->format('M d, Y').'. Reason: '.$data['reason'],
                'type' => 'booking',
                'link' => route('bookings.show', $booking),
            ]);
        });

        return back()->with('success', 'Booking date changed and the tourist was notified.');
    }

    /** A tourist can request one reschedule. A second request cancels the booking; paid funds are not refunded. */
    public function touristReschedule(Request $request, Booking $booking)
    {
        abort_unless($booking->tourist_id === auth()->id(), 403);
        abort_unless(in_array($booking->status, ['pending', 'approved'], true) && ! $booking->booking_date->isPast(), 422, 'This booking can no longer be rescheduled.');

        if ($booking->tourist_reschedule_count >= 1) {
            DB::transaction(function () use ($booking): void {
                $lockedBooking = Booking::lockForUpdate()->findOrFail($booking->id);
                if ($lockedBooking->status === 'cancelled') return;
                $slot = $lockedBooking->package->availability()->whereDate('available_date', $lockedBooking->booking_date)->lockForUpdate()->first();
                if ($slot) $slot->decrement('slots_booked', min($lockedBooking->num_guests, $slot->slots_booked));
                $lockedBooking->update(['status' => 'cancelled']);
                Notification::create(['user_id' => $lockedBooking->operator_id, 'title' => 'Booking automatically cancelled', 'message' => "{$lockedBooking->booking_ref} was cancelled after a second tourist reschedule request. No refund applies.", 'type' => 'booking', 'link' => route('operator.bookings.show', $lockedBooking)]);
            });

            return redirect()->route('bookings.show', $booking)->with('success', 'This was a second reschedule request, so the booking was cancelled. No refund applies.');
        }

        $data = $request->validate(['booking_date' => ['required', 'date', 'after_or_equal:today'], 'reason' => ['nullable', 'string', 'max:255']]);
        abort_if($data['booking_date'] === $booking->booking_date->toDateString(), 422, 'Choose a different available date.');

        DB::transaction(function () use ($booking, $data): void {
            $lockedBooking = Booking::lockForUpdate()->findOrFail($booking->id);
            $package = Package::lockForUpdate()->findOrFail($lockedBooking->package_id);
            $oldSlot = $package->availability()->whereDate('available_date', $lockedBooking->booking_date)->lockForUpdate()->first();
            $newSlot = $package->availability()->whereDate('available_date', $data['booking_date'])->where('is_blocked', false)->lockForUpdate()->first();
            abort_unless($newSlot, 422, 'The selected date is not available.');
            abort_if($newSlot->remainingSlots() < $lockedBooking->num_guests, 422, 'There are not enough spaces on the selected date.');
            if ($oldSlot) $oldSlot->decrement('slots_booked', min($lockedBooking->num_guests, $oldSlot->slots_booked));
            $newSlot->increment('slots_booked', $lockedBooking->num_guests);
            $oldDate = $lockedBooking->booking_date->format('M d, Y');
            $lockedBooking->update(['booking_date' => $data['booking_date'], 'tourist_reschedule_count' => 1]);
            Notification::create(['user_id' => $lockedBooking->operator_id, 'title' => 'Tourist requested a new date', 'message' => "{$lockedBooking->booking_ref} moved from {$oldDate} to ".Carbon::parse($data['booking_date'])->format('M d, Y').'. '.($data['reason'] ?: 'No reason provided.'), 'type' => 'booking', 'link' => route('operator.bookings.show', $lockedBooking)]);
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Your booking date was updated. You have used your one tourist reschedule request.');
    }

    public function complete(Booking $booking)
    {
        $this->requireRole('operator');
        abort_unless($booking->operator_id === auth()->id(), 403);
        abort_unless($booking->status === 'approved', 422, 'Only approved bookings can be completed.');
        abort_unless($booking->booking_date->lte(today()), 422, 'This adventure cannot be completed before its scheduled date.');
        abort_unless($booking->payments()->where('status', 'paid')->exists(), 422, 'Verify the payment before completing this adventure.');

        $booking->update(['status' => 'completed']);

        Notification::create([
            'user_id' => $booking->tourist_id,
            'title' => 'Adventure completed',
            'message' => 'Your adventure '.$booking->booking_ref.' is complete. You can now share a review.',
            'type' => 'booking',
            'link' => route('bookings.show', $booking),
        ]);

        return back()->with('success', 'Adventure marked as completed. The tourist can now leave a review.');
    }

    public function apiStore(Request $request)
    {
        $data = $request->validate($this->bookingRules());
        $data['notes'] = $this->formatSpecialRequests($data);
        $booking = $this->createBooking($data);

        return response()->json([
            'message' => 'Booking created.',
            'booking' => $booking->load('package'),
        ], 201);
    }

    private function bookingRules(bool $includePackage = true): array
    {
        $rules = [
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'booking_time' => ['required', 'date_format:H:i', 'after_or_equal:07:00', 'before_or_equal:16:00'],
            'num_guests' => ['required', 'integer', 'min:1', 'max:15'],
            'transport_vehicle' => ['nullable', 'string', 'max:30'],
            'transport_trip' => ['nullable', 'in:roundtrip,dropoff'],
            'special_requests' => ['nullable', 'array'],
            'special_requests.*' => ['in:vegetarian_meal,medical_condition,senior_guest,child_guest,pickup_assistance,photo_assistance'],
            'special_request_details' => ['nullable', 'string', 'max:160'],
        ];

        if ($includePackage) {
            $rules['package_id'] = ['required', 'exists:packages,id'];
        }

        return $rules;
    }

    private function rescheduleSlots(Booking $booking)
    {
        return $booking->package->availability()->whereDate('available_date', '>=', today())->where('is_blocked', false)->orderBy('available_date')->get()
            ->filter(fn ($slot) => ! $slot->available_date->isSameDay($booking->booking_date) && $slot->remainingSlots() >= $booking->num_guests)->values();
    }

    /** Turn the selected predefined special requests into one readable booking note. */
    private function formatSpecialRequests(array $data): ?string
    {
        $labels = [
            'vegetarian_meal' => 'Vegetarian meal',
            'medical_condition' => 'Medical condition disclosed',
            'senior_guest' => 'Senior guest',
            'child_guest' => 'Child guest',
            'pickup_assistance' => 'Pick-up assistance',
            'photo_assistance' => 'Photo and video assistance',
        ];

        $requests = collect($data['special_requests'] ?? [])
            ->map(fn (string $request) => $labels[$request] ?? null)
            ->filter()
            ->values();

        if (! empty($data['special_request_details'])) {
            $requests->push('Details: '.trim($data['special_request_details']));
        }

        return $requests->isNotEmpty() ? $requests->implode('; ') : null;
    }

    /** Reserve slots and save the booking as one safe database transaction. */
    private function createBooking(array $data): Booking
    {
        return DB::transaction(function () use ($data) {
            $package = Package::lockForUpdate()->findOrFail($data['package_id']);
            abort_unless($package->is_available, 422, 'This package is currently unavailable.');

            $availability = $package->availability()
                ->whereDate('available_date', $data['booking_date'])
                ->where('is_blocked', false)
                ->lockForUpdate()
                ->first();

            abort_unless($availability, 422, 'No availability exists for this date.');

            $remainingSlots = $availability->slots_total - $availability->slots_booked;
            abort_if($data['num_guests'] > $remainingSlots, 422, 'Not enough slots are available.');

            $availability->increment('slots_booked', $data['num_guests']);

            $transport = $this->resolveTransport($package, $data);
            $adventureTotal = $package->price * $data['num_guests'];

            $booking = Booking::create([
                'booking_ref' => 'CA-'.strtoupper(Str::random(10)),
                'tourist_id' => auth()->id(),
                'package_id' => $package->id,
                'operator_id' => $package->operator_id,
                'booking_date' => $data['booking_date'],
                'booking_time' => $data['booking_time'],
                'num_guests' => $data['num_guests'],
                'transport_vehicle' => $transport['vehicle'],
                'transport_trip' => $transport['trip'],
                'transport_fee' => $transport['fee'],
                'total_amount' => $adventureTotal + $transport['fee'],
                // A reservation is pending until its payment is confirmed.
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            Notification::create([
                'user_id' => $package->operator_id,
                'title' => 'New booking',
                'message' => auth()->user()->full_name.' submitted booking '.$booking->booking_ref.'.',
                'type' => 'booking',
                'link' => route('operator.bookings.show', $booking),
            ]);

            return $booking;
        });
    }

    /** Validate a private-package vehicle choice and get its database price. */
    private function resolveTransport(Package $package, array $data): array
    {
        if ($package->package_type !== 'private') {
            return ['vehicle' => null, 'trip' => null, 'fee' => 0];
        }

        $vehicle = $data['transport_vehicle'] ?? null;
        $trip = $data['transport_trip'] ?? null;
        abort_unless($vehicle && $trip, 422, 'Choose a vehicle and transportation type.');

        $option = collect($package->transport_options)->firstWhere('vehicle', $vehicle);
        abort_unless($option && isset($option[$trip]), 422, 'The selected transportation option is invalid.');

        return ['vehicle' => $vehicle, 'trip' => $trip, 'fee' => $option[$trip]];
    }
}
