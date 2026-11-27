@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-12">
    <div class="flex flex-wrap items-end justify-between gap-5" data-reveal><div><p class="section-kicker">Operations</p><h1 class="mt-3 text-4xl font-black tracking-tight text-emerald-950">Booking management</h1><p class="mt-2 text-slate-500">Review requests, monitor upcoming tours and keep guests informed.</p></div><a class="btn btn-light" href="{{ route('operator.reports') }}">View reports →</a></div>

    @php($tabs = ['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'completed' => 'Completed'])
    <div class="mt-8 flex gap-2 overflow-x-auto rounded-2xl bg-white p-2 shadow-sm ring-1 ring-slate-200" data-reveal>
        @foreach($tabs as $value => $label)
            @php($active = $value === 'all' ? !request('status') : request('status') === $value)
            <a class="whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-bold transition {{ $active ? 'bg-emerald-900 text-white shadow-lg shadow-emerald-900/15' : 'text-slate-500 hover:bg-emerald-50 hover:text-emerald-800' }}" href="{{ $value === 'all' ? route('operator.bookings.index') : route('operator.bookings.index', ['status' => $value]) }}">{{ $label }} <span class="ml-1 opacity-60">{{ $value === 'all' ? $statusCounts->sum() : ($statusCounts[$value] ?? 0) }}</span></a>
        @endforeach
    </div>

    <section class="mt-6 overflow-hidden rounded-3xl bg-white shadow-xl shadow-emerald-950/[.06] ring-1 ring-slate-200/80" data-reveal>
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50/90 text-xs uppercase tracking-wider text-slate-400"><tr><th class="px-6 py-4">Booking</th><th class="px-4 py-4">Tourist</th><th class="px-4 py-4">Experience</th><th class="px-4 py-4">Schedule</th><th class="px-4 py-4">Payment</th><th class="px-4 py-4">Status</th><th class="px-4 py-4"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($bookings as $booking)
                        @php($payment = $booking->payments->sortByDesc('id')->first())
                        <tr class="transition hover:bg-emerald-50/35">
                            <td class="px-6 py-5"><p class="font-black text-emerald-950">{{ $booking->booking_ref }}</p><p class="mt-1 text-xs text-slate-400">{{ $booking->created_at->diffForHumans() }}</p></td>
                            <td class="px-4 py-5"><p class="font-bold">{{ $booking->tourist->full_name }}</p><p class="mt-1 text-xs text-slate-400">{{ $booking->num_guests }} {{ Str::plural('guest', $booking->num_guests) }}</p></td>
                            <td class="max-w-52 px-4 py-5"><p class="truncate font-medium">{{ $booking->package->title }}</p></td>
                            <td class="whitespace-nowrap px-4 py-5">{{ $booking->booking_date->format('M d, Y') }}<span class="mt-1 block text-xs text-slate-400">{{ \Carbon\Carbon::parse($booking->booking_time)->format('g:i A') }}</span></td>
                            <td class="px-4 py-5"><span class="rounded-full px-2.5 py-1 text-xs font-bold capitalize {{ $payment?->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($payment?->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500') }}">{{ $payment?->status ?? 'unpaid' }}</span></td>
                            <td class="px-4 py-5"><span class="rounded-full px-2.5 py-1 text-xs font-bold capitalize {{ $booking->status === 'pending' ? 'bg-amber-100 text-amber-800' : ($booking->status === 'approved' ? 'bg-blue-100 text-blue-800' : ($booking->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600')) }}">{{ $booking->status }}</span></td>
                            <td class="px-4 py-5"><a class="btn btn-light !px-3 !py-2" href="{{ route('operator.bookings.show', $booking) }}">Manage</a></td>
                        </tr>
                    @empty
                        <tr><td class="px-6 py-16 text-center" colspan="7"><div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-700"><svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 2v4M16 2v4M3 10h18"/><rect x="3" y="4" width="18" height="18" rx="2"/></svg></div><h2 class="mt-4 text-lg font-black">No bookings in this view</h2><p class="mt-1 text-sm text-slate-500">New reservations will appear here.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="mt-7">{{ $bookings->links() }}</div>
</div>
@endsection
