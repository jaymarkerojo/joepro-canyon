@extends('layouts.app')

@section('content')
<section class="relative overflow-hidden bg-emerald-950 py-20 text-white">
    <div class="hero-grid absolute inset-0"></div><div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-emerald-400/15 blur-3xl"></div>
    <div class="relative mx-auto max-w-7xl px-4 text-center" data-reveal>
        <p class="section-kicker !text-emerald-300">Explore Badian</p>
        <h1 class="mt-4 text-4xl font-black tracking-tight sm:text-6xl">Choose your JoePro package.</h1>
        <p class="mx-auto mt-5 max-w-2xl text-emerald-50/70">Compare JoePro’s Standard and Private canyoneering experiences, prices, inclusions, and available dates.</p>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-16">
    <div class="mb-8" data-reveal><h2 class="text-2xl font-black text-emerald-950">Official JoePro packages</h2><p class="mt-1 text-sm text-slate-500">Book directly with JoePro Canyoneering Adventures</p></div>
    <div class="grid gap-7 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($packages as $index => $package)
            <article class="group overflow-hidden rounded-3xl bg-white shadow-xl shadow-emerald-950/[.06] ring-1 ring-slate-200/80 transition duration-500 hover:-translate-y-2 hover:shadow-2xl hover:shadow-emerald-950/10" data-reveal data-reveal-delay="{{ ($index % 3) * 100 }}">
                <div class="relative h-60 overflow-hidden bg-gradient-to-br from-emerald-800 to-teal-950">
                    @if($package->image)<img src="{{ asset($package->image) }}" alt="{{ $package->title }}" class="h-full w-full object-cover transition duration-700 group-hover:scale-110">@else<div class="absolute inset-0 grid place-items-center"><svg class="h-24 w-24 text-white/20" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m3 19 6-10 4 6 3-5 5 9H3Z"/></svg></div>@endif
                    <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/70 via-transparent to-transparent"></div>
                    @if($package->package_type !== 'hotel')<span class="absolute left-4 top-4 rounded-full bg-white/90 px-3 py-1 text-xs font-black capitalize text-emerald-900 backdrop-blur">{{ $package->difficulty }}</span>@endif
                    <span class="absolute bottom-4 left-4 flex items-center gap-1.5 text-sm font-semibold text-white"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2"/></svg>{{ $package->location }}</span>
                </div>
                <div class="p-6">
                    <h2 class="text-xl font-black text-emerald-950">{{ $package->title }}</h2>
                    <div class="mt-3 flex gap-4 text-xs font-semibold text-slate-500"><span>{{ $package->duration_hours }} hours</span><span>Up to {{ $package->max_guests }} guests</span></div>
                    <p class="mt-4 line-clamp-3 text-sm leading-6 text-slate-600">{{ $package->description }}</p>
                    <div class="mt-6 flex items-end justify-between gap-4"><div><p class="text-xs text-slate-400">From</p><strong class="text-2xl font-black text-emerald-900">₱{{ number_format($package->price, 2) }}</strong><span class="text-xs text-slate-400"> / {{ $package->package_type === 'hotel' ? 'guest' : 'person' }}</span></div><a class="grid h-11 w-11 place-items-center rounded-full bg-emerald-900 font-bold text-white transition duration-300 group-hover:translate-x-1 group-hover:bg-emerald-700" href="{{ route('packages.show', $package) }}" aria-label="View {{ $package->title }}">→</a></div>
                </div>
            </article>
        @empty
            <div class="card py-16 text-center md:col-span-2 lg:col-span-3"><div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-50 text-emerald-700"><svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg></div><h2 class="mt-4 text-xl font-bold">No adventures found</h2><p class="mt-2 text-sm text-slate-500">Try another package name or location.</p></div>
        @endforelse
    </div>
    <div class="mt-10">{{ $packages->links() }}</div>
</section>
@endsection
