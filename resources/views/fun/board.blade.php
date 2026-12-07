@extends('layouts.app')

@section('title', 'Papan skor tebakan · '.config('app.name'))
@section('description', 'Papan skor Tebak champion: poin minggu ini, sepanjang masa, dan streak.')

@section('content')
    <x-page-hero accent="#f472b6" eyebrow="🏅 Papan skor" title="Papan skor tebakan" splash="Draven">
        <x-slot:lead>Poin dari semua tebakan yang sudah selesai. Satu tebakan paling banyak {{ $pointsList[0] }} poin.</x-slot:lead>
    </x-page-hero>
    <div class="mt-3.5">@include('fun._tabs')</div>

    <div class="mt-4 inline-flex flex-wrap gap-1 rounded-lg border border-slate-800 bg-slate-900/60 p-1">
        @foreach ($periods as $key => $label)
            <a href="{{ route('fun.board', ['periode' => $key]) }}" @class(['rounded-md px-3 py-1.5 text-xs font-bold', 'bg-sky-900 text-sky-200' => $period === $key, 'text-slate-400 hover:text-slate-200' => $period !== $key])>{{ $label }}</a>
        @endforeach
    </div>

    <div class="mt-4 grid items-start gap-4 lg:grid-cols-[1.5fr_1fr]">
        <div class="overflow-x-auto rounded-2xl border border-slate-800 bg-slate-900 p-3">
            @if ($rows === [])
                <p class="p-3 text-sm text-slate-400">Belum ada yang menyelesaikan tebakan {{ $period === 'minggu' ? 'minggu ini' : '' }}. <a href="{{ route('fun.guess') }}" class="font-bold text-sky-400">Jadi yang pertama →</a></p>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-[10px] uppercase tracking-wider text-slate-500">
                            <th class="px-2 py-1.5">#</th><th class="px-2 py-1.5">Teman</th><th class="px-2 py-1.5">Poin</th><th class="px-2 py-1.5">Benar</th><th class="px-2 py-1.5">Streak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr class="border-t border-slate-800">
                                <td class="px-2 py-2 font-extrabold text-amber-400">{{ ['🥇', '🥈', '🥉'][$loop->index] ?? $loop->iteration }}</td>
                                <td class="px-2 py-2"><span class="inline-flex items-center gap-2 text-white"><x-profile-icon :player="$row['player']" size="size-7" />{{ $row['player']->name }}</span></td>
                                <td class="px-2 py-2 font-bold text-white">{{ $row['points'] }}</td>
                                <td class="px-2 py-2 text-slate-300">{{ $row['solved'] }}/{{ $row['played'] }}</td>
                                <td class="px-2 py-2 text-slate-300">{{ $row['streak'] > 0 ? '🔥 '.$row['streak'].' hari' : '0' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Cara hitung poin</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-300">
                <li>Benar di percobaan ke-1: <b>{{ $pointsList[0] }}</b></li>
                <li>Ke-2 sampai ke-6: <b>{{ implode(', ', array_slice($pointsList, 1)) }}</b></li>
                <li>Enam kali salah: <b>0</b></li>
                <li>Streak = hari berturut-turut dengan minimal satu tebakan benar</li>
            </ul>
            <p class="mt-3 text-xs text-slate-500">Tanpa login, jadi ini permainan jujur-jujuran: pilih namamu sendiri.</p>
        </div>
    </div>
@endsection
