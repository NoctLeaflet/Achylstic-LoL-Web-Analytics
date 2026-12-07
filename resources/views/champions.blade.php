@extends('layouts.app')

@section('title', 'Champion · '.config('app.name'))
@section('description', 'Champion yang paling sering dimainkan satu grup, winrate dan KDA-nya, dan siapa jagonya.')

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        $names = $dragon->championNames();
        $name = fn (array $c) => $names[$c['champion_id']] ?? $c['champion_name'];
        // What the search matches: the Riot name ("MonkeyKing") and the shown one ("Wukong").
        $plain = fn (string $text) => preg_replace('/[^a-z0-9]/', '', mb_strtolower($text));
        $keys = array_map(fn (array $c) => $plain($c['champion_name']).' '.$plain($name($c)), $champions);
        $current = ['mode' => $mode?->slug(), 'sort' => $sort === 'games' ? null : $sort, 'lane' => $lane];
        $url = fn (array $extra) => route('champions', array_filter(array_merge($current, $extra))).'#daftar';
        $build = fn (array $c, ?int $player = null) => route('builds.show', array_filter(['championId' => $c['champion_id'], 'player' => $player, 'mode' => $mode?->slug()]));
        $tabs = 'inline-flex flex-wrap gap-1 rounded-lg border border-slate-800 bg-slate-900/60 p-1';
        $tab = fn (bool $on) => 'rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3 '.($on ? 'bg-sky-900 text-sky-200' : 'text-slate-400 hover:text-slate-200');
        $tone = fn (int $winrate) => $winrate >= 50 ? 'text-emerald-400' : 'text-rose-400';
    @endphp

    @include('learn._tabs')

    <div class="mb-4">@include('learn._champion-switch', ['on' => 'group'])</div>

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-white">Champion grup</h1>
            <p class="mt-1 text-sm text-slate-400">
                {{ $total }} champion dimainkan{{ $mode ? ' di '.$mode->label() : ' di semua mode' }}. Tekan champion untuk melihat build yang dipakai kalian.
            </p>
        </div>

        <form method="GET" action="{{ route('champions') }}">
            @foreach (array_filter(['sort' => $current['sort'], 'lane' => $lane]) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <label for="champ-mode" class="sr-only">Mode game</label>
            <select id="champ-mode" name="mode" onchange="this.form.submit()"
                    class="rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                <option value="">Semua mode</option>
                @foreach ($modes as $m)
                    <option value="{{ $m->slug() }}" @selected($mode === $m)>{{ $m->label() }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="ml-2 rounded-md border border-slate-700 px-3 py-1.5 text-sm text-slate-200">Terapkan</button></noscript>
        </form>
    </div>

    @if ($mostPlayed)
        <div class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['mostPlayed', 'Paling sering dimainkan', 'text-sky-400', $mostPlayed, $mostPlayed['games'].' game'],
                ['bestWinrate', 'Winrate tertinggi', 'text-emerald-400', $bestWinrate, ($bestWinrate['winrate'] ?? 0).'% dari '.($bestWinrate['games'] ?? 0).' game'],
                ['bestKda', 'KDA tertinggi', 'text-amber-400', $bestKda, \App\Support\Format::number($bestKda['kda'] ?? 0, 2).' KDA, '.($bestKda['games'] ?? 0).' game'],
                ['worst', 'Paling sering bikin kalah', 'text-rose-400', $worst, ($worst['winrate'] ?? 0).'% dari '.($worst['games'] ?? 0).' game'],
            ] as [$kind, $title, $colour, $champion, $value])
                @if ($champion)
                    <a href="{{ $build($champion) }}" class="fx-lift group block h-48 overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 transition hover:border-sky-500 sm:h-56">
                        @if ($splash = $dragon->championSplash($champion['champion_name'], $champion['champion_id']))
                            <img src="{{ $splash }}" alt="" class="absolute inset-0 size-full object-cover object-[center_18%] transition duration-500 group-hover:scale-105 motion-reduce:transform-none">
                        @endif
                        <span class="absolute inset-0 bg-linear-to-b from-transparent from-25% to-slate-950 to-85%"></span>
                        <span class="absolute inset-x-3 bottom-3 block">
                            <span class="block text-[10px] font-extrabold uppercase tracking-widest {{ $colour }}">{{ $title }}</span>
                            <span class="block truncate text-lg font-bold text-white">{{ $name($champion) }}</span>
                            <span class="block text-xs tabular-nums text-slate-300">{{ $value }}</span>
                            @if ($quips[$kind] ?? null)
                                <span class="mt-1 block text-[11px] italic leading-snug text-slate-200">💬 {{ $quips[$kind] }}</span>
                            @endif
                        </span>
                    </a>
                @endif
            @endforeach
        </div>
    @endif

    <div id="daftar" class="scroll-mt-20" x-data="{ q: '', all: false, keys: @js($keys), get wanted() { return this.q.toLowerCase().replace(/[^a-z0-9]/g, '') } }">
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <nav class="{{ $tabs }}" aria-label="Filter lane">
                <a href="{{ $url(['lane' => null]) }}" class="{{ $tab($lane === null) }}" @if ($lane === null) aria-current="true" @endif>Semua</a>
                @foreach ($lanes as $slug => $position)
                    <a href="{{ $url(['lane' => $slug]) }}" class="{{ $tab($lane === $slug) }}" @if ($lane === $slug) aria-current="true" @endif>{{ \App\Services\Stats\Lanes::LABELS[$position] }}</a>
                @endforeach
            </nav>
            <label for="champion-search" class="sr-only">Cari champion</label>
            <input id="champion-search" type="search" x-model="q" autocomplete="off" placeholder="🔍 Cari champion..."
                   class="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500 sm:w-60">
        </div>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-white">Daftar champion</h2>
            <nav class="{{ $tabs }}" aria-label="Urutan">
                @foreach ($sorts as $key => $label)
                    <a href="{{ $url(['sort' => $key === 'games' ? null : $key]) }}" class="{{ $tab($sort === $key) }}" @if ($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        @if (count($champions) === 0)
            <p class="mt-4 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">
                {{ $sort === 'games' ? 'Belum ada champion untuk pilihan ini.' : 'Belum ada champion dengan minimal '.$minGames.' game untuk pilihan ini.' }}
            </p>
        @else
            <p x-cloak x-show="! keys.some(k => k.includes(wanted))" role="status"
               class="mt-4 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">
                Tidak ada champion bernama "<span x-text="q"></span>" di daftar ini.
            </p>

            <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($champions as $index => $champion)
                    @php
                        $king = $champion['players'][0];
                    @endphp
                    <li @if ($index >= $firstCards) x-cloak @endif
                        x-show="wanted ? keys[{{ $index }}].includes(wanted) : (all || {{ $index }} < {{ $firstCards }})">
                        <a href="{{ $build($champion) }}" class="fx-lift group block rounded-xl border border-slate-800 bg-slate-900/60" style="--fx:#38bdf8">
                            <span class="relative block h-24 bg-slate-900">
                                @if ($splash = $dragon->championSplash($champion['champion_name'], $champion['champion_id']))
                                    <img src="{{ $splash }}" alt="" loading="lazy" class="size-full object-cover object-[center_22%]">
                                @endif
                                <span class="absolute inset-0 bg-linear-to-r from-slate-950/90 from-10% via-slate-950/40 to-transparent"></span>
                                <span class="absolute right-2 top-2 rounded-full bg-slate-950/80 px-2 py-0.5 text-[11px] font-extrabold text-slate-200">#{{ $index + 1 }}</span>
                                <span class="absolute bottom-2 left-3 block">
                                    <span class="block text-lg font-bold leading-tight text-white">{{ $name($champion) }}</span>
                                    <span class="block text-[11px] text-slate-300">{{ \App\Services\Stats\Lanes::LABELS[$champion['lane']] ?? 'Tanpa lane' }}</span>
                                </span>
                            </span>
                            <span class="block px-3 pb-3 pt-2.5">
                                <span class="flex justify-between text-xs tabular-nums text-slate-400">
                                    <span><b class="block text-lg leading-tight text-white">{{ $champion['games'] }}</b>game</span>
                                    <span class="text-center"><b class="block text-lg leading-tight {{ $tone($champion['winrate']) }}">{{ $champion['winrate'] }}%</b>winrate</span>
                                    <span class="text-right"><b class="block text-lg leading-tight text-white">{{ \App\Support\Format::number($champion['kda'], 2) }}</b>KDA</span>
                                </span>
                                <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-rose-400/30"><span class="block h-full bg-emerald-400" style="width: {{ $champion['winrate'] }}%"></span></span>
                                <span class="mt-3 flex items-center gap-2.5 border-t border-slate-800 pt-2.5">
                                    <x-profile-icon :player="$king['player']" size="size-8" class="ring-2! ring-amber-700!" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-white">👑 {{ $king['player']->name }}</span>
                                        <span class="block text-[11px] tabular-nums text-slate-400">{{ $king['games'] }} game · {{ $king['winrate'] }}% menang</span>
                                    </span>
                                    <span class="flex -space-x-1.5">
                                        @foreach (array_slice($champion['players'], 1) as $entry)
                                            <span title="{{ $entry['player']->name }}: {{ $entry['games'] }} game, {{ $entry['winrate'] }}% menang"><x-profile-icon :player="$entry['player']" size="size-6" /></span>
                                        @endforeach
                                    </span>
                                </span>
                                <span class="mt-2 block text-right text-[11px] font-bold text-sky-400">Lihat build →</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            @if (count($champions) > $firstCards)
                <div class="mt-3 text-center" x-show="! wanted">
                    <button type="button" @click="all = ! all"
                            class="rounded-lg border border-slate-700 bg-slate-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-800"
                            x-text="all ? 'Tampilkan lebih sedikit' : 'Tampilkan semua ({{ count($champions) }})'">Tampilkan semua ({{ count($champions) }})</button>
                </div>
            @endif
        @endif
    </div>

    @if (count($favourites) > 0)
        <h2 class="mt-7 text-lg font-semibold text-white">Andalan tiap member</h2>
        <ul class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($favourites as $favourite)
                <li>
                    <a href="{{ $build($favourite, $favourite['player']->id) }}" class="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/60 p-3 transition hover:border-sky-500">
                        <x-champion-icon :name="$favourite['champion_name']" :id="$favourite['champion_id']" size="size-11" />
                        <span class="min-w-0 text-[11px] tabular-nums text-slate-400">
                            <span class="block truncate text-sm font-semibold text-white">{{ $favourite['player']->name }}</span>
                            <span class="block truncate">{{ $name($favourite) }} · {{ $favourite['games'] }} game</span>
                            <span class="block {{ $tone($favourite['winrate']) }}">{{ $favourite['winrate'] }}% menang</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif

    <p class="mt-4 text-xs text-slate-500">Remake tidak dihitung. Urutan winrate dan KDA, juga tiga sorotan selain paling sering, hanya untuk champion dengan minimal {{ $minGames }} game.</p>
@endsection
