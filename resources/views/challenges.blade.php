@extends('layouts.app')

@section('title', 'Tantangan mingguan · '.config('app.name'))
@section('description', 'Tiga misi baru tiap Senin. Pemenangnya mendapat lencana.')

@section('content')
    @php
        $catalog = \App\Services\Challenges\ChallengeCatalog::MISSIONS;
        $shades = ['from-indigo-900/70', 'from-orange-900/70', 'from-emerald-900/70'];
    @endphp

    <div class="mx-auto w-full max-w-4xl">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-white">Tantangan mingguan</h1>
                <p class="mt-1 text-sm text-slate-400">Senin {{ $week->translatedFormat('j M') }} sampai Minggu {{ $week->addDays(6)->translatedFormat('j M') }}, tanpa ARAM dan remake.</p>
            </div>
            <p class="rounded-full border border-sky-700 bg-sky-950/60 px-3.5 py-1 text-sm font-bold text-sky-300">⏳ Sisa {{ $daysLeft > 0 ? "{$daysLeft} hari " : '' }}{{ $hoursLeft }} jam</p>
        </div>

        <div class="mt-4 grid gap-3 md:grid-cols-3">
            @foreach ($missions as $mission)
                <article class="flex flex-col overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                    <div class="border-b border-slate-800 bg-gradient-to-b {{ $shades[$loop->index % count($shades)] }} to-transparent p-4 text-center">
                        <p class="text-3xl" aria-hidden="true">{{ $mission['icon'] }}</p>
                        <h2 class="mt-1 text-base font-black text-white">{{ $mission['name'] }}</h2>
                        <p class="text-xs text-slate-300">{{ $mission['description'] }}</p>
                        <p class="mt-2 inline-block rounded-full bg-slate-800 px-2.5 py-0.5 text-[10px] font-extrabold text-slate-300">min. {{ $mission['minimum'] }} game</p>
                    </div>

                    @if ($mission['leaders'] === [])
                        <p class="px-4 py-6 text-center text-xs text-slate-500">Belum ada yang memenuhi syarat minggu ini.</p>
                    @else
                        <ol class="divide-y divide-slate-800/70">
                            @foreach ($mission['leaders'] as $leader)
                                <li @class(['flex items-center gap-2.5 px-3 py-2.5', 'bg-amber-950/30' => $loop->first])>
                                    <span @class(['w-5 shrink-0 text-center font-black', 'text-slate-500' => ! $loop->first]) aria-label="Peringkat {{ $loop->iteration }}">{{ $loop->first ? '👑' : $loop->iteration }}</span>
                                    <x-profile-icon :player="$leader['player']" size="size-8" />
                                    <div class="min-w-0 flex-1">
                                        <a href="{{ route('players.show', $leader['player']) }}" class="block truncate font-bold text-white hover:text-sky-300">{{ $leader['player']->name }}</a>
                                        <p class="truncate text-[11px] text-slate-400">{{ $leader['detail'] }}</p>
                                    </div>
                                    <p @class(['text-right text-lg font-extrabold tabular-nums', 'text-amber-400' => $loop->first, 'text-white' => ! $loop->first])>{{ $leader['shown'] }}<span class="block text-[10px] font-semibold text-slate-500">{{ $mission['unit'] }}</span></p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </article>
            @endforeach
        </div>

        <section class="mt-8" aria-labelledby="winners-heading">
            <h2 id="winners-heading" class="text-lg font-semibold text-white">Pemenang minggu lalu</h2>
            @if ($winners->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">Belum ada pemenang. Hasil minggu lalu disimpan tiap Senin pagi.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-800/70 overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                    @foreach ($winners as $win)
                        <li class="flex items-center gap-3 px-4 py-3">
                            <span class="w-8 shrink-0 text-center text-2xl" aria-hidden="true">{{ $catalog[$win->challenge]['icon'] }}</span>
                            <x-profile-icon :player="$win->player" size="size-10" />
                            <div class="min-w-0 flex-1 sm:flex sm:items-center sm:justify-between sm:gap-3">
                                <div class="min-w-0">
                                    <p><a href="{{ route('players.show', $win->player) }}" class="font-bold text-white hover:text-sky-300">{{ $win->player->name }}</a> <span class="text-xs text-slate-400">· {{ $catalog[$win->challenge]['name'] }}</span></p>
                                    @if ($win->joke)
                                        <p class="text-xs italic text-slate-300">💬 {{ $win->joke }}</p>
                                    @endif
                                </div>
                                <p class="shrink-0 font-extrabold tabular-nums text-white sm:text-right">{{ \App\Services\Challenges\ChallengeCatalog::value($win->challenge, $win->value) }} {{ $catalog[$win->challenge]['unit'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="mt-8" aria-labelledby="board-heading">
            <h2 id="board-heading" class="text-lg font-semibold text-white">Papan lencana</h2>
            <p class="mt-1 text-sm text-slate-400">Semua lencana yang pernah dimenangkan.</p>
            @if ($board === [])
                <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">Belum ada lencana.</p>
            @else
                <ol class="mt-3 divide-y divide-slate-800/70 overflow-hidden rounded-xl border border-slate-800 bg-slate-900/50">
                    @foreach ($board as $row)
                        <li class="flex items-center gap-3 px-4 py-2.5">
                            <span @class(['w-7 shrink-0 font-extrabold', 'text-amber-400' => $loop->first, 'text-slate-500' => ! $loop->first])>#{{ $loop->iteration }}</span>
                            <x-profile-icon :player="$row['player']" size="size-8" />
                            <div class="min-w-0 flex-1 sm:flex sm:items-center sm:justify-between sm:gap-3">
                                <a href="{{ route('players.show', $row['player']) }}" class="font-bold text-white hover:text-sky-300">{{ $row['player']->name }}</a>
                                <x-challenge-badges :badges="$row['badges']" class="mt-1 sm:mt-0 sm:justify-end" />
                            </div>
                            <p class="w-14 shrink-0 text-right text-lg font-black tabular-nums text-amber-400">{{ $row['total'] }}<span class="block text-[10px] font-semibold text-slate-500">lencana</span></p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection
