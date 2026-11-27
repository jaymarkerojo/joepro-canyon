@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12">
    <section class="card">
        <p class="section-kicker">Profile settings</p>
        <h1 class="mt-3 text-3xl font-black text-emerald-950">Account information</h1>
        <p class="mt-2 text-sm text-slate-500">Keep your details current so JoePro can contact you about your booking.</p>

        <form method="POST" action="{{ route('account.update') }}" class="mt-8 space-y-6">
            @csrf
            @method('PUT')
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="text-sm font-bold">First name<input class="input mt-2" name="first_name" value="{{ old('first_name', $user->first_name ?: Str::before($user->full_name, ' ')) }}" required></label>
                <label class="text-sm font-bold">Last name<input class="input mt-2" name="last_name" value="{{ old('last_name', $user->last_name ?: Str::after($user->full_name, ' ')) }}" required></label>
            </div>
            <label class="block text-sm font-bold">Phone number<input class="input mt-2" name="phone" value="{{ old('phone', $user->phone) }}"></label>
            <label class="block text-sm font-bold">Email address<input class="input mt-2" type="email" name="email" value="{{ old('email', $user->email) }}" autocomplete="email" required><span class="mt-2 block text-xs font-normal text-slate-500">Use an email address you can access for booking and password-reset updates.</span></label>
            <div class="rounded-2xl bg-slate-50 p-5">
                <h2 class="font-black">Change password</h2>
                <p class="mt-1 text-xs text-slate-500">Leave these blank to keep your current password.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-3"><input class="input" type="password" name="current_password" placeholder="Current password"><input class="input" type="password" name="password" placeholder="New password"><input class="input" type="password" name="password_confirmation" placeholder="Confirm password"></div>
            </div>
            <button class="btn btn-primary">Save profile</button>
        </form>
    </section>
</div>
@endsection
