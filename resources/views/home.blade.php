@extends('layouts.app')

@section('content')
<section class="relative isolate min-h-[760px] overflow-hidden bg-emerald-950 text-white">
    <img src="{{ asset('images/joepro-canyoneering-hero.png') }}" alt="Guided canyoneering adventure through a tropical canyon" class="absolute inset-0 h-full w-full object-cover object-center">
    <div class="absolute inset-0 bg-gradient-to-r from-emerald-950 via-emerald-950/80 to-emerald-950/10"></div>
    <div class="hero-grid absolute inset-0"></div>
    <div class="absolute -left-32 top-20 h-96 w-96 rounded-full bg-emerald-400/20 blur-3xl"></div>

    <div class="relative mx-auto grid min-h-[760px] max-w-7xl items-center gap-12 px-4 py-24 lg:grid-cols-[1.15fr_.85fr]">
        <div class="max-w-3xl" data-reveal>
            <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-4 py-2 text-xs font-bold uppercase tracking-[.2em] text-emerald-100 backdrop-blur">
                <span class="h-2 w-2 rounded-full bg-emerald-300 pulse-soft"></span> Badian, Cebu
            </div>
            <h1 class="text-5xl font-black leading-[.98] tracking-[-.04em] sm:text-6xl lg:text-7xl">Canyoneering with<br><span class="text-emerald-300">JoePro Adventures</span></h1>
            <p class="mt-7 max-w-2xl text-lg leading-8 text-emerald-50/80 sm:text-xl">Choose a Standard or Private package, check available dates, and reserve your Badian canyoneering trip directly with JoePro.</p>
            <div class="mt-9 flex flex-wrap gap-3">
                <a class="btn btn-primary px-6 py-3.5" href="{{ route('packages.index') }}">View packages <span aria-hidden="true">→</span></a>
                @guest<a class="btn border border-white/20 bg-white/10 px-6 py-3.5 text-white hover:bg-white/20" href="{{ route('register') }}">Create an account</a>@endguest
            </div>
            <div class="mt-10 flex flex-wrap gap-x-8 gap-y-3 text-sm text-emerald-50/70">
                <span class="flex items-center gap-2"><svg class="h-4 w-4 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>JoePro-guided adventure</span>
                <span class="flex items-center gap-2"><svg class="h-4 w-4 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>Secure payments</span>
                <span class="flex items-center gap-2"><svg class="h-4 w-4 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg>Instant updates</span>
            </div>
        </div>

        <div class="glass-panel float-slow hidden rounded-[2rem] p-5 lg:block" data-reveal data-reveal-delay="180">
            <div class="rounded-3xl border border-white/15 bg-emerald-950/55 p-6">
                <div class="flex items-center justify-between"><span class="text-sm font-bold text-emerald-100">Your adventure, simplified</span><span class="rounded-full bg-emerald-300/15 px-3 py-1 text-xs text-emerald-200">Live booking</span></div>
                <div class="mt-6 space-y-3">
                    @foreach([['01','Choose a JoePro package','Review prices and inclusions'],['02','Reserve your place','Capacity checked automatically'],['03','Get trip-ready','Payments and updates in one place']] as $step)
                        <div class="flex gap-4 rounded-2xl border border-white/10 bg-white/[.07] p-4"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-emerald-300 font-black text-emerald-950">{{ $step[0] }}</span><div><p class="font-bold">{{ $step[1] }}</p><p class="mt-1 text-sm text-emerald-50/60">{{ $step[2] }}</p></div></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="relative z-10 mx-auto -mt-10 max-w-6xl px-4" data-reveal>
    <div class="grid overflow-hidden rounded-3xl bg-white shadow-2xl shadow-emerald-950/10 ring-1 ring-emerald-900/10 sm:grid-cols-3">
        <div class="p-6 text-center sm:border-r sm:border-slate-100"><p class="text-xl font-black text-emerald-800">Badian, Cebu</p><p class="mt-1 text-sm text-slate-500">official JoePro adventures</p></div>
        <div class="border-y border-slate-100 p-6 text-center sm:border-x-0 sm:border-y-0 sm:border-r"><p class="text-xl font-black text-emerald-800">Standard & Private</p><p class="mt-1 text-sm text-slate-500">packages for different groups</p></div>
        <div class="p-6 text-center"><p class="text-xl font-black text-emerald-800">PayMongo checkout</p><p class="mt-1 text-sm text-slate-500">secure online payment</p></div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-28">
    <div class="mx-auto max-w-2xl text-center" data-reveal><p class="section-kicker">Why JoePro</p><h2 class="mt-4 text-4xl font-black tracking-tight text-emerald-950 sm:text-5xl">Less arranging. More adventuring.</h2><p class="mt-5 leading-7 text-slate-600">Everything you need to plan your canyon day, without scattered messages or uncertain schedules.</p></div>
    <div class="mt-14 grid gap-6 md:grid-cols-3">
        @foreach([
            ['calendar','Schedules you can trust','See available dates and remaining spaces before you commit.'],
            ['shield','Secure online payments','Choose an available payment method on PayMongo’s secure checkout page.'],
            ['bell','Updates that find you','Track approvals, payment status and operator reminders in one place.']
        ] as $index => $feature)
            <article class="card group relative overflow-hidden p-8" data-reveal data-reveal-delay="{{ $index * 100 }}">
                <div class="absolute -right-8 -top-8 h-28 w-28 rounded-full bg-emerald-100 transition duration-500 group-hover:scale-150"></div>
                <div class="relative grid h-12 w-12 place-items-center rounded-2xl bg-emerald-900 text-white shadow-lg shadow-emerald-900/20">
                    @if($feature[0] === 'calendar')<svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>@endif
                    @if($feature[0] === 'shield')<svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>@endif
                    @if($feature[0] === 'bell')<svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>@endif
                </div>
                <h3 class="relative mt-6 text-xl font-black text-emerald-950">{{ $feature[1] }}</h3><p class="relative mt-3 leading-7 text-slate-600">{{ $feature[2] }}</p>
            </article>
        @endforeach
    </div>
</section>

@if($featuredPackages->isNotEmpty())
<section class="bg-emerald-950 py-24 text-white">
    <div class="mx-auto max-w-7xl px-4">
        <div class="flex flex-wrap items-end justify-between gap-6" data-reveal><div><p class="section-kicker !text-emerald-300">Official packages</p><h2 class="mt-4 text-4xl font-black tracking-tight sm:text-5xl">Choose your JoePro experience.</h2></div><a class="btn border border-white/20 bg-white/10 text-white hover:bg-white/20" href="{{ route('packages.index') }}">See all packages →</a></div>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
            @foreach($featuredPackages as $index => $package)
                <article class="group overflow-hidden rounded-3xl bg-white text-slate-900 shadow-2xl shadow-black/20" data-reveal data-reveal-delay="{{ $index * 100 }}">
                    <div class="relative h-56 overflow-hidden bg-gradient-to-br from-emerald-700 to-teal-900">
                        @if($package->image)<img src="{{ asset($package->image) }}" alt="{{ $package->title }}" class="h-full w-full object-cover transition duration-700 group-hover:scale-110">@else<div class="absolute inset-0 grid place-items-center"><svg class="h-20 w-20 text-white/30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="m3 19 6-10 4 6 3-5 5 9H3Z"/></svg></div>@endif
                        @if($package->package_type !== 'hotel')<span class="absolute left-4 top-4 rounded-full bg-white/90 px-3 py-1 text-xs font-bold capitalize text-emerald-900 backdrop-blur">{{ $package->difficulty }}</span>@endif
                    </div>
                    <div class="p-6"><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">{{ $package->location }}</p><h3 class="mt-2 text-xl font-black">{{ $package->title }}</h3><p class="mt-3 line-clamp-2 text-sm leading-6 text-slate-500">{{ $package->description }}</p><div class="mt-6 flex items-center justify-between"><div><span class="text-2xl font-black">₱{{ number_format($package->price) }}</span><span class="text-xs text-slate-500"> / {{ $package->package_type === 'hotel' ? 'guest' : 'person' }}</span></div><a class="grid h-11 w-11 place-items-center rounded-full bg-emerald-900 text-white transition duration-300 group-hover:translate-x-1" href="{{ route('packages.show', $package) }}" aria-label="View {{ $package->title }}">→</a></div></div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="mx-auto max-w-7xl px-4 py-24">
    <div class="relative overflow-hidden rounded-[2.25rem] bg-gradient-to-br from-amber-300 via-amber-400 to-orange-400 px-6 py-16 text-center text-emerald-950 shadow-2xl shadow-amber-500/15 sm:px-12" data-reveal>
        <div class="absolute -left-20 -top-20 h-64 w-64 rounded-full border-[40px] border-white/20"></div><div class="absolute -bottom-24 -right-20 h-72 w-72 rounded-full border-[50px] border-emerald-950/10"></div>
        <div class="relative mx-auto max-w-2xl"><p class="text-xs font-black uppercase tracking-[.24em]">The canyon is calling</p><h2 class="mt-4 text-4xl font-black tracking-tight sm:text-5xl">Ready for an unforgettable day?</h2><p class="mt-5 text-emerald-950/70">Choose a package, reserve your schedule and let JoePro keep the details organized.</p><a class="btn btn-secondary mt-8 px-6 py-3.5" href="{{ route('packages.index') }}">Start exploring</a></div>
    </div>
</section>
@endsection
