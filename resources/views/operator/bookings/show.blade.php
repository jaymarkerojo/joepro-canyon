@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12">
    <a class="text-sm font-bold text-emerald-700 hover:text-emerald-900" href="{{ route('operator.bookings.index') }}">← Back to bookings</a>
    <div class="mt-5 flex flex-wrap items-end justify-between gap-4">
        <div><p class="section-kicker">Booking management</p><h1 class="mt-2 text-4xl font-black tracking-tight text-emerald-950">{{ $booking->booking_ref }}</h1><p class="mt-2 text-sm text-slate-500">Received {{ $booking->created_at->format('M d, Y \a\t g:i A') }}</p></div>
        <span class="status-badge status-{{ $booking->status }} !px-4 !py-2">{{ $booking->status }}</span>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.2fr_.8fr]">
        <section class="card !rounded-3xl">
            <div class="flex items-center justify-between"><div><p class="section-kicker">Reservation</p><h2 class="mt-2 text-xl font-black text-emerald-950">Tour and tourist</h2></div><span class="grid h-11 w-11 place-items-center rounded-2xl bg-emerald-100 text-xl">⌁</span></div>
            <div class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                @foreach([['Tourist', $booking->tourist->full_name], ['Email', $booking->tourist->email], ['Phone', $booking->tourist->phone ?: 'Not provided'], ['Package', $booking->package->title], ['Tour date', $booking->booking_date->format('M d, Y')], ['Canyoneering time', \Carbon\Carbon::parse($booking->booking_time)->format('g:i A')], ['Guests', $booking->num_guests.' '.Str::plural('person', $booking->num_guests)]] as [$label, $value])
                    <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $label }}</p><p class="mt-1 break-words font-bold text-slate-800">{{ $value }}</p></div>
                @endforeach
                <div class="rounded-2xl bg-emerald-50 p-4 sm:col-span-2"><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Booking total</p><p class="mt-1 text-2xl font-black text-emerald-950">₱{{ number_format($booking->total_amount, 2) }}</p></div>
            </div>
            @if($booking->status === 'approved')
                <div class="mt-8 rounded-2xl {{ $booking->booking_date->lte(today()) ? 'bg-emerald-50' : 'bg-slate-50' }} p-4">
                    <h3 class="font-black text-slate-800">Adventure completion</h3>
                    @if($booking->booking_date->lte(today()))
                        <p class="mt-1 text-sm text-slate-500">After confirming the tour took place, mark it complete so the tourist can leave a review.</p>
                        <form class="mt-4" method="POST" action="{{ route('operator.bookings.complete', $booking) }}" data-confirm="Mark this adventure as completed?">@csrf<button class="btn btn-primary w-full">Mark adventure as completed</button></form>
                    @else
                        <p class="mt-1 text-sm text-slate-500">This can be marked complete on or after {{ $booking->booking_date->format('M d, Y') }}.</p>
                    @endif
                </div>
            @endif

            @if(in_array($booking->status, ['pending', 'approved']) && !$booking->booking_date->isPast())
                <div class="mt-8 rounded-2xl border border-sky-200 bg-sky-50 p-5">
                    <h3 class="font-black text-slate-800">Change booking date</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Use this only when the tour cannot proceed, such as unsafe weather or a typhoon. The tourist will receive a notification.</p>
                    @if($rescheduleSlots->isNotEmpty())
                        <form class="mt-4 space-y-4" method="POST" action="{{ route('operator.bookings.reschedule', $booking) }}" data-confirm-title="Change booking date?" data-confirm="The previous date will be released and the tourist will be notified." data-confirm-action="Change date">
                            @csrf @method('PUT')
                            @include('bookings._date-calendar', [
                                'availability' => $rescheduleSlots,
                                'selectedDate' => '',
                                'calendarTitle' => 'Select a new available date',
                                'calendarHelp' => 'Only dates with enough spaces for this booking are highlighted.',
                            ])
                            <div class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end">
                                <label class="text-sm font-bold">Reason<input class="input mt-2" name="reason" maxlength="255" placeholder="Example: Typhoon safety advisory" required></label>
                                <button class="btn btn-secondary whitespace-nowrap">Change date</button>
                            </div>
                        </form>
                    @else
                        <p class="mt-3 text-sm font-semibold text-sky-900">No other date currently has enough remaining slots. Add an available date from Package Management first.</p>
                    @endif
                </div>
            @endif
        </section>

        <section class="card !rounded-3xl">
            <div class="flex items-center justify-between"><div><p class="section-kicker">Transaction</p><h2 class="mt-2 text-xl font-black text-emerald-950">Payment status</h2></div><span class="grid h-11 w-11 place-items-center rounded-2xl bg-amber-100 font-black text-amber-900">₱</span></div>
            @php($payment = $booking->payments->sortByDesc('id')->first())
            @if($payment)
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Method</dt><dd class="capitalize">{{ str_replace('_', ' ', $payment->method) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Amount</dt><dd>₱{{ number_format($payment->amount, 2) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd><span class="status-badge status-{{ $payment->status }}">{{ $payment->status }}</span></dd></div>
                    @if($payment->provider_reference)<div class="flex justify-between gap-4"><dt class="text-slate-500">Reference</dt><dd class="break-all text-right">{{ $payment->provider_reference }}</dd></div>@endif
                </dl>
                @if($payment->provider === 'paymongo' && $payment->status === 'paid')<div class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">Confirmed automatically by PayMongo</div>@endif
                @if($payment->proof_path)<a class="btn btn-light mt-4 w-full" href="{{ route('operator.payments.proof', $payment) }}" target="_blank" rel="noopener">View payment proof</a>@endif
                @if($payment->status === 'pending' && $payment->method === 'bank_transfer')
                    <div class="mt-4 space-y-3">
                        <form method="POST" action="{{ route('operator.payments.verify', $payment) }}">@csrf<input class="input" name="notes" placeholder="Optional verification note"><button class="btn btn-primary mt-2 w-full">Verify payment</button></form>
                        <form method="POST" action="{{ route('operator.payments.reject', $payment) }}">@csrf<textarea class="input" name="notes" rows="2" placeholder="Reason payment cannot be verified" required></textarea><button class="btn btn-danger mt-2 w-full">Reject proof</button></form>
                    </div>
                @endif
                @if($payment->verification_notes)<p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm">{{ $payment->verification_notes }}</p>@endif
            @else
                <p class="mt-4 text-sm text-slate-500">The tourist has not submitted a payment.</p>
            @endif
        </section>
    </div>

    <section class="card mt-6 !rounded-3xl">
        <p class="section-kicker">Guest communication</p><h2 class="mt-2 text-xl font-black text-emerald-950">Send booking update</h2>
        <p class="mt-1 text-sm text-slate-500">Send a concise reminder or meeting-point update to this tourist.</p>
        <form class="mt-4 flex flex-col gap-3 sm:flex-row" method="POST" action="{{ route('operator.bookings.notify', $booking) }}">
            @csrf
            <input class="input" name="message" maxlength="255" placeholder="Meeting point, reminder, equipment update..." required>
            <button class="btn btn-secondary whitespace-nowrap">Send notification</button>
        </form>
    </section>
</div>
@endsection
