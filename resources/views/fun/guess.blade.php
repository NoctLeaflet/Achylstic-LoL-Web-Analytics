@extends('layouts.app')

@section('title', 'Tebak champion · '.config('app.name'))
@section('description', 'Tebak champion harian: ikon skill, splash yang di-zoom, dan petunjuk bertahap. Tiga tebakan baru tiap hari.')

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        $finished = (bool) $play?->finished;
    @endphp

    @include('fun._tabs')

    <h1 class="text-2xl font-semibold tracking-tight text-white">🎯 Tebak champion hari ini</h1>
    <p class="mt-1 text-sm text-slate-400">Tiga tebakan baru tiap hari (ganti jam 00.00 WIB). Makin sedikit percobaan, makin banyak poin.</p>

    {{-- Who plays on this browser --}}
    <form method="POST" action="{{ route('fun.choose') }}" class="mt-3 flex flex-wrap items-center gap-2 text-sm text-slate-400">
        @csrf
        <label for="who">Bermain sebagai:</label>
        <select id="who" name="player" onchange="this.form.submit()"
                class="rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
            @unless ($player) <option value="">Pilih namamu...</option> @endunless
            @foreach ($players as $item)
                <option value="{{ $item->id }}" @selected($player && $player->id === $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
        <noscript><button type="submit" class="rounded-md border border-slate-700 px-3 py-1.5 text-slate-200">Pilih</button></noscript>
        <span class="text-xs text-slate-500">(tanpa login, cukup sekali per browser)</span>
    </form>

    @if (! $player)
        <p class="mt-5 rounded-xl border border-slate-800 bg-slate-900 p-4 text-sm text-slate-300">Pilih namamu di atas untuk mulai bermain.</p>
    @elseif (! $ready)
        <p class="mt-5 rounded-xl border border-amber-900 bg-amber-950/40 p-4 text-sm text-amber-200">Daftar champion belum bisa diambil dari Data Dragon. Coba lagi beberapa menit lagi.</p>
    @else
        <div class="mt-4 grid gap-2.5 sm:grid-cols-3">
            @foreach ($modes as $key => $info)
                @php
                    $open = in_array($key, $unlocked, true);
                    $one = $plays[$key];
                @endphp
                <a @if ($open) href="{{ route('fun.guess', ['mode' => $key]) }}" @endif
                   @class([
                       'block rounded-xl border bg-slate-900 p-3',
                       'border-amber-400' => $mode === $key,
                       'border-emerald-800' => $mode !== $key && $one?->finished && $one->solved,
                       'border-rose-900' => $mode !== $key && $one?->finished && ! $one->solved,
                       'border-slate-800' => $mode !== $key && ! $one?->finished,
                       'opacity-60' => ! $open,
                   ])>
                    <b class="block text-sm text-white">{{ $loop->iteration }} · {{ $info['label'] }}</b>
                    <span class="text-xs text-slate-400">
                        @if ($one?->finished)
                            {{ $one->solved ? '✅ Benar di percobaan ke-'.count($one->guesses).' · '.$one->points.' poin' : '❌ Gagal · 0 poin' }}
                        @elseif ($open)
                            {{ $mode === $key ? '▶ Sedang dimainkan' : '▶ Bisa dimainkan' }}
                        @else
                            🔒 Belum dibuka
                        @endif
                    </span>
                </a>
            @endforeach
        </div>

        <div class="mt-4 grid items-start gap-4 lg:grid-cols-[1.2fr_1fr]">
            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">{{ $modes[$mode]['label'] }}</h2>
                <p class="mt-1 text-xs text-slate-400">{{ $modes[$mode]['text'] }}</p>

                @if ($finished && $reveal)
                    <div class="mt-4 text-center">
                        <div class="text-4xl" aria-hidden="true">{{ $play->solved ? '🎉' : '😅' }}</div>
                        <x-champion-icon :name="$reveal['file']" :id="$reveal['id']" size="size-24" class="mx-auto my-2 ring-4! {{ $play->solved ? 'ring-emerald-500!' : 'ring-rose-500!' }}" />
                        <h3 class="text-xl font-semibold text-white">{{ $reveal['name'] }}</h3>
                        <p class="text-sm text-slate-400">{{ $play->solved ? 'Benar di percobaan ke-'.count($play->guesses) : 'Jawabannya adalah '.$reveal['name'] }}</p>
                        <p class="mt-1 text-3xl font-extrabold text-amber-400">{{ $play->solved ? '+' : '' }}{{ $play->points }} poin</p>
                        @php $next = collect(array_keys($modes))->first(fn ($key) => in_array($key, $unlocked, true) && ! $plays[$key]?->finished); @endphp
                        @if ($next)
                            <a href="{{ route('fun.guess', ['mode' => $next]) }}" class="mt-3 inline-block rounded-lg border border-sky-500 bg-sky-900 px-5 py-2 text-sm font-bold text-sky-100">Lanjut ke tebakan {{ array_search($next, array_keys($modes)) + 1 }}</a>
                        @else
                            <p class="mt-3 text-sm text-slate-400">Semua tebakan hari ini selesai. Tebakan baru besok jam 00.00 WIB.</p>
                        @endif
                    </div>
                @else
                    @if (in_array($mode, ['skill', 'splash'], true))
                        <div class="mt-3 grid place-items-center">
                            <img src="{{ route('fun.image', $mode) }}?n={{ count($triedIds) }}" alt="Gambar tebakan"
                                 class="{{ $mode === 'skill' ? 'size-40 rounded-2xl border-2 border-amber-400' : 'w-full max-w-xl rounded-xl border border-slate-700' }}">
                        </div>
                    @endif

                    @if ($mode === 'splash')
                        <p class="mt-2 text-center text-xs text-slate-400">Potongan gambar acak dan sedikit buram. Tiap salah, zoom turun.</p>
                    @endif
                @endif

                <div class="mt-4 flex justify-center gap-1.5" aria-label="Percobaan">
                    @foreach (range(1, $maxTries) as $number)
                        @php $try = $tried[$number - 1] ?? null; @endphp
                        <i @class(['h-2 w-7 rounded-full', 'bg-rose-400' => $try && ! $try['right'], 'bg-emerald-400' => $try && $try['right'], 'bg-slate-800' => ! $try])></i>
                    @endforeach
                </div>
                <p class="mt-1 text-center text-xs text-slate-500">{{ $finished ? 'Selesai' : ($maxTries - count($triedIds)).' percobaan tersisa' }}</p>

                @if ($clues !== [])
                    <div class="mt-3 flex flex-wrap justify-center gap-1.5 text-xs">
                        @foreach ($clues as $clue)
                            <span class="rounded-full border border-slate-700 bg-slate-950 px-2.5 py-1 {{ $clue['value'] === null ? 'text-slate-500' : 'text-slate-200' }}">
                                @if ($clue['value'] === null) 🔒 {{ $clue['label'] }} @else {{ $clue['label'] }}: <b>{{ $clue['value'] }}</b> @endif
                            </span>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Tebakanmu</h2>

                @unless ($finished)
                    <form method="POST" action="{{ route('fun.submit', $mode) }}" x-data="{ q: '', champion: '' }" x-ref="form">
                        @csrf
                        <input type="hidden" name="champion" :value="champion">
                        <label class="sr-only" for="guess-search">Cari champion</label>
                        <input id="guess-search" type="search" x-model="q" placeholder="🔍 Ketik nama champion..." autocomplete="off"
                               class="mt-2 w-full rounded-md border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder:text-slate-500 focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                        <div class="mt-2 grid max-h-72 grid-cols-4 gap-1.5 overflow-y-auto min-[28rem]:grid-cols-5" x-show="q.trim() !== ''" x-cloak>
                            @foreach ($champions as $champion)
                                <button type="button" data-name="{{ mb_strtolower($champion['name'].' '.$champion['file']) }}" title="{{ $champion['name'] }}"
                                        @disabled(in_array($champion['id'], $triedIds, true))
                                        x-show="$el.dataset.name.includes(q.toLowerCase().trim())"
                                        @click="champion = {{ $champion['id'] }}; $nextTick(() => $root.submit())"
                                        class="rounded-lg border border-slate-800 bg-slate-950 p-1 text-center text-[10px] text-slate-300 hover:border-sky-500 disabled:opacity-30">
                                    <x-champion-icon :name="$champion['file']" :id="$champion['id']" size="size-10" class="mx-auto" />
                                    <span class="block truncate">{{ $champion['name'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-slate-500" x-show="q.trim() === ''">Ketik sebagian nama, lalu tekan champion yang kamu maksud.</p>
                    </form>
                @endunless

                @foreach ($tried as $try)
                    <div @class(['mt-2 flex items-center gap-2.5 rounded-xl border p-1.5', 'border-emerald-800 bg-emerald-950/40' => $try['right'], 'border-rose-900 bg-slate-950/60' => ! $try['right']])>
                        <x-champion-icon :name="$try['file']" :id="$try['id']" size="size-9" />
                        <b class="flex-1 text-sm text-white">{{ $try['name'] }}</b>
                        <em @class(['text-xs font-bold not-italic', 'text-emerald-400' => $try['right'], 'text-rose-400' => ! $try['right']])>{{ $try['right'] ? '✓ benar' : '✗ bukan' }}</em>
                    </div>
                @endforeach

                <p class="mt-3 text-xs text-slate-500">Jawaban dicek di server, jadi tidak bisa diintip dari browser.</p>
            </section>
        </div>

        <section class="mt-4 rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-amber-400">Hari ini</h2>
            @if ($today === [])
                <p class="mt-2 text-sm text-slate-400">Belum ada yang menyelesaikan tebakan hari ini.</p>
            @else
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-[10px] uppercase tracking-wider text-slate-500">
                                <th class="px-2 py-1.5">Teman</th>
                                @foreach ($modes as $info) <th class="px-2 py-1.5">{{ $info['label'] }}</th> @endforeach
                                <th class="px-2 py-1.5">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($today as $row)
                                <tr class="border-t border-slate-800">
                                    <td class="px-2 py-2 text-white">{{ $row['player']->name }}</td>
                                    @foreach ($modes as $key => $info)
                                        <td class="px-2 py-2 text-slate-300">{{ isset($row['modes'][$key]) ? ($row['modes'][$key]['solved'] ? '✅ ' : '❌ ').$row['modes'][$key]['points'] : '·' }}</td>
                                    @endforeach
                                    <td class="px-2 py-2 font-bold text-white">{{ $row['points'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="mt-2 text-xs text-slate-500">Hanya tebakan yang sudah selesai yang terlihat, supaya jawabannya tidak bocor. <a href="{{ route('fun.board') }}" class="font-bold text-sky-400">Papan skor →</a></p>
        </section>
    @endif
@endsection
