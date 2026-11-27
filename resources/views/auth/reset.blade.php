@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-md px-4 py-16">
    <div class="card">
        <h1 class="text-3xl font-black">Choose a new password</h1>
        <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input class="input" type="email" name="email" value="{{ $email }}" required>
            <input class="input" type="password" name="password" placeholder="New password" required>
            <input class="input" type="password" name="password_confirmation" placeholder="Confirm password" required>
            <button class="btn btn-primary w-full">Update password</button>
        </form>
    </div>
</div>
@endsection
