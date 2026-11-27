@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-12">
    <div class="flex flex-wrap items-end justify-between gap-5" data-reveal>
        <div>
            <p class="section-kicker">Package management</p>
            <h1 class="mt-3 text-4xl font-black tracking-tight text-emerald-950">JoePro packages</h1>
            <p class="mt-2 text-slate-500">Manage the offers, prices, photos and available tour dates shown to tourists.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('operator.packages.create') }}">+ Add package</a>
    </div>

    <div class="mt-7 grid gap-4 sm:grid-cols-3" data-reveal>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200"><p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total packages</p><p class="mt-2 text-2xl font-black text-emerald-950">{{ $packages->total() }}</p></div>
        <div class="rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-100"><p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Available</p><p class="mt-2 text-2xl font-black text-emerald-950">{{ $packages->getCollection()->where('is_available', true)->count() }}</p></div>
        <div class="rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-100"><p class="text-xs font-bold uppercase tracking-wider text-amber-800">Bookings on this page</p><p class="mt-2 text-2xl font-black text-amber-950">{{ $packages->getCollection()->sum('bookings_count') }}</p></div>
    </div>

    <div class="mt-8 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($packages as $package)
            <article class="group overflow-hidden rounded-3xl bg-white shadow-lg shadow-emerald-950/[.05] ring-1 ring-slate-200 transition hover:-translate-y-1 hover:shadow-xl">
                <div class="relative">
                @if ($package->image)
                    <img src="{{ asset($package->image) }}" alt="{{ $package->title }}" class="h-52 w-full object-cover">
                @else
                    <div class="flex h-52 items-center justify-center bg-emerald-50 text-6xl">🏞️</div>
                @endif
                    <span class="absolute right-3 top-3 rounded-full px-3 py-1.5 text-xs font-black shadow-sm {{ $package->is_available ? 'bg-emerald-600 text-white' : 'bg-slate-800 text-white' }}">{{ $package->is_available ? 'Available' : 'Hidden' }}</span>
                </div>
                <div class="p-5">
                    <div class="flex items-start justify-between gap-3">
                        <h2 class="text-lg font-bold">{{ $package->title }}</h2>
                        <p class="whitespace-nowrap text-lg font-black text-emerald-800">₱{{ number_format($package->price, 0) }}</p>
                    </div>
                    <p class="mt-2 text-sm text-slate-500">{{ $package->location }} · {{ $package->duration_hours }} hours · {{ $package->bookings_count }} bookings</p>
                    <div class="mt-5 grid grid-cols-2 gap-2">
                        <a class="btn btn-primary" href="{{ route('operator.packages.edit', $package) }}">Edit details</a>
                        <a class="btn btn-light" href="{{ route('operator.packages.availability', $package) }}">Add available date</a>
                        @if($package->is_available)
                            <a class="btn btn-light" href="{{ route('packages.show', $package) }}">Public view</a>
                        @else
                            <span class="btn cursor-default bg-slate-100 text-slate-500">Hidden from tourists</span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="card md:col-span-2 xl:col-span-3">No packages yet. Add your first adventure package.</div>
        @endforelse
    </div>

    <div class="mt-8">{{ $packages->links() }}</div>
</div>
@endsection
