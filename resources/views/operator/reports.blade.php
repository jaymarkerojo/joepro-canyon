@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-12">
    <div data-reveal><p class="section-kicker">Business overview</p><h1 class="mt-3 text-4xl font-black tracking-tight text-emerald-950">Booking and transaction reports</h1><p class="mt-2 text-slate-500">A clear summary of reservations and verified income for JoePro.</p></div>
    <div class="mt-8 grid gap-5 md:grid-cols-3">
        @php($reportLabels = ['bookings' => ['Total bookings', 'All reservation records'], 'approved' => ['Approved bookings', 'Confirmed by the operator'], 'paid' => ['Verified revenue', 'Successfully verified payments']])
        @foreach($stats as $key => $value)<div class="card relative overflow-hidden" data-reveal data-reveal-delay="{{ $loop->index * 70 }}"><div class="absolute -right-6 -top-6 h-24 w-24 rounded-full bg-emerald-50"></div><p class="relative text-sm font-bold text-slate-500">{{ $reportLabels[$key][0] }}</p><p class="relative mt-2 text-3xl font-black text-emerald-950">{{ $key === 'paid' ? '₱'.number_format($value, 2) : number_format($value) }}</p><p class="relative mt-2 text-xs text-slate-400">{{ $reportLabels[$key][1] }}</p></div>@endforeach
    </div>

    <section class="mt-8 overflow-hidden rounded-3xl bg-white shadow-xl shadow-emerald-950/[.06] ring-1 ring-slate-200/80">
        <div class="border-b border-slate-100 px-6 py-5"><h2 class="text-xl font-black text-emerald-950">Transaction report</h2><p class="mt-1 text-sm text-slate-500">Payment references, methods, amounts and verification status.</p></div>
        <div class="mt-4 overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50/90 text-xs uppercase tracking-wider text-slate-400"><tr><th class="px-6 py-4">Date</th><th class="p-4">Reference</th><th class="p-4">Tourist</th><th class="p-4">Package</th><th class="p-4">Method</th><th class="p-4">Amount</th><th class="p-4">Status</th></tr></thead>
                <tbody class="divide-y divide-slate-100">@forelse($payments as $payment)<tr class="transition hover:bg-emerald-50/35"><td class="whitespace-nowrap px-6 py-4">{{ $payment->created_at->format('M d, Y') }}</td><td class="p-4 font-mono text-xs">{{ $payment->provider_reference ?: $payment->booking->booking_ref }}</td><td class="p-4 font-bold">{{ $payment->booking->tourist->full_name }}</td><td class="p-4">{{ $payment->booking->package->title }}</td><td class="p-4 capitalize">{{ str_replace('_', ' ', $payment->method) }}</td><td class="p-4 font-black">₱{{ number_format($payment->amount, 2) }}</td><td class="p-4"><span class="status-badge status-{{ $payment->status }}">{{ $payment->status }}</span></td></tr>@empty<tr><td class="p-8 text-center text-slate-500" colspan="7">No transactions yet.</td></tr>@endforelse</tbody>
            </table>
        </div>
    </section>

    <section class="mt-8 overflow-hidden rounded-3xl bg-white shadow-xl shadow-emerald-950/[.06] ring-1 ring-slate-200/80">
        <div class="border-b border-slate-100 px-6 py-5"><h2 class="text-xl font-black text-emerald-950">Booking report</h2><p class="mt-1 text-sm text-slate-500">Tour schedules, guest counts, status and booking totals.</p></div>
        <div class="mt-4 overflow-x-auto"><table class="min-w-full text-left text-sm"><thead class="border-b bg-slate-50"><tr><th class="p-3">Reference</th><th class="p-3">Tourist</th><th class="p-3">Package</th><th class="p-3">Tour date</th><th class="p-3">Guests</th><th class="p-3">Status</th><th class="p-3">Total</th></tr></thead><tbody class="divide-y">@forelse($bookings as $booking)<tr><td class="p-3"><a class="font-bold text-emerald-700" href="{{ route('operator.bookings.show', $booking) }}">{{ $booking->booking_ref }}</a></td><td class="p-3">{{ $booking->tourist->full_name }}</td><td class="p-3">{{ $booking->package->title }}</td><td class="p-3">{{ $booking->booking_date->format('M d, Y') }}</td><td class="p-3">{{ $booking->num_guests }}</td><td class="p-3 capitalize">{{ $booking->status }}</td><td class="p-3">₱{{ number_format($booking->total_amount, 2) }}</td></tr>@empty<tr><td class="p-5 text-slate-500" colspan="7">No bookings yet.</td></tr>@endforelse</tbody></table></div>
        <div class="mt-5">{{ $bookings->links() }}</div>
    </section>
</div>
@endsection
