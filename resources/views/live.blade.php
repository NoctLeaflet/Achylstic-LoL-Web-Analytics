@extends('layouts.app')

@section('title', 'Live · '.config('app.name'))
@section('description', 'Siapa dari grup yang sedang bermain sekarang, lengkap dengan game yang berjalan.')

@php
    $ddragon = app(\App\Services\Riot\DataDragonService::class);
    $busy = $games->isNotEmpty();
    $playing = $counts['in_game'];
    $title = match (true) {
        ! $busy => 'Rift lagi sepi',
        $playing === 1 => collect($games->first()['friends'])->first()->name.' sedang di Rift',
        default => $playing.' teman sedang di Rift',
    };
    $chips = [
        ['Sedang main', $counts['in_game'], '#fb7185'],
        ['Baru selesai', $counts['recent'], '#fbbf24'],
        ['Istirahat', $counts['idle'], '#818cf8'],
    ];
    $sections = [
        'recent' => ['🔥', 'Baru selesai main', $recentMinutes.' menit terakhir'],
        'today' => ['🕒', 'Main hari ini', '24 jam terakhir'],
        'away' => ['💤', 'Sudah lama tidak kelihatan', 'lebih dari 24 jam'],
    ];
@endphp

@section('content')
    {{-- Reloads by itself, so a game that starts or ends shows up without pressing anything. --}}
    {{-- Not while the betting popup is open, so a bet being typed is not lost. --}}
    <div x-data x-init="setInterval(() => { if (! document.documentElement.dataset.betOpen) location.reload() }, {{ $refreshSeconds * 1000 }})">
        {{-- Status banner --}}
        <section @class(['relative overflow-hidden rounded-3xl border p-5 sm:p-6', 'border-rose-900 bg-[#1a0610]' => $busy, 'border-indigo-900 bg-[#0f0b2e]' => ! $busy])>
            <img src="{{ $ddragon->championSplash($busy ? 'Jhin' : 'Zoe') }}" alt=""
                 class="absolute inset-0 size-full object-cover object-[center_22%] opacity-60">
            <span class="absolute inset-0" aria-hidden="true"
                  style="background:linear-gradient(90deg,{{ $busy ? '#1a0610f5 25%,#1a061066' : '#0f0b2ef5 25%,#0f0b2e66' }} 70%,#02061733)"></span>

            <div class="relative">
                <p @class(['flex items-center gap-2.5 text-[11px] font-black uppercase tracking-[0.14em]', 'text-rose-300' => $busy, 'text-indigo-300' => ! $busy])>
                    <span @class(['size-2.5 rounded-full ring-4', 'animate-pulse bg-rose-400 ring-rose-400/25' => $busy, 'bg-indigo-400 ring-indigo-400/25' => ! $busy]) aria-hidden="true"></span>
                    Live
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">{{ $title }}</h1>
                <p class="mt-1 max-w-xl text-sm text-slate-300">
                    {{ $busy ? $games->count().' game berjalan sekarang.' : 'Tidak ada yang sedang bermain.' }}
                    @if ($joke) <span class="italic">💬 {{ $joke }}</span> @endif
                </p>

                <dl class="mt-4 grid grid-cols-3 gap-2 sm:flex sm:gap-2.5">
                    @foreach ($chips as [$label, $value, $color])
                        <div class="flex flex-col rounded-2xl border bg-slate-950/70 px-3 py-2 sm:min-w-32 sm:px-4"
                             style="border-color:{{ $color }};box-shadow:inset 0 -18px 28px -20px {{ $color }}">
                            <dt class="order-2 text-[10px] uppercase tracking-wider text-slate-300 sm:text-[11px]">{{ $label }}</dt>
                            <dd class="text-2xl font-bold tabular-nums" style="color:{{ $color }}">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <p class="mt-3 text-[11px] text-slate-300/70">Dicek ke Riot tiap 2 menit · halaman menyegarkan diri tiap {{ $refreshSeconds }} detik</p>
                <div class="mt-1.5 h-[3px] w-60 max-w-full overflow-hidden rounded-full bg-white/10" aria-hidden="true">
                    <div class="h-full bg-white/50" style="animation:refresh-countdown {{ $refreshSeconds }}s linear forwards"></div>
                </div>
            </div>
        </section>

        @include('partials.betting')

        {{-- Running games --}}
        @foreach ($games as $game)
            <section class="mt-3.5 overflow-hidden rounded-2xl border border-rose-800 bg-gradient-to-b from-rose-950/50 to-slate-900 to-40% shadow-[0_0_36px_-14px_#fb7185]" aria-label="Game berjalan">
                <header class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5">
                    <div class="flex items-center gap-3">
                        <span class="relative flex size-2.5" aria-hidden="true">
                            <span class="absolute inline-flex size-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                            <span class="relative inline-flex size-2.5 rounded-full bg-rose-400"></span>
                        </span>
                        <div>
                            <p class="text-lg font-bold text-white">{{ $game['queue'] }}</p>
                            <p class="text-xs text-rose-300">{{ collect($game['friends'])->map->name->implode(', ') }} di game ini</p>
                        </div>
                    </div>
                    <p class="text-2xl font-black tabular-nums text-white sm:text-3xl"
                       x-data="{ s: {{ $game['elapsed'] }} }" x-init="setInterval(() => s++, 1000)"
                       x-text="String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0')">
                        {{ \App\Support\Format::duration($game['elapsed']) }}
                    </p>
                </header>

                @if (count($game['live']->participants ?? []) === 0)
                    <p class="px-5 pb-6 pt-2 text-center text-sm text-slate-400">Daftar pemain game ini belum tersimpan, muncul di pengecekan berikutnya.</p>
                @else
                    <div class="grid items-center gap-2.5 px-3.5 pb-3.5 md:grid-cols-[1fr_auto_1fr]">
                        @foreach ($game['teams'] as $teamName => $members)
                            @php $teamId = $teamName === 'Tim Biru' ? 100 : 200; @endphp
                            @if ($teamId === 200)
                                <p class="text-center text-lg font-black text-slate-500" aria-hidden="true">VS</p>
                            @endif
                            <div class="min-w-0">
                                <h2 @class(['mb-1.5 text-[11px] font-bold uppercase tracking-[0.14em]', 'text-sky-300' => $teamId === 100, 'text-rose-300' => $teamId === 200])>{{ $teamName }}</h2>
                                <ul class="grid grid-cols-5 gap-1 sm:gap-1.5">
                                    @foreach ($members as $member)
                                        @php
                                            $friend = $game['tracked'][$member['puuid']] ?? null;
                                            $name = $friend ?? ($member['riot_id'] !== '' ? $member['riot_id'] : 'Summoner');
                                            $champion = $game['names'][$member['champion_id']] ?? null;
                                            $art = $ddragon->championLoading($champion, $member['champion_id']);
                                        @endphp
                                        <li @class([
                                                'relative aspect-[308/520] overflow-hidden rounded-lg bg-slate-900 sm:rounded-xl',
                                                'border-2 border-amber-400 shadow-[0_0_16px_-2px_#fbbf2488]' => $friend !== null,
                                                'border border-slate-700' => $friend === null,
                                            ])
                                            title="{{ $name }} · {{ $champion ?? 'Champion #'.$member['champion_id'] }}">
                                            @if ($art)
                                                <img src="{{ $art }}" alt="" @class(['size-full object-cover', 'brightness-80 saturate-60' => $friend === null])>
                                            @endif
                                            <span class="absolute inset-0 bg-gradient-to-b from-transparent from-55% to-slate-950/95 to-90%" aria-hidden="true"></span>
                                            <span class="absolute inset-x-1 bottom-1 block text-center">
                                                <span @class(['block truncate text-[9px] font-bold sm:text-[11px]', 'text-amber-200' => $friend !== null, 'text-white' => $friend === null])>{{ $friend ?? \Illuminate\Support\Str::before($name, '#') }}</span>
                                                <span class="hidden truncate text-[10px] text-slate-400 sm:block">{{ $champion ?? 'Champion #'.$member['champion_id'] }}</span>
                                                @if ($friend !== null) <span class="sr-only">Teman</span> @endif
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if (! empty($game['bans'][$teamId]))
                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <span class="text-[11px] text-slate-500">Ban</span>
                                        @foreach ($game['bans'][$teamId] as $banned)
                                            <x-champion-icon :name="$game['names'][$banned] ?? ''" :id="$banned" size="size-6.5" class="opacity-60 grayscale" />
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endforeach

        {{-- Everybody who is not in a game, by how long ago they played --}}
        @foreach ($sections as $key => [$icon, $heading, $hint])
            @continue($groups[$key] === [])
            <section class="mt-7">
                <h2 class="flex flex-wrap items-baseline gap-x-2 text-lg font-bold text-white">
                    <span aria-hidden="true">{{ $icon }}</span> {{ $heading }}
                    <span class="text-xs font-medium text-slate-500">{{ $hint }}</span>
                </h2>
                <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($groups[$key] as $row)
                        @php
                            $p = $row['player'];
                            $last = $row['last'];
                        @endphp
                        <li @class([
                            'fx-lift flex min-h-24 items-center gap-3 rounded-2xl border bg-slate-900 p-3.5',
                            'border-amber-700 shadow-[0_0_24px_-10px_#fbbf24]' => $key === 'recent',
                            'border-slate-800' => $key !== 'recent',
                        ])>
                            @if ($last)
                                <img src="{{ $ddragon->championSplash($last['champion_name'], $last['champion_id']) }}" alt="" loading="lazy"
                                     @class(['fx-zoom absolute inset-y-0 right-0 h-full w-2/3 object-cover object-[center_20%] [mask-image:linear-gradient(90deg,transparent,#000_70%)]', 'opacity-55' => $key !== 'away', 'opacity-35 grayscale' => $key === 'away'])>
                            @endif
                            <x-profile-icon :player="$p" size="size-13" :class="'relative ring-2! '.($key === 'recent' ? 'ring-amber-400!' : 'ring-slate-700!').($key === 'away' ? ' opacity-70' : '')" />
                            <div class="relative min-w-0 flex-1 [text-shadow:0_1px_4px_#000]">
                                <a href="{{ route('players.show', $p) }}" @class(['block truncate font-bold after:absolute after:inset-0 hover:underline', 'text-white' => $key !== 'away', 'text-slate-400' => $key === 'away'])>{{ $p->name }}</a>
                                @if ($last)
                                    <a href="{{ route('matches.show', $last['match_id']) }}" class="relative z-10 mt-0.5 block text-xs text-slate-300 hover:text-white">
                                        <span @class(['mr-1 inline-block rounded-md px-1.5 text-[11px] font-black text-slate-950 [text-shadow:none]', 'bg-emerald-400' => $last['win'], 'bg-rose-400' => ! $last['win'], 'opacity-70' => $key === 'away'])>{{ $last['win'] ? 'Win' : 'Lose' }}</span>
                                        {{ $last['champion_name'] }}{{ $last['queue'] ? ' · '.$last['queue'] : '' }}
                                        <span class="block text-[11px] text-slate-400">Selesai {{ $last['ended_at']->diffForHumans() }}</span>
                                    </a>
                                @else
                                    <p class="mt-0.5 text-xs text-slate-500">Belum ada game tersimpan</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <p class="mt-6 text-center text-xs text-slate-500">
            Riot tidak menyediakan status online. Yang bisa diketahui hanya apakah seseorang sedang dalam game atau baru selesai main.
        </p>
    </div>
@endsection
