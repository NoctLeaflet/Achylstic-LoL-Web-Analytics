@extends('layouts.app')

@section('title', 'Formasi 5 terbaik · '.config('app.name'))
@section('description', 'Lima teman dengan rekor bersama terbaik, lengkap dengan role dan performa mereka.')

@section('content')
    @php
        $labels = \App\Services\Stats\Lanes::LABELS;
        $minGroup = \App\Services\Stats\BestFive::MIN_GROUP_GAMES;
        $best = $formation['best'];
    @endphp

    <div class="mx-auto w-full max-w-4xl">
        <h1 class="text-2xl font-semibold tracking-tight text-white">Formasi 5 terbaik</h1>
        <p class="mt-1 text-sm text-slate-400">Kelompok lima orang yang benar-benar pernah main satu tim minimal {{ $minGroup }} game. Semua waktu, tanpa ARAM dan remake.</p>

        @if ($best === null)
            <p class="mt-6 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">Belum ada kelompok lima orang dengan {{ $minGroup }} game bersama.</p>
        @else
            <section class="mt-6" aria-labelledby="best-heading">
                <h2 id="best-heading" class="flex flex-wrap items-center gap-2 text-lg font-semibold text-white">Lima terbaik <span class="rounded-full bg-emerald-950 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-emerald-400">Fakta</span></h2>

                <div class="mt-3 grid gap-2.5 md:grid-cols-5">
                    @foreach ($best['members'] as $member)
                        <article class="flex min-w-0 flex-col rounded-xl border border-slate-800 bg-gradient-to-b from-slate-800/70 to-slate-900/60 p-3 md:items-center md:text-center">
                            <h3 class="flex items-center gap-1.5 text-[11px] font-black uppercase tracking-widest text-amber-400">
                                @if ($member['position'])
                                    <x-role-icon :role="$member['position']" /> {{ $labels[$member['position']] }}
                                @else
                                    Anggota
                                @endif
                            </h3>

                            <div class="mt-2 flex w-full items-center gap-3 md:flex-col md:gap-0">
                                <x-profile-icon :player="$member['player']" size="size-14 md:size-16" class="ring-2 ring-amber-600!" />
                                <a href="{{ route('players.show', $member['player']) }}" class="min-w-0 max-w-full flex-1 truncate text-base font-extrabold text-white hover:text-sky-300 md:mt-2 md:flex-none">{{ $member['player']->name }}</a>
                                <p class="text-right text-3xl font-black leading-tight tabular-nums text-amber-400 md:mt-1 md:text-center">{{ $member['score'] }}<span class="block text-[10px] font-semibold text-slate-500">skor</span></p>
                            </div>

                            <dl class="mt-2 grid w-full grid-cols-2 gap-x-4 text-xs text-slate-400 md:block">
                                @foreach (array_filter(['Di role ini' => $member['position'] ? $member['lane_games'].'/'.$best['games'] : null, 'KDA' => number_format($member['kda'], 2)]) as $label => $value)
                                    <div class="flex justify-between border-t border-slate-800 py-1">
                                        <dt>{{ $label }}</dt>
                                        <dd class="font-bold tabular-nums text-white">{{ $value }}</dd>
                                    </div>
                                @endforeach
                            </dl>

                            <ul class="mt-2 flex w-full justify-center gap-1.5" aria-label="Champion yang dipakai">
                                @foreach ($member['champions'] as $champion)
                                    <li class="text-center text-[10px] tabular-nums text-slate-500" title="{{ $champion['name'] }}: {{ $champion['games'] }} game">
                                        <x-champion-icon :name="$champion['name']" :id="$champion['id']" size="size-8" />{{ $champion['games'] }}x
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    @endforeach
                </div>

                <div class="mt-2.5 flex flex-wrap items-center gap-4 rounded-xl border border-slate-800 bg-slate-900/50 p-4"
                     x-data="{ copied: false }">
                    <p class="text-3xl font-black leading-none tabular-nums text-emerald-400">{{ $best['winrate'] }}%<span class="mt-1 block text-xs font-medium text-slate-400">{{ $best['wins'] }} menang, {{ $best['losses'] }} kalah</span></p>
                    @if ($formation['joke'])
                        <p class="min-w-48 flex-1 text-sm italic text-white">💬 {{ $formation['joke'] }}</p>
                    @endif
                    <button type="button" class="rounded-lg border border-violet-500/50 bg-violet-500/10 px-4 py-2 text-sm font-semibold text-violet-300 hover:bg-violet-500/20"
                            @click="navigator.clipboard.writeText(@js($text)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <span x-show="! copied">Salin susunan</span>
                        <span x-show="copied" x-cloak>Susunan disalin!</span>
                    </button>
                </div>
            </section>
        @endif

        @if ($formation['groups'] !== [])
            <section class="mt-8" aria-labelledby="others-heading">
                <h2 id="others-heading" class="text-lg font-semibold text-white">Kelompok lainnya</h2>
                <ol class="mt-3 divide-y divide-slate-800/70 overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                    @foreach ($formation['groups'] as $group)
                        <li class="grid grid-cols-[2.25rem_1fr] items-center gap-x-3 gap-y-2 px-4 py-3 md:grid-cols-[2.25rem_1fr_9rem]">
                            <span class="text-lg font-black text-slate-500">#{{ $loop->iteration + 1 }}</span>
                            <div class="flex flex-wrap gap-x-4 gap-y-2">
                                @foreach ($group['members'] as $member)
                                    <a href="{{ route('players.show', $member['player']) }}" class="flex items-center gap-1.5 text-sm font-semibold text-white hover:text-sky-300">
                                        <x-profile-icon :player="$member['player']" size="size-8" />
                                        <span>{{ $member['player']->name }}<span class="block text-[10px] font-bold uppercase text-slate-500">{{ $labels[$member['position']] ?? '-' }}</span></span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="col-start-2 md:col-start-3 md:text-right">
                                <p class="text-base font-extrabold tabular-nums"><span class="text-emerald-400">{{ $group['wins'] }}M</span> <span class="text-rose-400">{{ $group['losses'] }}K</span> <span class="text-xs font-medium text-slate-400">{{ $group['winrate'] }}%</span></p>
                                <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-rose-400" aria-hidden="true"><div class="h-full bg-emerald-400" style="width: {{ $group['winrate'] }}%"></div></div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        <p class="mt-3 text-xs text-slate-500">
            Skor, KDA, dan champion dihitung dari game kelompok itu saja. Role dibagi satu untuk tiap orang, mengikuti yang paling sering mereka pakai bersama.
            Winrate dari sedikit game ditarik ke arah 50% untuk pemeringkatan.
        </p>
    </div>
@endsection
