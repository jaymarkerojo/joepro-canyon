@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('bookings.show', $booking) }}">← Back to booking</a>
    <section class="card mt-6">
        <p class="section-kicker">Booking {{ $booking->booking_ref }}</p>
        <h1 class="mt-3 text-3xl font-black text-slate-900">Edit booking</h1>
        <p class="mt-2 text-sm text-slate-500">Update the schedule, time, guest count, or special requests before payment.</p>

        <form method="POST" action="{{ route('bookings.update', $booking) }}" class="mt-8 space-y-5" data-booking-calculator data-price="{{ $booking->package->price }}">
            @csrf
            @method('PUT')
            @include('bookings._date-calendar', ['availability' => $availability, 'selectedDate' => $booking->booking_date->toDateString(), 'booking' => $booking, 'availabilityUrl' => url('/api/packages/'.$booking->package_id.'/availability')])
            <label class="block text-sm font-bold">Canyoneering time<select class="input mt-2" name="booking_time" required>@foreach(['07:00','08:00','09:00','10:00','11:00','12:00','13:00','14:00','15:00','16:00'] as $time)<option value="{{ $time }}" @selected(old('booking_time', substr((string) $booking->booking_time, 0, 5)) === $time)>{{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('g:i A') }}</option>@endforeach</select></label>
            <label class="block text-sm font-bold">Number of guests<input class="input mt-2" data-guest-count type="number" name="num_guests" min="1" max="15" value="{{ old('num_guests', $booking->num_guests) }}" required><span class="mt-1 hidden text-xs font-semibold text-rose-600" data-guest-limit-warning>JoePro accepts a maximum of 15 guests per booking.</span></label>

            @if($booking->package->package_type === 'private')
                <div class="rounded-2xl bg-emerald-50 p-5">
                    <h2 class="font-black">Private transportation</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="text-sm font-bold">Vehicle<select class="input mt-2" name="transport_vehicle" data-transport-vehicle required><option value="">Choose a vehicle</option>@foreach($booking->package->transport_options as $transport)<option value="{{ $transport['vehicle'] }}" data-roundtrip="{{ $transport['roundtrip'] }}" data-dropoff="{{ $transport['dropoff'] }}" @selected(old('transport_vehicle', $booking->transport_vehicle) === $transport['vehicle'])>{{ $transport['vehicle'] }} — {{ $transport['capacity'] }}</option>@endforeach</select></label>
                        <label class="text-sm font-bold">Trip type<select class="input mt-2" name="transport_trip" data-transport-trip required><option value="roundtrip" @selected(old('transport_trip', $booking->transport_trip) === 'roundtrip')>Roundtrip</option><option value="dropoff" @selected(old('transport_trip', $booking->transport_trip) === 'dropoff')>Drop-off only</option></select></label>
                    </div>
                </div>
            @endif

            <fieldset><legend class="text-sm font-bold">Special requests <span class="font-normal text-slate-400">(optional)</span></legend><p class="mt-1 text-xs text-slate-500">Select all that apply to your group.</p><div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach(['vegetarian_meal' => 'Vegetarian meal','medical_condition' => 'Medical condition','senior_guest' => 'Senior guest','child_guest' => 'Child guest','pickup_assistance' => 'Pick-up assistance','photo_assistance' => 'Photo and video assistance'] as $value => $label)<label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 text-sm transition hover:border-emerald-500 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50"><input class="h-4 w-4 accent-emerald-700" type="checkbox" name="special_requests[]" value="{{ $value }}"><span>{{ $label }}</span></label>@endforeach</div><textarea class="input mt-3" name="special_request_details" rows="3" maxlength="160" placeholder="Additional special-request details (optional)">{{ old('special_request_details', $booking->notes) }}</textarea></fieldset>
            <div class="flex flex-wrap gap-3"><button class="btn btn-primary" type="submit">Save booking changes</button><a class="btn btn-light" href="{{ route('bookings.show', $booking) }}">Keep current details</a></div>
        </form>
    </section>
</div>
@endsection
