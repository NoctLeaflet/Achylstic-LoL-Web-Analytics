@extends('layouts.app')

@section('title', 'Synergy · '.config('app.name'))
@section('description', 'Pasangan teman yang paling klop saat satu tim, lengkap dengan peta kecocokan.')

@section('content')
    @php
        $tags = [
            'great' => 'bg-emerald-900 text-emerald-300',
            'good' => 'bg-blue-900 text-blue-300',
            'ok' => 'bg-slate-700 text-slate-200',
            'weak' => 'bg-orange-950 text-orange-300',
            'bad' => 'bg-rose-950 text-rose-300',
        ];
        $heat = fn (float $winrate) => match (true) {
            $winrate >= 60 => 'bg-emerald-800 text-emerald-100',
            $winrate >= 52 => 'bg-teal-900 text-teal-100',
            $winrate >= 48 => 'bg-slate-700 text-slate-100',
            $winrate >= 40 => 'bg-orange-900 text-orange-100',
            default => 'bg-rose-900 text-rose-100',
        };
        $percent = fn (float $winrate) => rtrim(rtrim(number_format($winrate, 1), '0'), '.').'%';
        $podium = array_slice($ranked, 0, 3);
    @endphp

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-white">Synergy</h1>
            <p class="mt-1 text-sm text-slate-400">
                Siapa yang paling klop saat satu tim (minimal {{ $minGames }} game bersama){{ $mode ? ', '.$mode->label() : '' }}.
            </p>
        </div>

        <form method="GET" action="{{ route('duos') }}" class="flex flex-wrap items-center gap-2">
            <a href="{{ route('formation') }}" class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1.5 text-sm font-medium text-amber-300 transition hover:bg-amber-500/20">🏆 Formasi 5 terbaik</a>
            <label for="duo-mode" class="sr-only">Mode game</label>
            <select id="duo-mode" name="mode" onchange="this.form.submit()"
                    class="rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                <option value="">Semua mode</option>
                @foreach ($modes as $m)
                    <option value="{{ $m->slug() }}" @selected($mode === $m)>{{ $m->label() }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="ml-2 rounded-md border border-slate-700 px-3 py-1.5 text-sm text-slate-200">Terapkan</button></noscript>
        </form>
    </div>

    @if ($ranked === [])
        <p class="mt-6 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">
            Belum ada duo dengan minimal {{ $minGames }} game bersama.
        </p>
    @else
        {{-- Podium: second, first, third on wide screens; in order on phones --}}
        <ol class="mt-5 grid items-end gap-3 md:grid-cols-[1fr_1.18fr_1fr]">
            @foreach ($podium as $i => $pair)
                <li @class([
                    'rounded-2xl border bg-gradient-to-b from-slate-800/70 to-slate-900/60 p-4 text-center',
                    'border-amber-600 pt-6 shadow-[0_0_34px_rgb(245_158_11/0.15)] md:order-2' => $i === 0,
                    'border-slate-800 md:order-1' => $i === 1,
                    'border-slate-800 md:order-3' => $i === 2,
                ])>
                    <p class="text-2xl" aria-label="Peringkat {{ $i + 1 }}">{{ ['🥇', '🥈', '🥉'][$i] }}</p>
                    <div class="mt-1 flex justify-center -space-x-3">
                        <x-profile-icon :player="$pair['first']" :size="$i === 0 ? 'size-16' : 'size-13'" />
                        <x-profile-icon :player="$pair['second']" :size="$i === 0 ? 'size-16' : 'size-13'" />
                    </div>
                    <p class="mt-2 font-extrabold text-white">
                        <a href="{{ route('players.show', $pair['first']) }}" class="hover:text-sky-300">{{ $pair['first']->name }}</a>
                        <span class="text-slate-600">&amp;</span>
                        <a href="{{ route('players.show', $pair['second']) }}" class="hover:text-sky-300">{{ $pair['second']->name }}</a>
                    </p>
                    <div @class(['mx-auto my-2.5 grid place-items-center rounded-full', 'size-26' => $i === 0, 'size-22' => $i !== 0])
                         style="background: conic-gradient(var(--color-emerald-400) {{ $pair['winrate'] }}%, rgb(251 113 133 / 0.35) 0)">
                        <span class="grid size-[70%] place-items-center rounded-full bg-slate-900 text-lg font-black tabular-nums text-white">{{ round($pair['winrate']) }}%</span>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold {{ $tags[$pair['level']] }}">{{ $pair['label'] }}</span>
                    <p class="mt-1.5 text-xs text-slate-400">{{ $pair['wins'] }} menang {{ $pair['losses'] }} kalah{{ $pair['lanes'] ? ' · '.$pair['lanes'] : '' }}</p>
                    <div class="mt-2 flex items-center justify-center gap-1.5 text-[11px] text-slate-500">
                        sering pakai
                        @foreach ($pair['champions'] as $champion)
                            <x-champion-icon :name="$champion['name']" :id="$champion['id']" size="size-7" />
                        @endforeach
                    </div>
                    @if ($pair['joke'] ?? null)
                        <p class="mt-2.5 border-t border-slate-800 pt-2 text-xs italic text-slate-200">💬 {{ $pair['joke'] }}</p>
                    @endif
                </li>
            @endforeach
        </ol>

        <div class="mt-3.5 grid gap-3 md:grid-cols-3">
            @foreach ([
                ['Paling sering bareng', 'text-sky-400', $mostPlayed, $mostPlayed ? $mostPlayed['games'].' game satu tim' : null],
                ['🔥 Lagi panas', 'text-emerald-400', $hot, $hot ? 'menang '.$hot['streak'].' game beruntun' : null],
                ['🥶 Perlu terapi', 'text-rose-400', $therapy, $therapy ? $percent($therapy['winrate']).' dari '.$therapy['games'].' game' : null],
            ] as [$title, $colour, $pair, $text])
                @if ($pair)
                    <article class="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/60 px-3.5 py-3">
                        <div class="flex -space-x-3">
                            <x-profile-icon :player="$pair['first']" size="size-10" />
                            <x-profile-icon :player="$pair['second']" size="size-10" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-[10px] font-extrabold uppercase tracking-widest {{ $colour }}">{{ $title }}</h2>
                            <p class="truncate font-bold text-white">{{ $pair['first']->name }} &amp; {{ $pair['second']->name }}</p>
                            <p class="text-xs text-slate-400">{{ $text }}</p>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>

        <section id="pasangan" class="mt-7 scroll-mt-20" aria-labelledby="pairs-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="pairs-heading" class="text-lg font-semibold text-white">Semua pasangan</h2>
                <nav class="flex gap-1 rounded-lg border border-slate-800 bg-slate-900/60 p-1 text-xs font-bold" aria-label="Urutkan pasangan">
                    @foreach ($sorts as $key => $label)
                        <a href="{{ route('duos', array_filter(['mode' => $mode?->slug(), 'sort' => $key === 'winrate' ? null : $key])) }}#pasangan"
                           @class(['rounded-md px-3 py-1.5', 'bg-sky-900 text-sky-200' => $sort === $key, 'text-slate-400 hover:text-white' => $sort !== $key])
                           @if ($sort === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>

            @if ($list === [])
                <p class="mt-3 text-sm text-slate-500">Semua pasangan yang punya cukup game sudah ada di podium.</p>
            @else
                <div x-data="{ all: false }">
                <ol class="mt-3 grid gap-2.5 md:grid-cols-2">
                    @foreach ($list as $pair)
                        <li class="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/60 px-3 py-2.5" @if ($loop->index >= 10) x-show="all" x-cloak @endif>
                            <span class="w-6 flex-none font-extrabold tabular-nums text-slate-500">{{ $pair['place'] }}</span>
                            <div class="flex -space-x-3">
                                <x-profile-icon :player="$pair['first']" size="size-9" />
                                <x-profile-icon :player="$pair['second']" size="size-9" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-x-2 text-[13px] font-bold text-white">
                                    <span>{{ $pair['first']->name }} &amp; {{ $pair['second']->name }}</span>
                                    <span class="rounded-full px-2 py-px text-[10px] font-extrabold {{ $tags[$pair['level']] }}">{{ $pair['label'] }}</span>
                                </p>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-rose-400/40" aria-hidden="true"><div class="h-full bg-emerald-400" style="width: {{ $pair['winrate'] }}%"></div></div>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $pair['wins'] }}M {{ $pair['losses'] }}K{{ $pair['lanes'] ? ' · '.$pair['lanes'] : '' }}</p>
                            </div>
                            <p class="flex-none text-base font-black tabular-nums text-white">{{ $percent($pair['winrate']) }}</p>
                        </li>
                    @endforeach
                </ol>
                @if (count($list) > 10)
                    <button type="button" @click="all = ! all" :aria-expanded="all" class="mx-auto mt-3 block rounded-lg border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-300 hover:border-slate-500 hover:text-white">
                        <span x-show="! all">Tampilkan semua ({{ count($list) }})</span><span x-show="all" x-cloak>Tampilkan lebih sedikit</span>
                    </button>
                @endif
                </div>
            @endif

            @if ($unranked > 0)
                <p class="mt-2 text-xs text-slate-500">{{ $unranked }} duo lain belum punya {{ $minGames }} game bersama.</p>
            @endif
        </section>

        <section class="mt-7" aria-labelledby="map-heading" x-data="{ detail: '' }">
            <h2 id="map-heading" class="text-lg font-semibold text-white">Peta kecocokan</h2>
            <div class="mt-3 overflow-x-auto rounded-xl border border-slate-800 bg-slate-900/60 p-3">
                <table class="mx-auto border-separate border-spacing-1 text-xs">
                    <thead>
                        <tr>
                            <td></td>
                            @foreach ($players as $player)
                                <th scope="col" class="px-1 font-bold text-slate-400">
                                    <x-profile-icon :player="$player" size="size-7" class="mx-auto mb-0.5" />
                                    <span class="block max-w-16 truncate">{{ $player->name }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($players as $row)
                            <tr>
                                <th scope="row" class="sticky left-0 max-w-24 truncate bg-slate-900 pr-1 text-right font-bold text-slate-400">{{ $row->name }}</th>
                                @foreach ($players as $column)
                                    @php $pair = $map[$row->id][$column->id] ?? null; @endphp
                                    @if ($row->is($column))
                                        <td class="h-9 w-14"></td>
                                    @elseif ($pair === null)
                                        <td class="h-9 w-14 rounded-lg bg-slate-950/60 text-center text-slate-600">·</td>
                                    @else
                                        @php $text = "{$row->name} & {$column->name}: {$pair['wins']} menang {$pair['losses']} kalah ({$percent($pair['winrate'])} dari {$pair['games']} game)"; @endphp
                                        <td class="h-9 w-14 rounded-lg text-center font-extrabold tabular-nums {{ $heat($pair['winrate']) }}">
                                            <button type="button" class="size-full min-h-9" title="{{ $text }}" @click="detail = @js($text)">{{ round($pair['winrate']) }}%</button>
                                        </td>
                                    @endif
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-center text-xs text-slate-500" x-show="! detail">Hijau = sering menang bareng, merah = sering kalah. Titik = belum {{ $minGames }} game. Tekan kotak untuk melihat rekornya.</p>
            <p class="mt-2 text-center text-sm font-semibold text-white" x-show="detail" x-cloak x-text="detail" aria-live="polite"></p>
        </section>

        <p class="mt-4 text-xs text-slate-500">Remake tidak dihitung. Winrate dari sedikit game ditarik ke arah 50% untuk pemeringkatan.</p>
    @endif
@endsection
