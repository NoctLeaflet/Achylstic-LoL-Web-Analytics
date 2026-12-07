@extends('layouts.app')

@section('title', 'Dompet · '.config('app.name'))

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $broke = $member->coins < $emergency['below'];
        $btn = 'mt-3 block w-full rounded-xl border px-4 py-2.5 text-center text-sm font-extrabold transition';
        $on = 'border-amber-600 bg-amber-800 text-white hover:bg-amber-700';
        $off = 'cursor-not-allowed border-slate-700 bg-slate-950 text-slate-500';
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    @endphp

    <x-page-hero :accent="$broke ? '#fb7185' : '#f59e0b'" eyebrow="🪙 Poro Coin" title="Dompet" splash="Teemo">
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p @class(['flex items-center gap-2 text-4xl font-black leading-none sm:text-5xl', 'text-amber-300' => ! $broke, 'text-rose-300' => $broke])>
                    <x-poro-coin size="size-12 sm:size-14" /> {{ $nf($member->coins) }}
                    <span class="mt-2 text-sm font-bold opacity-80">Poro Coin</span>
                </p>
                <p class="mt-2 text-xs text-amber-100/80">Minggu ini: +{{ $nf($weekIn) }}{{ $weekOut > 0 ? ' · −'.$nf($weekOut) : '' }}</p>
            </div>
            <span class="rounded-full bg-slate-950/70 px-3 py-1 text-xs font-bold text-slate-300 ring-1 ring-white/15">
                {{ $member->display_name }}<x-debtor-tag :member="$member" class="!ml-1.5" /> · {{ $linked ? 'tertaut ke '.$member->player->riot_id : 'belum tertaut ke pemain' }}
            </span>
        </div>
    </x-page-hero>
    <p class="mt-2 text-sm text-slate-400">Poro Coin: koin virtual untuk taruhan dan aset di tahap berikutnya. Tidak bisa ditukar dengan uang asli. Pakai untuk taruhan di <a href="{{ route('live') }}" class="font-bold text-amber-300 underline">Live</a> atau beli <a href="{{ route('regions') }}" class="font-bold text-amber-300 underline">wilayah</a>.</p>

    @if (session('status'))
        <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif
    @if ($member->coins < 0)
        <div role="alert" class="mt-3.5 rounded-2xl border border-rose-700/60 bg-rose-950/50 p-4 text-sm text-rose-100">
            <p><b>Saldomu minus {{ $nf(abs($member->coins)) }}.</b> Utang bank sudah ditagih tapi koinmu tidak cukup.</p>
            <div class="mt-2 flex flex-wrap gap-2 text-xs">
                <span class="rounded-full border border-rose-800/70 px-3 py-1 text-rose-300">🔒 Toko</span>
                <span class="rounded-full border border-rose-800/70 px-3 py-1 text-rose-300">🔒 Taruhan</span>
                <span class="rounded-full border border-rose-800/70 px-3 py-1 text-rose-300">🔒 Kirim koin</span>
                <span class="rounded-full border border-rose-800/70 px-3 py-1 text-rose-300">🔒 Beli dan upgrade wilayah</span>
                <span class="rounded-full border border-slate-600 px-3 py-1 text-slate-300">✔ Bonus harian dan mingguan, roda, misi</span>
            </div>
            <p class="mt-2"><b>Cara pulih:</b> klaim bonus harian dan mingguan, putar roda hadiah, dan selesaikan misi sampai saldo kembali nol atau lebih.</p>
        </div>
    @endif

    @include('partials.bank')

    @include('partials.transfer')

    @if ($canEmergency)
        <div class="mt-3.5 rounded-2xl border border-rose-700/50 bg-rose-950/40 p-4 text-sm text-rose-100">
            <p class="font-bold">🆘 Dana darurat tersedia</p>
            <p class="mt-1 text-rose-200/80">Saldo di bawah {{ $emergency['below'] }} Poro Coin. Kamu bisa klaim +{{ $emergency['amount'] }}, sekali seminggu.</p>
            <form method="POST" action="{{ route('member.wallet.emergency') }}" class="mt-2">@csrf
                <button class="rounded-xl border border-rose-600 bg-rose-900 px-4 py-2 text-sm font-extrabold text-white hover:bg-rose-800">Klaim dana darurat +{{ $emergency['amount'] }}</button>
            </form>
        </div>
    @endif

    <div class="mt-3.5 grid gap-3.5 lg:grid-cols-3">
        {{-- Daily bonus --}}
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <h2 class="font-bold text-white">🎁 Bonus harian</h2>
            <p class="mt-1 text-xs text-slate-400">Klaim sekali sehari (reset 00.00 WIB). Beruntun naik sampai hari ke-{{ count($daily['days']) }}.</p>
            <div class="mt-3 flex gap-1.5">
                @foreach ($daily['days'] as $d)
                    @php
                        $got = $d['day'] <= $daily['streak'] || ($daily['claimed'] && $d['day'] <= $daily['day']);
                        $now = ! $daily['claimed'] && $d['day'] === $daily['day'];
                        $got = $got && ! $now;
                    @endphp
                    <div @class([
                        'flex-1 rounded-lg border py-1.5 text-center text-[10px]',
                        'border-emerald-600 bg-emerald-950 text-emerald-300' => $got,
                        'border-amber-400 text-amber-300' => $now,
                        'border-slate-800 text-slate-500' => ! $got && ! $now,
                    ])><b class="block text-xs">{{ $d['amount'] }}</b>H{{ $d['day'] }}</div>
                @endforeach
            </div>
            @if ($daily['claimed'])
                <span class="{{ $btn }} {{ $off }}">Sudah diklaim · besok lagi</span>
            @else
                <form method="POST" action="{{ route('member.wallet.daily') }}">@csrf
                    <button class="{{ $btn }} {{ $on }}">Klaim +{{ $daily['amount'] }} Poro Coin</button></form>
            @endif
            <p class="mt-2 text-[11.5px] text-slate-500">Streak {{ $daily['streak'] }} hari. Lewat sehari, streak kembali ke hari 1.</p>
        </section>

        {{-- Weekly bonus --}}
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <h2 class="font-bold text-white">📅 Bonus mingguan</h2>
            <p class="mt-1 text-xs text-slate-400">+{{ $weeklyAmount }} Poro Coin, sekali per minggu (mulai Senin WIB).</p>
            <p class="mt-3 text-3xl font-black text-amber-300">+{{ $weeklyAmount }}</p>
            @if ($weeklyClaimed)
                <span class="{{ $btn }} {{ $off }}">Sudah diklaim · Senin depan</span>
            @else
                <form method="POST" action="{{ route('member.wallet.weekly') }}">@csrf
                    <button class="{{ $btn }} {{ $on }}">Klaim +{{ $weeklyAmount }} Poro Coin</button></form>
            @endif
        </section>

        {{-- Points to coins --}}
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <h2 class="font-bold text-white">🎯 Tukar poin Tebak dan Kuis</h2>
            <p class="mt-1 text-xs text-slate-400">1 poin = {{ config('wallet.points_rate') }} Poro Coin. Hanya dari permainan pemain yang tertaut.</p>
            <p class="mt-3 text-3xl font-black text-emerald-300">+{{ $nf($points) }}</p>
            @if (! $linked)
                <span class="{{ $btn }} {{ $off }}">Belum bisa</span>
                <p class="mt-2 text-[11.5px] text-slate-500">Bisa setelah admin menautkan akunmu ke pemain.</p>
            @elseif ($points > 0)
                <form method="POST" action="{{ route('member.wallet.points') }}">@csrf
                    <button class="{{ $btn }} {{ $on }}">Tukar {{ $nf($points) }} poin</button></form>
            @else
                <span class="{{ $btn }} {{ $off }}">Belum ada poin</span>
                <p class="mt-2 text-[11.5px] text-slate-500">Main Tebak atau Kuis hari ini untuk dapat poin.</p>
            @endif
        </section>
    </div>

    <section class="mt-3.5 rounded-2xl border border-slate-800 bg-slate-900 p-4">
        <h2 class="font-bold text-white">Riwayat transaksi</h2>
        @foreach ($transactions as $row)
            <div class="flex flex-wrap items-center gap-x-3 border-t border-slate-800 py-2.5 first-of-type:border-t-0">
                <div class="min-w-36 flex-1">
                    <p class="font-semibold text-white">{{ $row->label }}</p>
                    <p class="text-xs text-slate-400">{{ $row->created_at->copy()->setTimezone($tz)->translatedFormat('j M Y H.i') }}</p>
                </div>
                <span @class(['font-extrabold', 'text-emerald-400' => $row->amount >= 0, 'text-rose-400' => $row->amount < 0])>{{ $row->amount >= 0 ? '+' : '−' }}{{ $nf(abs($row->amount)) }}</span>
                <span class="min-w-20 text-right text-xs text-slate-500">saldo {{ $nf($row->balance_after) }}</span>
            </div>
        @endforeach
        <p class="mt-3 rounded-xl border border-dashed border-slate-700 px-3 py-2.5 text-xs text-slate-500">Taruhan dan aset region akan muncul di riwayat ini mulai tahap 17 dan 18.</p>
    </section>

    <p class="mt-4 text-xs leading-relaxed text-slate-500">
        Bonus pasif (harian, mingguan) sengaja lebih kecil dari koin hasil bermain aktif (Tebak dan Kuis). Semua koin masuk dan keluar tercatat di riwayat dan tidak bisa diubah. Koin hanya bisa dikirim ke sesama member lewat tombol Kirim koin, dengan batas harian.
    </p>
@endsection
