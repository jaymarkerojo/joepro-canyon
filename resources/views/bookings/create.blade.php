@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('packages.show', $package) }}">← Back to package</a>
    <div class="mt-6 grid gap-7 lg:grid-cols-[1.15fr_.85fr]">
        <section class="card">
            <p class="section-kicker">Book directly with JoePro</p>
            <h1 class="mt-3 text-3xl font-black text-emerald-950">Reserve {{ $package->title }}</h1>
            <p class="mt-2 text-sm text-slate-500">Choose your schedule and group details. Payment follows after JoePro confirms the request.</p>

            @if ($availability->isEmpty())
                <div class="mt-8 rounded-2xl bg-amber-50 p-5 text-amber-900"><b>No dates available right now.</b> Please check again later.</div>
            @else
                <form method="POST" action="{{ route('bookings.store') }}" class="mt-8 space-y-6" data-booking-calculator data-price="{{ $package->price }}">
                    @csrf
                    <input type="hidden" name="package_id" value="{{ $package->id }}">

                    @include('bookings._date-calendar', ['availability' => $availability, 'availabilityUrl' => url('/api/packages/'.$package->id.'/availability')])

                    <label class="block text-sm font-bold">{{ $package->package_type === 'hotel' ? 'Check-in time' : 'Canyoneering time' }}<select class="input mt-2" name="booking_time" required>@foreach(['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00'] as $time)<option value="{{ $time }}" @selected(old('booking_time', '07:00') === $time)>{{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i A') }}</option>@endforeach</select><span class="mt-1 block text-xs font-normal text-slate-500">Available from 7:00 AM to 4:00 PM.</span></label>

                    <label class="block text-sm font-bold">Number of guests
                        <input class="input mt-2" data-guest-count type="number" name="num_guests" min="1" max="15" value="{{ old('num_guests', 1) }}" required>
                        <span class="mt-1 hidden text-xs font-semibold text-rose-600" data-guest-limit-warning>JoePro accepts a maximum of 15 guests per booking.</span>
                    </label>

                    @if ($package->package_type === 'private')
                        <div class="rounded-2xl bg-emerald-50 p-5">
                            <h2 class="font-black text-emerald-950">Private transportation</h2>
                            <p class="mt-1 text-xs text-emerald-800/70">This fee is added once per booking.</p>
                            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                                <label class="text-sm font-bold">Vehicle
                                    <select class="input mt-2" name="transport_vehicle" data-transport-vehicle required>
                                        <option value="">Choose a vehicle</option>
                                        @foreach ($package->transport_options as $transport)
                                            <option value="{{ $transport['vehicle'] }}" data-roundtrip="{{ $transport['roundtrip'] }}" data-dropoff="{{ $transport['dropoff'] }}">{{ $transport['vehicle'] }} — {{ $transport['capacity'] }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="text-sm font-bold">Trip type
                                    <select class="input mt-2" name="transport_trip" data-transport-trip required>
                                        <option value="roundtrip">Roundtrip</option>
                                        <option value="dropoff">Drop-off only</option>
                                    </select>
                                </label>
                            </div>
                        </div>
                    @endif

                    <fieldset><legend class="text-sm font-bold">Special requests <span class="font-normal text-slate-400">(optional)</span></legend><p class="mt-1 text-xs text-slate-500">Select all that apply to your group.</p><div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach(['vegetarian_meal' => 'Vegetarian meal','medical_condition' => 'Medical condition','senior_guest' => 'Senior guest','child_guest' => 'Child guest','pickup_assistance' => 'Pick-up assistance','photo_assistance' => 'Photo and video assistance'] as $value => $label)<label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition hover:border-emerald-500 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50"><input class="h-4 w-4 accent-emerald-700" type="checkbox" name="special_requests[]" value="{{ $value }}" @checked(in_array($value, old('special_requests', [])))><span>{{ $label }}</span></label>@endforeach</div><textarea class="input mt-3" name="special_request_details" rows="3" maxlength="160" placeholder="Additional special-request details (optional)">{{ old('special_request_details') }}</textarea></fieldset>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950"><b>Important disclaimer:</b> Canyoneering involves physical activity, slippery terrain, and water hazards. Guests must follow the JoePro guide’s safety instructions and disclose any relevant medical condition before joining.</div>
                    <button class="btn btn-primary w-full py-3.5">Confirm booking request →</button>
                </form>
            @endif
        </section>

        <aside class="card h-fit lg:sticky lg:top-24">
            <h2 class="text-xl font-black text-emerald-950">Booking summary</h2>
            <div class="mt-5 space-y-3 text-sm">
                <div class="flex justify-between gap-3"><span class="text-slate-500">JoePro package</span><b>{{ $package->title }}</b></div>
                <div class="flex justify-between"><span class="text-slate-500">Price per {{ $package->package_type === 'hotel' ? 'guest' : 'person' }}</span><b>₱{{ number_format($package->price, 2) }}</b></div>
                @if ($package->package_type === 'private')
                    <div class="flex justify-between"><span class="text-slate-500">Transportation</span><b data-transport-total>Choose an option</b></div>
                @endif
            </div>
            <div class="mt-6 border-t border-dashed border-slate-200 pt-5">
                <div class="flex items-end justify-between gap-3"><span class="font-bold text-slate-600">Estimated total</span><strong class="text-3xl font-black text-emerald-800" data-booking-total>₱{{ number_format($package->price, 2) }}</strong></div>
                <p class="mt-2 text-xs text-slate-400">Adventure cost plus selected private transportation.</p>
            </div>
        </aside>
    </div>
</div>
@endsection
