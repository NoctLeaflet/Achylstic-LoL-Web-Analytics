@extends('layouts.app')

@section('title', 'Seru-seruan · '.config('app.name'))
@section('description', 'Permainan untuk satu grup teman: tebak champion harian dengan papan skor.')

@section('content')
    @include('fun._tabs')

    <h1 class="text-2xl font-semibold tracking-tight text-white">🎲 Seru-seruan</h1>
    <p class="mt-1 text-sm text-slate-400">Permainan kecil untuk satu grup. Tanpa login: pilih namamu sendiri, skornya jujur-jujuran.</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        <a href="{{ route('fun.guess') }}" style="--fx:#f472b6" class="fx-lift block rounded-2xl border border-slate-800 bg-slate-900 p-5 transition hover:border-pink-400">
            <span class="text-3xl" aria-hidden="true">🎯</span>
            <span class="mt-2 block text-lg font-semibold text-white">Tebak champion harian</span>
            <span class="mt-1 block text-sm text-slate-400">Tiga tebakan baru tiap hari (ikon skill, splash zoom, petunjuk bertahap). Makin sedikit percobaan, makin banyak poin.</span>
            @if ($leader)
                <span class="mt-3 block text-xs text-amber-400">Pemimpin minggu ini: {{ $leader['player']->name }} ({{ $leader['points'] }} poin)</span>
            @endif
        </a>

        <a href="{{ route('fun.quiz') }}" class="fx-lift block rounded-2xl border border-slate-800 bg-slate-900 p-5 transition hover:border-pink-400">
            <span class="text-3xl" aria-hidden="true">🧠</span>
            <span class="mt-2 block text-lg font-semibold text-white">Kuis tentang grup</span>
            <span class="mt-1 block text-sm text-slate-400">Sepuluh pertanyaan baru tiap hari dari data game kalian. Tiap jawaban benar 10 poin untuk papan skor.</span>
        </a>

        <a href="{{ route('fun.roulette') }}" class="fx-lift block rounded-2xl border border-slate-800 bg-slate-900 p-5 transition hover:border-pink-400">
            <span class="text-3xl" aria-hidden="true">🎰</span>
            <span class="mt-2 block text-lg font-semibold text-white">Roulette tantangan</span>
            <span class="mt-1 block text-sm text-slate-400">Putar champion, role, dan aturan aneh untuk game berikutnya. Hasilnya bisa dikirim lewat link.</span>
        </a>

        <a href="{{ route('fun.wheel') }}" class="fx-lift block rounded-2xl border border-slate-800 bg-slate-900 p-5 transition hover:border-pink-400">
            <span class="text-3xl" aria-hidden="true">🎡</span>
            <span class="mt-2 block text-lg font-semibold text-white">Roda hukuman dan nasib</span>
            <span class="mt-1 block text-sm text-slate-400">Pilih korban (ada saran dari data kalian), putar roda, dan hukuman lucunya wajib dijalankan.</span>
        </a>

        <a href="{{ route('fun.board') }}" class="fx-lift block rounded-2xl border border-slate-800 bg-slate-900 p-5 transition hover:border-amber-400">
            <span class="text-3xl" aria-hidden="true">🏅</span>
            <span class="mt-2 block text-lg font-semibold text-white">Papan skor</span>
            <span class="mt-1 block text-sm text-slate-400">Poin minggu ini, sepanjang masa, dan streak hari berturut-turut.</span>
        </a>
    </div>

@endsection
