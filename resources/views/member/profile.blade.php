@extends('layouts.app')

@section('title', 'Akunku · '.config('app.name'))

@section('content')
    @php
        $field = 'mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-pink-400 focus:outline-none focus:ring-1 focus:ring-pink-400';
        $button = 'rounded-xl border border-slate-700 bg-slate-900 px-4 py-2.5 text-sm font-bold text-slate-200 transition hover:border-slate-500';
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $card = 'rounded-2xl border border-slate-800 bg-slate-900 p-4';
        $pill = 'rounded-full px-2 py-px text-[11px] font-extrabold';
        $go = 'rounded-lg border border-slate-700 bg-slate-950 px-3 py-1 text-xs font-bold text-slate-200 hover:border-slate-500';
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    @endphp

    @php
        $settingsError = $errors->hasAny(['display_name', 'current_password', 'password', 'shop']) || request()->has('tampilan');
        $quick = [['🛍️', 'Toko', route('member.shop')], ['👛', 'Dompet', route('member.wallet')], ['🏆', 'Peringkat', route('ranking')], ['🗺️', 'Peta wilayah', route('regions')]];
    @endphp

    <div x-data="{ settings: {{ $settingsError ? 'true' : 'false' }}, picker: {{ $errors->hasAny(['avatar', 'banner']) ? 'true' : 'false' }}, stab: '{{ $errors->hasAny(['current_password', 'password']) ? 'password' : ($errors->has('shop') || request()->has('tampilan') ? 'look' : 'profile') }}' }"
         @keydown.escape.window="settings = false; picker = false">

    {{-- Hero: avatar, name, settings gear, shortcuts --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-800 bg-slate-900">
        <div class="relative h-24 bg-gradient-to-br from-indigo-950 via-sky-900 to-pink-950 sm:h-32">
            @if ($bannerUrl)
                <img src="{{ $bannerUrl }}" alt="Banner {{ $bannerName }}" class="absolute inset-0 size-full object-cover object-[center_20%]">
                <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-slate-900 to-transparent"></div>
            @endif
            <button type="button" @click="picker = true" class="absolute bottom-2 right-3 rounded-lg border border-slate-600 bg-slate-950/70 px-2.5 py-1 text-xs font-bold text-slate-200 hover:border-slate-400">🖼️ Ganti banner</button>
        </div>
        <button type="button" @click="settings = true" class="absolute right-3 top-3 grid size-10 place-items-center rounded-xl border border-slate-600 bg-slate-950/70 text-lg text-slate-200 hover:border-slate-400" aria-label="Pengaturan akun" title="Pengaturan akun">⚙️</button>
        <div class="-mt-10 flex flex-wrap items-end gap-4 px-4 pb-4">
            <div class="relative">
                <x-member-avatar :member="$member" size="size-20 rounded-3xl text-4xl shadow-xl" />
                <button type="button" @click="picker = true" class="absolute -bottom-1.5 -right-1.5 grid size-7 place-items-center rounded-full border border-slate-600 bg-slate-900 text-xs hover:border-slate-400" aria-label="Ganti ikon profil" title="Ganti ikon profil">✏️</button>
            </div>
            <div class="min-w-0 flex-1 pt-10">
                <h1 class="truncate text-2xl font-bold tracking-tight text-white">{{ $member->display_name }}<x-member-title :item="$member->title_key" class="text-xs" /><x-debtor-tag :member="$member" class="text-xs" /></h1>
                <p class="truncate text-sm text-slate-400">{{ '@'.$member->username }} · bergabung {{ $member->created_at->translatedFormat('j M Y') }}</p>
                <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs font-bold"><a href="{{ route('members.show', $member->username) }}" class="text-pink-300 hover:text-pink-200">👀 Lihat profilku seperti teman</a><a href="{{ route('members.index') }}" class="text-sky-300 hover:text-sky-200">👥 Profil teman</a></p>
                @if ($member->extraPlayers->isNotEmpty())
                    <p class="mt-0.5 text-xs text-slate-400">Akun lain: @foreach ($member->extraPlayers as $alt)<a href="{{ route('players.show', $alt) }}" class="font-semibold text-sky-300 hover:text-sky-200">{{ $alt->riot_id }}</a>@unless ($loop->last), @endunless @endforeach</p>
                @endif
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2 px-4 pb-4 sm:grid-cols-4">
            @foreach ($quick as [$icon, $label, $href])
                <a href="{{ $href }}" class="rounded-2xl border border-slate-800 bg-slate-950/60 px-2 py-2.5 text-center text-[13px] font-bold text-slate-200 hover:border-slate-600"><span class="block text-xl" aria-hidden="true">{{ $icon }}</span>{{ $label }}</a>
            @endforeach
        </div>
    </section>

    @include('partials.missions')

    @if (session('status'))
        <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif

    {{-- The linked player --}}
    @if ($player)
        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-2xl border border-sky-800/60 bg-gradient-to-br from-sky-950/70 to-slate-900 p-4">
            <x-profile-icon :player="$player" size="size-12" />
            <div class="min-w-0 flex-1">
                <a href="{{ route('players.show', $player) }}" class="text-base font-bold text-white hover:underline">{{ $player->name }}</a>
                <span class="ml-1 {{ $pill }} bg-emerald-950 text-emerald-300">tertaut</span>
                <p class="truncate text-sm text-slate-400">{{ $player->riot_id }} · {{ $rank }}@if ($stats['games'] > 0) · {{ $stats['games'] }} game, winrate {{ $stats['winrate'] }}%, KDA {{ $stats['kda'] }}@endif</p>
            </div>
            <a href="{{ route('players.show', $player) }}" class="{{ $go }}">Halaman pemain &rarr;</a>
        </div>
    @else
        <p class="mt-4 rounded-2xl border border-dashed border-slate-700 px-4 py-4 text-sm text-slate-400">Akunmu belum ditautkan ke pemain, jadi Tebak, Kuis, wilayah, dan peringkat belum ikut akun. Minta admin menautkan.</p>
    @endif

    <dl class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
        <a href="{{ route('member.wallet') }}" class="rounded-2xl border border-amber-700/50 bg-amber-950/40 px-3 py-2.5 hover:bg-amber-900/40"><dt class="text-[10.5px] uppercase tracking-wider text-amber-300/70">Poro Coin</dt><dd class="flex items-center gap-1.5 text-xl font-extrabold text-amber-300"><x-poro-coin /> {{ $nf($member->coins) }}</dd></a>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 px-3 py-2.5"><dt class="text-[10.5px] uppercase tracking-wider text-slate-500">Bonus harian</dt><dd class="text-xl font-extrabold text-white">🔥 {{ $daily['streak'] }} hari</dd></div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900 px-3 py-2.5"><dt class="text-[10.5px] uppercase tracking-wider text-slate-500">Poin Tebak + Kuis (minggu ini)</dt><dd class="text-xl font-extrabold text-emerald-300">+{{ $nf($weekPoints) }}</dd></div>
        <a href="{{ route('regions') }}" class="rounded-2xl border border-slate-800 bg-slate-900 px-3 py-2.5 hover:border-slate-600"><dt class="text-[10.5px] uppercase tracking-wider text-slate-500">Pemasukan wilayah</dt><dd class="text-xl font-extrabold text-amber-300">+{{ $nf($regions['weekly']) }}<span class="text-xs font-bold text-slate-400"> /minggu</span></dd></a>
    </dl>

    @include('partials.badges')

    {{-- Regions: a picture tile for each region the member owns --}}
    <section class="{{ $card }} mt-3">
        <div class="mb-2.5 flex flex-wrap items-baseline gap-x-3 gap-y-0.5">
            <h2 class="font-bold text-white">🗺️ Wilayahku</h2>
            @if ($regions['items'] !== [])
                <span class="flex-1 text-xs text-slate-400">{{ count($regions['items']) }} wilayah · pemasukan {{ $nf($regions['weekly']) }} koin per minggu</span>
                <a href="{{ route('regions') }}" class="text-xs font-bold text-slate-300 hover:text-white">Peta wilayah &rarr;</a>
            @else
                <span class="flex-1 text-sm text-slate-400">Belum punya wilayah. Beli satu untuk dapat koin tiap minggu.</span>
                <a href="{{ route('regions') }}" class="{{ $go }}">Lihat peta wilayah</a>
            @endif
        </div>
        @if ($regions['items'] !== [])
            <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($regions['items'] as $item)
                    <a href="{{ $item['duel'] ? route('regions.duel', $item['key']) : route('regions') }}"
                       class="fx-lift relative flex min-h-36 flex-col justify-end overflow-hidden rounded-2xl border p-3 text-white" style="border-color: color-mix(in srgb, {{ $item['color'] }} 60%, #0f172a)">
                        @if ($item['image'])
                            <img src="{{ $item['image'] }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover object-[center_20%]">
                        @endif
                        <span class="absolute inset-0 bg-linear-to-t from-slate-950/95 via-slate-950/65 to-slate-950/10" aria-hidden="true"></span>
                        <span class="absolute inset-x-2.5 top-2.5 flex justify-between gap-2">
                            <span class="rounded-full border border-white/15 bg-slate-950/70 px-2 py-0.5 text-[10.5px] font-extrabold"><span aria-hidden="true">{{ $item['icon'] }}</span> {{ $item['name'] }}</span>
                            @if ($item['duel'])
                                <span class="rounded-full border border-rose-400 bg-rose-900/80 px-2 py-0.5 text-[10.5px] font-extrabold text-rose-100">⚔️ diserang</span>
                            @else
                                <span class="rounded-full border border-white/15 bg-slate-950/70 px-2 py-0.5 text-[10.5px] font-extrabold">siap klaim {{ $nf($item['accrued']) }}</span>
                            @endif
                        </span>
                        <b class="relative text-lg">{{ $item['name'] }} <span class="text-xs tracking-widest text-amber-300">{{ str_repeat('★', $item['level']) }}</span></b>
                        <span class="relative mt-1 flex flex-wrap gap-1.5 text-[11.5px] text-slate-200">
                            <span class="rounded-lg bg-slate-950/65 px-2 py-px">benteng {{ str_repeat('▮', $item['fortress']) }}{{ str_repeat('▯', 3 - $item['fortress']) }}</span>
                            <span class="rounded-lg bg-slate-950/65 px-2 py-px font-extrabold text-amber-300">{{ $nf($item['income']) }} / minggu</span>
                        </span>
                    </a>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-slate-400">Total siap klaim: <b class="text-amber-300">{{ $nf($regions['accrued']) }} koin</b></p>
        @endif
    </section>

    <div class="mt-3 grid items-start gap-3 md:grid-cols-2">
        {{-- Today --}}
        <section class="{{ $card }}">
            <h2 class="font-bold text-white">🎲 Hari ini</h2>
            @foreach ($today as $row)
                <div class="flex items-center gap-2 border-t border-slate-800 py-2 first-of-type:border-t-0">
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-white">{{ $row['label'] }}</p><p class="text-xs text-slate-400">{{ $row['detail'] }}</p></div>
                    @if ($row['state'] === 'done' && $row['points'] > 0) <span class="{{ $pill }} bg-emerald-950 text-emerald-300">+{{ $row['points'] }} poin</span>
                    @elseif ($row['state'] === 'done') <span class="{{ $pill }} bg-slate-800 text-slate-400">selesai</span>
                    @else <a href="{{ route($row['route'], $row['query']) }}" class="{{ $go }}">{{ $row['state'] === 'busy' ? 'Lanjut' : 'Main' }}</a> @endif
                </div>
            @endforeach
            <div class="flex items-center gap-2 border-t border-slate-800 py-2">
                <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-white">Bonus harian</p><p class="text-xs text-slate-400">{{ $daily['claimed'] ? 'Sudah diklaim hari ini' : 'Siap diklaim · +'.$daily['amount'] }}</p></div>
                @if ($daily['claimed']) <span class="{{ $pill }} bg-slate-800 text-slate-400">selesai</span> @else <a href="{{ route('member.wallet') }}" class="{{ $go }}">Klaim</a> @endif
            </div>
        </section>

        <div class="grid gap-3">
        {{-- Bets --}}
        <section class="{{ $card }}">
            <h2 class="font-bold text-white">🎯 Taruhan</h2>
            @forelse ($bets['active'] as $bet)
                <div class="flex items-center gap-2 border-t border-slate-800 py-2 first-of-type:border-t-0">
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-white">{{ $bet->player->name }} {{ $bet->side === 'win' ? 'menang' : 'kalah' }}?</p><p class="text-xs text-slate-400">{{ $nf($bet->stake) }} koin · {{ $bet->status === 'open' ? 'taruhan masih dibuka' : 'game berjalan' }}</p></div>
                    <span class="{{ $pill }} bg-amber-950 text-amber-300">aktif</span>
                </div>
            @empty
                <p class="py-1 text-xs text-slate-500">Tidak ada taruhan aktif. Pasang dari halaman <a href="{{ route('live') }}" class="font-bold text-slate-300 underline">Live</a> saat teman sedang main.</p>
            @endforelse
            @foreach ($bets['recent'] as $bet)
                @php $net = $bet->payout - $bet->matched; @endphp
                <div class="flex items-center gap-2 border-t border-slate-800 py-2">
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-white">{{ $bet->player->name }} {{ $bet->side === 'win' ? 'menang' : 'kalah' }}?</p><p class="text-xs text-slate-400">Selesai {{ $bet->settled_at->copy()->setTimezone($tz)->translatedFormat('j M') }}</p></div>
                    @if ($bet->outcome === 'won') <span class="{{ $pill }} bg-emerald-950 text-emerald-300">+{{ $nf($net) }}</span>
                    @elseif ($bet->outcome === 'lost') <span class="{{ $pill }} bg-rose-950 text-rose-300">−{{ $nf(abs($net)) }}</span>
                    @else <span class="{{ $pill }} bg-slate-800 text-slate-400">dikembalikan</span> @endif
                </div>
            @endforeach
            <p class="mt-1 text-xs text-slate-500">Minggu ini: bersih <b class="{{ $bets['week_net'] >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">{{ $bets['week_net'] >= 0 ? '+' : '−' }}{{ $nf(abs($bets['week_net'])) }}</b> · {{ $bets['week_won'] }} menang, {{ $bets['week_lost'] }} kalah.</p>
        </section>

        {{-- Recent coin history --}}
        <section class="{{ $card }}">
            <h2 class="font-bold text-white">🧾 Riwayat koin terakhir</h2>
            @foreach ($transactions as $row)
                <div class="flex items-center gap-2 border-t border-slate-800 py-2 first-of-type:border-t-0">
                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-semibold text-white">{{ $row->label }}</p><p class="text-xs text-slate-400">{{ $row->created_at->copy()->setTimezone($tz)->translatedFormat('j M H.i') }}</p></div>
                    <b class="{{ $row->amount >= 0 ? 'text-emerald-300' : 'text-rose-300' }}">{{ $row->amount >= 0 ? '+' : '−' }}{{ $nf(abs($row->amount)) }}</b>
                </div>
            @endforeach
            <a href="{{ route('member.wallet') }}" class="mt-1 inline-block text-xs font-bold text-slate-400 hover:text-white">Riwayat lengkap di dompet &rarr;</a>
        </section>
        </div>
    </div>


    @include('member._settings')
    @include('member._avatar-picker')
    </div>
@endsection
