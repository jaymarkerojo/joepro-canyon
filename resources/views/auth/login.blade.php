@extends('layouts.app')

@section('content')
<section class="mx-auto grid min-h-[720px] max-w-7xl items-stretch px-4 py-10 lg:grid-cols-2">
    <div class="relative hidden overflow-hidden rounded-l-[2rem] lg:block" data-reveal>
        <img src="{{ asset('images/joepro-canyoneering-hero.png') }}" alt="Canyoneers exploring a waterfall" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-emerald-950 via-emerald-950/35 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0 p-10 text-white"><p class="section-kicker !text-emerald-300">Your next story starts here</p><h2 class="mt-4 text-4xl font-black leading-tight">Back to the canyon,<br>without the booking hassle.</h2><p class="mt-4 max-w-md text-emerald-50/70">Manage reservations, payments and trip updates in one secure place.</p></div>
    </div>
    <div class="flex items-center rounded-[2rem] bg-white p-6 shadow-2xl shadow-emerald-950/10 ring-1 ring-slate-200/70 lg:rounded-l-none lg:p-14" data-reveal data-reveal-delay="100">
        <div class="mx-auto w-full max-w-md">
            <p class="section-kicker">Welcome back</p><h1 class="mt-3 text-4xl font-black tracking-tight text-emerald-950">Sign in to JoePro</h1><p class="mt-3 text-slate-500">Continue planning your next Badian adventure.</p>
            <form method="POST" action="{{ route('login.store') }}" class="mt-9 space-y-5">@csrf
                <div><label class="mb-2 block text-sm font-bold" for="email">Email address</label><input id="email" class="input" type="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required></div>
                <div><div class="mb-2 flex justify-between"><label class="text-sm font-bold" for="password">Password</label><a class="text-sm font-semibold text-emerald-700 hover:text-emerald-900" href="{{ route('password.request') }}">Forgot password?</a></div><input id="password" class="input" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required></div>
                <label class="flex items-center gap-2 text-sm text-slate-600"><input class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" type="checkbox" name="remember"> Keep me signed in</label>
                <button class="btn btn-primary w-full py-3.5">Sign in <span>→</span></button>
            </form>
            <p class="mt-7 text-center text-sm text-slate-500">New to JoePro? <a class="font-bold text-emerald-700 hover:text-emerald-900" href="{{ route('register') }}">Create an account</a></p>
        </div>
    </div>
</section>
@endsection
