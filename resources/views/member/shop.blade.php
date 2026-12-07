@extends('layouts.app')

@section('title', 'Toko · '.config('app.name'))

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $tab = request('tab') === 'bingkai' ? 'bingkai' : 'gelar';
        $tabLink = fn (bool $on) => 'rounded-lg border px-3.5 py-1.5 text-[13px] font-bold '.($on ? 'border-sky-700 bg-sky-900 text-sky-100' : 'border-slate-800 text-slate-400 hover:text-slate-200');
        $btn = 'mt-2.5 block w-full rounded-lg border px-3 py-1.5 text-center text-[13px] font-extrabold transition';
        $gold = 'border-amber-600 bg-amber-800 text-white hover:bg-amber-700';
        $green = 'border-emerald-600 bg-emerald-900 text-white hover:bg-emerald-800';
        $off = 'cursor-not-allowed border-slate-700 bg-slate-950 text-slate-500';
        $on = 'border-amber-700 bg-amber-950 text-amber-300';
        $rarity = ['common' => ['Biasa', 'text-slate-400'], 'rare' => ['Langka', 'text-sky-400'], 'epic' => ['Epik', 'text-purple-300'], 'legendary' => ['Legendaris', 'text-amber-300']];
        $pillTone = ['common' => 'bg-slate-800 text-slate-300', 'rare' => 'bg-sky-950 text-sky-300', 'epic' => 'bg-purple-950 text-purple-200', 'legendary' => 'bg-amber-950 text-amber-300'];
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    @endphp

    <a href="{{ route('member.profile') }}" class="mb-3 inline-flex items-center gap-1.5 rounded-xl border border-slate-700 bg-slate-900 px-3 py-1.5 text-sm font-bold text-slate-200 hover:border-slate-500">&larr; Kembali ke profil</a>

    <h1 class="text-2xl font-bold tracking-tight text-white">Toko</h1>
    <p class="mt-1 text-sm text-slate-400">Beli gelar dan bingkai dengan Poro Coin. Hanya hiasan: tidak mengubah skor, taruhan, atau wilayah. Memasangnya lewat Pengaturan profil.</p>

    @if (session('status'))
        <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif
    @error('shop')
        <p role="alert" class="mt-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ $message }}</p>
    @enderror

    <div class="mt-4 flex flex-wrap items-center gap-4 rounded-2xl border border-sky-800/60 bg-gradient-to-br from-sky-950/70 to-slate-900 p-4">
        <x-member-avatar :member="$member" size="size-14 rounded-2xl text-2xl" />
        <div class="min-w-0 flex-1">
            <b class="text-lg text-white">{{ $member->display_name }}</b><x-member-title :item="$member->title_key" /><x-debtor-tag :member="$member" />
            <p class="text-xs text-slate-400">Begini namamu terlihat di peta wilayah, daftar taruhan, dan dashboard.</p>
        </div>
        <a href="{{ route('member.profile', ['tampilan' => 1]) }}" class="rounded-lg border border-slate-600 bg-slate-950/60 px-3 py-1.5 text-xs font-bold text-slate-200 hover:border-slate-400">Pasang di profil</a>
        <span class="flex items-center gap-1.5 rounded-full border border-amber-700/50 bg-amber-950/60 px-3 py-1.5 font-bold text-amber-300"><x-poro-coin /> {{ $nf($member->coins) }}</span>
    </div>

    <div class="mt-4 flex gap-1.5">
        <a href="{{ route('member.shop', ['tab' => 'gelar']) }}" class="{{ $tabLink($tab === 'gelar') }}">Gelar</a>
        <a href="{{ route('member.shop', ['tab' => 'bingkai']) }}" class="{{ $tabLink($tab === 'bingkai') }}">Bingkai</a>
    </div>

    @if ($tab === 'gelar')
        <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($titles as $item)
                <div @class(['rounded-2xl border bg-slate-900 p-3.5 text-center', 'border-amber-600 bg-amber-950/20' => $item['equipped'], 'border-emerald-700' => $item['owned'] && ! $item['equipped'], 'border-slate-800' => ! $item['owned']])>
                    <span class="inline-block rounded-full px-2.5 py-px text-[11px] font-extrabold {{ $pillTone[$item['rarity']] }}">{{ $item['name'] }}</span>
                    <p class="mt-1 text-[10.5px] font-extrabold uppercase tracking-wider {{ $rarity[$item['rarity']][1] }}">{{ $rarity[$item['rarity']][0] }} · {{ $item['price'] > 0 ? $nf($item['price']) : 'gratis' }}</p>
                    @if ($item['lock'] && ! $item['owned']) <p class="mt-1 text-[11.5px] text-slate-500">{{ $item['lock'] }}</p> @endif
                    @include('member._shop-action', ['item' => $item, 'kind' => 'title', 'key' => $item['key']])
                </div>
            @endforeach
        </div>

        <h2 class="mb-1 mt-6 text-base font-bold text-white">🏅 Gelar Mingguan</h2>
        <p class="text-xs text-slate-400">Tidak dijual. Didapat dengan juara satu di tantangan mingguan yang bersangkutan (pemain yang tertaut ke akunmu). Sekali menang, gelarnya jadi milikmu selamanya.</p>
        @unless ($linked)
            <p class="mt-2 rounded-xl border border-dashed border-slate-700 px-3 py-2 text-xs text-slate-400">Akunmu belum tertaut ke pemain, jadi gelar mingguan belum bisa didapat.</p>
        @endunless
        <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($weekly as $mission)
                <div @class(['rounded-2xl border bg-slate-900 p-3.5 text-center', 'border-amber-600 bg-amber-950/20' => $mission['equipped'], 'border-emerald-700' => $mission['owned'] && ! $mission['equipped'], 'border-slate-800' => ! $mission['owned']])>
                    <span @class(['inline-block rounded-full px-2.5 py-px text-[11px] font-extrabold', 'bg-emerald-950 text-emerald-300 ring-1 ring-emerald-700' => $mission['owned'], 'bg-slate-950 text-slate-500 ring-1 ring-slate-800' => ! $mission['owned']])>{{ $mission['icon'] }} {{ $mission['name'] }}</span>
                    <p class="mt-1 text-[10.5px] font-extrabold uppercase tracking-wider text-emerald-400">Mingguan</p>
                    <p class="mt-1 text-[11.5px] text-slate-500">
                        @if ($mission['owned']) Juara {{ $mission['wins'] }}× · terakhir {{ \Illuminate\Support\Carbon::parse($mission['last'])->translatedFormat('j M') }}
                        @else Juara satu {{ $mission['name'] }}: {{ \Illuminate\Support\Str::lcfirst($mission['description']) }} @endif
                    </p>
                    @if ($mission['equipped']) <span class="{{ $btn }} {{ $on }}">Terpasang</span>
                    @elseif ($mission['owned']) <span class="{{ $btn }} border-emerald-700 bg-emerald-950 text-emerald-300">Dimiliki</span>
                    @else <span class="{{ $btn }} {{ $off }}">Terkunci</span> @endif
                </div>
            @endforeach
        </div>
    @else
        <div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-3">
            @foreach ($frames as $item)
                <div @class(['rounded-2xl border bg-slate-900 p-3.5 text-center', 'border-amber-600 bg-amber-950/20' => $item['equipped'], 'border-emerald-700' => $item['owned'] && ! $item['equipped'], 'border-slate-800' => ! $item['owned']])>
                    <x-member-avatar :member="$member" :frame="$item['key']" size="size-14 rounded-2xl text-2xl" class="mx-auto mb-2" />
                    <b class="text-sm text-white">{{ $item['name'] }}</b>
                    <p class="mt-1 text-[10.5px] font-extrabold uppercase tracking-wider {{ $rarity[$item['rarity']][1] }}">{{ $rarity[$item['rarity']][0] }} · {{ $item['price'] > 0 ? $nf($item['price']) : 'gratis' }}</p>
                    @if ($item['lock'] && ! $item['owned']) <p class="mt-1 text-[11.5px] text-slate-500">{{ $item['lock'] }}</p> @endif
                    @include('member._shop-action', ['item' => $item, 'kind' => 'frame', 'key' => $item['key']])
                </div>
            @endforeach
        </div>
    @endif

    <p class="mt-4 text-xs text-slate-500">Membeli memotong koin sekali dan item jadi milikmu selamanya. Yang terkunci dibuka lewat syarat sebelum bisa dibeli. Satu gelar dan satu bingkai bisa dipasang bersamaan, di <a href="{{ route('member.profile', ['tampilan' => 1]) }}" class="font-bold text-sky-300 underline">Pengaturan profil</a>.</p>
@endsection
