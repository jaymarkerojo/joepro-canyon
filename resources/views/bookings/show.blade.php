@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-10" data-live-bookings>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><p class="text-sm text-slate-500">Booking reference</p><h1 class="text-4xl font-black">{{ $booking->booking_ref }}</h1></div>
        <span class="rounded-full bg-slate-100 px-4 py-2 text-sm font-bold capitalize" data-live-booking-id="{{ $booking->id }}" data-live-booking-status="{{ $booking->status }}">{{ $booking->status }}</span>
    </div>

    <div class="mt-8 grid gap-5 md:grid-cols-2">
        <div class="card">
            <h2 class="text-xl font-bold">Booking details</h2>
            <dl class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Package</dt><dd class="text-right font-semibold">{{ $booking->package->title }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Date</dt><dd>{{ $booking->booking_date->format('M d, Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Canyoneering time</dt><dd>{{ \Carbon\Carbon::parse($booking->booking_time)->format('g:i A') }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Guests</dt><dd>{{ $booking->num_guests }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Total</dt><dd class="font-bold">₱{{ number_format($booking->total_amount, 2) }}</dd></div>
                @if($booking->notes)<div><dt class="text-slate-500">Notes</dt><dd class="mt-1">{{ $booking->notes }}</dd></div>@endif
            </dl>
        </div>

        @php($payment = $booking->payments->sortByDesc('id')->first())
        <div class="card" @if($payment && $payment->status === 'pending' && $payment->provider === 'paymongo') data-payment-monitor="{{ route('payments.status', $booking) }}" @endif>
            <div class="flex items-start justify-between gap-4"><div><p class="section-kicker">Secure checkout</p><h2 class="mt-2 text-xl font-bold">Payment details</h2></div><div class="rounded-xl bg-emerald-50 px-3 py-2 text-xs font-black text-emerald-700">PayMongo</div></div>
            <div class="mt-4 flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3"><span class="text-sm text-slate-500">Payment status</span><span class="status-badge status-{{ $payment?->status ?? 'pending' }}" data-payment-status>{{ $payment?->status ?? 'not started' }}</span></div>
            @if($payment && $payment->status === 'pending' && $payment->provider === 'paymongo')
                <p class="mt-2 flex items-center gap-2 text-xs font-semibold text-emerald-700" data-payment-waiting><span class="h-2 w-2 animate-pulse rounded-full bg-emerald-500"></span>Waiting for PayMongo confirmation…</p>
            @endif
            @if($payment)
                <p class="mt-1 text-sm text-slate-500">Method: <span class="capitalize text-slate-800">{{ str_replace('_', ' ', $payment->method) }}</span></p>
                @if($payment->verification_notes)<p class="mt-3 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ $payment->verification_notes }}</p>@endif
            @endif

            @if($booking->tourist_id === auth()->id() && in_array($booking->status, ['pending', 'approved']) && (!$payment || $payment->status !== 'paid'))
                <div class="mt-5 rounded-2xl bg-slate-50 p-4">
                    <p class="text-xs font-black uppercase tracking-wider text-emerald-700">Choose how you want to pay</p>
                    <p class="mt-2 text-sm leading-6 text-slate-600">You will continue to PayMongo’s secure page to select an available payment option.</p>
                    <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold text-slate-600"><span class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-200">GCash</span><span class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-200">Maya</span><span class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-200">QR Ph</span><span class="rounded-lg bg-white px-3 py-2 ring-1 ring-slate-200">Card</span></div>
                    <form class="mt-4" method="POST" action="{{ route('payments.checkout', $booking) }}">
                        @csrf
                        <button class="btn btn-primary w-full py-3">Proceed to secure payment</button>
                    </form>
                    <p class="mt-3 text-center text-[11px] leading-5 text-slate-400">Payment details are handled by PayMongo and are not stored by JoePro.</p>
                </div>
            @endif
        </div>
    </div>

    @php($review = $booking->reviews->first())
    @if($booking->tourist_id === auth()->id() && $booking->status === 'completed' && $booking->booking_date->lte(today()))
        <section class="card mt-5">
            <h2 class="text-xl font-bold">Satisfaction rating</h2>
            @if($review)
                <p class="mt-3 text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                <p class="mt-2 text-slate-700">{{ $review->comment }}</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <details class="flex-1 rounded-xl border border-slate-200 p-4">
                        <summary class="cursor-pointer font-semibold">Edit review</summary>
                        <form class="mt-4 space-y-3" method="POST" action="{{ route('reviews.update', $review) }}">@csrf @method('PUT')
                            <fieldset>
                        <legend class="mb-2 text-sm font-semibold text-slate-700">Your satisfaction rating</legend>
                                <div class="star-rating" aria-label="Choose a rating from 1 to 5 stars">
                                    @for($rating = 5; $rating >= 1; $rating--)
                                        <input id="edit-star-{{ $rating }}" type="radio" name="rating" value="{{ $rating }}" @checked($review->rating === $rating) required>
                                        <label for="edit-star-{{ $rating }}" title="{{ $rating }} {{ Str::plural('star', $rating) }}"><span class="star-icon" aria-hidden="true"></span><span class="sr-only">{{ $rating }} {{ Str::plural('star', $rating) }}</span></label>
                                    @endfor
                                </div>
                            </fieldset>
                            <textarea class="input" name="comment" rows="3">{{ $review->comment }}</textarea>
                            <button class="btn btn-primary">Save review</button>
                        </form>
                    </details>
                    <form method="POST" action="{{ route('reviews.destroy', $review) }}" data-confirm-title="Delete review?" data-confirm="Your review will be permanently removed." data-confirm-action="Delete review">@csrf @method('DELETE')<button class="btn btn-danger">Delete review</button></form>
                </div>
            @else
                <form class="mt-4 space-y-3" method="POST" action="{{ route('reviews.store') }}">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold text-slate-700">Tap a star to rate your satisfaction</legend>
                        <div class="star-rating" aria-label="Choose a rating from 1 to 5 stars">
                            @for($rating = 5; $rating >= 1; $rating--)
                                <input id="new-star-{{ $rating }}" type="radio" name="rating" value="{{ $rating }}" @checked((int) old('rating') === $rating) required>
                                <label for="new-star-{{ $rating }}" title="{{ $rating }} {{ Str::plural('star', $rating) }}"><span class="star-icon" aria-hidden="true"></span><span class="sr-only">{{ $rating }} {{ Str::plural('star', $rating) }}</span></label>
                            @endfor
                        </div>
                    </fieldset>
                    <textarea class="input" name="comment" rows="4" placeholder="Share your experience"></textarea>
                    <button class="btn btn-primary">Submit review</button>
                </form>
            @endif
        </section>
    @endif

    @if($booking->tourist_id === auth()->id() && !$review && ($booking->status !== 'completed' || $booking->booking_date->isFuture()))
        <section class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950">
            <div class="flex gap-3"><span class="text-xl">☆</span><div><h2 class="font-black">Review available after your adventure</h2><p class="mt-1 text-sm leading-6 text-amber-900/75">You can rate this experience once the scheduled date has passed and the operator marks the booking as completed.</p></div></div>
        </section>
    @endif

    @if($booking->tourist_id === auth()->id() && in_array($booking->status, ['pending', 'approved']) && !$booking->payments->contains('status', 'paid') && !$booking->booking_date->isPast())
        <a class="btn btn-secondary mt-5" href="{{ route('bookings.edit', $booking) }}">Edit booking</a>
    @endif

    @if($booking->tourist_id === auth()->id() && in_array($booking->status, ['pending', 'approved']) && !$booking->booking_date->isPast())
        <section class="card mt-5 border border-sky-200 bg-sky-50">
            <h2 class="text-xl font-black text-slate-900">Request a booking date change</h2>
            @if($booking->tourist_reschedule_count < 1)
                <p class="mt-2 text-sm leading-6 text-slate-600">You may request one date change for this booking. Pick another available date below.</p>
                @if($touristRescheduleSlots->isNotEmpty())
                    <form class="mt-5 space-y-4" method="POST" action="{{ route('bookings.reschedule', $booking) }}" data-confirm-title="Request date change?" data-confirm="You can request only one tourist reschedule for this booking." data-confirm-action="Change date">
                        @csrf @method('PUT')
                        @include('bookings._date-calendar', ['availability' => $touristRescheduleSlots, 'selectedDate' => '', 'calendarTitle' => 'Choose a new available date', 'calendarHelp' => 'Highlighted dates have enough spaces for your group.'])
                        <label class="block text-sm font-bold">Reason (optional)<input class="input mt-2" name="reason" maxlength="255" placeholder="Example: Family schedule conflict"></label>
                        <button class="btn btn-secondary">Request date change</button>
                    </form>
                @else
                    <p class="mt-3 text-sm font-semibold text-sky-900">There is no other date with enough spaces at the moment.</p>
                @endif
            @else
                <p class="mt-2 text-sm leading-6 text-rose-800">Your one tourist reschedule was already used. A second request automatically cancels this booking and paid amounts are not refunded.</p>
                <form class="mt-4" method="POST" action="{{ route('bookings.reschedule', $booking) }}" data-confirm-title="Cancel booking with another request?" data-confirm="This is your second tourist reschedule request. The booking will be cancelled and no refund applies." data-confirm-action="Cancel booking">
                    @csrf @method('PUT')
                    <input type="hidden" name="booking_date" value="{{ $booking->booking_date->toDateString() }}">
                    <button class="btn btn-danger">Request another change (cancels booking)</button>
                </form>
            @endif
        </section>
    @endif
</div>
@endsection
