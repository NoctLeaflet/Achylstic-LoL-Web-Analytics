@extends('layouts.app')

@section('title', 'Duel '.$region['name'].' · '.config('app.name'))

@section('content')
    @php
        $f1 = fn (float $n) => number_format($n, 1, ',', '.');
        $active = $duel && $duel->status === 'active';
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    @endphp

    <a href="{{ route('regions') }}" class="text-sm text-slate-400 hover:text-slate-200">&larr; Semua wilayah</a>
    <div class="relative mt-2 overflow-hidden rounded-2xl border border-slate-800">
        <div class="h-28 bg-cover bg-[position:center_18%]" style="background-image:url('{{ $image }}')"></div>
        <span class="absolute inset-0 bg-gradient-to-b from-transparent to-slate-950" aria-hidden="true"></span>
        <h1 class="absolute bottom-3 left-4 text-2xl font-bold tracking-tight text-white">{{ $region['icon'] }} Duel Performa · {{ $region['name'] }}</h1>
    </div>

    @if (session('status'))
        <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif

    @if (! $duel)
        <p class="mt-4 rounded-2xl border border-dashed border-slate-700 px-4 py-10 text-center text-sm text-slate-400">Belum ada duel untuk wilayah ini.</p>
    @else
        <p class="mt-3 text-sm text-slate-400">
            {{ $duel->challenger->display_name }} (penantang) melawan {{ $duel->owner->display_name }} (pemilik).
            @if ($active)
                Berakhir {{ $duel->ends_at->copy()->setTimezone($tz)->translatedFormat('l j M H.i') }} · sisa {{ \App\Support\Format::remaining((int) now()->diffInSeconds($duel->ends_at, false)) }}.
            @else
                Selesai {{ $duel->finished_at->copy()->setTimezone($tz)->translatedFormat('j M H.i') }}.
            @endif
        </p>

        @php
            $c = $standing['challenger'];
            $o = $standing['owner'];
            $leader = $active ? $standing['leader'] : $duel->winner;
        @endphp
        <div class="mt-4 grid items-center gap-3 sm:grid-cols-[1fr_auto_1fr]">
            <div @class(['rounded-2xl border bg-slate-900 p-4 text-center', 'border-amber-500' => $leader === 'owner', 'border-slate-800' => $leader !== 'owner'])>
                <p class="text-xs text-slate-400"><x-member-avatar :member="$duel->owner" size="size-5 rounded-md text-[10px]" class="mr-1 inline-grid align-middle" />{{ $duel->owner->display_name }}<x-member-title :item="$duel->owner->title_key" /> · pemilik</p>
                <p class="text-4xl font-black text-amber-300">{{ $f1($o['total']) }}</p>
                <p class="text-xs text-slate-400">rata-rata skor {{ $f1($o['score']) }} + {{ $o['defense'] }} benteng</p>
                <p @class(['text-xs', 'text-emerald-300' => $o['games'] >= $minGames, 'text-slate-500' => $o['games'] < $minGames])>{{ $o['games'] }} game · syarat {{ $minGames }}{{ $o['games'] >= $minGames ? ' ✓' : '' }}</p>
            </div>
            <p class="text-center font-black text-slate-500">VS</p>
            <div @class(['rounded-2xl border bg-slate-900 p-4 text-center', 'border-sky-500' => $leader === 'challenger', 'border-slate-800' => $leader !== 'challenger'])>
                <p class="text-xs text-slate-400"><x-member-avatar :member="$duel->challenger" size="size-5 rounded-md text-[10px]" class="mr-1 inline-grid align-middle" />{{ $duel->challenger->display_name }}<x-member-title :item="$duel->challenger->title_key" /> · penantang</p>
                <p class="text-4xl font-black text-sky-300">{{ $f1($c['score']) }}</p>
                <p class="text-xs text-slate-400">rata-rata skor</p>
                <p @class(['text-xs', 'text-emerald-300' => $c['games'] >= $minGames, 'text-slate-500' => $c['games'] < $minGames])>{{ $c['games'] }} game · syarat {{ $minGames }}{{ $c['games'] >= $minGames ? ' ✓' : ' (kurang '.($minGames - $c['games']).')' }}</p>
            </div>
        </div>

        <p class="mt-3 rounded-2xl border border-slate-800 bg-slate-900 px-4 py-3 text-sm text-slate-300">
            @if ($active)
                Saat ini <b class="text-white">{{ $leader === 'owner' ? $duel->owner->display_name.' (pemilik)' : $duel->challenger->display_name.' (penantang)' }}</b> unggul.
            @else
                Pemenang: <b class="text-white">{{ $duel->winner === 'owner' ? $duel->owner->display_name.' bertahan' : $duel->challenger->display_name.' merebut wilayah' }}</b>.
            @endif
            Skor memakai penilaian match yang sama dengan MVP/ACE. Seri atau kurang game untuk penantang: pemilik menang.
        </p>
    @endif

    @if ($history->isNotEmpty())
        <section class="mt-4 rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <h2 class="font-bold text-white">Riwayat duel</h2>
            @foreach ($history as $past)
                <div class="flex flex-wrap items-center gap-x-3 border-t border-slate-800 py-2.5 first-of-type:border-t-0">
                    <div class="min-w-40 flex-1">
                        <p class="font-semibold text-white">{{ $past->winner === 'owner' ? $past->owner->display_name.' bertahan dari '.$past->challenger->display_name : $past->challenger->display_name.' merebut dari '.$past->owner->display_name }}</p>
                        <p class="text-xs text-slate-400">{{ $past->finished_at->copy()->setTimezone($tz)->translatedFormat('j M Y') }} · {{ number_format($past->owner_score ?? 0, 1, ',', '.') }} lawan {{ number_format($past->challenger_score ?? 0, 1, ',', '.') }}</p>
                    </div>
                    <span @class(['rounded-full px-2 py-px text-[11px] font-extrabold', 'bg-sky-900 text-sky-200' => $past->winner === 'owner', 'bg-emerald-950 text-emerald-300' => $past->winner === 'challenger'])>{{ $past->winner === 'owner' ? 'bertahan' : 'direbut' }}</span>
                </div>
            @endforeach
        </section>
    @endif
@endsection
