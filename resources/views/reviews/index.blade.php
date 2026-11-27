@extends('layouts.app')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-4xl font-black">Reviews</h1>
    <div class="mt-8 space-y-5">
        @forelse($reviews as $review)
            <article class="card">
                <div class="flex items-start justify-between gap-4"><div><h2 class="font-bold">{{ $review->package->title }}</h2><p class="text-sm text-slate-500">by {{ $review->tourist->full_name }}</p></div><div class="text-amber-500">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5-$review->rating) }}</div></div>
                <p class="mt-4 text-slate-700">{{ $review->comment }}</p>
                @foreach($review->replies as $reply)<div class="mt-4 rounded-xl bg-slate-50 p-4 text-sm"><b>Operator:</b> {{ $reply->reply }}</div>@endforeach
                @if(auth()->user()?->isOperator() && $review->package->operator_id === auth()->id())
                    <form method="POST" action="{{ route('reviews.reply', $review) }}" class="mt-5 flex flex-col gap-2 sm:flex-row">@csrf<input class="input" name="reply" maxlength="2000" placeholder="Reply to this review" required><button class="btn btn-secondary whitespace-nowrap">Post reply</button></form>
                @endif
            </article>
        @empty <div class="card">No reviews yet.</div> @endforelse
    </div>
</div>
@endsection
