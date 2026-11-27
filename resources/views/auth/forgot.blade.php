@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-md px-4 py-16">
    <div class="card">
        <h1 class="text-3xl font-black">Reset password</h1>
        <p class="mt-2 text-sm text-slate-500">Enter your email to receive a reset link.</p>
        <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-4">
            @csrf
            <input class="input" type="email" name="email" placeholder="Email" required>
            <button class="btn btn-primary w-full">Send reset link</button>
        </form>
        @if(session('local_reset_url'))
            <div class="mt-5 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200">
                <p class="text-xs font-black uppercase tracking-wider text-amber-800">Local testing link</p>
                <a class="mt-2 block break-all text-sm font-bold text-emerald-700 underline" href="{{ session('local_reset_url') }}">Open password reset form</a>
                <p class="mt-2 text-xs text-amber-700">Shown only in local development while email is written to the log.</p>
            </div>
        @endif
    </div>
</div>
@endsection
