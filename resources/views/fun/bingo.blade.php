@extends('layouts.app')

@section('title', 'Bingo Rebutan · '.config('app.name'))
@section('description', 'Satu papan bingo 4×4 untuk satu grup: siapa yang game-nya lebih dulu memenuhi tantangan, dia yang merebut kotaknya.')

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $reward = $panel['reward'];
        $levels = ['easy' => ['Mudah', 'bg-emerald-400'], 'medium' => ['Sedang', 'bg-amber-400'], 'hard' => ['Sulit', 'bg-rose-400']];
        $viewer = $panel['viewer'];
        $card = 'rounded-2xl border border-slate-800 bg-slate-900 p-4';
        $medals = ['🥇', '🥈', '🥉'];
    @endphp

    <x-page-hero accent="#34d399" eyebrow="🍀 Seru · Bingo" title="Bingo Rebutan" splash="Zoe">
        <x-slot:lead>Satu papan untuk semua. Game yang lebih dulu memenuhi sebuah tantangan merebut kotaknya, dan kotak yang sudah direbut tidak bisa diambil lagi.</x-slot:lead>
        <div class="mt-3.5 flex flex-wrap gap-2">
            <x-hero-stat label="Kotak terisi">{{ $panel['filled'] }}/16</x-hero-stat>
            <x-hero-stat label="Papan berakhir">{{ $panel['ends']->translatedFormat('l, j M') }} 00:00 WIB</x-hero-stat>
            @if ($panel['king'])<x-hero-stat label="🍀 Raja Bingo">{{ $panel['king']['name'] }}</x-hero-stat>@endif
        </div>
    </x-page-hero>
    <div class="mt-3.5">@include('fun._tabs')</div>

    {{-- Who can play --}}
    @if ($viewer === null)
        <p class="mt-4 rounded-xl border border-dashed border-slate-700 px-4 py-3 text-sm text-slate-300">Kotak direbut otomatis dari game member yang akunnya sudah tertaut ke pemain. <a href="{{ route('member.login') }}" class="font-bold text-emerald-300 underline">Masuk sebagai member</a> untuk ikut bermain.</p>
    @elseif (! $viewer['linked'])
        <p class="mt-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">Akunmu belum tertaut ke pemain, jadi belum bisa ikut Bingo. Minta admin menautkannya; setelah itu game-mu langsung dihitung.</p>
    @else
        <p class="mt-4 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">Kamu ikut bermain. Mainkan game ranked atau normal, kotak yang cocok direbut otomatis. Hari ini kamu merebut <b>{{ $viewer['today'] }}/{{ $panel['perDay'] }}</b> kotak.</p>
    @endif

    <div class="mt-5 grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        {{-- The board --}}
        <div>
            <div class="grid grid-cols-4 gap-1.5 sm:gap-2.5" role="list" aria-label="Papan bingo 4 kali 4">
                @foreach ($panel['cells'] as $cell)
                    <div role="listitem" title="{{ $cell['title'] }}{{ $cell['taken'] ? ' · direbut '.$cell['name'] : '' }}"
                         @class(['relative flex aspect-square min-h-0 flex-col overflow-hidden rounded-xl border p-1.5 sm:rounded-2xl sm:p-2.5', 'border-slate-800 bg-slate-900' => ! $cell['taken'], 'shadow-[0_0_14px_var(--c)]' => $cell['glow']])
                         @if ($cell['taken']) style="--c: {{ $cell['color'] }}; border-color: {{ $cell['color'] }}; background: linear-gradient(160deg, color-mix(in srgb, {{ $cell['color'] }} 28%, #0f172a), #0f172a 75%)" @endif>
                        <span @class(['absolute right-1.5 top-1.5 size-1.5 rounded-full', $levels[$cell['level']][1]]) title="{{ $levels[$cell['level']][0] }}"></span>
                        <span class="text-base leading-none sm:text-2xl" aria-hidden="true">{{ $cell['icon'] }}</span>
                        <span @class(['mt-1 line-clamp-4 text-[9.5px] font-bold leading-tight sm:text-xs', 'text-slate-200' => ! $cell['taken'], 'text-white' => $cell['taken']])>{{ $cell['title'] }}</span>
                        @if ($cell['taken'])
                            <span class="mt-auto truncate text-[9.5px] font-extrabold sm:text-xs" style="color: {{ $cell['color'] }}">{{ $cell['name'] }}</span>
                            <span class="hidden truncate text-[10.5px] text-slate-400 sm:block">{{ $cell['champion'] }} · {{ $cell['score'] }}</span>
                        @else
                            <span class="mt-auto text-[9.5px] font-extrabold text-emerald-300 sm:text-xs">+{{ $reward['square'] }} 🪙</span>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-500">
                @foreach ($levels as [$label, $dot])<span class="inline-flex items-center gap-1"><span class="size-1.5 rounded-full {{ $dot }}"></span>{{ $label }}</span>@endforeach
                <span>Kotak yang bersinar adalah bagian dari garis penuh.</span>
            </p>
        </div>

        {{-- Standings, prizes and last week --}}
        <div class="space-y-4">
            <section class="{{ $card }}">
                <h2 class="text-sm font-bold text-white">Peringkat minggu ini</h2>
                @forelse ($panel['standings'] as $i => $row)
                    <div @class(['mt-2 flex items-center gap-2 rounded-xl px-2.5 py-2', 'bg-slate-800/70' => ! $row['me'], 'bg-emerald-950/60 ring-1 ring-emerald-700' => $row['me']])>
                        <span class="w-6 text-center text-base">{{ $medals[$i] ?? $i + 1 }}</span>
                        <span class="size-2.5 shrink-0 rounded-full" style="background: {{ $row['color'] }}"></span>
                        <span class="min-w-0 flex-1 truncate text-sm font-bold text-white">{{ $row['name'] }}<x-member-title :item="$row['title']" /></span>
                        <span class="text-right text-xs leading-tight text-slate-300"><b class="text-white">{{ $row['squares'] }}</b> kotak<br>@if ($row['lines'] > 0)<span class="text-amber-300">{{ $row['lines'] }} garis</span>@else<span class="text-slate-500">{{ $nf($row['points']) }} 🪙</span>@endif</span>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-slate-400">Belum ada kotak yang direbut. Mainkan satu game dan jadilah yang pertama.</p>
                @endforelse
            </section>

            <section class="{{ $card }}">
                <h2 class="text-sm font-bold text-white">Hadiah</h2>
                <ul class="mt-2 space-y-1 text-[13px] text-slate-300">
                    <li class="flex justify-between"><span>Tiap kotak direbut</span><b class="text-amber-300">+{{ $reward['square'] }}</b></li>
                    <li class="flex justify-between"><span>Garis penuh (4 kotak sewarna)</span><b class="text-amber-300">+{{ $reward['line'] }}</b></li>
                    <li class="flex justify-between"><span>Kotak pamungkas (ke-16)</span><b class="text-amber-300">+{{ $reward['last'] }}</b></li>
                    <li class="flex justify-between"><span>🥇 Raja Bingo 🍀 + gelar</span><b class="text-amber-300">+{{ $reward['ranks'][1] }}</b></li>
                    <li class="flex justify-between"><span>🥈 Juara 2</span><b class="text-amber-300">+{{ $reward['ranks'][2] }}</b></li>
                    <li class="flex justify-between"><span>🥉 Juara 3</span><b class="text-amber-300">+{{ $reward['ranks'][3] }}</b></li>
                </ul>
                <p class="mt-2 text-[11.5px] text-slate-500">Poro Coin. Kotak dan garis cair langsung, juara cair saat minggu selesai.</p>
            </section>

            <section class="{{ $card }}">
                <h2 class="text-sm font-bold text-white">Aturan</h2>
                <ul class="mt-2 list-disc space-y-1 pl-4 text-[12.5px] text-slate-400">
                    <li>Hanya member yang akunnya sudah tertaut ke pemain yang ikut.</li>
                    <li>Hitungannya dari game ranked dan normal, bukan remake.</li>
                    <li>Yang pertama menentukan adalah jam selesainya game, bukan jam data masuk.</li>
                    <li>Maksimal {{ $panel['perDay'] }} kotak per orang per hari.</li>
                    <li>Juara: kotak terbanyak, lalu garis terbanyak, lalu yang kotak terakhirnya lebih dulu.</li>
                </ul>
            </section>

            @if ($panel['last'])
                <section class="{{ $card }}">
                    <h2 class="text-sm font-bold text-white">Minggu lalu <span class="text-xs font-semibold text-slate-500">· {{ $panel['last']['week']->translatedFormat('j M') }}</span></h2>
                    @foreach ($panel['last']['rows'] as $i => $row)
                        <p class="mt-1.5 text-[13px] text-slate-300">{{ $medals[$i] }} <b style="color: {{ $row['color'] }}">{{ $row['name'] }}</b> · {{ $row['squares'] }} kotak @if ($row['lines'] > 0)· {{ $row['lines'] }} garis @endif</p>
                    @endforeach
                </section>
            @endif
        </div>
    </div>
@endsection
