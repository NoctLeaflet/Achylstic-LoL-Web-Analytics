@extends('layouts.app')

@section('title', 'Build member · '.config('app.name'))
@section('description', 'Rune, item, dan spell yang dipakai member grup di tiap champion, lengkap dengan winrate-nya.')

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        // What the search matches: the Riot name ("MonkeyKing") and the shown one ("Wukong"),
        // without spaces and punctuation, so "lee sin", "leesin" and "kaisa" all work.
        $names = $dragon->championNames();
        $name = fn (array $c) => $names[$c['champion_id']] ?? $c['name'];
        $plain = fn (string $text) => preg_replace('/[^a-z0-9]/', '', mb_strtolower($text));
        $keys = array_map(fn (array $c) => $plain($c['name']).' '.$plain($names[$c['champion_id']] ?? ''), $champions);
        $current = ['player' => $member?->id, 'mode' => $mode?->slug(), 'sort' => $sort === 'games' ? null : $sort, 'lane' => $lane];
        $url = fn (array $extra) => route('builds', array_filter(array_merge($current, $extra)));
        $show = fn (array $c) => route('builds.show', array_filter(['championId' => $c['champion_id'], 'player' => $member?->id, 'mode' => $mode?->slug()]));
        $tone = fn (int $winrate) => $winrate >= 50 ? 'text-emerald-400' : 'text-rose-400';
        $tabs = 'inline-flex flex-wrap gap-1 rounded-lg border border-slate-800 bg-slate-900/60 p-1';
        $tab = fn (bool $on) => 'rounded-md px-2.5 py-1.5 text-xs font-bold sm:px-3 '.($on ? 'bg-sky-900 text-sky-200' : 'text-slate-400 hover:text-slate-200');
        $chip = fn (bool $on) => 'flex items-center gap-2 rounded-full border text-xs font-bold backdrop-blur transition '.($on ? 'border-sky-500 bg-sky-900 text-white' : 'border-slate-700 bg-slate-950/80 text-slate-400 hover:text-slate-200');
        $backdrop = array_slice($recipes ?: $champions, 0, 5);
    @endphp

    <div x-data="{ q: '', all: false, keys: @js($keys), get wanted() { return this.q.toLowerCase().replace(/[^a-z0-9]/g, '') } }">
        <header class="relative overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 px-4 py-6 text-center sm:py-8">
            <div class="absolute inset-0 flex opacity-50" aria-hidden="true">
                @foreach ($backdrop as $champion)
                    @if ($splash = $dragon->championSplash($champion['name'], $champion['champion_id']))
                        <img src="{{ $splash }}" alt="" class="h-full min-w-0 flex-1 object-cover object-top">
                    @endif
                @endforeach
            </div>
            <div class="absolute inset-0 bg-radial from-slate-950/90 from-20% to-slate-950/55" aria-hidden="true"></div>

            <div class="relative">
                <h1 class="text-2xl font-bold tracking-tight text-white sm:text-3xl">Mau main apa hari ini?</h1>
                <p class="mt-1 text-sm text-slate-300">
                    Contek rune, item, dan spell dari game {{ $member ? $member->name : 'teman sendiri' }}{{ $mode ? ' di '.$mode->label() : '' }}.
                </p>

                <label for="champion-search" class="sr-only">Cari champion</label>
                <input id="champion-search" type="search" x-model="q" autocomplete="off" placeholder="Cari champion..."
                       @keydown.enter.prevent="[...$root.querySelectorAll('li[data-search] a')].find(a => a.offsetParent)?.click()"
                       class="mx-auto mt-4 block w-full max-w-lg rounded-full border border-slate-600 bg-slate-950/90 px-5 py-3 text-base text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">

                <nav class="mt-3.5 flex flex-wrap justify-center gap-2" aria-label="Filter member">
                    <a href="{{ $url(['player' => null]) }}" class="{{ $chip($member === null) }} px-3.5 py-2" @if ($member === null) aria-current="true" @endif>Semua member</a>
                    @foreach ($members as $m)
                        <a href="{{ $url(['player' => $m->id]) }}" class="{{ $chip($member?->id === $m->id) }} py-1 pl-1 pr-3.5" @if ($member?->id === $m->id) aria-current="true" @endif>
                            <x-profile-icon :player="$m" size="size-7" />{{ $m->name }}
                        </a>
                    @endforeach
                </nav>

                <form method="GET" action="{{ route('builds') }}" class="mt-3">
                    @foreach (array_filter(['player' => $member?->id, 'sort' => $current['sort'], 'lane' => $lane]) as $key => $value)
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endforeach
                    <label for="b-mode" class="sr-only">Mode game</label>
                    <select id="b-mode" name="mode" onchange="this.form.submit()"
                            class="rounded-full border border-slate-700 bg-slate-950/90 px-3 py-1.5 text-xs font-bold text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                        <option value="">Semua mode</option>
                        @foreach ($modes as $m)
                            <option value="{{ $m->slug() }}" @selected($mode === $m)>{{ $m->label() }}</option>
                        @endforeach
                    </select>
                    <noscript><button type="submit" class="ml-2 rounded-md border border-slate-700 px-3 py-1.5 text-xs text-slate-200">Terapkan</button></noscript>
                </form>
            </div>
        </header>

        @if (session('notice'))
            <p role="status" class="mt-3 rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">{{ session('notice') }}</p>
        @endif

        @if ($total === 0)
            <p class="mt-6 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">Belum ada game untuk pilihan ini.</p>
        @else
            @if (count($recipes) > 0)
                <section x-show="! wanted" aria-labelledby="recipes-heading">
                    <h2 id="recipes-heading" class="mt-6 text-lg font-semibold text-white">🔥 Resep paling manjur</h2>
                    <p class="text-xs text-slate-400">Winrate tertinggi, minimal {{ $recipeMinGames }} game</p>
                    <div class="mt-3 grid gap-3 md:grid-cols-3">
                        @foreach ($recipes as $champion)
                            <a href="{{ $show($champion) }}" class="fx-lift block rounded-2xl border border-amber-700/80 bg-slate-900 shadow-[0_0_28px_rgba(245,158,11,0.09)]" style="--fx:#fbbf24">
                                <span class="relative block h-28">
                                    @if ($splash = $dragon->championSplash($champion['name'], $champion['champion_id']))
                                        <img src="{{ $splash }}" alt="" loading="lazy" class="size-full object-cover object-[center_20%]">
                                    @endif
                                    <span class="absolute inset-0 bg-linear-to-b from-transparent from-35% to-slate-900"></span>
                                    <span class="absolute right-2 top-2 rounded-full bg-slate-950/85 px-2.5 py-0.5 text-[11px] font-extrabold text-amber-400">{{ $champion['winrate'] }}% menang</span>
                                    <span class="absolute bottom-1 left-3 block">
                                        <span class="block text-lg font-bold leading-tight text-white">{{ $name($champion) }}</span>
                                        <span class="block text-[11px] text-slate-300">{{ \App\Services\Stats\Lanes::LABELS[$champion['lane']] ?? 'Tanpa lane' }} · {{ $champion['games'] }} game</span>
                                    </span>
                                </span>
                                <span class="block px-3 pb-3 pt-2.5">
                                    @include('builds.partials.kit', ['champion' => $champion, 'key' => 'size-9', 'item' => 'size-8', 'spell' => 'size-6'])
                                    <span class="mt-2.5 flex items-center gap-2 border-t border-slate-800 pt-2.5 text-xs text-slate-400">
                                        <x-profile-icon :player="$champion['expert']" size="size-7" class="ring-2! ring-amber-700!" />
                                        Paling jago: <b class="text-white">{{ $champion['expert']->name }}</b>
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <div id="daftar" class="mt-6 flex scroll-mt-20 flex-wrap items-center justify-between gap-3">
                <nav class="{{ $tabs }}" aria-label="Filter lane">
                    <a href="{{ $url(['lane' => null]) }}#daftar" class="{{ $tab($lane === null) }}" @if ($lane === null) aria-current="true" @endif>Semua</a>
                    @foreach ($lanes as $slug => $position)
                        <a href="{{ $url(['lane' => $slug]) }}#daftar" class="{{ $tab($lane === $slug) }}" @if ($lane === $slug) aria-current="true" @endif>{{ \App\Services\Stats\Lanes::LABELS[$position] }}</a>
                    @endforeach
                </nav>
                <nav class="{{ $tabs }}" aria-label="Urutan">
                    @foreach ($sorts as $value => $label)
                        <a href="{{ $url(['sort' => $value === 'games' ? null : $value]) }}#daftar" class="{{ $tab($sort === $value) }}" @if ($sort === $value) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            @if (count($champions) === 0)
                <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">
                    {{ $sort === 'winrate' ? 'Belum ada champion dengan minimal '.$winrateMinGames.' game untuk pilihan ini.' : 'Belum ada champion untuk pilihan ini.' }}
                </p>
            @else
                <p x-cloak x-show="! keys.some(k => k.includes(wanted))" role="status"
                   class="mt-3 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">
                    Tidak ada champion bernama "<span x-text="q"></span>" di daftar ini.
                </p>

                <ul class="mt-3 grid gap-2.5 lg:grid-cols-2">
                    @foreach ($champions as $index => $champion)
                        <li class="min-w-0" data-search="{{ $keys[$index] }}" @if ($index >= $firstRows) x-cloak @endif
                            x-show="wanted ? keys[{{ $index }}].includes(wanted) : (all || {{ $index }} < {{ $firstRows }})">
                            <a href="{{ $show($champion) }}" class="fx-lift flex h-full items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/60 p-2.5" style="--fx:#38bdf8">
                                <x-champion-icon :name="$champion['name']" :id="$champion['champion_id']" size="size-12 sm:size-14" />
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-baseline justify-between gap-2">
                                        <span class="truncate font-semibold text-white">{{ $name($champion) }}</span>
                                        <span class="shrink-0 text-xs tabular-nums text-slate-400">{{ $champion['games'] }} game · <b class="{{ $tone($champion['winrate']) }}">{{ $champion['winrate'] }}%</b></span>
                                    </span>
                                    <span class="mt-1.5 block">
                                        @include('builds.partials.kit', ['champion' => $champion, 'key' => 'size-7', 'item' => 'size-6 sm:size-7', 'spell' => 'size-5'])
                                    </span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if (count($champions) > $firstRows)
                    <div class="mt-3 text-center" x-show="! wanted">
                        <button type="button" @click="all = ! all"
                                class="rounded-lg border border-slate-700 bg-slate-900 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-800"
                                x-text="all ? 'Tampilkan lebih sedikit' : 'Tampilkan semua ({{ count($champions) }})'">Tampilkan semua ({{ count($champions) }})</button>
                    </div>
                @endif
            @endif

            <div class="mt-6 grid gap-3 md:grid-cols-2">
                @foreach ([['Item favorit grup', $items, 'rounded-md'], ['Rune utama favorit', $keystones, 'rounded-full bg-slate-800']] as [$heading, $favourites, $shape])
                    <section class="min-w-0 rounded-xl border border-slate-800 bg-slate-900/50 p-4">
                        <h2 class="text-sm font-semibold text-white">{{ $member ? str_replace('grup', $member->name, $heading) : $heading }}</h2>
                        <ul class="mt-1 divide-y divide-slate-800/70">
                            @forelse ($favourites as $favourite)
                                <li class="flex items-center gap-3 py-2">
                                    @if ($favourite['icon'])
                                        <img src="{{ $favourite['icon'] }}" alt="" loading="lazy" class="size-8 shrink-0 {{ $shape }}">
                                    @endif
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-white">{{ $favourite['name'] }}</span>
                                        <span class="block text-xs tabular-nums text-slate-400">{{ $favourite['games'] }} game</span>
                                    </span>
                                    <span class="text-sm font-bold tabular-nums {{ $tone($favourite['winrate']) }}">{{ $favourite['winrate'] }}%</span>
                                </li>
                            @empty
                                <li class="py-2 text-xs text-slate-400">Belum ada data.</li>
                            @endforelse
                        </ul>
                    </section>
                @endforeach
            </div>

            <p class="mt-4 text-xs text-slate-500">
                Datanya hanya dari game member grup, jadi jumlah sampelnya kecil. Itu bukan statistik global; anggap sebagai gambaran kebiasaan kalian sendiri.
            </p>
        @endif
    </div>
@endsection
