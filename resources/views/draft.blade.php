@extends('layouts.app')

@section('title', 'Tim Building · '.config('app.name'))
@section('description', 'Susun draft bersama teman: role, champion yang sering dipakai, saran ban, dan kekurangan tim.')

@section('content')
    @php
        $labels = \App\Services\Stats\Lanes::LABELS;
        $min = \App\Services\Draft\DraftSelection::MIN_PLAYERS;
        $max = \App\Services\Draft\DraftSelection::MAX_PLAYERS;
        $count = count($selection->players);
        $panel = 'rounded-xl border border-slate-800 bg-slate-900/60 p-3.5';
        $button = 'rounded-lg border border-violet-500/50 bg-violet-500/10 px-4 py-2 text-sm font-semibold text-violet-300 hover:bg-violet-500/20';
        $item = 'block w-full whitespace-nowrap rounded-md px-3 py-2 text-left text-xs font-semibold text-slate-200 hover:bg-slate-800';
    @endphp

    <div class="mx-auto w-full max-w-4xl" x-data="draftBoard">
        <h1 class="text-2xl font-semibold tracking-tight text-white">Tim Building</h1>
        <p class="mt-1 text-sm text-slate-400">Pilih yang mau main sekarang ({{ $min }} sampai {{ $max }} orang), web menyarankan role. Pick champion yang mau dimainkan, lalu lihat ban dan kekurangan timnya.</p>

        {{-- Everything inside #draft is replaced when a link marked data-draft is followed. --}}
        <div id="draft" @click="follow($event)" :class="loading && 'opacity-60'" aria-live="polite">
            <section class="mt-4 {{ $panel }}">
                <h2 class="text-sm font-bold text-white">Siapa yang main? <span class="font-medium text-slate-400">{{ $count }} dari {{ $max }} dipilih</span></h2>
                <ul class="mt-2.5 flex flex-wrap gap-2">
                    @foreach ($players as $player)
                        @php $on = in_array($player->id, $selection->players, true); @endphp
                        <li>
                            @if ($on || $count < $max)
                                <a href="{{ $selection->togglePlayer($player->id)->url() }}" data-draft aria-pressed="{{ $on ? 'true' : 'false' }}"
                                   @class(['block rounded-full border px-3.5 py-1.5 text-[13px] font-bold', 'border-sky-500 bg-sky-900/40 text-sky-100' => $on, 'border-slate-800 text-slate-400 hover:border-slate-600' => ! $on])>{{ $player->name }}</a>
                            @else
                                <span class="block cursor-not-allowed rounded-full border border-slate-800 px-3.5 py-1.5 text-[13px] font-bold text-slate-600">{{ $player->name }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            @if ($draft === null)
                <p class="mt-3.5 rounded-xl border border-dashed border-slate-700 p-8 text-center text-sm text-slate-400">Pilih minimal {{ $min }} pemain untuk mulai menyusun draft.</p>
            @else
                <section class="mt-3.5 {{ $panel }}">
                    <h2 class="text-sm font-bold text-white">Draft kalian <span class="font-medium text-slate-400">{{ count(array_filter(array_column($draft['slots'], 'champion'))) }} sudah pick</span></h2>
                    <ol class="mt-2.5 grid grid-cols-5 gap-1 sm:gap-2">
                        @foreach ($draft['slots'] as $lane => $slot)
                            <li @class(['min-w-0 rounded-lg border px-0.5 py-2 text-center text-[10px] text-slate-500 sm:text-[11px]', 'border-sky-500 bg-sky-900/20' => $slot['champion'], 'border-dashed border-slate-700' => ! $slot['champion']])>
                                @if ($slot['champion'])
                                    <x-champion-icon :name="$slot['champion']['name']" :id="$slot['champion']['id']" size="size-9 sm:size-12" class="mx-auto" />
                                @else
                                    <span class="mx-auto grid size-9 place-items-center rounded-lg bg-slate-950 text-lg sm:size-12" aria-hidden="true">?</span>
                                @endif
                                <b class="mt-1 block truncate text-[11px] text-white sm:text-xs">{{ $slot['champion']['name'] ?? 'Kosong' }}</b>
                                <span class="block truncate">{{ $labels[$lane] }}{{ $slot['player'] ? ' · '.$slot['player']->name : '' }}</span>
                            </li>
                        @endforeach
                    </ol>
                </section>

                <section class="mt-3.5 divide-y divide-slate-800 {{ $panel }}" aria-label="Role dan champion">
                    @foreach ($draft['slots'] as $lane => $slot)
                        <div class="grid gap-x-3 gap-y-2 py-3 first:pt-1 last:pb-1 md:grid-cols-[5.5rem_13rem_1fr] md:items-center">
                            <h3 class="flex items-center gap-1.5 text-xs font-black uppercase tracking-widest text-amber-400 md:block">
                                <span class="flex items-center gap-1.5"><x-role-icon :role="$lane" /> {{ $labels[$lane] }}</span>
                                @if ($slot['player'])
                                    <span class="block text-[11px] font-semibold normal-case tracking-normal text-slate-500">{{ $slot['locked'] ? 'pilihanmu' : 'disarankan' }}</span>
                                @endif
                            </h3>

                            @if ($slot['player'])
                                <div class="relative flex items-center gap-2.5" x-data="{ open: false }" @keydown.escape="open = false">
                                    <x-profile-icon :player="$slot['player']" size="size-11" />
                                    <div class="min-w-0">
                                        <button type="button" class="font-bold text-white hover:text-sky-300" @click="open = ! open" :aria-expanded="open" title="Ubah role">{{ $slot['player']->name }} ▾</button>
                                        <p class="text-xs text-slate-400">
                                            @if ($slot['record']['games'])
                                                {{ $slot['record']['games'] }} game · {{ $slot['record']['winrate'] }}% · skor {{ $slot['record']['score'] }}
                                            @else
                                                belum pernah di role ini
                                            @endif
                                        </p>
                                    </div>
                                    <div x-show="open" x-cloak @click.outside="open = false" class="absolute left-12 top-full z-20 mt-1 rounded-lg border border-slate-700 bg-slate-900 p-1 shadow-xl">
                                        @foreach ($draft['slots'] as $other => $target)
                                            @continue($other === $lane)
                                            <a href="{{ $selection->withRoles([$slot['player']->id => $other] + ($target['player'] ? [$target['player']->id => $lane] : []))->url() }}" data-draft class="{{ $item }}">
                                                {{ $target['player'] ? "Tukar dengan {$target['player']->name} ({$labels[$other]})" : "Pindah ke {$labels[$other]}" }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    @if ($slot['otherLanes'])
                                        <p class="mb-1.5 text-[11px] text-slate-500">Belum pernah main di role ini. Ini champion dari role lain.</p>
                                    @endif
                                    <div class="grid grid-cols-5 gap-1 sm:grid-cols-6 sm:gap-2">
                                        @foreach ($slot['pool'] as $champion)
                                            @php $selected = ($slot['champion']['id'] ?? null) === $champion['id']; @endphp
                                            <a href="{{ $selection->togglePick($slot['owner'], $champion['id'])->url() }}" data-draft aria-pressed="{{ $selected ? 'true' : 'false' }}"
                                               @class(['min-w-0 rounded-lg border bg-slate-950/60 px-0.5 py-1.5 text-center text-[10px] text-slate-400 sm:text-[11px]', 'border-sky-400 bg-sky-900/40 ring-1 ring-sky-400' => $selected, 'border-slate-800 hover:border-slate-600' => ! $selected])>
                                                <x-champion-icon :name="$champion['name']" :id="$champion['id']" size="size-9 sm:size-10" class="mx-auto" />
                                                <b class="mt-1 block truncate text-white">{{ $champion['name'] }}</b>
                                                <span class="block">{{ $champion['games'] }} game</span>
                                                @if ($champion['winrate'] !== null)
                                                    <span @class(['block', 'text-emerald-400' => $champion['winrate'] >= 50, 'text-rose-400' => $champion['winrate'] < 50])>{{ $champion['winrate'] }}%</span>
                                                @endif
                                            </a>
                                        @endforeach
                                        @if ($champions !== [])
                                            <button type="button" @click="open(@js((string) $slot['owner']), @js($slot['player']->name.' · '.$labels[$lane]))"
                                                    class="col-span-5 rounded-lg border border-dashed border-slate-700 p-1.5 text-[11px] text-slate-400 hover:border-sky-500 hover:text-white sm:col-span-1"><span class="text-base text-sky-400">＋</span> Champion lain</button>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <p class="text-sm text-slate-500">Kosong (orang luar)</p>
                                <div class="min-w-0 space-y-2">
                                    @if ($champions !== [])
                                        <div class="flex gap-2">
                                            <button type="button" @click="open(@js($lane), @js('Orang luar · '.$labels[$lane]))"
                                                    class="min-w-0 flex-1 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-left text-[13px] text-slate-400 hover:border-sky-500">
                                                🔍 {{ $slot['champion']['name'] ?? 'Pick champion orang luar (opsional)…' }}
                                            </button>
                                            @if ($slot['champion'])
                                                <a href="{{ $selection->togglePick($lane, $slot['champion']['id'])->url() }}" data-draft class="rounded-lg border border-slate-700 px-3 py-2 text-[13px] text-slate-300 hover:text-white">Hapus</a>
                                            @endif
                                        </div>
                                    @endif
                                    @if (($draft['suggestions'][$lane]['champions'] ?? []) !== [])
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                            {{ $draft['suggestions'][$lane]['needs'] === [] ? 'Sering dipakai di sini:' : 'Cocok mengisi:' }}
                                            @foreach ($draft['suggestions'][$lane]['champions'] as $champion)
                                                <a href="{{ $selection->togglePick($lane, $champion['id'])->url() }}" data-draft title="Pick {{ $champion['name'] }}">
                                                    <x-champion-icon :name="$champion['name']" :id="$champion['id']" size="size-8" />
                                                </a>
                                            @endforeach
                                            {{ implode(', ', $draft['suggestions'][$lane]['needs']) }}
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </section>

                <div class="mt-3.5 grid gap-3.5 md:grid-cols-2">
                    <section class="{{ $panel }}">
                        <h2 class="text-sm font-bold text-white">Kekurangan tim</h2>
                        <p class="text-xs text-slate-400">Berubah setiap kamu pick champion</p>
                        @if ($draft['damage'] === null)
                            <p class="mt-3 text-sm text-slate-500">Pick champion dulu untuk melihatnya.</p>
                        @else
                            <div class="mt-2.5 flex h-2.5 overflow-hidden rounded-full" aria-hidden="true">
                                <div class="bg-orange-400" style="width: {{ $draft['damage']['physical'] }}%"></div>
                                <div class="flex-1 bg-indigo-400"></div>
                            </div>
                            <p class="mt-1 flex justify-between text-xs text-slate-400"><span>Damage fisik {{ $draft['damage']['physical'] }}%</span><span>Damage sihir {{ $draft['damage']['magic'] }}%</span></p>

                            @foreach ($draft['gaps'] as $gap)
                                <div @class(['mt-2.5 rounded-lg border px-3 py-2', 'border-rose-900 bg-rose-950/40' => $gap['severity'] === 'bad', 'border-amber-900 bg-amber-950/30' => $gap['severity'] !== 'bad'])>
                                    <p class="text-[13px] font-bold text-white">{{ $gap['severity'] === 'bad' ? '⛔' : '⚠️' }} {{ $gap['title'] }}</p>
                                    @if ($fix = $gap['fix'])
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                            @if ($fix['swap'])
                                                {{ $labels[$fix['lane']] }} bisa ganti ke
                                            @else
                                                Isi {{ $labels[$fix['lane']] }}{{ $fix['player'] ? " ({$fix['player']->name})" : '' }} dengan
                                            @endif
                                            @foreach ($fix['champions'] as $champion)
                                                <a href="{{ $selection->togglePick($fix['player']->id ?? $fix['lane'], $champion['id'])->url() }}" data-draft
                                                   title="Pick {{ $champion['name'] }}{{ isset($champion['games']) ? ": {$champion['games']} game, {$champion['winrate']}% menang" : '' }}">
                                                    <x-champion-icon :name="$champion['name']" :id="$champion['id']" size="size-8" />
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach

                            @if ($draft['covered'] !== [])
                                <p class="mt-2.5 text-[13px] text-emerald-400">✅ Sudah ada: {{ implode(', ', $draft['covered']) }}</p>
                            @endif
                        @endif
                    </section>

                    <section class="{{ $panel }}">
                        <h2 class="text-sm font-bold text-white">Saran ban</h2>
                        <p class="text-xs text-slate-400">Dilihat dari pick kalian dan riwayat game grup</p>
                        <ul class="mt-1">
                            @forelse ($draft['bans'] as $ban)
                                <li class="mt-2 flex items-center gap-2.5">
                                    <x-champion-icon :name="$ban['name']" :id="$ban['id']" size="size-8" />
                                    <p class="text-[13px] font-bold text-white">{{ $ban['name'] }}
                                        @if ($ban['few'])
                                            <span class="ml-1 rounded-full bg-slate-700 px-1.5 py-px text-[10px] font-semibold text-slate-300">data sedikit</span>
                                        @endif
                                        <span class="block text-[11px] font-normal text-slate-400">{{ $ban['reason'] }}</span>
                                    </p>
                                </li>
                            @empty
                                <li class="mt-3 text-sm text-slate-500">Belum cukup game untuk menyarankan ban.</li>
                            @endforelse
                        </ul>
                    </section>
                </div>

                <section class="mt-3.5 {{ $panel }}">
                    <h2 class="text-sm font-bold text-white">Kombo yang terbukti</h2>
                    <p class="text-xs text-slate-400">Champion pilihan kalian yang lebih sering menang saat satu tim (minimal 2 game)</p>
                    <ul class="grid gap-x-4 md:grid-cols-3">
                        @forelse ($draft['combos'] as $combo)
                            <li class="mt-2.5 flex items-center gap-2">
                                @foreach ($combo['champions'] as $champion)
                                    <x-champion-icon :name="$champion['name']" :id="$champion['id']" size="size-8" />
                                @endforeach
                                <p class="min-w-0 truncate text-[13px] font-bold text-white">{{ $combo['champions'][0]['name'] }} + {{ $combo['champions'][1]['name'] }}<span class="block text-[11px] font-normal text-slate-400">{{ $combo['wins'] }} menang {{ $combo['losses'] }} kalah</span></p>
                            </li>
                        @empty
                            <li class="mt-3 text-sm text-slate-500 md:col-span-3">Belum ada kombo dari pick ini yang tercatat sering menang.</li>
                        @endforelse
                    </ul>
                </section>

                <div class="mt-4 flex flex-wrap justify-center gap-2.5" x-data="{ copied: '' }">
                    <button type="button" class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-500"
                            @click="navigator.clipboard.writeText(@js($text)).then(() => { copied = 'text'; setTimeout(() => copied = '', 2000) })">
                        <span x-show="copied !== 'text'">Salin draft untuk Discord</span><span x-show="copied === 'text'" x-cloak>Draft disalin!</span>
                    </button>
                    <button type="button" class="{{ $button }}"
                            @click="navigator.clipboard.writeText(@js($selection->url())).then(() => { copied = 'link'; setTimeout(() => copied = '', 2000) })">
                        <span x-show="copied !== 'link'">Salin link</span><span x-show="copied === 'link'" x-cloak>Link disalin!</span>
                    </button>

                    <div class="relative" x-data="{ open: false }" @keydown.escape="open = false">
                        <button type="button" class="{{ $button }}" @click="open = ! open" :aria-expanded="open">Tukar role</button>
                        <div x-show="open" x-cloak @click.outside="open = false" class="absolute bottom-full left-1/2 z-20 mb-1 max-h-64 -translate-x-1/2 overflow-y-auto rounded-lg border border-slate-700 bg-slate-900 p-1 shadow-xl">
                            @php $friends = array_values(array_filter($draft['slots'], fn ($slot) => $slot['player'])); @endphp
                            @foreach ($friends as $i => $a)
                                @foreach (array_slice($friends, $i + 1) as $b)
                                    <a href="{{ $selection->withRoles([$a['player']->id => $b['lane'], $b['player']->id => $a['lane']])->url() }}" data-draft class="{{ $item }}">{{ $a['player']->name }} ⇄ {{ $b['player']->name }}</a>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    @if ($selection->roles !== [])
                        <a href="{{ $selection->withoutRoles()->url() }}" data-draft class="{{ $button }}">Reset role</a>
                    @endif
                </div>
            @endif

            <p class="mt-3 text-center text-xs text-slate-500">Dihitung dari game tersimpan tanpa ARAM dan remake. Jenis damage dan peran champion adalah perkiraan. Saran, bukan jaminan menang.</p>
        </div>

        {{-- One champion picker for every slot --}}
        @if ($champions !== [])
            <div x-show="picker" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-6"
                 @click.self="picker = null" @keydown.escape.window="picker = null" role="dialog" aria-modal="true" aria-labelledby="picker-title">
                <div class="flex max-h-[85vh] w-full flex-col rounded-t-2xl border border-slate-700 bg-slate-900 p-4 sm:max-w-2xl sm:rounded-2xl">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="picker-title" class="font-semibold text-white">Pick champion <span class="text-sm font-normal text-slate-400" x-text="picker?.title"></span></h2>
                        <button type="button" @click="picker = null" class="rounded-lg border border-slate-700 px-3 py-1 text-sm text-slate-300 hover:text-white">Tutup</button>
                    </div>
                    <label for="champion-search" class="sr-only">Cari champion</label>
                    <input id="champion-search" type="search" x-ref="search" x-model="search" placeholder="Cari champion…" autocomplete="off"
                           class="mt-3 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-sky-500 focus:outline-none">
                    <ul class="mt-3 grid grid-cols-4 gap-2 overflow-y-auto sm:grid-cols-7">
                        @foreach ($champions as $champion)
                            <li x-show="matches(@js($champion['name']))">
                                <button type="button" @click="pick({{ $champion['id'] }})" class="w-full rounded-lg p-1 text-center text-[11px] text-slate-300 hover:bg-slate-800">
                                    <x-champion-icon :name="$champion['name']" :id="$champion['id']" size="size-11" class="mx-auto" />
                                    <span class="mt-0.5 block truncate">{{ $champion['name'] }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
@endsection
