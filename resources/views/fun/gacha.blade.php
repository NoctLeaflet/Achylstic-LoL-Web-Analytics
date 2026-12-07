@extends('layouts.app')

@section('title', 'Gacha Poro · '.config('app.name'))
@section('description', 'Tukar Poro Coin dengan ikon profil dan banner champion.')

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
        $tabs = ['tarik' => '🎰 Tarik', 'koleksi' => '🗂️ Koleksi', 'riwayat' => '📜 Riwayat'];
        $card = 'rounded-2xl border border-slate-800 bg-slate-900 p-4';
    @endphp

    <x-page-hero accent="#c084fc" eyebrow="🎰 Seru · Gacha" title="Gacha Poro" splash="Lux">
        <x-slot:lead>Tukar Poro Coin dengan ikon profil dan banner champion. Yang sama dapat koin kembali.</x-slot:lead>
        @if ($member)
            <div class="mt-3.5 flex flex-wrap gap-2">
                <x-hero-stat label="Poro Coin">{{ $nf($member->coins) }}</x-hero-stat>
                <x-hero-stat label="Koleksi">{{ count($collection['icons']) }} ikon · {{ count($collection['banners']) }} banner</x-hero-stat>
                <x-hero-stat label="Tarikanmu">{{ $nf((int) $member->gacha_total) }}</x-hero-stat>
            </div>
        @endif
    </x-page-hero>
    <div class="mt-3.5">@include('fun._tabs')</div>

    <nav class="mb-4 flex gap-0.5 border-b border-slate-800" aria-label="Bagian gacha">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('fun.gacha', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
               @class(['-mb-px whitespace-nowrap border-b-[3px] px-3.5 py-2 text-sm font-extrabold sm:px-4', 'border-violet-400 text-white' => $tab === $key, 'border-transparent text-slate-400 hover:text-white' => $tab !== $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($errors->any())
        <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">{{ $errors->first('gacha') ?: 'Tarikan gagal. Coba lagi.' }}</p>
    @endif

    {{-- Tarik --}}
    @if ($tab === 'tarik')
        <div class="grid items-start gap-3 lg:grid-cols-[1.25fr_1fr]">
            <section class="rounded-3xl border border-violet-700 bg-linear-to-br from-violet-950 to-slate-900 p-4 text-center">
                <div class="relative grid h-44 place-items-center overflow-hidden rounded-2xl border border-violet-500/50 bg-slate-950">
                    <span class="text-6xl" aria-hidden="true">🎁</span>
                    <span class="absolute inset-x-0 bottom-2 text-xs text-slate-400">Isi gacha: ikon profil dan banner skin champion</span>
                </div>

                @if ($member)
                    <form method="POST" action="{{ route('fun.gacha.pull') }}" class="mt-3 grid grid-cols-2 gap-2.5" x-data="{ busy: false }" @submit="if (busy) { $event.preventDefault() } else { setTimeout(() => busy = true) }">
                        @csrf
                        <button type="submit" name="count" value="1" x-bind:disabled="busy" @disabled($member->coins < $cost)
                                class="rounded-2xl border border-violet-500 bg-violet-800 px-3 py-3 font-extrabold text-white transition enabled:hover:bg-violet-700 disabled:cursor-not-allowed disabled:opacity-50">
                            Tarik 1×<small class="block text-[11.5px] font-semibold text-violet-200">🪙 {{ $nf($cost) }}</small>
                        </button>
                        <button type="submit" name="count" value="10" x-bind:disabled="busy" @disabled($member->coins < $tenCost)
                                class="rounded-2xl border border-pink-400 bg-linear-to-r from-pink-700 to-violet-700 px-3 py-3 font-extrabold text-white transition enabled:hover:brightness-110 disabled:cursor-not-allowed disabled:opacity-50">
                            Tarik 10×<small class="block text-[11.5px] font-semibold text-pink-100">🪙 {{ $nf($tenCost) }} · minimal 1 {{ $rarities[config('gacha.ten_guarantee')]['label'] }}</small>
                        </button>
                    </form>
                    @if ($member->coins < $cost)
                        <p class="mt-2 text-xs text-amber-300">Poro Coin belum cukup. Kumpulkan dari misi, Roda hadiah, dan bonus harian.</p>
                    @endif
                    <div class="mt-3 text-left text-xs text-slate-300">
                        <b>Legendaris pasti dalam {{ $pityLeft }} tarikan lagi</b>
                        <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-800"><i class="block h-full rounded-full bg-linear-to-r from-violet-400 to-amber-300" style="width: {{ min(100, round(($pity - $pityLeft) / $pity * 100)) }}%"></i></div>
                    </div>
                @else
                    <p class="mt-3 rounded-xl border border-dashed border-slate-700 px-3 py-3 text-sm text-slate-300">Masuk dulu untuk menarik. <a href="{{ route('member.login') }}" class="font-bold text-sky-300 underline">Masuk</a> atau <a href="{{ route('member.register') }}" class="font-bold text-sky-300 underline">Daftar</a>.</p>
                @endif
            </section>

            <div class="grid gap-3">
                <section class="{{ $card }}">
                    <h2 class="font-bold text-white">Peluang</h2>
                    <table class="mt-1 w-full text-sm">
                        @foreach ($rarities as $rarity)
                            <tr class="border-t border-slate-800 first:border-t-0">
                                <td class="py-1.5"><span class="mr-2 inline-block size-2.5 rounded-full" style="background: {{ $rarity['color'] }}"></span>{{ $rarity['label'] }}</td>
                                <td class="py-1.5 font-bold text-white">{{ $rarity['weight'] }}%</td>
                                <td class="py-1.5 text-xs text-slate-400">duplikat: +{{ $nf($rarity['refund']) }} koin</td>
                            </tr>
                        @endforeach
                    </table>
                    <p class="mt-2 text-xs text-slate-400">Tarikan ke-{{ $pity }} tanpa Legendaris pasti dapat Legendaris. Setengah tarikan berisi banner, setengahnya ikon.</p>
                </section>

                @if ($recent !== [])
                    <section class="{{ $card }}">
                        <h2 class="font-bold text-white">Terakhir didapat</h2>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($recent as $item)
                                <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" title="{{ $item['label'] }} · {{ $item['name'] }}" loading="lazy" class="size-16 rounded-xl border-2 object-cover" style="border-color: {{ $item['color'] }}">
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>
    @endif

    {{-- Koleksi --}}
    @if ($tab === 'koleksi')
        @if (! $member)
            <p class="rounded-2xl border border-dashed border-slate-700 px-4 py-6 text-center text-sm text-slate-400">Masuk untuk melihat koleksimu. <a href="{{ route('member.login') }}" class="font-bold text-sky-300 underline">Masuk</a></p>
        @else
            <section class="{{ $card }}">
                <h2 class="font-bold text-white">Ikon profil <span class="text-xs font-normal text-slate-400">· {{ count($collection['icons']) }} dimiliki</span></h2>
                <div class="mt-2 grid grid-cols-5 gap-2 sm:grid-cols-8 lg:grid-cols-10">
                    @foreach ($collection['icons'] as $item)
                        <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" title="{{ $item['label'] }} · {{ $item['name'] }}" loading="lazy" class="aspect-square w-full rounded-xl border-2 object-cover" style="border-color: {{ $item['color'] }}">
                    @endforeach
                </div>
            </section>
            <section class="{{ $card }} mt-3">
                <h2 class="font-bold text-white">Banner <span class="text-xs font-normal text-slate-400">· {{ count($collection['banners']) }} dimiliki</span></h2>
                @if ($collection['banners'] === [])
                    <p class="mt-1 text-sm text-slate-400">Belum punya banner. Tarik di tab Tarik untuk mendapatkannya.</p>
                @else
                    <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
                        @foreach ($collection['banners'] as $item)
                            <figure class="relative overflow-hidden rounded-xl border-2" style="border-color: {{ $item['color'] }}">
                                <img src="{{ $item['url'] }}" alt="{{ $item['name'] }}" loading="lazy" class="h-24 w-full object-cover object-[center_20%]">
                                <figcaption class="absolute inset-x-0 bottom-0 bg-slate-950/80 px-2 py-1 text-[11px] font-bold text-white">{{ $item['name'] }} <span style="color: {{ $item['color'] }}">· {{ $item['label'] }}</span></figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
                <p class="mt-3 text-xs text-slate-400">Pasang di <a href="{{ route('member.profile') }}" class="font-bold text-slate-200 underline">profilmu</a> lewat tombol Ganti banner dan ikon.</p>
            </section>
        @endif
    @endif

    {{-- Riwayat --}}
    @if ($tab === 'riwayat')
        @if (! $member)
            <p class="rounded-2xl border border-dashed border-slate-700 px-4 py-6 text-center text-sm text-slate-400">Masuk untuk melihat riwayat tarikan. <a href="{{ route('member.login') }}" class="font-bold text-sky-300 underline">Masuk</a></p>
        @elseif ($history === [])
            <p class="rounded-2xl border border-dashed border-slate-700 px-4 py-6 text-center text-sm text-slate-400">Belum ada tarikan.</p>
        @else
            <section class="{{ $card }}">
                @foreach ($history as $row)
                    <div class="flex items-center gap-3 border-t border-slate-800 py-2 first:border-t-0">
                        <img src="{{ $row['url'] }}" alt="" loading="lazy" class="size-11 shrink-0 rounded-lg border-2 object-cover" style="border-color: {{ $row['color'] }}">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-white">{{ $row['name'] }} <span class="text-xs" style="color: {{ $row['color'] }}">· {{ $row['label'] }}</span></p>
                            <p class="text-xs text-slate-400">{{ $row['kind'] === 'banner' ? 'Banner' : 'Ikon' }} · {{ $row['at']->copy()->setTimezone($tz)->translatedFormat('j M H.i') }}</p>
                        </div>
                        @if ($row['is_new'])<span class="rounded-full bg-emerald-950 px-2 py-px text-[11px] font-extrabold text-emerald-300">baru</span>
                        @else<span class="rounded-full bg-slate-800 px-2 py-px text-[11px] font-extrabold text-slate-300">+{{ $nf($row['refund']) }} koin</span>@endif
                    </div>
                @endforeach
            </section>
        @endif
    @endif

    {{-- The result of the pull just made: a shaking box first, then the cards flip one by one --}}
    @if ($result)
        @php
            $order = array_keys($rarities);
            $best = collect($result['results'])->sortByDesc(fn ($item) => array_search($item['rarity'], $order, true))->first();
            $bestColor = $best['color'];
            $bestIsTop = $best['rarity'] === end($order);
        @endphp
        <div x-data="{ phase: 'wait', timer: null, reveal() { clearTimeout(this.timer); this.phase = 'show'; } }"
             x-init="if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { phase = 'show' } else { timer = setTimeout(() => reveal(), 2200) }"
             x-show="phase !== 'closed'" x-cloak @keydown.escape.window="phase = 'closed'"
             class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/90 sm:items-center sm:p-4" @click.self="phase === 'show' && (phase = 'closed')">

            {{-- Waiting: the box shakes and the glow of the best result grows --}}
            <div x-show="phase === 'wait'" class="relative grid w-full max-w-sm place-items-center py-16 text-center" role="status" aria-live="polite">
                <div class="gacha-aura absolute size-56 rounded-full blur-2xl" style="background: radial-gradient(circle, {{ $bestColor }} 0%, transparent 70%)"></div>
                <span class="gacha-shake relative text-8xl drop-shadow-[0_0_24px_rgba(192,132,252,0.8)]" aria-hidden="true">🎁</span>
                <p class="relative mt-6 text-sm font-bold tracking-widest text-violet-200">MEMBUKA...</p>
                <button type="button" @click="reveal()" class="relative mt-5 rounded-lg border border-slate-700 bg-slate-900/80 px-3 py-1 text-xs font-bold text-slate-300 hover:text-white">Lewati</button>
            </div>

            {{-- The results --}}
            <div x-show="phase === 'show'" class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-t-3xl border border-slate-700 bg-slate-900 p-4 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Hasil tarikan">
                <div class="flex items-start gap-3">
                    <div class="flex-1">
                        <h2 class="text-xl font-bold text-white">Hasil tarikan 🎉</h2>
                        <p class="text-sm text-slate-300">{{ $result['new'] }} baru @if ($result['refund'] > 0)· duplikat jadi koin (+{{ $nf($result['refund']) }}) @endif · modal {{ $nf($result['spent']) }}</p>
                    </div>
                    <button type="button" @click="phase = 'closed'" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-5">
                    @foreach ($result['results'] as $item)
                        @php $high = in_array($item['rarity'], array_slice($order, -2), true); @endphp
                        <div class="relative">
                            @if ($item['rarity'] === end($order))
                                <div class="gacha-burst pointer-events-none absolute -inset-3 rounded-full blur-xl" style="background: radial-gradient(circle, {{ $item['color'] }}, transparent 65%); animation-delay: {{ $loop->index * 0.18 + 0.3 }}s"></div>
                            @endif
                            <div @class(['gacha-flip relative rounded-xl border-2 bg-slate-950 p-1.5 text-center', 'opacity-80' => ! $item['is_new'], 'gacha-pulse' => $high]) style="border-color: {{ $item['color'] }}; box-shadow: 0 0 {{ $high ? 22 : 10 }}px {{ $item['color'] }}66; animation-delay: {{ $loop->index * 0.18 }}s">
                                <img src="{{ $item['url'] }}" alt="" loading="lazy" @class(['rounded-lg object-cover', 'mx-auto size-20' => $item['kind'] === 'icon', 'h-20 w-full object-[center_20%]' => $item['kind'] === 'banner'])>
                                <small class="mt-1 block text-[10.5px] font-extrabold uppercase tracking-wide" style="color: {{ $item['color'] }}">{{ $item['label'] }} · {{ $item['kind'] === 'banner' ? 'Banner' : 'Ikon' }}</small>
                                <span class="block truncate text-[11px] text-slate-300">{{ $item['name'] }}</span>
                                @if ($item['is_new'])<span class="text-[11px] font-extrabold text-emerald-300">Baru!</span>
                                @else<span class="text-[11px] font-extrabold text-slate-400">duplikat +{{ $nf($item['refund']) }}</span>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" @click="phase = 'closed'" class="mt-4 w-full rounded-xl border border-slate-700 bg-slate-800 py-2.5 text-sm font-bold text-white hover:border-slate-500">Mantap</button>
            </div>
        </div>
    @endif
@endsection
