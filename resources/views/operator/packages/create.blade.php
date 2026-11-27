@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('operator.packages.index') }}">← Back to packages</a>
    <div class="mt-5"><p class="section-kicker">Package management</p><h1 class="mt-2 text-4xl font-black tracking-tight text-emerald-950">Add a JoePro package</h1><p class="mt-2 text-slate-500">Complete the information tourists need before booking.</p></div>
    <form class="mt-8" method="POST" action="{{ route('operator.packages.store') }}" enctype="multipart/form-data">
        @csrf
        @include('operator.packages._form')
    </form>
</div>
@endsection
