<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>@yield('title', config('app.name'))</title>

    {{-- Link previews (Discord, WhatsApp, social media). Pages can set @section('description'). --}}
    @php
        $metaDescription = trim($__env->yieldContent('description')) ?: 'Pantau rank, bandingkan performa, dan lihat detail match League of Legends untuk satu grup teman: leaderboard, grafik LP, duo, dan banyak lagi.';
        $metaTitle = trim($__env->yieldContent('title')) ?: config('app.name');
        // Pages that have a picture of their own (player, match) set @section('image'); the rest use the site picture.
        $metaImage = trim($__env->yieldContent('image')) ?: asset('og-image.png');
    @endphp
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="theme-color" content="#020617">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $metaImage }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $metaTitle }}">
    <meta name="twitter:image" content="{{ $metaImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('icon-192.png') }}" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Achylstic">

    {{-- Must be registered before the first paint: marks a page that arrived with a page transition. --}}
    <script>addEventListener('pagereveal', (e) => e.viewTransition && document.documentElement.classList.add('arrived'));</script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <div id="page-beam" aria-hidden="true"></div>
    <header class="site-header sticky top-0 z-10 border-b border-slate-800 bg-slate-900/80 backdrop-blur">
        <div class="mx-auto flex @yield('width', 'max-w-6xl') flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold tracking-tight text-white">
                <img src="{{ asset('icon-192.png') }}" alt="" width="32" height="32" class="size-8 rounded-lg">
                {{ config('app.name') }}
            </a>

            {{-- Wide screens: the menu in the header. Phones use the bar at the bottom of the page. --}}
            <nav class="hidden flex-wrap items-center gap-1 text-sm sm:flex" aria-label="Navigasi utama">
                @foreach ([
                    ['leaderboard', 'Leaderboard', '🏆', '#38bdf8', ['leaderboard']],
                    ['live', 'Live', '🔴', '#fb7185', ['live']],
                    ['matches.index', 'Matches', '⚔️', '#a78bfa', ['matches.index']],
                    ['learn', 'Belajar', '📚', '#38bdf8', ['learn', 'learn.*', 'champions']],
                    ['fun', 'Seru', '🎲', '#f472b6', ['fun', 'fun.*']],
                ] as [$route, $label, $icon, $color, $active])
                    <a href="{{ route($route) }}" style="--fx:{{ $color }}"
                       @if (request()->routeIs(...$active)) aria-current="page" @endif
                       @class([
                           'nav-fx inline-flex items-center rounded-lg px-2 py-1.5 font-medium sm:px-3',
                           'text-white' => request()->routeIs(...$active),
                           'text-slate-400 hover:text-white' => ! request()->routeIs(...$active),
                       ])>
                        <span class="nav-fx-icon" aria-hidden="true">{{ $icon }}</span>
                        @if ($route === 'live') <span class="mr-1.5 size-1.5 rounded-full bg-rose-400" aria-hidden="true"></span> @endif
                        {{ $label }}
                    </a>
                @endforeach

                {{-- The less used pages, in two groups --}}
                @php
                    $inOthers = request()->routeIs('draft', 'builds', 'builds.show', 'compare', 'duos', 'regions', 'regions.*', 'ranking', 'members.*');
                    $otherGroups = [
                        'Alat' => [['draft', 'Tim Building', '🧩'], ['builds', 'Build', '🛠️'], ['compare', 'Compare', '📊'], ['duos', 'Synergy', '💞']],
                        'Komunitas' => [['members.index', 'Anggota', '👥'], ['regions', 'Wilayah', '🗺️'], ['ranking', 'Peringkat', '🏆']],
                    ];
                @endphp
                <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                    <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true" style="--fx:#94a3b8"
                            @class([
                                'nav-fx inline-flex items-center rounded-lg px-2 py-1.5 font-medium sm:px-3',
                                'text-white' => $inOthers,
                                'text-slate-400 hover:text-white' => ! $inOthers,
                            ])>
                        <span class="nav-fx-icon" aria-hidden="true">☰</span>
                        Lainnya
                        <span class="ml-1 text-[10px]" aria-hidden="true">▾</span>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                         class="absolute right-0 top-full z-20 mt-1 w-48 rounded-xl border border-slate-700 bg-slate-900 p-1.5 shadow-xl shadow-black/40">
                        @foreach ($otherGroups as $title => $links)
                            <p class="px-3 pb-0.5 pt-1.5 text-[10.5px] font-bold uppercase tracking-widest text-slate-500">{{ $title }}</p>
                            @foreach ($links as [$route, $label, $icon])
                                <a href="{{ route($route) }}" @if (request()->routeIs($route, $route.'.*')) aria-current="page" @endif
                                   @class([
                                       'flex items-center gap-2 rounded-lg px-3 py-2 font-medium',
                                       'bg-slate-800 text-white' => request()->routeIs($route, $route.'.*'),
                                       'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs($route, $route.'.*'),
                                   ])>
                                    <span aria-hidden="true">{{ $icon }}</span> {{ $label }}
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <span class="mx-1 h-5 w-px bg-slate-800" aria-hidden="true"></span>

                @auth('member')
                    <a href="{{ route('member.wallet') }}" aria-label="Dompet Poro Coin"
                       @class([
                           'inline-flex items-center gap-1.5 rounded-full border border-amber-700/50 bg-amber-950/60 px-3 py-1.5 font-bold text-amber-300 hover:bg-amber-900/60',
                           'border-amber-400!' => request()->routeIs('member.wallet'),
                       ])>
                        <x-poro-coin /> {{ number_format(auth('member')->user()->coins, 0, ',', '.') }}
                    </a>

                    {{-- Account menu: profile, wallet, shop, ranking, log out --}}
                    <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
                        <button type="button" @click="open = ! open" :aria-expanded="open" aria-haspopup="true"
                                @class([
                                    'inline-flex items-center gap-2 rounded-full border border-slate-700 bg-slate-900 py-1 pl-1 pr-3 font-medium text-white hover:border-slate-500',
                                    'border-pink-500!' => request()->routeIs('member.*'),
                                ])>
                            <x-member-avatar :member="auth('member')->user()" />
                            {{ auth('member')->user()->display_name }}
                            <span class="text-[10px] text-slate-400" aria-hidden="true">▾</span>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
                             class="absolute right-0 top-full z-20 mt-1 w-52 rounded-xl border border-slate-700 bg-slate-900 p-1.5 shadow-xl shadow-black/40">
                            @foreach ([['member.profile', 'Profil saya', '👤'], ['member.wallet', 'Dompet', '👛'], ['member.shop', 'Toko', '🛍️'], ['ranking', 'Peringkat', '🏆']] as [$route, $label, $icon])
                                <a href="{{ route($route) }}" @class(['flex items-center gap-2 rounded-lg px-3 py-2 font-medium', 'bg-slate-800 text-white' => request()->routeIs($route), 'text-slate-300 hover:bg-slate-800 hover:text-white' => ! request()->routeIs($route)])>
                                    <span aria-hidden="true">{{ $icon }}</span> {{ $label }}
                                </a>
                            @endforeach
                            <form method="POST" action="{{ route('member.logout') }}" class="mt-1 border-t border-slate-800 pt-1">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left font-medium text-rose-300 hover:bg-slate-800">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('member.login') }}" @class(['rounded-md px-2.5 py-1.5 font-medium text-slate-300 hover:text-white', 'text-white' => request()->routeIs('member.login')])>Masuk</a>
                    <a href="{{ route('member.register') }}" class="rounded-md border border-pink-600 bg-pink-800 px-2.5 py-1.5 font-semibold text-white hover:bg-pink-700">Daftar</a>
                @endauth

                {{-- Only a logged-in admin sees this; the way in is a link in the footer. --}}
                @auth('admin')
                    <a href="{{ route('admin.dashboard') }}"
                       @class([
                           'rounded-md px-2 py-1.5 font-medium transition sm:px-3',
                           'bg-slate-800 text-white' => request()->routeIs('admin.*'),
                           'text-slate-400 hover:text-slate-200' => ! request()->routeIs('admin.*'),
                       ])>Admin</a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit"
                                class="rounded-md px-2 py-1.5 font-medium text-slate-400 transition hover:text-rose-300 sm:px-3">Keluar</button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full @yield('width', 'max-w-6xl') flex-1 px-4 py-6">
        @yield('content')
    </main>

    @include('partials.mobile-nav')

    <footer class="border-t border-slate-800 px-4 pb-24 pt-6 text-center text-xs leading-relaxed text-slate-500 sm:pb-6">
        <p>Data dari Riot Games API, aset dari Data Dragon.</p>
        <p class="mt-1">
            {{ config('app.name') }} isn't endorsed by Riot Games and doesn't reflect the views or opinions of
            Riot Games or anyone officially involved in producing or managing Riot Games properties.
        </p>
        @guest('admin')
            <p class="mt-2"><a href="{{ route('admin.login') }}" class="underline decoration-slate-700 hover:text-slate-300">Login Admin</a></p>
        @endguest
    </footer>
</body>
</html>
