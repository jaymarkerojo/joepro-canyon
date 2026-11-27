@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10">
    <p class="section-kicker">Operator settings</p>
    <h1 class="mt-3 text-4xl font-black text-emerald-950">Payment QR and bank details</h1>
    <p class="mt-3 text-slate-500">Upload JoePro’s official QR and account details. Tourists will see these when they choose direct bank or e-wallet transfer.</p>

    <form class="card mt-8 space-y-5" method="POST" action="{{ route('operator.payments.settings.update') }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @if($settings?->qr_image)
            <div class="mx-auto max-w-sm rounded-3xl bg-white p-4 ring-1 ring-slate-200">
                <img class="mx-auto w-full rounded-2xl object-contain" src="{{ asset('storage/'.$settings->qr_image) }}" alt="Current JoePro payment QR">
            </div>
        @endif

        <label class="block text-sm font-bold">QR image
            <input class="input mt-2" type="file" name="qr_image" accept="image/jpeg,image/png,image/webp">
            <span class="mt-2 block text-xs font-normal text-slate-500">Use the official bank, GCash or QR Ph image. Maximum 5 MB.</span>
        </label>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-bold">Bank or e-wallet name<input class="input mt-2" name="bank_name" value="{{ old('bank_name', $settings?->bank_name) }}" placeholder="Example: GCash or BDO"></label>
            <label class="text-sm font-bold">Account name<input class="input mt-2" name="account_name" value="{{ old('account_name', $settings?->account_name) }}" placeholder="Official account holder"></label>
        </div>
        <label class="block text-sm font-bold">Account number<input class="input mt-2" name="account_number" value="{{ old('account_number', $settings?->account_number) }}" placeholder="Account or mobile number"></label>

        <button class="btn btn-primary">Save payment details</button>
    </form>
</div>
@endsection
