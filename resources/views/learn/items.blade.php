@extends('layouts.app')

@section('title', ($selected ? $selected['name'].' · ' : '').'Kamus item · '.config('app.name'))
@section('description', 'Harga, efek, resep, dan penjelasan sederhana item League of Legends dalam bahasa Indonesia.')

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        $chip = 'rounded-full border px-3 py-1 text-xs font-bold';
    @endphp

    <x-page-hero accent="#a78bfa" eyebrow="🛡️ Belajar · Item" title="Kamus item" splash="Ornn">
        <x-slot:lead>Cari atau pilih item untuk melihat harga, efek, dan resepnya.</x-slot:lead>
    </x-page-hero>
    <div class="mt-3.5">@include('learn._tabs')</div>

    @if ($list === [])
        <p class="mt-4 rounded-xl border border-amber-900 bg-amber-950/40 p-4 text-sm text-amber-200">Data item belum bisa diambil dari Data Dragon. Coba lagi beberapa menit lagi.</p>
    @else
        @if ($hard !== [])
            <div class="mt-4 flex flex-wrap items-center gap-1.5">
                <span class="{{ $chip }} border-amber-800 text-amber-400">💡 Sering bikin bingung:</span>
                @foreach ($hard as $item)
                    <a href="{{ route('learn.items', $item['id']) }}"
                       @class([$chip, 'border-amber-500 bg-amber-950 text-amber-200' => $selected && $selected['id'] === $item['id'], 'border-slate-800 bg-slate-900 text-slate-300 hover:text-white' => ! $selected || $selected['id'] !== $item['id']])>{{ $item['name'] }}</a>
                @endforeach
            </div>
        @endif

        @if (! $selected)
            <div class="mt-4 rounded-2xl border border-dashed border-slate-700 px-4 py-8 text-center">
                <span class="block text-3xl" aria-hidden="true">🛡️</span>
                <b class="block text-slate-200">Belum ada item yang dipilih</b>
                <span class="text-sm text-slate-400">Tekan salah satu item di bawah. Detailnya muncul di sini.</span>
            </div>
        @else
            <div id="detail" class="mt-4 grid items-start gap-4 lg:grid-cols-[1fr_1.5fr]">
                <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ $dragon->itemIcon($selected['id']) }}" alt="" class="size-14 rounded-lg ring-1 ring-slate-700">
                        <div>
                            <h2 class="text-lg font-semibold text-white">{{ $selected['name'] }}</h2>
                            <span class="text-sm text-amber-400">{{ number_format($selected['gold'], 0, ',', '.') }} gold · jual {{ number_format($selected['sell'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                    @if ($selected['plaintext'] !== '')
                        <p class="mt-2 text-sm italic text-slate-400">{{ $selected['plaintext'] }}</p>
                    @endif

                    @if ($parts !== [])
                        <div class="mt-3 flex flex-wrap items-center gap-1.5 text-slate-400">
                            @foreach ($parts as $part)
                                @if ($part)
                                    <a href="{{ route('learn.items', $part['id']) }}" title="{{ $part['name'] }}" class="relative">
                                        <img src="{{ $dragon->itemIcon($part['id']) }}" alt="{{ $part['name'] }}" loading="lazy" class="size-9 rounded-md ring-1 ring-slate-700">
                                        @if (($partCounts[$part['id']] ?? 1) > 1)
                                            <span class="absolute -right-1 -top-1 rounded-full bg-slate-950 px-1 text-[10px] font-bold text-white">×{{ $partCounts[$part['id']] }}</span>
                                        @endif
                                    </a>
                                    @if (! $loop->last) <span aria-hidden="true">+</span> @endif
                                @endif
                            @endforeach
                            @if ($selected['base'] > 0) <span aria-hidden="true">+</span><span class="text-xs">{{ number_format($selected['base'], 0, ',', '.') }} gold</span> @endif
                        </div>
                    @endif

                    @if ($text && $text['stats'] !== [])
                        <ul class="mt-3 space-y-1 text-sm text-slate-200">
                            @foreach ($text['stats'] as $stat) <li>{{ $stat }}</li> @endforeach
                        </ul>
                    @endif

                    @if ($text)
                        @foreach ($text['effects'] as $effect)
                            <p class="mt-2 text-sm text-slate-300"><b class="text-sky-400">{{ $effect['kind'] }}{{ $effect['name'] !== '' ? ' · '.$effect['name'] : '' }}</b>: {{ $effect['text'] }}</p>
                        @endforeach
                    @endif

                    <p class="mt-3 text-[11px] text-slate-500">Teks di atas dari Riot. Angka yang tidak dibawa datanya diberi tanda; angka resmi terbaru ada di dalam game.</p>

                    @if ($upgrades !== [])
                        <p class="mt-3 text-xs text-slate-500">Bisa ditingkatkan jadi:
                            @foreach ($upgrades as $upgrade)
                                <a href="{{ route('learn.items', $upgrade['id']) }}" class="font-bold text-sky-400 hover:text-sky-300">{{ $upgrade['name'] }}</a>{{ $loop->last ? '' : ',' }}
                            @endforeach
                        </p>
                    @endif
                </section>

                <div class="space-y-3">
                    @if ($how)
                        <section class="rounded-2xl border border-amber-800 bg-linear-to-br from-amber-950/60 to-slate-900 p-4">
                            <h2 class="text-base font-semibold text-amber-400">💡 Cara kerjanya (versi mudah)</h2>
                            <p class="mt-2 text-sm text-slate-200">{{ $how['intro'] }}</p>
                            @if (! empty($how['sequence']))
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach ($how['sequence'] as [$label, $color])
                                        <i class="rounded-lg border px-2.5 py-1.5 text-[11px] font-extrabold not-italic" style="color:{{ $color }};border-color:{{ $color }};background:{{ $color }}22">{{ $label }}</i>
                                    @endforeach
                                </div>
                            @endif
                            @if (! empty($how['legend']))
                                <ul class="mt-2 space-y-1 text-xs text-slate-400">
                                    @foreach ($how['legend'] as [$label, $color])
                                        <li><span class="mr-1 inline-block size-2 rounded-full align-middle" style="background:{{ $color }}"></span>{{ $label }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            <p class="mt-3 text-sm text-slate-200"><b>Contohnya:</b> {{ $how['example'] }}</p>
                            @if (! empty($how['extra']))
                                <p class="mt-2 text-sm text-slate-200"><b>Ditambah:</b> {{ $how['extra'] }}</p>
                            @endif
                            <p class="mt-3 text-sm text-amber-300"><b>Cocok untuk:</b> {{ $how['fit'] }}@if (! empty($how['unfit'])) <b>Kurang cocok:</b> {{ $how['unfit'] }}@endif</p>
                        </section>
                    @endif

                    <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                        <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Champion yang sering memakainya</h2>
                        @if ($usage && $usage['enough'] && $usage['champions'] !== [])
                            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                                @foreach ($usage['champions'] as $champion)
                                    <a href="{{ route('learn.champion', $champion['champion_id']) }}" class="fx-lift flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-950/60 p-2">
                                        <x-champion-icon :name="$champion['name']" :id="$champion['champion_id']" size="size-10" />
                                        <span>
                                            <b class="block text-xs text-white">{{ $champion['name'] }}</b>
                                            <span class="text-[11px] text-slate-400">{{ $champion['games'] }} game · {{ $champion['winrate'] }}% menang</span>
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-2 text-sm text-slate-400">Belum cukup data. Item ini baru muncul {{ $usage['uses'] ?? 0 }} kali di game yang tersimpan (butuh minimal {{ $minUses }} kali).</p>
                        @endif
                        <p class="mt-2 text-[11px] text-slate-500">Dari {{ number_format($usageGames, 0, ',', '.') }} game yang tersimpan (semua peserta, bukan hanya teman). Muncul kalau item ini sudah dipakai minimal {{ $minUses }} kali.</p>

                        @if ($usage && $usage['friends'] !== [])
                            <div class="mt-3 border-t border-slate-800 pt-3">
                                <b class="block text-sm text-white">Teman kita yang pernah membelinya</b>
                                <div class="mt-1.5 flex flex-wrap gap-2">
                                    @foreach ($usage['friends'] as $friend)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-800 bg-slate-950/60 py-0.5 pl-0.5 pr-2.5 text-xs text-slate-300">
                                            <x-profile-icon :player="$friend['player']" size="size-6" />{{ $friend['player']->name }} {{ $friend['count'] }}x
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </section>
                </div>
            </div>
        @endif

        <h2 class="mt-6 text-lg font-semibold text-white">Semua item</h2>
        <div x-data="{ q: '', filter: '' }">
            <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
                <label class="sr-only" for="item-search">Cari item</label>
                <input id="item-search" type="search" x-model="q" placeholder="🔍 Cari item..." autocomplete="off"
                       class="w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500 sm:w-64">
                <div class="flex flex-wrap gap-1.5">
                    <button type="button" @click="filter = ''" :class="filter === '' ? 'border-sky-500 bg-sky-900 text-sky-200' : 'border-slate-800 bg-slate-900 text-slate-400'" class="{{ $chip }}">Semua</button>
                    @foreach ($filters as $key => $label)
                        <button type="button" @click="filter = '{{ $key }}'" :class="filter === '{{ $key }}' ? 'border-sky-500 bg-sky-900 text-sky-200' : 'border-slate-800 bg-slate-900 text-slate-400'" class="{{ $chip }}">{{ $label }}</button>
                    @endforeach
                    <button type="button" @click="filter = 'explained'" :class="filter === 'explained' ? 'border-amber-500 bg-amber-950 text-amber-200' : 'border-slate-800 bg-slate-900 text-slate-400'" class="{{ $chip }}">💡</button>
                </div>
            </div>

            <div class="mt-3 grid grid-cols-1 gap-2 min-[28rem]:grid-cols-2 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($list as $item)
                    <a href="{{ route('learn.items', $item['id']) }}#detail"
                       data-name="{{ mb_strtolower($item['name']) }}" data-filters="{{ implode(' ', $item['filters']).($item['explained'] ? ' explained' : '') }}"
                       x-show="(q === '' || $el.dataset.name.includes(q.toLowerCase().trim())) && (filter === '' || $el.dataset.filters.split(' ').includes(filter))"
                       @class(['flex items-center gap-2 rounded-xl border bg-slate-900 p-2', 'border-amber-500' => $selected && $selected['id'] === $item['id'], 'border-slate-800 hover:border-sky-500' => ! $selected || $selected['id'] !== $item['id']])>
                        <img src="{{ $dragon->itemIcon($item['id']) }}" alt="" loading="lazy" class="size-10 rounded-lg">
                        <span class="min-w-0">
                            <b class="block truncate text-xs text-white">{{ $item['name'] }}</b>
                            <span class="text-[11px] text-amber-400">{{ number_format($item['gold'], 0, ',', '.') }} gold</span>
                        </span>
                        @if ($item['explained']) <span class="ml-auto text-xs" title="Ada penjelasan cara kerja">💡</span> @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @include('learn._footer')
@endsection
