@extends('layouts.app')

@section('title', 'Rekap '.$recap['month']->translatedFormat('F Y').' · '.config('app.name'))
@section('description', 'Cerita sebulan grup: MVP, pendaki LP, duo, game paling gila, dan momen sial.')

@section('content')
    @php
        $catalog = \App\Services\Challenges\ChallengeCatalog::MISSIONS;
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        $gradients = [
            'cover' => 'from-blue-900 via-indigo-950', 'mvp' => 'from-yellow-700 via-amber-950', 'climber' => 'from-emerald-700 via-emerald-950',
            'champions' => 'from-purple-700 via-violet-950', 'duo' => 'from-pink-700 via-pink-950', 'game' => 'from-orange-700 via-orange-950',
            'unlucky' => 'from-slate-600 via-slate-800', 'habits' => 'from-cyan-700 via-cyan-950', 'collector' => 'from-amber-700 via-orange-950',
        ];
        $short = mb_strtoupper($recap['month']->translatedFormat('M Y'));
        $champion = fn (?int $id, string $name) => $dragon->championIcon($name, $id);
    @endphp

    <div class="mx-auto w-full max-w-5xl" x-data="recapExport('rekap-bulanan-{{ $selected }}')" data-sheet-title="ACHYLSTIC · REKAP {{ $short }}">
        <x-back-link :fallback="route('leaderboard')" />

        <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-white">Rekap bulanan</h1>
                <p class="mt-1 text-sm text-slate-400">
                    {{ $recap['month']->translatedFormat('F Y') }}{{ $recap['running'] ? ' · masih berjalan' : '' }}. Cerita sebulan grup, tinggal di-screenshot.
                </p>
            </div>
            <div class="flex items-center gap-2" x-data="{ copied: false }">
                @if (count($months) > 0)
                    <form method="GET" action="{{ route('monthly') }}">
                        <label for="month" class="sr-only">Bulan</label>
                        <select id="month" name="bulan" onchange="this.form.submit()"
                                class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm font-semibold text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                            @foreach ($months as $m)
                                <option value="{{ $m }}" @selected($m === $selected)>{{ \Carbon\CarbonImmutable::createFromFormat('!Y-m', $m)->translatedFormat('F Y') }}</option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="ml-1 rounded-md border border-slate-700 px-3 py-1.5 text-sm text-slate-200">Lihat</button></noscript>
                    </form>
                @endif
                <button type="button" class="rounded-lg border border-violet-500/50 bg-violet-500/10 px-3 py-1.5 text-sm font-semibold text-violet-300 hover:bg-violet-500/20"
                        @click="navigator.clipboard.writeText(@js(route('monthly', ['bulan' => $selected]))).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                    <span x-show="! copied">Salin link</span>
                    <span x-show="copied" x-cloak>Tautan disalin!</span>
                </button>
            </div>
        </div>

        @if ($recap['cards'] === [])
            <p class="mt-6 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">Belum ada game pada bulan ini.</p>
        @else
            {{-- Swiped one by one on a phone, side by side on wider screens --}}
            <div class="-mx-4 mt-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-2 md:mx-0 md:grid md:grid-cols-2 md:overflow-visible md:px-0 lg:grid-cols-3">
                @foreach ($recap['cards'] as $card)
                    <article data-save-card class="relative flex aspect-[4/5] shrink-0 basis-[84%] snap-center flex-col items-center justify-center overflow-hidden rounded-2xl border border-white/10 bg-gradient-to-br {{ $gradients[$card['key']] }} to-slate-950 px-4 pb-8 pt-10 text-center text-white md:basis-auto">
                        <button type="button" data-save-ignore @click="save('png', $el.closest('article'))" :disabled="busy !== null" title="Simpan kartu ini (PNG)" aria-label="Simpan kartu ini sebagai PNG"
                                class="absolute right-2 top-2 grid size-7 place-items-center rounded-full bg-black/35 text-sm text-white/80 transition hover:bg-black/55 hover:text-white disabled:opacity-40">⬇</button>
                        <h2 class="absolute inset-x-0 top-4 text-[11px] font-black uppercase tracking-[0.18em] text-white/70">{{ $card['title'] }}</h2>

                        @switch($card['key'])
                            @case('cover')
                                <p class="text-sm text-white/80">{{ $recap['month']->translatedFormat('F Y') }}</p>
                                <p class="text-6xl font-black leading-none tabular-nums">{{ $card['matches'] }}</p>
                                <p class="text-3xl font-black">match</p>
                                <dl class="mt-4 flex gap-5">
                                    @foreach (['jam main' => $card['hours'], 'winrate grup' => $card['winrate'].'%', 'pemain' => $card['players']] as $label => $value)
                                        <div class="flex flex-col-reverse"><dt class="text-[11px] text-white/70">{{ $label }}</dt><dd class="text-2xl font-black tabular-nums">{{ $value }}</dd></div>
                                    @endforeach
                                </dl>
                                @break

                            @case('mvp')
                                <x-profile-icon :player="$card['player']" size="size-24" class="ring-3 ring-white/80!" />
                                <p class="mt-2 max-w-full truncate text-2xl font-black">{{ $card['player']->name }}</p>
                                <p class="text-sm text-white/80">Skor rata-rata tertinggi</p>
                                <dl class="mt-3 flex gap-5">
                                    @foreach (['skor' => \App\Support\Format::number($card['score']), 'KDA' => \App\Support\Format::number($card['kda'], 2), 'game' => $card['games']] as $label => $value)
                                        <div class="flex flex-col-reverse"><dt class="text-[11px] text-white/70">{{ $label }}</dt><dd class="text-2xl font-black tabular-nums">{{ $value }}</dd></div>
                                    @endforeach
                                </dl>
                                @break

                            @case('climber')
                                <x-profile-icon :player="$card['player']" size="size-24" class="ring-3 ring-white/80!" />
                                <p class="mt-2 max-w-full truncate text-2xl font-black">{{ $card['player']->name }}</p>
                                <p class="mt-1 text-5xl font-black leading-none tabular-nums">+{{ $card['gain'] }}</p>
                                <p class="mt-1 text-xs text-white/85">LP {{ $card['queue'] }}<br>{{ $card['from'] }} → {{ $card['to'] }}</p>
                                @if ($card['since'])
                                    <p class="text-[11px] text-white/60">sejak {{ $card['since']->translatedFormat('j M') }}</p>
                                @endif
                                @break

                            @case('champions')
                                @foreach (array_filter(['popular' => $card['popular'], 'strong' => $card['strong']]) as $kind => $c)
                                    <div class="mt-2 flex flex-col items-center first-of-type:mt-0">
                                        @if ($champion($c['id'], $c['name']))
                                            <img src="{{ $champion($c['id'], $c['name']) }}" alt="" class="size-12 rounded-xl border-2 border-white/60">
                                        @endif
                                        <p class="mt-1 text-lg font-black leading-tight">{{ $c['name'] }}</p>
                                        <p class="text-xs text-white/80">{{ $kind === 'popular' ? "Paling sering dimainkan · {$c['games']} game" : "Paling jago · {$c['winrate']}% menang dari {$c['games']} game" }}</p>
                                    </div>
                                @endforeach
                                @break

                            @case('duo')
                                <div class="flex -space-x-3">
                                    @foreach ($card['pair'] as $member)
                                        <x-profile-icon :player="$member" size="size-18" class="ring-3 ring-white/80!" />
                                    @endforeach
                                </div>
                                <p class="mt-2 max-w-full text-xl font-black">{{ $card['pair'][0]->name }} &amp; {{ $card['pair'][1]->name }}</p>
                                <p class="mt-1 text-5xl font-black leading-none tabular-nums">{{ $card['winrate'] }}%</p>
                                <p class="mt-1 text-xs text-white/85">menang {{ $card['wins'] }} dari {{ $card['games'] }} game bareng</p>
                                @break

                            @case('game')
                                <x-profile-icon :player="$card['player']" size="size-16" class="ring-3 ring-white/80!" />
                                <p class="mt-1 max-w-full truncate text-xl font-black">{{ $card['player']->name }}</p>
                                @if ($champion($card['champion_id'], $card['champion']))
                                    <img src="{{ $champion($card['champion_id'], $card['champion']) }}" alt="{{ $card['champion'] }}" class="mt-2 size-14 rounded-xl border-2 border-white/60">
                                @endif
                                <p class="mt-2 text-4xl font-black leading-none tabular-nums">{{ $card['kda'] }}</p>
                                <p class="mt-1 text-xs text-white/85">skor {{ $card['score'] }} · {{ $card['at']->translatedFormat('j M') }} · {{ $card['win'] ? 'Menang' : 'Kalah' }}</p>
                                @break

                            @case('unlucky')
                            @case('habits')
                                @php
                                    $lines = $card['key'] === 'unlucky'
                                        ? array_filter([
                                            ['Death terbanyak satu game', $card['deaths']['player'], "{$card['deaths']['count']} death · {$card['deaths']['champion']}"],
                                            $card['streak'] ? ['Kalah beruntun terpanjang', $card['streak']['player'], "{$card['streak']['length']} kali berturut-turut"] : null,
                                        ])
                                        : array_filter([
                                            ['Si Rajin', $card['busy']['player'], "{$card['busy']['count']} game sebulan"],
                                            $card['night'] ? ['Si Begadang', $card['night']['player'], "{$card['night']['count']} game lewat tengah malam"] : null,
                                        ]);
                                @endphp
                                <ul class="w-full space-y-2.5">
                                    @foreach ($lines as [$label, $who, $detail])
                                        <li class="flex items-center gap-3 rounded-xl bg-black/30 p-2.5 text-left">
                                            <x-profile-icon :player="$who" size="size-12" class="ring-2 ring-white/80!" />
                                            <p class="min-w-0 text-[11px] text-white/75">{{ $label }}<span class="block truncate text-base font-black text-white">{{ $who->name }}</span>{{ $detail }}</p>
                                        </li>
                                    @endforeach
                                </ul>
                                @break

                            @case('collector')
                                <x-profile-icon :player="$card['player']" size="size-24" class="ring-3 ring-white/80!" />
                                <p class="mt-2 max-w-full truncate text-2xl font-black">{{ $card['player']->name }}</p>
                                <p class="mt-1 text-5xl font-black leading-none tabular-nums">{{ $card['count'] }}</p>
                                <p class="mt-1 text-xs text-white/85">lencana tantangan bulan ini</p>
                                <p class="mt-2 flex flex-wrap justify-center gap-3 text-sm font-black">
                                    @foreach ($card['badges'] as $key => $times)
                                        <span title="{{ $catalog[$key]['name'] }}">{{ $catalog[$key]['icon'] }} {{ $times }}</span>
                                    @endforeach
                                </p>
                                @break
                        @endswitch

                        @if ($card['joke'])
                            <p class="mt-3 max-w-60 text-[13px] italic leading-snug">{{ $card['joke'] }}</p>
                        @endif

                        <p class="absolute inset-x-0 bottom-3 text-[10px] font-bold tracking-widest text-white/40">ACHYLSTIC · {{ $short }} · {{ $loop->iteration }}/{{ $loop->count }}</p>
                    </article>
                @endforeach
            </div>
            <x-save-card all class="mt-4" />
            <p class="mt-1 text-center text-xs text-slate-500 md:hidden">‹ geser untuk kartu berikutnya ›</p>
            <p class="mt-3 text-center text-xs text-slate-500">
                Jumlah game dan jam: semua mode. Penilaian pemain, champion, dan duo: tanpa ARAM. Remake tidak dihitung.
                Gelar pemain minimal {{ \App\Services\Stats\MonthlyRecap::MIN_PLAYER_GAMES }} game, duo dan champion terjago minimal {{ \App\Services\Stats\MonthlyRecap::MIN_PAIR_GAMES }}.
            </p>
        @endif
    </div>
@endsection
