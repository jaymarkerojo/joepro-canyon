@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-4xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4"><h1 class="text-3xl font-black sm:text-4xl">Notifications</h1><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-light">Mark all as read</button></form></div>
    <div class="mt-8 space-y-3">@forelse($notifications as $notification)<form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf<button class="w-full text-left"><div class="rounded-2xl border p-4 sm:p-5 {{ $notification->is_read ? 'bg-white border-slate-200' : 'bg-emerald-50 border-emerald-200' }}"><div class="flex flex-wrap justify-between gap-x-4 gap-y-1"><b class="min-w-0 break-words">{{ $notification->title }}</b><span class="text-xs text-slate-500">{{ $notification->created_at->diffForHumans() }}</span></div><p class="mt-1 break-words text-sm text-slate-600">{{ $notification->message }}</p></div></button></form>@empty<div class="card">No notifications.</div>@endforelse</div>
</div>
@endsection
