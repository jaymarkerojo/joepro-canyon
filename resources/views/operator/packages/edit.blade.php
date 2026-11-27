@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12">
    <a class="text-sm font-bold text-emerald-700" href="{{ route('operator.packages.index') }}">← Back to packages</a>
    <div class="mt-5 flex flex-wrap items-end justify-between gap-4"><div><p class="section-kicker">Package management</p><h1 class="mt-2 text-4xl font-black tracking-tight text-emerald-950">Update package</h1><p class="mt-2 text-slate-500">Changes will appear on the public package page.</p></div><a class="btn btn-light" href="{{ route('packages.show', $package) }}">View public page →</a></div>
    <form class="mt-8" method="POST" action="{{ route('operator.packages.update', $package) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('operator.packages._form')
    </form>
</div>
@endsection
