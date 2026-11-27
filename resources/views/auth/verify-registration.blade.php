@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-md px-4 py-16"><div class="card">
    <p class="section-kicker">Email confirmation</p><h1 class="mt-3 text-3xl font-black">Enter your code</h1>
    <p class="mt-3 text-sm text-slate-500">We sent a six-digit code to <strong>{{ $email }}</strong>. It expires in 10 minutes.</p>
    @if(session('local_registration_code'))
        <div class="mt-5 rounded-2xl bg-amber-50 p-4 text-center ring-1 ring-amber-200">
            <p class="text-xs font-black uppercase tracking-wider text-amber-800">Local testing code</p>
            <p class="mt-2 font-mono text-3xl font-black tracking-[.35em] text-amber-950">{{ session('local_registration_code') }}</p>
            <p class="mt-2 text-xs text-amber-700">Shown only because this local installation uses the log mailer. It is never shown in production.</p>
        </div>
    @endif
    <form class="mt-7 space-y-4" method="POST" action="{{ route('register.verify.store') }}">@csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <label class="block text-sm font-bold">Confirmation code<input class="input mt-2 text-center text-2xl tracking-[.4em]" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" autocomplete="one-time-code" required autofocus></label>
        <button class="btn btn-primary w-full">Confirm email and create account</button>
    </form>
    <p class="mt-5 text-xs leading-5 text-slate-400">If the code expires, return to registration and submit the form again to receive a new one.</p>
</div></div>
@endsection
