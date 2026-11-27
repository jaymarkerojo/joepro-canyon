<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'JoePro' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/joepro-logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<header class="site-header sticky top-0 z-40 backdrop-blur-xl">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:py-4">
        <a href="{{ route('home') }}" class="group flex items-center gap-2.5 text-xl font-black tracking-tight text-emerald-950">
            <img src="{{ asset('images/joepro-logo.png') }}" alt="JoePro logo"
                 class="h-11 w-11 rounded-full object-cover transition duration-300 group-hover:rotate-6 group-hover:scale-105">
            <span>Joe<span class="text-emerald-600">Pro</span></span>
        </a>
        <nav class="flex w-full items-center gap-2 overflow-x-auto pb-1 text-sm sm:w-auto sm:flex-wrap sm:justify-end sm:overflow-visible sm:pb-0" aria-label="Main navigation">
            @auth
                @if(auth()->user()->isOperator())
                    @php
                    $operatorLinks = [
                        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard'],
                        ['route' => 'operator.packages.index', 'match' => 'operator.packages.*', 'label' => 'Packages'],
                        ['route' => 'operator.bookings.index', 'match' => 'operator.bookings.*', 'label' => 'Bookings'],
                        ['route' => 'operator.reports', 'match' => 'operator.reports', 'label' => 'Reports'],
                        ['route' => 'reviews.index', 'match' => 'reviews.*', 'label' => 'Reviews'],
                    ];
                    @endphp
                    <span class="hidden rounded-lg bg-emerald-100 px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-emerald-800 xl:inline-flex">Operator</span>
                    @foreach($operatorLinks as $link)
                        <a class="rounded-xl px-3 py-2.5 text-sm font-bold transition {{ request()->routeIs($link['match']) ? 'bg-emerald-900 text-white shadow-md shadow-emerald-900/15' : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-800' }}" href="{{ route($link['route']) }}">{{ $link['label'] }}</a>
                    @endforeach
                @else
                    <a class="btn btn-light" href="{{ route('dashboard') }}">Dashboard</a>
                    <a class="btn btn-light" href="{{ route('packages.index') }}">Packages</a>
                    <a class="btn btn-light" href="{{ route('reviews.index') }}">Reviews</a>
                @endif
                @php
                    $unreadNotifications = auth()->user()->notifications()->where('is_read', false)->count();
                    $recentNotifications = auth()->user()->notifications()->latest()->limit(5)->get();
                    $profileInitials = collect(preg_split('/\s+/', trim(auth()->user()->full_name)))
                        ->take(2)
                        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <div class="relative" data-dropdown>
                    <button type="button" class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white text-slate-700 ring-1 ring-slate-200 transition hover:bg-slate-50" aria-label="Open notifications" aria-haspopup="true" aria-expanded="false" data-dropdown-toggle data-notification-toggle>
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .53-.21 1.04-.59 1.41L4 17h5m6 0a3 3 0 0 1-6 0h6Z" />
                        </svg>
                        @if ($unreadNotifications > 0)
                            <span class="absolute -right-1.5 -top-1.5 min-w-5 rounded-full bg-rose-600 px-1.5 py-0.5 text-center text-[10px] font-bold leading-4 text-white" data-notification-count>{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
                        @endif
                    </button>

                    <div class="absolute right-0 top-12 z-50 hidden w-[min(24rem,calc(100vw-2rem))] overflow-hidden rounded-2xl bg-white text-left shadow-2xl ring-1 ring-slate-200" data-dropdown-menu>
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <div><h2 class="font-bold">Notifications</h2><p class="text-xs text-slate-500" data-notification-summary>{{ $unreadNotifications }} unread</p></div>
                            @if($unreadNotifications > 0)
                                <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Mark all read</button></form>
                            @endif
                        </div>
                        <div class="max-h-96 overflow-y-auto">
                            @forelse($recentNotifications as $notification)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf
                                    <button class="block w-full border-b border-slate-100 px-4 py-3 text-left transition hover:bg-slate-50 {{ $notification->is_read ? 'bg-white' : 'bg-emerald-50/70' }}">
                                        <span class="flex items-start gap-3">
                                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $notification->is_read ? 'bg-slate-300' : 'bg-emerald-500' }}"></span>
                                            <span class="min-w-0"><span class="block truncate font-semibold">{{ $notification->title }}</span><span class="mt-0.5 block text-xs leading-5 text-slate-600">{{ $notification->message }}</span><span class="mt-1 block text-[11px] text-slate-400">{{ $notification->created_at->diffForHumans() }}</span></span>
                                        </span>
                                    </button>
                                </form>
                            @empty
                                <div class="px-4 py-8 text-center text-sm text-slate-500">You have no notifications yet.</div>
                            @endforelse
                        </div>
                        <a class="block px-4 py-3 text-center text-sm font-semibold text-emerald-700 hover:bg-slate-50" href="{{ route('notifications.index') }}">View all notifications</a>
                    </div>
                </div>
                <div class="relative" data-dropdown>
                    <button type="button" class="grid h-10 w-10 place-items-center rounded-full bg-gradient-to-br from-emerald-600 to-teal-800 text-xs font-black text-white shadow-lg shadow-emerald-900/20 ring-2 ring-white transition duration-300 hover:scale-105 hover:shadow-xl" aria-label="Open profile menu" aria-haspopup="true" aria-expanded="false" title="{{ auth()->user()->full_name }}" data-dropdown-toggle>{{ $profileInitials }}</button>

                    <div class="absolute right-0 top-12 z-50 hidden w-64 overflow-hidden rounded-2xl bg-white text-left shadow-2xl ring-1 ring-slate-200" data-dropdown-menu>
                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="truncate font-bold text-slate-900">{{ auth()->user()->full_name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email }}</p>
                        </div>
                        <a class="block px-4 py-3 font-semibold text-slate-700 transition hover:bg-slate-50" href="{{ route('account.edit') }}">Profile settings</a>
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-3 text-left font-semibold text-rose-700 transition hover:bg-rose-50">Log out</button>
                        </form>
                    </div>
                </div>
            @else
                <a class="btn btn-light" href="{{ route('packages.index') }}">Packages</a>
                <a class="btn btn-light" href="{{ route('login') }}">Login</a>
                <a class="btn btn-primary" href="{{ route('register') }}">Register</a>
            @endauth
        </nav>
    </div>
</header>

@if(session('success'))
    <div data-auto-dismiss class="mx-auto mt-4 max-w-7xl rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="mx-auto mt-4 max-w-7xl rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200">
        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<main class="min-h-screen">
    @yield('content')
</main>

<footer class="mt-20 overflow-hidden bg-emerald-950 text-emerald-50">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 md:grid-cols-3">
        <div>
            <div class="flex items-center gap-3 text-xl font-black">
                <img src="{{ asset('images/joepro-logo.png') }}" alt="JoePro logo" class="h-11 w-11 rounded-full object-cover">
                JoePro Canyoneering Adventures
            </div>
            <p class="mt-4 max-w-sm text-sm leading-6 text-emerald-100/70">A safer, simpler way to discover and book guided canyoneering experiences in Badian, Cebu.</p>
            <a class="mt-4 inline-flex text-sm font-bold text-emerald-100 hover:text-white" href="https://www.facebook.com/thejoeproadventures" target="_blank" rel="noopener noreferrer">Visit our Facebook page →</a>
        </div>
        <div><h2 class="font-bold">Explore</h2><div class="mt-4 flex flex-col gap-2 text-sm text-emerald-100/70"><a class="hover:text-white" href="{{ route('packages.index') }}">Adventure packages</a><a class="hover:text-white" href="{{ route('reviews.index') }}">Guest reviews</a>@guest<a class="hover:text-white" href="{{ route('register') }}">Create an account</a>@endguest</div></div>
        <div><h2 class="font-bold">Built for every adventure</h2><p class="mt-4 text-sm leading-6 text-emerald-100/70">Secure booking, clear schedules, online payments and timely trip updates—all in one place.</p></div>
    </div>
    <div class="border-t border-white/10"><div class="mx-auto max-w-7xl px-4 py-5 text-xs text-emerald-100/55">© {{ date('Y') }} JoePro. Canyoneering booking made better.</div></div>
</footer>

<dialog class="w-[min(28rem,calc(100%_-_2rem))] rounded-3xl bg-white p-0 text-slate-800 shadow-2xl backdrop:bg-emerald-950/60 backdrop:backdrop-blur-sm" data-confirm-dialog>
    <div class="p-6 sm:p-7">
        <div class="grid h-12 w-12 place-items-center rounded-2xl bg-rose-100 text-rose-700">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.7 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.7a2 2 0 0 0-3.4 0Z"/></svg>
        </div>
        <h2 class="mt-5 text-2xl font-black text-emerald-950" data-confirm-title>Confirm action</h2>
        <p class="mt-2 leading-6 text-slate-500" data-confirm-message>Are you sure you want to continue?</p>
        <div class="mt-7 grid grid-cols-2 gap-3">
            <button type="button" class="btn btn-light" data-confirm-cancel>Go back</button>
            <button type="button" class="btn btn-danger" data-confirm-accept>Yes, continue</button>
        </div>
    </div>
</dialog>
</body>
</html>
