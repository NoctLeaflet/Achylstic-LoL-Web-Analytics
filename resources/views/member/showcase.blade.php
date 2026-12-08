@extends('layouts.app')

@section('title', $member->display_name.' · Anggota · '.config('app.name'))

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $card = 'mt-3 rounded-2xl border border-slate-800 bg-slate-900 p-4';
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
        $mine = $member->id === auth('member')->id();
        $banners = $collection['banners'];
        $icons = $collection['icons'];
    @endphp

    {{-- "zoom" holds the picture shown large: the equipped banner or one of the collection. --}}
    <div x-data="{ zoom: null, allBanners: false, allIcons: false }" @keydown.escape.window="zoom = null">

    <a href="{{ route('members.index') }}" class="mb-3 inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm font-bold text-slate-200 hover:border-slate-500 hover:text-white"><span aria-hidden="true">←</span> Semua anggota</a>

    <section class="overflow-hidden rounded-3xl border border-slate-800 bg-slate-900">
        <div class="relative h-40 bg-gradient-to-br from-indigo-950 via-sky-900 to-pink-950 sm:h-72">
            @if ($bannerUrl)
                <button type="button" @click="zoom = {{ \Illuminate\Support\Js::from(['url' => $bannerUrl, 'name' => $bannerName]) }}" class="absolute inset-0 size-full" aria-label="Perbesar banner {{ $bannerName }}">
                    <img src="{{ $bannerUrl }}" alt="Banner {{ $bannerName }}" class="size-full object-cover object-[center_20%]">
                </button>
                <span class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-linear-to-t from-slate-900 to-transparent"></span>
                <span class="pointer-events-none absolute right-3 top-3 rounded-lg border border-white/15 bg-slate-950/70 px-2.5 py-1 text-xs font-bold text-slate-200">{{ $bannerName }}</span>
            @endif
        </div>
        <div class="relative -mt-10 flex flex-wrap items-end gap-4 px-4 pb-4">
            <x-member-avatar :member="$member" size="size-20 rounded-3xl text-4xl shadow-xl" />
            <div class="min-w-0 flex-1 pt-10">
                <h1 class="truncate text-2xl font-bold tracking-tight text-white">{{ $member->display_name }}<x-member-title :item="$member->title_key" class="text-xs" /><x-debtor-tag :member="$member" class="text-xs" /></h1>
                <p class="truncate text-sm text-slate-400">{{ '@'.$member->username }} · bergabung {{ $member->created_at->translatedFormat('j M Y') }}</p>
                @if ($player)
                    <p class="truncate text-sm text-slate-300"><a href="{{ route('players.show', $player) }}" class="font-semibold text-sky-300 hover:text-sky-200">{{ $player->riot_id }}</a> · {{ $rank }}@foreach ($member->extraPlayers as $alt) · <a href="{{ route('players.show', $alt) }}" class="font-semibold text-sky-300 hover:text-sky-200">{{ $alt->riot_id }}</a>@endforeach</p>
                @endif
            </div>
            @if ($mine)
                <a href="{{ route('member.profile') }}" class="basis-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-center text-xs font-bold text-slate-200 hover:border-slate-500 sm:basis-auto">Ganti banner di Akunku &rarr;</a>
            @endif
        </div>
    </section>

    {{-- Gacha collection --}}
    <section class="{{ $card }}">
        <div class="flex flex-wrap items-center gap-2">
            <h2 class="flex-1 font-bold text-white">🎰 Koleksi gacha</h2>
            @foreach ($collection['rarities'] as $rarity)
                <span class="rounded-full border px-2 py-px text-[11px] font-extrabold" style="border-color: {{ $rarity['color'] }}; color: {{ $rarity['color'] }}">{{ $rarity['label'] }} {{ $rarity['count'] }}</span>
            @endforeach
        </div>

        @if ($banners === [] && $icons === [])
            <p class="mt-3 text-sm text-slate-400">Belum punya hasil gacha.</p>
        @endif

        @if ($banners !== [])
            <h3 class="mt-3 text-xs font-bold uppercase tracking-widest text-slate-500">Banner ({{ count($banners) }})</h3>
            <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($banners as $i => $item)
                    <button type="button" @click="zoom = {{ \Illuminate\Support\Js::from(['url' => $item['url'], 'name' => $item['name']]) }}"
                            @if ($i >= 12) x-show="allBanners" x-cloak @endif
                            class="overflow-hidden rounded-xl border-2 bg-slate-950 text-left" style="border-color: {{ $item['color'] }}">
                        <img src="{{ $item['url'] }}" alt="" loading="lazy" class="aspect-[1215/717] w-full object-cover">
                        <span class="block truncate px-2 py-1 text-xs font-bold text-white">{{ $item['name'] }}</span>
                    </button>
                @endforeach
            </div>
            @if (count($banners) > 12)
                <button type="button" @click="allBanners = ! allBanners" class="mt-2 text-xs font-bold text-sky-400 hover:text-sky-300" x-text="allBanners ? 'Tampilkan sedikit' : 'Tampilkan semua banner'">Tampilkan semua banner</button>
            @endif
        @endif

        @if ($icons !== [])
            <h3 class="mt-4 text-xs font-bold uppercase tracking-widest text-slate-500">Ikon ({{ count($icons) }})</h3>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($icons as $i => $item)
                    <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" title="{{ $item['name'] }} · {{ $item['label'] }}" loading="lazy"
                         @if ($i >= 30) x-show="allIcons" x-cloak @endif
                         class="size-14 rounded-xl border-2" style="border-color: {{ $item['color'] }}">
                @endforeach
            </div>
            @if (count($icons) > 30)
                <button type="button" @click="allIcons = ! allIcons" class="mt-2 text-xs font-bold text-sky-400 hover:text-sky-300" x-text="allIcons ? 'Tampilkan sedikit' : 'Tampilkan semua ikon'">Tampilkan semua ikon</button>
            @endif
        @endif
    </section>

    {{-- Badges --}}
    <section class="{{ $card }}">
        <div class="flex items-center gap-2">
            <h2 class="flex-1 font-bold text-white">🏅 Lencana</h2>
            <span class="rounded-full bg-amber-950 px-2.5 py-px text-[11px] font-extrabold text-amber-300">{{ $badges['earned'] }} dari {{ $badges['total'] }}</span>
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
            @foreach ($badges['items'] as $badge)
                <div @class(['rounded-xl border px-2.5 py-3 text-center', 'border-amber-700/50 bg-gradient-to-br from-amber-950/50 to-slate-950' => $badge['got'], 'border-slate-800 bg-slate-950/60 opacity-50' => ! $badge['got']])>
                    <span @class(['mx-auto grid size-12 place-items-center rounded-full border-2 text-2xl', 'border-amber-600 bg-amber-950' => $badge['got'], 'border-slate-700 bg-slate-800 grayscale' => ! $badge['got']]) aria-hidden="true">{{ $badge['icon'] }}</span>
                    <b class="mt-1.5 block text-[13px] leading-tight text-white">{{ $badge['title'] }}</b>
                    <small class="mt-0.5 block text-[11.5px] text-slate-500">{{ $badge['got'] ? $badge['text'] : 'Belum diraih' }}</small>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Regions --}}
    <section class="{{ $card }}">
        <div class="flex flex-wrap items-baseline gap-x-3">
            <h2 class="font-bold text-white">🗺️ Wilayah</h2>
            <span class="flex-1 text-xs text-slate-400">{{ $regions['items'] === [] ? 'Belum punya wilayah.' : count($regions['items']).' wilayah · pemasukan '.$nf($regions['weekly']).' koin per minggu' }}</span>
            <a href="{{ route('regions') }}" class="text-xs font-bold text-slate-300 hover:text-white">Peta wilayah &rarr;</a>
        </div>
        @if ($regions['items'] !== [])
            <div class="mt-2.5 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($regions['items'] as $item)
                    <a href="{{ $item['duel'] ? route('regions.duel', $item['key']) : route('regions') }}" class="fx-lift relative flex min-h-32 flex-col justify-end overflow-hidden rounded-2xl border p-3 text-white" style="border-color: color-mix(in srgb, {{ $item['color'] }} 60%, #0f172a)">
                        @if ($item['image'])
                            <img src="{{ $item['image'] }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-[center_20%]">
                        @endif
                        <span class="absolute inset-0 bg-linear-to-t from-slate-950/95 via-slate-950/65 to-slate-950/10" aria-hidden="true"></span>
                        @if ($item['duel'])
                            <span class="absolute right-2.5 top-2.5 rounded-full border border-rose-400 bg-rose-900/80 px-2 py-0.5 text-[10.5px] font-extrabold text-rose-100">⚔️ diserang</span>
                        @endif
                        <b class="relative text-lg"><span aria-hidden="true">{{ $item['icon'] }}</span> {{ $item['name'] }} <span class="text-xs tracking-widest text-amber-300">{{ str_repeat('★', $item['level']) }}</span></b>
                        <span class="relative mt-1 flex flex-wrap gap-1.5 text-[11.5px] text-slate-200">
                            <span class="rounded-lg bg-slate-950/65 px-2 py-px">benteng {{ str_repeat('▮', $item['fortress']) }}{{ str_repeat('▯', 3 - $item['fortress']) }}</span>
                            <span class="rounded-lg bg-slate-950/65 px-2 py-px font-extrabold text-amber-300">{{ $nf($item['income']) }} / minggu</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Bets --}}
    <section class="{{ $card }}">
        <h2 class="font-bold text-white">🎯 Taruhan</h2>
        @if ($bets['winrate'] === null)
            <p class="mt-2 text-sm text-slate-400">Belum ada taruhan yang selesai.</p>
        @else
            <dl class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                @foreach ([['Menang / kalah', $bets['won'].' / '.$bets['lost'], 'text-white'], ['Tebakan benar', $bets['winrate'].'%', 'text-white'], ['Bersih', ($bets['net'] >= 0 ? '+' : '−').$nf(abs($bets['net'])), $bets['net'] >= 0 ? 'text-emerald-300' : 'text-rose-300'], ['Menang terbesar', '+'.$nf($bets['best']), 'text-amber-300']] as [$label, $value, $color])
                    <div class="rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2"><dt class="text-[10.5px] uppercase tracking-wider text-slate-500">{{ $label }}</dt><dd class="text-lg font-extrabold {{ $color }}">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-2">
                @foreach ($bets['recent'] as $bet)
                    @php $net = $bet->payout - $bet->matched; @endphp
                    <div class="flex items-center gap-2 border-t border-slate-800 py-2 first:border-t-0">
                        <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-white">{{ $bet->player->name }} {{ $bet->side === 'win' ? 'menang' : 'kalah' }}?</p><p class="text-xs text-slate-400">Selesai {{ $bet->settled_at->copy()->setTimezone($tz)->translatedFormat('j M') }}</p></div>
                        <span @class(['rounded-full px-2 py-px text-[11px] font-extrabold', 'bg-emerald-950 text-emerald-300' => $bet->outcome === 'won', 'bg-rose-950 text-rose-300' => $bet->outcome !== 'won'])>{{ $bet->outcome === 'won' ? '+' : '−' }}{{ $nf(abs($net)) }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div x-show="zoom" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/90 p-3" @click="zoom = null" role="dialog" aria-modal="true" aria-label="Banner">
        <figure class="w-full max-w-5xl">
            <img :src="zoom?.url" :alt="zoom?.name" class="max-h-[80vh] w-full rounded-2xl object-contain">
            <figcaption class="mt-2 text-center font-bold text-white" x-text="zoom?.name"></figcaption>
        </figure>
        <button type="button" class="absolute right-3 top-3 grid size-10 place-items-center rounded-full border border-white/20 bg-slate-950 text-white" aria-label="Tutup">✕</button>
    </div>
    </div>
@endsection
