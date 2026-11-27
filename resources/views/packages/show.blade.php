@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('packages.index') }}">← All JoePro packages</a>

    <div class="mt-5 grid gap-8 lg:grid-cols-[1.45fr_.55fr]">
        <main>
            <div class="relative overflow-hidden rounded-3xl bg-emerald-950">
                @if ($package->image)
                    <img src="{{ asset($package->image) }}" alt="{{ $package->title }}" class="h-[24rem] w-full object-cover">
                @else
                    <div class="grid h-[24rem] place-items-center text-8xl text-white/30">⌁</div>
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/90 via-transparent to-transparent"></div>
                <div class="absolute bottom-0 p-6 text-white sm:p-8">
                    <span class="rounded-full bg-white/90 px-3 py-1 text-xs font-black capitalize text-emerald-900">Official JoePro package</span>
                    <h1 class="mt-4 text-3xl font-black sm:text-5xl">{{ $package->title }}</h1>
                    <p class="mt-2 text-emerald-50/75">{{ $package->location }}</p>
                </div>
            </div>

            <section class="mt-8 grid gap-4 sm:grid-cols-3">
                <div class="card !p-4"><p class="text-xs text-slate-400">Duration</p><b class="mt-1 block">{{ $package->duration_hours }} hours</b></div>
                <div class="card !p-4"><p class="text-xs text-slate-400">Group size</p><b class="mt-1 block">Up to {{ $package->max_guests }}</b></div>
                <div class="card !p-4"><p class="text-xs text-slate-400">Experience type</p><b class="mt-1 block capitalize">{{ $package->package_type }}</b></div>
            </section>

            <section class="mt-10">
                <p class="section-kicker">About this package</p>
                <h2 class="mt-3 text-2xl font-black text-emerald-950">What to expect</h2>
                <p class="mt-4 max-w-3xl leading-7 text-slate-600">{{ $package->description }}</p>
            </section>

            @if ($package->inclusions)
                <section class="mt-10">
                    <p class="section-kicker">Your experience</p>
                    <h2 class="mt-3 text-2xl font-black text-emerald-950">What’s included</h2>
                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        @foreach ($package->inclusions as $inclusion)
                            <div class="flex gap-3 rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-950">
                                <span class="font-black text-emerald-600">✓</span><span>{{ $inclusion }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($package->transport_options)
                <section class="mt-10">
                    <p class="section-kicker">Private transport</p>
                    <h2 class="mt-3 text-2xl font-black text-emerald-950">Transportation options</h2>
                    <p class="mt-2 text-sm text-slate-500">Transportation is charged in addition to the ₱2,100 per-person package.</p>
                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        @foreach ($package->transport_options as $transport)
                            <article class="card !p-5">
                                <h3 class="text-lg font-black">{{ $transport['vehicle'] }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ $transport['capacity'] }}</p>
                                <dl class="mt-4 space-y-2 text-sm">
                                    <div class="flex justify-between gap-3"><dt>Roundtrip</dt><dd class="font-bold">₱{{ number_format($transport['roundtrip']) }}</dd></div>
                                    <div class="flex justify-between gap-3"><dt>Drop-off</dt><dd class="font-bold">₱{{ number_format($transport['dropoff']) }}</dd></div>
                                </dl>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($package->itinerary)
                <section class="mt-10">
                    <p class="section-kicker">Plan for the day</p>
                    <h2 class="mt-3 text-2xl font-black text-emerald-950">Tour itinerary</h2>
                    <ol class="mt-5 space-y-3">
                        @foreach ($package->itinerary as $step)
                            <li class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-4">
                                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-emerald-900 text-xs font-black text-white">{{ $loop->iteration }}</span>
                                <span class="pt-1 text-sm">{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($package->important_notes)
                <section class="mt-10 rounded-2xl bg-amber-50 p-6 text-amber-950">
                    <h2 class="font-black">Important notes</h2>
                    <p class="mt-2 text-sm leading-6">{{ $package->important_notes }}</p>
                </section>
            @endif

            <section class="mt-10">
                <p class="section-kicker">Choose your day</p>
                <h2 class="mt-3 text-2xl font-black text-emerald-950">Available dates</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @forelse ($package->availability as $slot)
                        <div class="flex items-center justify-between rounded-2xl border border-emerald-100 bg-white p-4">
                            <div><b>{{ $slot->available_date->format('D, M d, Y') }}</b><p class="mt-1 text-xs text-slate-400">{{ $slot->remainingSlots() }} spots remaining</p></div>
                            <span class="h-2.5 w-2.5 rounded-full {{ $slot->remainingSlots() > 0 ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                        </div>
                    @empty
                        <div class="rounded-2xl bg-amber-50 p-5 text-sm text-amber-900 sm:col-span-2">No dates are currently available. Please check again later.</div>
                    @endforelse
                </div>
            </section>
        </main>

        <aside class="card h-fit lg:sticky lg:top-24">
            <p class="text-sm text-slate-500">{{ $package->package_type === 'hotel' ? 'Room price per guest' : 'Adventure price per person' }}</p>
            <p class="mt-1 text-4xl font-black text-emerald-950">₱{{ number_format($package->price, 2) }}</p>
            @if ($package->package_type === 'private')
                <p class="mt-2 text-xs leading-5 text-amber-700">Private transportation is selected and charged separately.</p>
            @endif
            <div class="my-6 border-t border-slate-100"></div>
            <h2 class="font-black">Book directly with JoePro</h2>
            <ol class="mt-4 space-y-4 text-sm">
                <li>1. Choose an available date and guest count.</li>
                <li>2. Wait for JoePro to confirm your request.</li>
                <li>3. Complete your secure payment.</li>
            </ol>
            @auth
                @if (auth()->user()->isTourist())
                    <a class="btn btn-primary mt-7 w-full py-3.5" href="{{ route('bookings.create', $package) }}">Book with JoePro →</a>
                @endif
            @else
                <a class="btn btn-primary mt-7 w-full" href="{{ route('login') }}">Login to book</a>
            @endauth
            <p class="mt-3 text-center text-xs text-slate-400">Your booking is final after JoePro confirms it.</p>
        </aside>
    </div>
</div>
@endsection
