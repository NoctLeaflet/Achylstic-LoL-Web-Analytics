@extends('layouts.app')

@section('title', ($a && $b ? "Duel {$a->name} vs {$b->name}" : 'Duel 1 lawan 1').' · '.config('app.name'))
@section('description', 'Adu dua teman ronde per ronde: skor, KDA, damage, CS, vision, winrate, dan vonisnya.')

@section('content')
    @php
        $select = 'w-full rounded-lg border bg-slate-950 px-3 py-2 text-sm font-semibold text-white focus:outline-none focus:ring-1';
        $query = fn (array $change) => route('duel', array_filter(array_merge([
            'a' => $a?->id, 'b' => $b?->id, 'period' => $allTime ? 'all' : null, 'mode' => $mode?->slug(),
        ], $change)));
        $tab = fn (bool $on) => 'rounded-md px-3 py-1 font-medium transition '.($on ? 'bg-sky-500/20 text-sky-300' : 'text-slate-400 hover:text-slate-200');
    @endphp

    <div class="mx-auto w-full max-w-3xl">
        <h1 class="text-2xl font-semibold tracking-tight text-white">Duel 1 lawan 1</h1>
        <p class="mt-1 text-sm text-slate-400">Adu dua teman, ronde per ronde.</p>

        <form method="GET" action="{{ route('duel') }}" class="mt-4 grid items-center gap-2 sm:grid-cols-[1fr_auto_1fr]">
            @if ($allTime) <input type="hidden" name="period" value="all"> @endif
            @if ($mode) <input type="hidden" name="mode" value="{{ $mode->slug() }}"> @endif

            <label for="duel-a" class="sr-only">Pemain pertama</label>
            <select id="duel-a" name="a" onchange="this.form.submit()" class="{{ $select }} border-sky-700 focus:ring-sky-500">
                <option value="">Pilih pemain...</option>
                @foreach ($players as $p)
                    <option value="{{ $p->id }}" @selected($a?->id === $p->id) @disabled($b?->id === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>

            <span class="text-center text-xs font-extrabold tracking-[0.2em] text-slate-500">VS</span>

            <label for="duel-b" class="sr-only">Pemain kedua</label>
            <select id="duel-b" name="b" onchange="this.form.submit()" class="{{ $select }} border-orange-700 focus:ring-orange-500">
                <option value="">Pilih lawan...</option>
                @foreach ($players as $p)
                    <option value="{{ $p->id }}" @selected($b?->id === $p->id) @disabled($a?->id === $p->id)>{{ $p->name }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="rounded-md border border-slate-700 px-3 py-1.5 text-sm text-slate-200">Adu</button></noscript>
        </form>

        <div class="mt-3 flex flex-wrap justify-between gap-2 text-sm">
            <nav class="inline-flex flex-wrap gap-0.5 rounded-lg border border-slate-800 bg-slate-900 p-1" aria-label="Periode">
                <a href="{{ $query(['period' => null]) }}" class="{{ $tab(! $allTime) }}">{{ \App\Services\Stats\Duel::RECENT_DAYS }} hari</a>
                <a href="{{ $query(['period' => 'all']) }}" class="{{ $tab($allTime) }}">Semua waktu</a>
            </nav>
            <nav class="inline-flex flex-wrap gap-0.5 rounded-lg border border-slate-800 bg-slate-900 p-1" aria-label="Mode game">
                <a href="{{ $query(['mode' => null]) }}" class="{{ $tab($mode === null) }}">Semua mode</a>
                @foreach ($modes as $m)
                    <a href="{{ $query(['mode' => $m->slug()]) }}" class="{{ $tab($mode === $m) }}">{{ $m->label() }}</a>
                @endforeach
            </nav>
        </div>

        @if ($duel === null)
            <p class="mt-6 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">Pilih dua pemain untuk memulai duel.</p>
        @elseif (! $duel['ready'])
            <div class="mt-6 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">
                @foreach (['a' => $a, 'b' => $b] as $side => $player)
                    @if ($duel['games'][$side] < \App\Services\Stats\Duel::MIN_GAMES)
                        <p>{{ $player->name }} baru main {{ $duel['games'][$side] }} game{{ $allTime ? '' : ' dalam '.\App\Services\Stats\Duel::RECENT_DAYS.' hari ini' }}, butuh minimal {{ \App\Services\Stats\Duel::MIN_GAMES }}.</p>
                    @endif
                @endforeach
                <p class="mt-2">{{ $allTime ? 'Pilih mode atau lawan yang lain.' : 'Pilih "Semua waktu" atau lawan yang lain.' }}</p>
            </div>
        @else
            {{-- Arena --}}
            <section class="mt-4 grid grid-cols-[1fr_auto_1fr] items-center gap-2 rounded-2xl border border-slate-800 bg-gradient-to-r from-sky-950 via-slate-900 to-orange-950 p-4 text-center sm:gap-4 sm:p-5" aria-label="Hasil duel">
                @foreach (['a' => $a, 'b' => $b] as $side => $player)
                    <a href="{{ route('players.show', $player) }}" @class(['min-w-0', 'order-1' => $side === 'a', 'order-3' => $side === 'b'])>
                        <span class="block h-7 text-xl" aria-hidden="true">{{ $duel['winner'] === $side ? '👑' : '' }}</span>
                        <x-profile-icon :player="$player" size="size-16 sm:size-20" :class="'mx-auto ring-4 '.($side === 'a' ? 'ring-sky-400!' : 'ring-orange-400!')" />
                        <span class="mt-2 block truncate text-base font-extrabold text-white sm:text-lg">{{ $player->name }}</span>
                        <span class="block text-xs text-slate-400">{{ $ranks[$side] ?? 'Unranked' }} · {{ $duel['games'][$side] }} game</span>
                        @if ($duel['winner'] === $side) <span class="sr-only">Pemenang</span> @endif
                    </a>
                @endforeach
                <div class="order-2">
                    <p class="whitespace-nowrap text-3xl font-black tabular-nums sm:text-5xl">
                        <span class="text-sky-400">{{ $duel['points']['a'] }}</span>
                        <span class="text-2xl text-slate-500">:</span>
                        <span class="text-orange-400">{{ $duel['points']['b'] }}</span>
                    </p>
                    @if ($duel['points']['draws'] > 0)
                        <p class="text-xs font-extrabold uppercase tracking-widest text-slate-500">{{ $duel['points']['draws'] }} seri</p>
                    @endif
                </div>
            </section>

            {{-- Verdict --}}
            <section class="mt-3 rounded-xl border border-amber-600/60 bg-gradient-to-r from-amber-950/70 to-slate-900 px-4 py-3">
                <h2 class="text-xs font-black uppercase tracking-widest text-amber-300">Vonis · {{ ['telak' => 'Menang telak', 'tipis' => 'Menang tipis', 'seri' => 'Seri'][$duel['verdict']] }}</h2>
                @if ($duel['joke'])
                    <p class="mt-1 italic text-white">💬 {{ $duel['joke'] }}</p>
                @endif
            </section>

            {{-- Rounds --}}
            <ol class="mt-3 divide-y divide-slate-800/70 overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                @foreach ($duel['rounds'] as $round)
                    <li class="px-4 py-3">
                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                            <p @class(['text-base font-bold tabular-nums sm:text-lg', 'text-sky-400' => $round['winner'] === 'a', 'text-slate-400' => $round['winner'] !== 'a'])>{{ $round['a'] }}@if ($round['winner'] === 'a') <span class="text-xs" aria-label="menang ronde">✔</span>@endif</p>
                            <p class="text-center text-xs font-extrabold uppercase tracking-wide text-white">
                                {{ $round['label'] }}
                                @if ($round['note'])
                                    <span class="block text-[11px] font-medium normal-case tracking-normal text-slate-500">{{ $round['note'] }}</span>
                                @endif
                            </p>
                            <p @class(['text-right text-base font-bold tabular-nums sm:text-lg', 'text-orange-400' => $round['winner'] === 'b', 'text-slate-400' => $round['winner'] !== 'b'])>{{ $round['b'] }}@if ($round['winner'] === 'b') <span class="text-xs" aria-label="menang ronde">✔</span>@endif</p>
                        </div>
                        <div class="mt-2 flex h-1.5 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">
                            <div @class(['h-full', 'bg-sky-400' => $round['winner'] === 'a', 'bg-slate-700' => $round['winner'] !== 'a']) style="width: {{ $round['share'] }}%"></div>
                            <div @class(['h-full flex-1', 'bg-orange-400' => $round['winner'] === 'b', 'bg-slate-700' => $round['winner'] !== 'b'])></div>
                        </div>
                    </li>
                @endforeach
            </ol>

            @if (! collect($duel['rounds'])->contains('key', 'versus'))
                <p class="mt-2 text-xs text-slate-500">Mereka belum pernah berhadapan pada pilihan ini, jadi ronde "Saling melawan" tidak dihitung.</p>
            @endif

            <div class="mt-4 flex flex-wrap justify-center gap-2" x-data="{ copied: false }">
                <a href="{{ $query(['a' => $b->id, 'b' => $a->id]) }}" class="rounded-lg border border-violet-500/50 bg-violet-500/10 px-4 py-2 text-sm font-semibold text-violet-300 hover:bg-violet-500/20">⇄ Tukar posisi</a>
                <button type="button" class="rounded-lg border border-violet-500/50 bg-violet-500/10 px-4 py-2 text-sm font-semibold text-violet-300 hover:bg-violet-500/20"
                        @click="navigator.share ? navigator.share({ title: document.title, url: location.href }).catch(() => {}) : navigator.clipboard.writeText(location.href).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                    <span x-show="! copied">Salin link duel</span>
                    <span x-show="copied" x-cloak>Tautan disalin!</span>
                </button>
            </div>
        @endif
    </div>
@endsection
