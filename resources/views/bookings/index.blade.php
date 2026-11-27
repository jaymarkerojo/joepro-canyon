@extends('layouts.app')

@section('content')
<section class="border-b border-emerald-900/10 bg-emerald-950 py-12 text-white" data-live-bookings><div class="mx-auto flex max-w-7xl flex-wrap items-end justify-between gap-5 px-4"><div><p class="section-kicker !text-emerald-300">Adventure history</p><h1 class="mt-3 text-4xl font-black">My bookings</h1><p class="mt-2 text-emerald-50/65">View your upcoming plans and past adventures separately.</p></div><a class="btn btn-primary" href="{{ route('packages.index') }}">+ Plan another adventure</a></div></section>

<div class="mx-auto max-w-7xl px-4 py-10">
    @php($sections = ['Upcoming bookings' => $upcomingBookings, 'Previous bookings' => $previousBookings])
    @foreach($sections as $heading => $sectionBookings)
        <section class="{{ $loop->first ? '' : 'mt-12 border-t border-slate-200 pt-10' }}">
            <div class="flex items-center justify-between"><h2 class="text-2xl font-black text-slate-900">{{ $heading }}</h2><span class="text-sm text-slate-500">{{ $sectionBookings->count() }} {{ Str::plural('booking', $sectionBookings->count()) }}</span></div>
            <div class="mt-5 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                @forelse($sectionBookings as $booking)
                    @php($payment = $booking->payments->sortByDesc('id')->first())
                    <article class="card !p-0 overflow-hidden" data-live-booking-id="{{ $booking->id }}" data-live-booking-status="{{ $booking->status }}"><div class="relative h-32 bg-slate-900">@if($booking->package->image)<img class="h-full w-full object-cover" src="{{ asset($booking->package->image) }}" alt="{{ $booking->package->title }}">@endif<div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 to-transparent"></div><span class="status-badge status-{{ $booking->status }} absolute left-4 top-4">{{ $booking->status }}</span><div class="absolute bottom-4 left-4 text-white"><p class="text-xs text-white/70">{{ $booking->booking_ref }}</p><h3 class="font-black">{{ $booking->package->title }}</h3></div></div><div class="p-5"><div class="grid grid-cols-3 gap-2 text-center text-xs"><div class="rounded-lg bg-slate-50 p-2"><span class="block text-slate-400">DATE</span><b>{{ $booking->booking_date->format('M d') }}</b></div><div class="rounded-lg bg-slate-50 p-2"><span class="block text-slate-400">TIME</span><b>{{ \Carbon\Carbon::parse($booking->booking_time)->format('g:i A') }}</b></div><div class="rounded-lg bg-slate-50 p-2"><span class="block text-slate-400">GUESTS</span><b>{{ $booking->num_guests }}</b></div></div><div class="mt-4 flex items-center justify-between"><span class="text-sm font-bold text-slate-700">{{ ucfirst($payment?->status ?? 'unpaid') }}</span><a class="text-sm font-bold text-emerald-700" href="{{ route('bookings.show', $booking) }}">View details →</a></div></div></article>
                @empty
                    <div class="card py-10 text-center md:col-span-2 xl:col-span-3"><p class="font-bold text-slate-700">No {{ strtolower($heading) }}.</p><p class="mt-1 text-sm text-slate-500">{{ $loop->first ? 'Choose a package to start your next adventure.' : 'Your completed and past bookings will appear here.' }}</p></div>
                @endforelse
            </div>
        </section>
    @endforeach
</div>
@endsection
