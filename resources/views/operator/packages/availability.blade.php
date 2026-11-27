@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-12">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('operator.packages.index') }}">← Back to packages</a>

    <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
        <div><p class="section-kicker">Schedule management</p><h1 class="mt-2 text-3xl font-black text-slate-900 sm:text-4xl">Available dates</h1><p class="mt-2 text-slate-500">{{ $package->title }}</p></div>
        <span class="rounded-full bg-emerald-50 px-4 py-2 text-sm font-bold text-emerald-700">Open or block any date</span>
    </div>

    <section class="card mt-8">
        <div class="flex items-start gap-3">
            <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg></div>
            <div><h2 class="text-lg font-black text-slate-900">Manage a booking date</h2><p class="mt-1 text-sm text-slate-500">Every date from today through next year starts open. Use this to block a date or adjust its capacity.</p></div>
        </div>
        <form class="mt-6 grid gap-4 sm:grid-cols-[1fr_1fr_1fr_auto] sm:items-end" method="POST" action="{{ route('operator.packages.availability.store', $package) }}">
            @csrf
            <label><span class="mb-2 block text-sm font-bold text-slate-700">Tour date</span><input class="input" type="date" name="available_date" value="{{ old('available_date') }}" min="{{ today()->format('Y-m-d') }}" required></label>
            <label><span class="mb-2 block text-sm font-bold text-slate-700">Available guest slots</span><input class="input" type="number" name="slots_total" value="{{ old('slots_total', $package->max_guests) }}" min="1" max="1000" required></label>
            <label><span class="mb-2 block text-sm font-bold text-slate-700">Date status</span><select class="input" name="is_blocked"><option value="0" @selected(old('is_blocked') === '0')>Open for booking</option><option value="1" @selected(old('is_blocked') === '1')>Block this date</option></select></label>
            <button class="btn btn-primary h-[46px] whitespace-nowrap" type="submit">Save date</button>
        </form>
    </section>

    <section class="mt-8">
        <div class="flex items-center justify-between gap-4"><h2 class="text-xl font-black text-slate-900">Changed dates</h2><span class="text-sm text-slate-500">{{ $availability->count() }} adjusted</span></div>
        <div class="mt-4 space-y-3">
            @forelse($availability as $slot)
                <div class="card flex flex-wrap items-center justify-between gap-4 !p-5">
                    <div class="flex items-center gap-4">
                        <div class="min-w-16 rounded-xl bg-slate-900 px-3 py-2 text-center text-white"><span class="block text-xs font-bold uppercase text-slate-300">{{ $slot->available_date->format('M') }}</span><span class="block text-xl font-black">{{ $slot->available_date->format('d') }}</span></div>
                        <div><div class="font-black text-slate-900">{{ $slot->available_date->format('l, F d, Y') }}</div><div class="mt-1 text-sm text-slate-500">{{ $slot->slots_booked }} booked · {{ $slot->remainingSlots() }} slots remaining · <b class="{{ $slot->is_blocked ? 'text-rose-600' : 'text-emerald-700' }}">{{ $slot->is_blocked ? 'Blocked' : 'Open' }}</b></div></div>
                    </div>
                    @if ($slot->slots_booked === 0)
                        <form method="POST" action="{{ route('operator.packages.availability.destroy', [$package, $slot]) }}" data-confirm-title="Remove custom date setting?" data-confirm="The standard booking schedule will restore this date when the experience is opened again." data-confirm-action="Remove setting">@csrf @method('DELETE')<button type="submit" class="btn btn-light">Remove setting</button></form>
                    @else
                        <span class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500">Protected because guests are booked</span>
                    @endif
                </div>
            @empty
                <div class="card py-12 text-center"><h3 class="font-black text-slate-900">All dates are using the standard schedule</h3><p class="mt-2 text-sm text-slate-500">Tourists can book any date from today through next year.</p></div>
            @endforelse
        </div>
    </section>
</div>
@endsection
