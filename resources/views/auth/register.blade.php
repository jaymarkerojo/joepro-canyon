@extends('layouts.app')

@section('content')
<section class="mx-auto grid min-h-[780px] max-w-7xl items-stretch px-4 py-10 lg:grid-cols-2">
    <div class="relative hidden overflow-hidden rounded-l-[2rem] lg:block" data-reveal>
        <img src="{{ asset('images/joepro-canyoneering-hero.png') }}" alt="Tropical canyon adventure in Badian" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950 via-emerald-950/30 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 p-10 text-white"><p class="section-kicker !text-emerald-300">Join the adventure</p><h2 class="mt-4 text-4xl font-black leading-tight">One account.<br>Every canyon detail.</h2><div class="mt-6 space-y-3 text-sm text-emerald-50/75"><p>✓ Browse real package schedules</p><p>✓ Track bookings and payments</p><p>✓ Receive important trip updates</p></div></div>
    </div>
    <div class="flex items-center rounded-[2rem] bg-white p-6 shadow-2xl shadow-emerald-950/10 ring-1 ring-slate-200/70 lg:rounded-l-none lg:p-14" data-reveal data-reveal-delay="100">
        <div class="mx-auto w-full max-w-md">
            <p class="section-kicker">Start exploring</p><h1 class="mt-3 text-4xl font-black tracking-tight text-emerald-950">Create your account</h1><p class="mt-3 text-slate-500">It only takes a minute to get adventure-ready.</p>
            <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-4">@csrf
                <div class="grid gap-4 sm:grid-cols-2"><div><label class="mb-2 block text-sm font-bold" for="first_name">First name</label><input id="first_name" class="input" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" required></div><div><label class="mb-2 block text-sm font-bold" for="last_name">Last name</label><input id="last_name" class="input" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" required></div></div>
                <div><label class="mb-2 block text-sm font-bold" for="email">Email address</label><input id="email" class="input" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required></div>
                <div><label class="mb-2 block text-sm font-bold" for="phone">Phone number <span class="font-normal text-slate-400">(optional)</span></label><input id="phone" class="input" name="phone" value="{{ old('phone') }}" placeholder="09xx xxx xxxx" autocomplete="tel"></div>
                <div class="grid gap-4 sm:grid-cols-2"><div><label class="mb-2 block text-sm font-bold" for="password">Password</label><input id="password" class="input" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" required></div><div><label class="mb-2 block text-sm font-bold" for="password_confirmation">Confirm</label><input id="password_confirmation" class="input" type="password" name="password_confirmation" placeholder="Repeat password" autocomplete="new-password" required></div></div>
                <button class="btn btn-primary w-full py-3.5">Create tourist account <span>→</span></button>
            </form>
            <p class="mt-6 text-center text-sm text-slate-500">Already registered? <a class="font-bold text-emerald-700 hover:text-emerald-900" href="{{ route('login') }}">Sign in</a></p>
        </div>
    </div>
</section>
@endsection
