@extends('layouts.app')

@section('title', 'Seru-seruan · '.config('app.name'))
@section('description', 'Permainan untuk satu grup teman: tebak champion harian dengan papan skor.')

@section('content')
    <x-page-hero accent="#f472b6" eyebrow="🎲 Seru-seruan" title="Permainan kecil untuk satu grup" subtitle="Tanpa login: pilih namamu sendiri, skornya jujur-jujuran." splash="Jinx">
        <div class="mt-3.5 flex flex-wrap gap-2">
            @if ($wheelReady)<x-hero-stat label="Roda hadiah">1 putaran gratis</x-hero-stat>@endif
            @if ($leader)<x-hero-stat label="Pemimpin minggu ini">{{ $leader['player']->name }}</x-hero-stat>@endif
        </div>
    </x-page-hero>
    <div class="mt-3.5">@include('fun._tabs')</div>

    <div class="mt-5">@include('partials.prediction')</div>

    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        <a href="{{ route('fun.guess') }}" style="--fx:#f472b6;border-left-color:#f472b6" class="fx-lift block rounded-2xl border border-l-4 border-slate-800 bg-slate-900 p-5 transition hover:border-pink-400">
            <span class="text-3xl" aria-hidden="true">🎯</span>
            <span class="mt-2 block text-lg font-semibold text-white">Tebak champion harian</span>
            <span class="mt-1 block text-sm text-slate-400">Tiga tebakan baru tiap hari (ikon skill, splash zoom, petunjuk bertahap). Makin sedikit percobaan, makin banyak poin.</span>
            @if ($leader)
                <span class="mt-3 block text-xs text-amber-400">Pemimpin minggu ini: {{ $leader['player']->name }} ({{ $leader['points'] }} poin)</span>
            @endif
        </a>

        <a href="{{ route('fun.bingo') }}" style="border-left-color:#34d399" class="fx-lift block rounded-2xl border border-l-4 border-emerald-700/60 bg-gradient-to-br from-emerald-950/50 to-slate-900 p-5 transition hover:border-emerald-400 sm:col-span-2">
            <span class="text-3xl" aria-hidden="true">🍀</span>
            <span class="mt-2 block text-lg font-semibold text-white">Bingo Rebutan <span class="ml-1 rounded-full bg-emerald-950 px-2 py-0.5 align-middle text-[11px] font-extrabold text-emerald-300">Baru</span></span>
            <span class="mt-1 block text-sm text-slate-400">Satu papan 4×4 untuk semua. Siapa yang game-nya lebih dulu memenuhi tantangan, dia yang merebut kotaknya. Juara minggu ini jadi Raja Bingo.</span>
        </a>

        <a href="{{ route('fun.quiz') }}" style="border-left-color:#a78bfa" class="fx-lift block rounded-2xl border border-l-4 border-slate-800 bg-slate-900 p-5 transition hover:border-pink-400">
            <span class="text-3xl" aria-hidden="true">🧠</span>
            <span class="mt-2 block text-lg font-semibold text-white">Kuis tentang grup</span>
            <span class="mt-1 block text-sm text-slate-400">Sepuluh pertanyaan baru tiap hari dari data game kalian. Tiap jawaban benar 10 poin untuk papan skor.</span>
        </a>

        <a href="{{ route('fun.roulette') }}" style="border-left-color:#38bdf8" class="fx-lift block rounded-2xl border border-l-4 border-slate-800 bg-slate-900 p-5 transition hover:border-pink-400">
            <span class="text-3xl" aria-hidden="true">🎰</span>
            <span class="mt-2 block text-lg font-semibold text-white">Roulette tantangan</span>
            <span class="mt-1 block text-sm text-slate-400">Putar champion, role, dan aturan aneh untuk game berikutnya. Hasilnya bisa dikirim lewat link.</span>
        </a>

        <a href="{{ route('fun.wheel') }}" style="border-left-color:#fbbf24" class="fx-lift block rounded-2xl border border-l-4 border-amber-700/60 bg-gradient-to-br from-amber-950/50 to-slate-900 p-5 transition hover:border-amber-400">
            <span class="text-3xl" aria-hidden="true">🎡</span>
            <span class="mt-2 block text-lg font-semibold text-white">Roda hadiah
                @if ($wheelReady) <span class="ml-1 rounded-full bg-amber-950 px-2 py-0.5 align-middle text-[11px] font-extrabold text-amber-300">1 putaran gratis</span> @endif
            </span>
            <span class="mt-1 block text-sm text-slate-400">Putar sekali sehari, hadiahnya langsung masuk dompet. Hadiah terbesar {{ config('prize_wheel.jackpot') }} koin.</span>
        </a>

        <a href="{{ route('fun.gacha') }}" style="border-left-color:#c084fc" class="fx-lift block rounded-2xl border border-l-4 border-violet-700/60 bg-gradient-to-br from-violet-950/50 to-slate-900 p-5 transition hover:border-violet-400">
            <span class="text-3xl" aria-hidden="true">🎁</span>
            <span class="mt-2 block text-lg font-semibold text-white">Gacha Poro</span>
            <span class="mt-1 block text-sm text-slate-400">Tukar Poro Coin dengan ikon profil dan banner skin champion. Yang sama dapat koin kembali.</span>
        </a>
        <a href="{{ route('fun.board') }}" style="border-left-color:#34d399" class="fx-lift block rounded-2xl border border-l-4 border-slate-800 bg-slate-900 p-5 transition hover:border-amber-400">
            <span class="text-3xl" aria-hidden="true">🏅</span>
            <span class="mt-2 block text-lg font-semibold text-white">Papan skor</span>
            <span class="mt-1 block text-sm text-slate-400">Poin minggu ini, sepanjang masa, dan streak hari berturut-turut.</span>
        </a>
    </div>

@endsection
