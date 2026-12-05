@extends('layouts.app')

@section('title', config('app.name').' · League of Legends Analysis')
@section('description', config('app.name').' memantau akun League of Legends kamu dan teman satu grup, lalu membandingkan performa lewat leaderboard, grafik LP, dan detail match.')

@php
    $ddragon = app(\App\Services\Riot\DataDragonService::class);
    $number = fn (int $value) => number_format($value, 0, ',', '.');
    $stats = [
        ['Pemain dipantau', $playerCount, '#38bdf8'],
        ['Match tercatat', $matchCount, '#a78bfa'],
        ['Jam bermain', $hours, '#f472b6'],
        ['Total kill', $kills, '#fbbf24'],
    ];
    $highlightColors = ['climber' => '#fbbf24', 'game' => '#a78bfa', 'duo' => '#f472b6'];
    // Podium places: colour, medal and the column on wide screens (second, first, third).
    $places = [
        1 => ['#fbbf24', '🥇', 'order-2'],
        2 => ['#94a3b8', '🥈', 'order-1'],
        3 => ['#d97706', '🥉', 'order-3'],
    ];
    $tiles = [
        ['leaderboard', 'Leaderboard', 'Rank, LP, dan winrate', '🏆', 'Garen', '#0ea5e9'],
        ['live', 'Live', 'Siapa lagi main', '🔴', 'Jhin', '#e11d48'],
        ['matches.index', 'Matches', 'Riwayat semua game', '⚔️', 'Yasuo', '#8b5cf6'],
        ['duos', 'Synergy', 'Pasangan paling klop', '💞', 'Xayah', '#ec4899'],
        ['draft', 'Tim Building', 'Role, pick, dan ban', '🧩', 'Azir', '#14b8a6'],
        ['champions', 'Champion', 'Yang dimainkan grup', '🐾', 'Ahri', '#f59e0b'],
        ['builds', 'Build', 'Contek rune dan item', '🛠️', 'Ornn', '#22c55e'],
        ['compare', 'Compare', 'Adu 2 sampai 5 pemain', '📊', 'Zed', '#6366f1'],
        ['duel', 'Duel', 'Satu lawan satu', '🥊', 'Draven', '#ef4444'],
        ['formation', 'Formasi 5', 'Lima terbaik', '🌟', 'Leona', '#eab308'],
        ['challenges', 'Tantangan', 'Misi tiap minggu', '🎯', 'Ekko', '#06b6d4'],
        ['monthly', 'Rekap bulanan', 'Cerita sebulan grup', '🎁', 'Lux', '#d946ef'],
    ];
@endphp

@section('content')
    {{-- Hero --}}
    <section class="relative overflow-hidden rounded-3xl border border-indigo-900 bg-[#0f0b2e] px-4 py-7 text-center sm:px-8">
        <div class="pointer-events-none absolute inset-0 flex" aria-hidden="true">
            @foreach (['Jinx', 'Yasuo', 'Ahri', 'LeeSin', 'Leona', 'Zed'] as $i => $champion)
                <span @class(['-mx-0.5 flex-1 -skew-x-6 overflow-hidden', 'hidden sm:block' => $i > 2])>
                    <img src="{{ $ddragon->championSplash($champion) }}" alt=""
                         class="h-full w-[140%] max-w-none -translate-x-[14%] skew-x-6 object-cover object-top opacity-75">
                </span>
            @endforeach
        </div>
        <div class="pointer-events-none absolute inset-0" aria-hidden="true"
             style="background:radial-gradient(ellipse at 50% 40%,#1e1b4be0 22%,#0f0b2e55 58%,#02061700),linear-gradient(180deg,#4c1d9522,#020617e0)"></div>

        <div class="relative">
            <img src="{{ asset('images/logo.webp') }}" alt="{{ config('app.name') }} — League of Legends Analysis"
                 width="1774" height="887" fetchpriority="high"
                 class="mx-auto h-auto w-[min(470px,92%)] drop-shadow-[0_6px_34px_rgba(129,140,248,0.65)]">

            <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-4xl">
                Siapa yang paling <span class="text-indigo-300">carry</span> di grupmu?
            </h1>
            <p class="mx-auto mt-2 max-w-xl text-sm text-slate-300">Rank, match, dan drama teman satu grup, dikumpulkan di satu tempat.</p>

            <div class="mt-5 flex flex-wrap justify-center gap-2.5 text-sm font-bold">
                <a href="{{ route('leaderboard') }}"
                   class="fx-lift rounded-full border border-indigo-400 bg-indigo-600 px-5 py-2.5 text-white shadow-[0_0_18px_#6366f155] transition hover:bg-indigo-500">🏆 Lihat Leaderboard</a>
                <a href="{{ route('compare') }}"
                   class="fx-lift rounded-full border border-white/20 bg-slate-950/60 px-5 py-2.5 text-white">⚔️ Bandingkan pemain</a>
                <a href="{{ route('draft') }}"
                   class="fx-lift rounded-full border border-white/20 bg-slate-950/60 px-5 py-2.5 text-white">🧩 Susun draft</a>
            </div>

            <dl class="mx-auto mt-6 grid max-w-3xl grid-cols-2 gap-2.5 sm:grid-cols-4">
                @foreach ($stats as [$label, $value, $color])
                    <div class="flex flex-col rounded-2xl border bg-slate-950/70 p-3"
                         style="border-color:{{ $color }};box-shadow:inset 0 -22px 34px -22px {{ $color }}">
                        <dt class="order-2 text-[11px] uppercase tracking-wider text-slate-300">{{ $label }}</dt>
                        <dd class="text-2xl font-bold tabular-nums" style="color:{{ $color }}">{{ $number($value) }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Friends in a game --}}
    @if ($live)
        <a href="{{ route('live') }}"
           class="mt-3.5 flex flex-wrap items-center gap-3 rounded-2xl border border-rose-800 bg-gradient-to-r from-rose-950/80 to-slate-900 px-4 py-3 transition hover:border-rose-500">
            <span class="size-2.5 animate-pulse rounded-full bg-rose-400 ring-4 ring-rose-400/20" aria-hidden="true"></span>
            <span class="flex -space-x-2">
                @foreach (array_slice($live['players'], 0, 5) as $friend)
                    <x-profile-icon :player="$friend" size="size-9" class="ring-2! ring-rose-400!" />
                @endforeach
            </span>
            <span class="min-w-0">
                <span class="block text-sm font-bold text-white">{{ $live['title'] }}</span>
                <span class="block text-xs text-rose-300">{{ $live['detail'] }}</span>
            </span>
            <span class="w-full text-sm font-bold text-rose-300 sm:ml-auto sm:w-auto">Pantau Live →</span>
        </a>
    @endif

    {{-- This week --}}
    @if ($highlights)
        <section class="mt-8" aria-labelledby="sorotan">
            <h2 id="sorotan" class="text-lg font-bold text-white">✨ Sorotan minggu ini</h2>
            <div class="fx-rise mt-3 grid gap-3 md:grid-cols-3">
                @foreach ($highlights as $card)
                    @php $color = $highlightColors[$card['kind']]; @endphp
                    <a href="{{ $card['url'] }}"
                       class="fx-lift flex min-h-56 flex-col justify-end rounded-2xl border bg-slate-900 p-3.5"
                       style="--fx:{{ $color }};border-color:{{ $color }};box-shadow:0 0 30px -8px {{ $color }}">
                        @if ($card['splash'])
                            <img src="{{ $card['splash'] }}" alt="" loading="lazy" class="fx-zoom absolute inset-0 size-full object-cover object-[center_18%]">
                        @endif
                        <span class="absolute inset-0 bg-gradient-to-b from-transparent from-20% to-slate-950/95 to-80%" aria-hidden="true"></span>
                        <span class="relative">
                            <span class="block text-[10px] font-black uppercase tracking-widest" style="color:{{ $color }}">{{ $card['label'] }}</span>
                            <span class="mt-1.5 flex items-center gap-2.5">
                                <span class="flex shrink-0 -space-x-4">
                                    @foreach ($card['players'] as $friend)
                                        <x-profile-icon :player="$friend" size="size-10" class="ring-2! ring-white/70!" />
                                    @endforeach
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-lg font-bold text-white">{{ $card['title'] }}</span>
                                    <span class="block text-xs text-slate-300">{{ $card['detail'] }}</span>
                                </span>
                            </span>
                            @if ($card['joke'])
                                <span class="mt-2 block text-xs italic text-slate-200">💬 {{ $card['joke'] }}</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Top of the leaderboard --}}
    @if ($podium)
        <section class="mt-8" aria-labelledby="puncak">
            <h2 id="puncak" class="text-lg font-bold text-white">👑 Puncak klasemen <span class="text-sm font-medium text-slate-500">{{ \App\Enums\MatchQueue::from($podium['queue']->slug())->label() }}</span></h2>
            <ol class="mt-3 grid grid-cols-[1fr_1.15fr_1fr] items-end gap-2 sm:gap-3">
                @foreach ($podium['rows'] as $row)
                    @php [$color, $medal, $order] = $places[$row['position']]; @endphp
                    <li class="{{ $order }} min-w-0">
                        <a href="{{ route('players.show', $row['player']) }}"
                           @class(['fx-lift flex flex-col items-center rounded-2xl border px-2 text-center', 'py-7' => $row['position'] === 1, 'py-4' => $row['position'] !== 1])
                           style="--fx:{{ $color }};border-color:{{ $color }};background:linear-gradient(180deg,color-mix(in srgb,{{ $color }} 28%,#0b1224),#0b1224 75%);{{ $row['position'] === 1 ? 'box-shadow:0 0 34px -6px '.$color : '' }}">
                            <span class="text-2xl" aria-label="Peringkat {{ $row['position'] }}">{{ $medal }}</span>
                            <x-profile-icon :player="$row['player']" :size="$row['position'] === 1 ? 'size-20' : 'size-16'" class="ring-3!" style="--tw-ring-color:{{ $color }}" />
                            <span class="mt-1.5 block w-full truncate font-bold text-white">{{ $row['player']->name }}</span>
                            <span class="text-xs text-slate-300">
                                @foreach (explode(' · ', \App\Services\Stats\RankScore::label($row['snapshot']->tier, $row['snapshot']->rank, $row['snapshot']->league_points)) as $part)
                                    <span class="inline-block whitespace-nowrap">{{ $part }}</span>
                                @endforeach
                            </span>
                            @if ($row['winrate'] !== null)
                                <span class="text-xs text-slate-400">{{ round($row['winrate']) }}% menang</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    {{-- Every page, as picture tiles --}}
    <section class="mt-8" aria-labelledby="jelajahi">
        <h2 id="jelajahi" class="text-lg font-bold text-white">🗺️ Jelajahi</h2>
        <div class="fx-rise mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($tiles as [$route, $title, $text, $icon, $champion, $color])
                <a href="{{ route($route) }}"
                   style="--fx:{{ $color }}" class="fx-lift flex h-32 flex-col justify-end rounded-2xl border border-slate-800 bg-slate-900 p-3">
                    <img src="{{ $ddragon->championSplash($champion) }}" alt="" loading="lazy"
                         class="fx-zoom absolute inset-0 size-full object-cover object-[center_22%]">
                    <span class="absolute inset-0" aria-hidden="true"
                          style="background:linear-gradient(180deg,color-mix(in srgb,{{ $color }} 26%,transparent) 10%,#020617e6 92%)"></span>
                    <span class="relative">
                        <span class="block text-xl leading-tight" aria-hidden="true">{{ $icon }}</span>
                        <span class="block font-bold text-white">{{ $title }}</span>
                        <span class="block text-[11px] text-slate-200">{{ $text }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Latest matches --}}
    @if ($recent)
        <section class="mt-8" aria-labelledby="terakhir">
            <h2 id="terakhir" class="text-lg font-bold text-white">⏱️ Baru saja dimainkan</h2>
            <div class="mt-3 grid gap-2.5 md:grid-cols-2">
                @foreach ($recent as ['game' => $game, 'others' => $others])
                    @php $color = $game['win'] ? '#34d399' : '#fb7185'; @endphp
                    <a href="{{ route('matches.show', $game['match_id']) }}"
                       class="fx-lift flex items-center gap-3 rounded-2xl border border-l-4 border-slate-800 px-3 py-2.5"
                       style="--fx:{{ $color }};border-left-color:{{ $color }};background:linear-gradient(90deg,color-mix(in srgb,{{ $color }} 18%,#0b1224),#0b1224 60%)">
                        <x-champion-icon :name="$game['champion_name']" :id="$game['champion_id']" size="size-11" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-bold text-white">
                                {{ $game['player']->name }}@if ($others > 0) <span class="font-medium text-slate-400">+{{ $others }} teman</span>@endif
                                <span style="color:{{ $color }}">{{ $game['win'] ? 'Win' : 'Lose' }}</span>
                            </span>
                            <span class="block text-xs text-slate-400">{{ $game['kills'] }}/{{ $game['deaths'] }}/{{ $game['assists'] }} · {{ $game['queue'] }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-slate-400">{{ $game['started_at']->diffForHumans(short: true) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <p class="mt-5 text-center text-xs text-slate-500">
        Data diperbarui otomatis dari Riot API.@if ($lastGameEndedAt) Game terakhir selesai {{ $lastGameEndedAt->diffForHumans() }}.@endif
    </p>
@endsection
