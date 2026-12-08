@extends('layouts.app')

@section('title', 'Wilayah · '.config('app.name'))
@section('description', 'Beli wilayah Runeterra dengan Poro Coin, ambil pemasukan mingguan, dan pertahankan lewat Duel Performa.')

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $btn = 'inline-flex items-center rounded-xl border px-3 py-1.5 text-[13px] font-extrabold transition';
        $gold = 'border-amber-600 bg-amber-800 text-white hover:bg-amber-700';
        $plain = 'border-slate-700 bg-slate-950 text-slate-200 hover:border-slate-500';
        $off = 'cursor-not-allowed border-slate-700 bg-slate-950 text-slate-500';
        $duelRules = $rules['duel'];
    @endphp

    <div x-data="{ attack: null }" @keydown.escape.window="attack = null">
        <h1 class="text-2xl font-bold tracking-tight text-white">Wilayah Runeterra</h1>
        <p class="mt-1 text-sm text-slate-400">Beli wilayah, ambil pemasukan tiap minggu, dan pertahankan dari penantang lewat Duel Performa.</p>

        @if (session('status'))
            <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
        @endif
        @error('region')
            <p role="alert" class="mt-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ $message }}</p>
        @enderror

        {{-- Summary of the member --}}
        @if ($member)
            <section class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-3 rounded-2xl border border-amber-700/50 bg-gradient-to-br from-amber-950/60 to-slate-900 p-4">
                <div><p class="text-[11px] uppercase tracking-wider text-amber-300/80">Pemasukan mingguan</p><b class="flex items-center gap-1.5 text-2xl text-amber-300"><x-poro-coin /> {{ $nf($weekly) }}</b></div>
                <div><p class="text-[11px] uppercase tracking-wider text-amber-300/80">Siap diklaim</p><b class="flex items-center gap-1.5 text-2xl text-amber-300"><x-poro-coin /> {{ $nf($accrued) }}</b></div>
                <form method="POST" action="{{ route('regions.claim') }}" class="ml-auto">@csrf
                    <button @disabled($accrued <= 0) class="{{ $btn }} {{ $accrued > 0 ? $gold : $off }}">Klaim semua{{ $accrued > 0 ? ' +'.$nf($accrued) : '' }}</button></form>
                <p class="w-full text-xs text-slate-400">Pemasukan menumpuk maksimal {{ $cap }} hari per wilayah. Kamu punya {{ $owned }} wilayah. Wilayah berikutnya harganya +{{ (int) ($rules['price_step'] * 100) }}% per wilayah yang kamu miliki.</p>
            </section>
            @unless ($linked)
                <p class="mt-3 rounded-2xl border border-amber-700/50 bg-amber-950/40 px-4 py-3 text-sm text-amber-100">Akunmu belum ditautkan ke pemain. Hanya akun yang tertaut yang bisa membeli atau menyerang wilayah. Minta admin menautkan.</p>
            @endunless
        @else
            <a href="{{ route('member.login') }}" class="mt-4 flex items-center justify-between gap-3 rounded-2xl border border-amber-700/60 bg-amber-950/40 px-4 py-3 text-sm text-amber-100 hover:border-amber-500">
                <span>Masuk dengan akun member untuk membeli dan menyerang wilayah.</span><b>Masuk &rarr;</b>
            </a>
        @endif

        {{-- The map --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($regions as $r)
                <article @class(['overflow-hidden rounded-2xl border bg-slate-900', 'border-amber-600 shadow-[0_0_0_1px_#d9770655]' => $r['mine'], 'border-slate-800' => ! $r['mine']]) style="border-top:4px solid {{ $r['color'] }}">
                    <div class="relative h-24 bg-cover bg-[position:center_18%]" style="background-image:url('{{ $r['image'] }}')">
                        <span class="absolute inset-0 bg-gradient-to-b from-transparent via-transparent to-slate-900" aria-hidden="true"></span>
                        <span class="absolute bottom-1.5 left-3 text-2xl drop-shadow" aria-hidden="true">{{ $r['icon'] }}</span>
                        <span class="absolute right-2.5 top-2.5 flex flex-wrap justify-end gap-1">
                            @if ($r['mine']) <span class="rounded-full bg-amber-900 px-2 py-px text-[11px] font-extrabold text-amber-200">milikmu</span>
                            @elseif (! $r['holding']) <span class="rounded-full bg-emerald-950 px-2 py-px text-[11px] font-extrabold text-emerald-300">kosong</span> @endif
                            @if ($r['duel']) <span class="rounded-full bg-rose-950 px-2 py-px text-[11px] font-extrabold text-rose-200">sedang diduel</span> @endif
                            @if ($r['shielded']) <span class="rounded-full bg-sky-900 px-2 py-px text-[11px] font-extrabold text-sky-200">🛡 perisai {{ \App\Support\Format::remaining((int) now()->diffInSeconds($r['holding']->shield_until, false)) }}</span> @endif
                        </span>
                    </div>
                    <div class="px-3.5 pb-3.5">
                        <h2 class="text-base font-bold text-white">{{ $r['name'] }}</h2>
                        <p class="text-xs text-slate-400">
                            @if ($r['holding'])
                                <x-member-avatar :member="$r['owner']" size="size-5 rounded-md text-[10px]" class="mr-1 inline-grid align-middle" />@auth('member')<a href="{{ route('members.show', $r['owner']->username) }}" class="font-semibold text-slate-200 hover:underline">{{ $r['mine'] ? 'Kamu' : $r['owner']->display_name }}</a>@else{{ $r['owner']->display_name }}@endauth<x-member-title :item="$r['owner']->title_key" /> · <span class="text-amber-300">{{ str_repeat('★', $r['holding']->level) }}{{ str_repeat('☆', $rules['max_level'] - $r['holding']->level) }}</span>
                                benteng <span class="text-amber-300">{{ str_repeat('▮', $r['holding']->fortress) }}{{ str_repeat('▯', $rules['max_fortress'] - $r['holding']->fortress) }}</span>
                            @else
                                Belum ada pemilik
                            @endif
                        </p>
                        <div class="mt-2 flex gap-4 text-xs text-slate-400">
                            <div><b class="block text-sm text-white">{{ $nf($r['income']) }}</b>per minggu</div>
                            @if ($r['mine'])
                                <div><b class="block text-sm text-white">{{ $nf($r['accrued']) }}</b>siap klaim</div>
                                <div><b class="block text-sm text-white">+{{ $r['defense'] }}</b>poin bertahan</div>
                            @elseif ($r['holding'])
                                <div><b class="block text-sm text-white">+{{ $r['defense'] }}</b>poin bertahan</div>
                            @else
                                <div><b class="block text-sm text-white">{{ $nf($r['price_for_me']) }}</b>harga untukmu</div>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @if ($r['mine'])
                                @if ($r['holding']->level < $rules['max_level'])
                                    <form method="POST" action="{{ route('regions.upgrade', $r['key']) }}">@csrf <button class="{{ $btn }} {{ $plain }}">Upgrade {{ $nf($r['upgrade_cost']) }}</button></form>
                                @endif
                                @if ($r['holding']->fortress < $rules['max_fortress'])
                                    <form method="POST" action="{{ route('regions.fortress', $r['key']) }}">@csrf <button class="{{ $btn }} {{ $plain }}">Benteng {{ $nf($r['fortress_cost']) }}</button></form>
                                @endif
                                @if ($r['duel']) <a href="{{ route('regions.duel', $r['key']) }}" class="{{ $btn }} border-sky-600 bg-sky-900 text-white">Lihat duel</a> @endif
                            @elseif (! $r['holding'])
                                @if ($member && $linked)
                                    <form method="POST" action="{{ route('regions.buy', $r['key']) }}">@csrf
                                        <button @disabled($member->coins < $r['price_for_me']) class="{{ $btn }} {{ $member->coins >= $r['price_for_me'] ? $gold : $off }}">{{ $member->coins >= $r['price_for_me'] ? 'Beli '.$nf($r['price_for_me']) : 'Saldo kurang' }}</button></form>
                                @elseif ($member)
                                    <span class="{{ $btn }} {{ $off }}">Perlu tautan pemain</span>
                                @else
                                    <a href="{{ route('member.login') }}" class="{{ $btn }} {{ $plain }}">Masuk untuk membeli</a>
                                @endif
                            @else
                                @if ($r['duel'])
                                    <a href="{{ route('regions.duel', $r['key']) }}" class="{{ $btn }} border-sky-600 bg-sky-900 text-white">Lihat duel</a>
                                @elseif ($r['shielded'])
                                    <span class="{{ $btn }} {{ $off }}">Tidak bisa diserang</span>
                                @elseif ($r['can_attack'])
                                    <button type="button" @click="attack = '{{ $r['key'] }}'" class="{{ $btn }} border-rose-700 bg-rose-900 text-white hover:bg-rose-800">Serang · biaya {{ $nf($r['fee']) }}</button>
                                @elseif ($r['cooldown'])
                                    <span class="{{ $btn }} {{ $off }}">Serangan minggu ini habis</span>
                                @elseif ($member)
                                    <span class="{{ $btn }} {{ $off }}">{{ $linked ? 'Tidak bisa diserang' : 'Perlu tautan pemain' }}</span>
                                @else
                                    <a href="{{ route('member.login') }}" class="{{ $btn }} {{ $plain }}">Masuk untuk menyerang</a>
                                @endif
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4 space-y-1 text-xs leading-relaxed text-slate-500">
            <p><b class="text-slate-300">Aturan singkat:</b></p>
            <p>• Hanya member yang akunnya tertaut ke pemain yang bisa membeli atau menyerang wilayah. Satu pemilik per wilayah, dan pemilik tidak bisa menolak serangan.</p>
            <p>• Duel Performa {{ $duelRules['days'] }} hari: rata-rata skor performa match (skor yang sama dengan MVP/ACE) kedua pihak dibandingkan, dari game Solo/Duo, Flex, dan Normal. Masing-masing minimal {{ $duelRules['min_games'] }} game. Seri atau kurang game berarti pemilik menang. Benteng menambah poin ke skor pemilik.</p>
            <p>• Setelah berhasil bertahan, wilayah mendapat perisai {{ $duelRules['shield_days'] }} hari. Satu serangan per penantang per {{ $duelRules['cooldown_days'] }} hari.</p>
        </div>

        {{-- Attack confirmation popups --}}
        @if ($member)
            @foreach ($regions as $r)
                @if ($r['can_attack'])
                    <div x-show="attack === '{{ $r['key'] }}'" x-cloak x-transition.opacity.duration.150ms
                         class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="attack = null">
                        <div class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Serang {{ $r['name'] }}">
                            <div class="h-28 bg-cover bg-[position:center_18%]" style="background-image:url('{{ $r['image'] }}')"></div>
                            <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
                                <h2 class="flex-1 text-lg font-bold text-white">⚔️ Serang {{ $r['name'] }}</h2>
                                <button type="button" @click="attack = null" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
                            </div>
                            <div class="px-4 pb-5 pt-3 text-sm">
                                <p class="text-slate-400">Pemilik: <b class="text-white">{{ $r['owner']->display_name }}</b> · {{ str_repeat('★', $r['holding']->level) }} · benteng {{ str_repeat('▮', $r['holding']->fortress) }} (+{{ $r['defense'] }} poin bertahan). Duel Performa selama <b class="text-white">{{ $duelRules['days'] }} hari</b>.</p>
                                <dl class="mt-3 divide-y divide-slate-800 text-[13px]">
                                    <div class="flex justify-between py-1.5"><dt>Biaya serang (tidak kembali)</dt><dd class="font-bold text-white"><x-poro-coin /> {{ $nf($r['fee']) }}</dd></div>
                                    <div class="flex justify-between py-1.5"><dt>Jaminan (kembali kalau kalah)</dt><dd class="font-bold text-white"><x-poro-coin /> {{ $nf($r['deposit']) }}</dd></div>
                                    <div class="flex justify-between py-1.5"><dt>Total ditahan sekarang</dt><dd class="font-bold text-amber-300"><x-poro-coin /> {{ $nf($r['fee'] + $r['deposit']) }}</dd></div>
                                </dl>
                                <div class="mt-3 rounded-xl border border-amber-800/60 bg-amber-950/40 p-3 text-xs text-amber-100">
                                    <p><b>Kalau menang:</b> wilayah jadi milikmu, jaminan {{ $nf($r['deposit']) }} diberikan ke {{ $r['owner']->display_name }} sebagai kompensasi.</p>
                                    <p class="mt-1"><b>Kalau kalah:</b> jaminan kembali, biaya {{ $nf($r['fee']) }} hilang (setengahnya untuk {{ $r['owner']->display_name }}).</p>
                                </div>
                                <p class="mt-2 text-[11.5px] text-slate-500">Syarat: masing-masing minimal {{ $duelRules['min_games'] }} game (Solo/Duo, Flex, Normal; ARAM tidak dihitung). Seri atau kurang game: pemilik menang.</p>
                                <div class="mt-3 flex gap-2">
                                    @if ($member->coins >= $r['fee'] + $r['deposit'])
                                        <form method="POST" action="{{ route('regions.attack', $r['key']) }}" class="flex-1">@csrf
                                            <button class="w-full rounded-xl border border-rose-700 bg-rose-900 px-4 py-2.5 font-extrabold text-white hover:bg-rose-800">Mulai serangan · {{ $nf($r['fee'] + $r['deposit']) }}</button></form>
                                    @else
                                        <span class="flex-1 rounded-xl border border-slate-700 bg-slate-950 px-4 py-2.5 text-center font-extrabold text-slate-500">Saldo kurang</span>
                                    @endif
                                    <button type="button" @click="attack = null" class="rounded-xl border border-slate-700 px-4 py-2.5 font-bold text-slate-200">Batal</button>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        @endif
    </div>
@endsection
