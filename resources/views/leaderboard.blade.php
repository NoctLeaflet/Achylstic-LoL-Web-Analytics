@extends('layouts.app')

@section('title', 'Leaderboard · '.config('app.name'))
@section('width', 'max-w-[78rem]')

@section('content')
    @php
        $palette = app(\App\Services\Stats\PlayerPalette::class);
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-white">Leaderboard</h1>
            <p class="mt-1 text-sm text-slate-400">Peringkat Ranked {{ $queue->label() }}, diperbarui otomatis.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('challenges') }}"
               class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1.5 text-sm font-medium text-amber-300 transition hover:bg-amber-500/20">🏅 Tantangan</a>
            <a href="{{ route('monthly') }}"
               class="rounded-lg border border-sky-500/40 bg-sky-500/10 px-3 py-1.5 text-sm font-medium text-sky-300 transition hover:bg-sky-500/20">📖 Rekap bulanan</a>
            <a href="{{ route('summary') }}"
               class="rounded-lg border border-violet-500/40 bg-violet-500/10 px-3 py-1.5 text-sm font-medium text-violet-300 transition hover:bg-violet-500/20">Kartu rangkuman</a>
            <x-queue-toggle :queue="$queue" />
        </div>
    </div>

    <div class="mt-4 grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="min-w-0">
            {{-- Time window of the LP column, the trend line and the climber --}}
            <div class="flex flex-wrap items-center gap-2 text-sm" aria-label="Periode">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Periode</span>
                <div class="inline-flex flex-wrap gap-0.5 rounded-lg border border-slate-800 bg-slate-900 p-1">
                    @foreach ($periods as $option)
                        <a href="{{ request()->fullUrlWithQuery(['period' => $option->value]) }}"
                           aria-current="{{ $option === $period ? 'page' : 'false' }}"
                           @class([
                               'rounded-md px-3 py-1 font-medium transition',
                               'bg-sky-500/20 text-sky-300' => $option === $period,
                               'text-slate-400 hover:text-slate-200' => $option !== $period,
                           ])>{{ $option->label() }}</a>
                    @endforeach
                </div>
            </div>

            {{-- Friends who are in a game right now --}}
            @if ($liveGames->isNotEmpty())
                <div class="mt-4 flex flex-wrap items-center gap-2" aria-label="Sedang bermain">
                    @foreach ($liveGames as $live)
                        <a href="{{ route('players.show', $live->player) }}" class="inline-flex items-center gap-2 rounded-full border border-slate-800 bg-slate-900/60 py-1 pl-1 pr-3 text-sm text-white hover:bg-slate-800">
                            <x-profile-icon :player="$live->player" size="size-6" />
                            {{ $live->player->name }}
                            <x-live-badge :game="$live" />
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Weekly prediction: guess who climbs the most this week --}}
            <div class="mt-4">@include('partials.prediction')</div>

            {{-- Biggest LP gain of the chosen period (only shown when somebody actually gained LP) --}}
            @if ($climber)
                <div class="mt-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-4">
                    <a href="{{ route('players.show', ['player' => $climber['player'], 'queue' => $queue->slug()]) }}"
                       class="flex items-center gap-4 transition hover:opacity-90">
                        <x-profile-icon :player="$climber['player']" size="size-12" />
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-300">{{ $period->climberTitle() }}</p>
                            <p class="truncate text-lg font-semibold text-white">{{ $climber['player']->name }}</p>
                            <p class="truncate text-sm text-slate-400">{{ $climber['from'] }} &rarr; {{ $climber['to'] }}</p>
                        </div>
                        <p class="text-right text-2xl font-semibold tabular-nums text-emerald-300">
                            +{{ $climber['gain'] }}
                            <span class="block text-xs font-normal text-slate-400">LP / {{ $period->unit() }}</span>
                        </p>
                    </a>

                    {{-- What the climber played to get there --}}
                    @if (count($climberChampions) > 0)
                        <div class="mt-3 flex gap-2 overflow-x-auto border-t border-emerald-500/20 pt-3">
                            @foreach ($climberChampions as $champion)
                                <span class="inline-flex shrink-0 items-center gap-2 rounded-lg bg-slate-950/40 py-1 pl-1 pr-3 text-xs text-slate-400">
                                    <x-champion-icon :name="$champion['champion_name']" :id="$champion['champion_id']" size="size-7" />
                                    <span class="font-semibold text-white">{{ $champion['champion_name'] }}</span>
                                    @if ($champion['role'])
                                        <x-role-icon :role="$champion['role']" />
                                    @endif
                                    <span class="text-slate-500">{{ $champion['games'] }} game</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            @if (count($rows) === 0)
                <div class="mt-4 rounded-xl border border-dashed border-slate-700 p-8 text-center">
                    <p class="font-medium text-white">Belum ada pemain.</p>
                    @auth('admin')
                        <p class="mt-2 text-sm text-slate-400">Tambahkan teman lewat halaman admin.</p>
                        <a href="{{ route('admin.dashboard') }}"
                           class="mt-3 inline-block rounded-md bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-sky-400">Buka admin</a>
                    @else
                        <p class="mt-2 text-sm text-slate-400">Admin bisa menambahkan teman lewat tombol Login Admin, atau lewat terminal:</p>
                        <code class="mt-3 inline-block rounded-md bg-slate-900 px-3 py-2 text-sm text-sky-300">php artisan players:add GameName TAG --name=Nama</code>
                    @endauth
                </div>
            @else
                <div class="mt-4 text-sm md:overflow-hidden md:rounded-xl md:border md:border-slate-800 md:bg-slate-900/50">
                    <div class="lb-row hidden! border-b border-slate-800 px-3 py-3 text-xs font-medium uppercase tracking-wide text-slate-500 md:grid!">
                        <span class="lb-pos">#</span>
                        <span class="lb-who">Pemain</span>
                        <span class="lb-rank">Rank</span>
                        <span class="lb-form">Form</span>
                        <span class="lb-win">Winrate</span>
                        <span class="lb-games">Game</span>
                        <span class="lb-lp">LP {{ $period->unit() }}</span>
                        <span class="lb-trend">Tren</span>
                        <span class="lb-goal">Target</span>
                    </div>

                    <ol class="space-y-3 md:space-y-0">
                        @foreach ($rows as $row)
                            @php
                                $player = $row['player'];
                                $snapshot = $row['snapshot'];
                                $playerForm = $form[$player->id] ?? ['results' => [], 'streak' => 0, 'streak_type' => null];
                                $points = $trend[$player->id] ?? [];
                                $goal = $goals[$player->id] ?? null;
                                $gain = $weeklyGains[$player->id] ?? null;
                                $joke = $quips[$player->id][0] ?? null;
                            @endphp
                            <li class="rounded-xl border border-slate-800 bg-slate-900/50 p-3 md:rounded-none md:border-0 md:border-b md:border-slate-800/70 md:bg-transparent md:last:border-b-0">
                                <div class="lb-row">
                                    <span class="lb-pos tabular-nums text-slate-500">{{ $row['position'] ?? '–' }}</span>

                                    <a href="{{ route('players.show', ['player' => $player, 'queue' => $queue->slug()]) }}" class="lb-who flex items-center gap-2.5">
                                        <x-profile-icon :player="$player" />
                                        <span class="min-w-0">
                                            <span class="block truncate font-medium text-white">{{ $player->name }}</span>
                                            <span class="block truncate text-xs text-slate-500">{{ $player->riot_id }}</span>
                                        </span>
                                    </a>

                                    <div class="lb-rank whitespace-nowrap">
                                        @if ($snapshot)
                                            <x-rank-badge :tier="$snapshot->tier" :rank="$snapshot->rank" />
                                            <span class="mt-1 block text-xs tabular-nums text-slate-400">{{ $snapshot->league_points }} LP</span>
                                        @else
                                            <span class="text-slate-500">Unranked</span>
                                        @endif
                                    </div>

                                    {{-- Form: the last results as squares (green = win, red = lose) and the current streak --}}
                                    <div class="lb-form">
                                        @if (count($playerForm['results']) > 0)
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="grid grid-cols-5 gap-0.5" role="img" aria-label="Hasil {{ count($playerForm['results']) }} game terakhir">
                                                    @foreach ($playerForm['results'] as $won)
                                                        <span title="{{ $won ? 'Win' : 'Lose' }}" @class(['size-2.5 rounded-[3px]', 'bg-emerald-400' => $won, 'bg-rose-400' => ! $won])></span>
                                                    @endforeach
                                                </span>
                                                @if ($playerForm['streak'] >= 2)
                                                    <span title="{{ $playerForm['streak_type'] === 'W' ? 'Win streak' : 'Lose streak' }} {{ $playerForm['streak'] }}x"
                                                          @class([
                                                              'rounded px-1 py-0.5 text-[11px] font-bold tabular-nums',
                                                              'bg-emerald-500/15 text-emerald-300' => $playerForm['streak_type'] === 'W',
                                                              'bg-rose-500/15 text-rose-300' => $playerForm['streak_type'] === 'L',
                                                          ])>{{ $playerForm['streak_type'] }}{{ $playerForm['streak'] }}</span>
                                                @endif
                                            </span>
                                        @else
                                            <span class="text-slate-600">–</span>
                                        @endif
                                    </div>

                                    <div class="lb-win">
                                        @if ($row['winrate'] !== null)
                                            <span class="tabular-nums text-slate-200">{{ \App\Support\Format::number($row['winrate']) }}%</span>
                                            <span class="mt-1 block h-1.5 w-24 overflow-hidden rounded-full bg-slate-800 md:w-full" aria-hidden="true">
                                                <span class="block h-full rounded-full bg-sky-400" style="width: {{ $row['winrate'] }}%"></span>
                                            </span>
                                        @else
                                            <span class="text-slate-600">–</span>
                                        @endif
                                    </div>

                                    <div class="lb-games tabular-nums">
                                        @if ($snapshot)
                                            <span class="text-slate-200">{{ $row['games'] }}</span>
                                            <span class="text-xs text-slate-500 md:block">({{ $snapshot->wins }}W {{ $snapshot->losses }}L)</span>
                                        @else
                                            <span class="text-slate-600">–</span>
                                        @endif
                                    </div>

                                    <div class="lb-lp whitespace-nowrap tabular-nums">
                                        @if ($gain === null)
                                            <span class="text-slate-600">–</span>
                                        @elseif ($gain > 0)
                                            <span class="font-semibold text-emerald-400">+{{ $gain }} LP</span>
                                        @elseif ($gain < 0)
                                            <span class="font-semibold text-rose-400">{{ $gain }} LP</span>
                                        @else
                                            <span class="text-slate-500">0 LP</span>
                                        @endif
                                    </div>

                                    {{-- Trend: the LP line of the period, drawn as a small SVG --}}
                                    <div class="lb-trend">
                                        @if (count($points) >= 2)
                                            @php
                                                $min = min($points);
                                                $span = max(max($points) - $min, 1);
                                                $last = count($points) - 1;
                                                $line = collect($points)->map(fn ($y, $i) => round($i / $last * 76 + 2, 1).','.round(22 - ($y - $min) / $span * 20, 1))->implode(' ');
                                            @endphp
                                            <svg viewBox="0 0 80 24" preserveAspectRatio="none" class="h-6 w-28 md:w-full" role="img" aria-label="Tren LP {{ $period->label() }}">
                                                <polyline points="{{ $line }}" fill="none" stroke="{{ $palette->colorFor($player->id) }}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        @else
                                            <span class="text-slate-600">–</span>
                                        @endif
                                    </div>

                                    {{-- Target: progress towards the rank goal set by the admin --}}
                                    <div class="lb-goal">
                                        @if ($goal)
                                            <span class="block text-[11px] leading-tight text-slate-300">{{ $goal['label'] }} <span class="tabular-nums text-slate-500">{{ $goal['percent'] }}%</span></span>
                                            <span class="mt-1 block h-1.5 w-24 overflow-hidden rounded-full bg-slate-800 md:w-full" aria-hidden="true">
                                                <span class="block h-full rounded-full bg-sky-400" style="width: {{ $goal['percent'] }}%"></span>
                                            </span>
                                        @else
                                            <span class="text-slate-600">–</span>
                                        @endif
                                    </div>
                                </div>

                                @if ($joke)
                                    <x-quip :joke="$joke" class="mt-2.5 md:ml-7" />
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>

        @if (count($rows) > 0)
            {{-- Beside the table on wide screens, below it otherwise --}}
            <aside class="min-w-0 space-y-8">
                @include('partials.best-week')
                @include('partials.server-plays')
            </aside>
        @endif
    </div>

    @if (count($rows) > 0)
        @include('partials.weekly')
        @include('partials.group-overview')
    @endif
@endsection
