@extends('layouts.app')

@section('title', 'Belajar LoL · '.config('app.name'))
@section('description', 'Pengetahuan umum League of Legends dalam bahasa Indonesia: champion, item, rune, istilah, dan panduan role.')

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        $cards = [
            ['learn.champions', '#fbbf24', 'Ensiklopedia', 'Champion', 'Skill, statistik, cerita, dan tips tiap champion.', $cards['champions']],
            ['learn.items', '#4ade80', 'Kamus', 'Item dan rune', 'Harga, efek, resep, dan cara kerja item yang rumit.', $cards['items']],
            ['learn.guide', '#38bdf8', 'Panduan', 'Untuk pemula', 'Arti istilah dan kenalan dengan lima role.', $cards['guide']],
        ];
    @endphp

    <x-page-hero accent="#a78bfa" eyebrow="📚 Belajar LoL" title="Kenali game-nya, lawan lebih pintar" subtitle="Pengetahuan umum League of Legends dalam bahasa Indonesia, langsung dari data resmi." splash="Ryze" />
    <div class="mt-3.5">@include('learn._tabs')</div>

    <div class="mt-5 grid gap-3 sm:grid-cols-3">
        @foreach ($cards as [$route, $color, $small, $big, $text, $file])
            <a href="{{ route($route) }}" style="--fx:{{ $color }}" class="fx-lift group relative block h-44 overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 transition hover:border-[var(--fx)] sm:h-52">
                <img src="{{ $dragon->championSplash($file) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-[center_20%] opacity-70 transition duration-500 group-hover:scale-105 motion-reduce:transform-none">
                <span class="absolute inset-0 bg-linear-to-b from-transparent from-20% to-slate-950 to-85%"></span>
                <span class="absolute inset-x-4 bottom-3 block">
                    <span class="block text-[10px] font-extrabold uppercase tracking-widest" style="color:{{ $color }}">{{ $small }}</span>
                    <span class="block text-xl font-semibold text-white">{{ $big }}</span>
                    <span class="block text-xs text-slate-300">{{ $text }}</span>
                </span>
            </a>
        @endforeach
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2">
        @if ($term)
            <a href="{{ route('learn.guide') }}" class="fx-lift block rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Istilah hari ini</span>
                <span class="mt-1 block text-base font-semibold text-white">{{ $term[0] }}</span>
                <span class="mt-1 block text-sm text-slate-300">{{ $term[1] }}</span>
            </a>
        @endif

        @if ($champion)
            <a href="{{ route('learn.champion', $champion['id']) }}" class="fx-lift block rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Champion acak hari ini</span>
                <span class="mt-2 flex items-center gap-3">
                    <x-champion-icon :name="$champion['file']" :id="$champion['id']" size="size-12" />
                    <span>
                        <span class="block text-base font-semibold text-white">{{ $champion['name'] }}</span>
                        <span class="block text-xs capitalize text-slate-400">{{ $champion['title'] }}</span>
                    </span>
                </span>
                <span class="mt-2 block text-sm text-slate-300">{{ \Illuminate\Support\Str::limit(trim(strip_tags($champion['blurb'])), 120) }}</span>
            </a>
        @endif
    </div>

    @if ($videos->isNotEmpty())
        <div class="mt-5">
            <div class="flex items-baseline justify-between gap-3">
                <h2 class="text-lg font-semibold text-white">🎬 Video guide terbaru</h2>
                <a href="{{ route('learn.videos') }}" class="text-xs font-bold text-violet-300 hover:text-violet-200">Semua video &rarr;</a>
            </div>
            <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($videos as $video)
                    <a href="{{ route('learn.videos') }}" class="fx-lift group relative block aspect-[9/16] max-h-64 overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 hover:border-violet-500 sm:max-h-none">
                        <img src="{{ $video->thumbnail() }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
                        <span class="absolute inset-0 bg-linear-to-t from-slate-950 via-slate-950/20 to-transparent" aria-hidden="true"></span>
                        <span class="absolute inset-x-2.5 bottom-2.5 block text-[13px] font-bold leading-snug text-white">{{ $video->title }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if ($championCount === 0)
        <p class="mt-6 rounded-xl border border-amber-900 bg-amber-950/40 p-4 text-sm text-amber-200">Data champion belum bisa diambil dari Data Dragon. Coba lagi beberapa menit lagi.</p>
    @endif

    @include('learn._footer')
@endsection
