@extends('layouts.app')

@section('title', 'Rangkuman minggu ini · '.config('app.name'))
@section('description', 'Sorotan 7 hari terakhir grup: climber, game terbaik, duo, dan celetukannya.')

@section('content')
    @php
        $tints = [
            'climber' => ['border-emerald-400/30', 'text-emerald-300'],
            'best' => ['border-yellow-400/30', 'text-yellow-300'],
            'donor' => ['border-rose-400/30', 'text-rose-300'],
            'deaths' => ['border-orange-400/30', 'text-orange-300'],
            'duo' => ['border-sky-400/30', 'text-sky-300'],
        ];
    @endphp

    <div x-data="recapExport('rangkuman-{{ $summary['to']->format('Y-m-d') }}')">
    <x-back-link :fallback="route('leaderboard')" />

    <article data-save-card class="mx-auto mt-3 max-w-md rounded-2xl border border-violet-500/50 bg-gradient-to-b from-indigo-950 via-slate-900 to-emerald-950 p-5 shadow-[0_0_40px_rgba(109,40,217,0.28)]">
        <header class="text-center">
            <p class="text-xs font-bold uppercase tracking-widest text-violet-300">
                {{ config('app.name') }} · {{ $summary['from']->translatedFormat('j M') }} - {{ $summary['to']->translatedFormat('j M Y') }}
            </p>
            <h1 class="mt-1 text-2xl font-extrabold text-white">Rangkuman minggu ini</h1>
            <p class="text-sm tabular-nums text-slate-400">
                {{ $summary['games'] }} match · {{ $summary['wins'] + $summary['losses'] }} kali main
            </p>
            <p class="text-sm tabular-nums">
                <span class="text-emerald-400">{{ $summary['wins'] }} menang</span> · <span class="text-rose-400">{{ $summary['losses'] }} kalah</span>
            </p>
        </header>

        @forelse ($summary['highlights'] as $highlight)
            @php
                [$border, $text] = $tints[$highlight['key']];
            @endphp
            <section class="mt-3 flex items-center gap-3 rounded-xl border bg-slate-950/50 p-3 {{ $border }}">
                <span class="flex shrink-0 -space-x-3">
                    @foreach ($highlight['players'] as $player)
                        <x-profile-icon :player="$player" size="size-11" class="ring-2 ring-slate-900" />
                    @endforeach
                </span>
                <div class="min-w-0 flex-1">
                    <h2 class="text-[11px] font-bold uppercase tracking-wide {{ $text }}">{{ $highlight['label'] }}</h2>
                    <p class="truncate font-semibold text-white">{{ $highlight['name'] }}</p>
                    @if ($highlight['joke'])
                        <p class="text-xs italic text-slate-300">{{ $highlight['joke'] }}</p>
                    @endif
                </div>
                <p class="whitespace-nowrap text-lg font-extrabold tabular-nums {{ $text }}">{{ $highlight['number'] }}</p>
            </section>
        @empty
            <p class="mt-4 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">Belum ada game dalam 7 hari terakhir.</p>
        @endforelse

        <p class="mt-4 text-center text-sm text-slate-400">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</p>
    </article>

    <x-save-card class="mt-3" />
    </div>
@endsection
