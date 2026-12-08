@extends('layouts.app')

@section('title', 'Peringkat member · '.config('app.name'))
@section('description', 'Peringkat member grup: siapa paling kaya, paling banyak naik minggu ini, dan paling banyak lencana.')

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $value = fn (array $row) => match ($mode) {
            'kekayaan' => $nf($row['coins']),
            'mingguan' => ($row['week'] >= 0 ? '+' : '−').$nf(abs($row['week'])),
            default => '🏅 '.$row['badges'],
        };
        $hints = [
            'kekayaan' => 'Diurutkan dari saldo koin sekarang.',
            'mingguan' => 'Selisih saldo sejak Senin 00.00 WIB (pemasukan dikurangi pengeluaran, koin awal tidak dihitung). Reset tiap Senin.',
            'lencana' => 'Diurutkan dari jumlah lencana pencapaian. Seri diurutkan dari saldo koin.',
        ];
        $tabs = ['kekayaan' => '💰 Kekayaan', 'mingguan' => '📈 Naik minggu ini', 'lencana' => '🏅 Lencana'];
        $medals = ['🥇', '🥈', '🥉'];
        $podium = $rows->take(3);
    @endphp

    <x-page-hero accent="#fbbf24" eyebrow="🏆 Peringkat member" title="Siapa paling kaya, rajin, dan berkoleksi" subtitle="Terbuka untuk semua pengunjung." splash="Garen">
        <div class="mt-3.5 flex flex-wrap gap-2">
            <x-hero-stat label="Anggota">{{ $rows->count() }}</x-hero-stat>
            @if ($rows->isNotEmpty())<x-hero-stat label="Teratas">{{ $rows->first()['member']->display_name }}</x-hero-stat>@endif
        </div>
    </x-page-hero>

    <nav class="mt-3.5 flex gap-0.5 overflow-x-auto border-b border-slate-800 no-scrollbar" role="tablist" aria-label="Urutan peringkat">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('ranking', ['urut' => $key]) }}" role="tab" aria-selected="{{ $mode === $key ? 'true' : 'false' }}"
               @class(['-mb-px whitespace-nowrap border-b-[3px] px-3.5 py-2.5 text-sm font-extrabold transition sm:px-4', 'border-amber-400 text-white' => $mode === $key, 'border-transparent text-slate-400 hover:text-white' => $mode !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($rows->isEmpty())
        <p class="mt-4 rounded-2xl border border-dashed border-slate-700 px-4 py-6 text-center text-sm text-slate-400">Belum ada member.</p>
    @else
        <div class="mt-4 grid gap-2.5 sm:grid-cols-3">
            @foreach ($podium as $i => $row)
                <div @class([
                    'rounded-2xl border p-3 text-center sm:order-none',
                    'border-amber-700/60 bg-gradient-to-br from-amber-950/60 to-slate-900 sm:order-2 sm:pb-5' => $i === 0,
                    'border-slate-800 bg-slate-900' => $i !== 0,
                    'sm:order-1' => $i === 1,
                    'sm:order-3' => $i === 2,
                ])>
                    <p class="text-2xl" aria-hidden="true">{{ $medals[$i] }}</p>
                    <x-member-avatar :member="$row['member']" size="mx-auto size-10 rounded-xl text-base" />
                    <b class="mt-1 block text-white">@auth('member')<a href="{{ route('members.show', $row['member']->username) }}" class="hover:underline">{{ $row['member']->display_name }}</a>@else{{ $row['member']->display_name }}@endauth<x-member-title :item="$row['member']->title_key" /><x-debtor-tag :member="$row['member']" /></b>
                    <span @class(['text-lg font-extrabold', 'text-amber-300' => $mode !== 'mingguan' || $row['week'] >= 0, 'text-rose-400' => $mode === 'mingguan' && $row['week'] < 0])>@if ($mode === 'kekayaan') <x-poro-coin size="size-4" /> @endif{{ $value($row) }}</span>
                </div>
            @endforeach
        </div>

        <div class="mt-3 rounded-2xl border border-slate-800 bg-slate-900 px-4 py-1.5">
            @foreach ($rows as $i => $row)
                <div @class(['flex items-center gap-3 border-t border-slate-800 py-2.5 first:border-t-0', '-mx-4 rounded-xl bg-sky-950/30 px-4' => $row['member']->id === $meId])>
                    <b class="w-5 text-slate-500">{{ $i + 1 }}</b>
                    <x-member-avatar :member="$row['member']" size="size-9 rounded-xl text-sm" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-white">@auth('member')<a href="{{ route('members.show', $row['member']->username) }}" class="hover:underline">{{ $row['member']->display_name }}</a>@else{{ $row['member']->display_name }}@endauth<x-member-title :item="$row['member']->title_key" /><x-debtor-tag :member="$row['member']" />@if ($row['member']->id === $meId) <span class="ml-1 text-[11px] font-bold text-sky-300">(kamu)</span> @endif</p>
                        <div class="mt-0.5 flex flex-wrap gap-1.5 text-[11px] font-bold text-slate-400">
                            <span class="rounded-full bg-slate-800 px-2">🗺️ {{ $row['regions'] }} wilayah</span>
                            <span class="rounded-full bg-slate-800 px-2">🏅 {{ $row['badges'] }}</span>
                            <span class="rounded-full bg-slate-800 px-2">🔥 {{ $row['streak'] }} hari</span>
                        </div>
                    </div>
                    <span @class(['font-extrabold', 'text-amber-300' => $mode !== 'mingguan' || $row['week'] >= 0, 'text-rose-400' => $mode === 'mingguan' && $row['week'] < 0])>{{ $value($row) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <p class="mt-3 text-xs text-slate-500">{{ $hints[$mode] }}</p>
@endsection
