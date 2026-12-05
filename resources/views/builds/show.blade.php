@extends('layouts.app')

@section('title', 'Build '.$champion['name'].' · '.config('app.name'))
@section('description', 'Rune dan item '.$champion['name'].' yang dipakai member grup'.($build ? ': '.$build['games'].' game, winrate '.$build['winrate'].'%.' : '.'))

@section('content')
    @php
        $dragon = app(\App\Services\Riot\DataDragonService::class);
        $names = $dragon->championNames();
        $title = $names[$champion['champion_id']] ?? $champion['name'];
        $splash = $dragon->championSplash($champion['name'], $champion['champion_id']);
        $lane = $build ? (\App\Services\Stats\Lanes::LABELS[$build['lane']] ?? null) : null;
        $who = ($member ? $member->name : 'Semua member').($mode ? ' · '.$mode->label() : '');
        $url = fn (?int $player) => route('builds.show', array_filter(['championId' => $champion['champion_id'], 'player' => $player, 'mode' => $mode?->slug()]));
        $tone = fn (int $winrate) => $winrate >= 50 ? 'text-emerald-400' : 'text-rose-400';
        $panel = 'min-w-0 rounded-xl border border-slate-800 bg-slate-900/50 p-4';
        $abilityChip = ['Q' => 'bg-amber-500/15 text-amber-300', 'W' => 'bg-sky-500/15 text-sky-300', 'E' => 'bg-emerald-500/15 text-emerald-300', 'R' => 'bg-rose-500/15 text-rose-300'];
        $abilityText = ['Q' => 'text-amber-300', 'W' => 'text-sky-300', 'E' => 'text-emerald-300', 'R' => 'text-rose-300'];
        // Chips: whoever played it, plus the chosen member.
        $chips = $build ? collect($build['members'])->pluck('player') : $members;
        if ($member && ! $chips->contains('id', $member->id)) {
            $chips = $chips->push($member);
        }
    @endphp

    <a href="{{ route('champions', array_filter(['mode' => $mode?->slug()])) }}" class="text-sm text-slate-400 hover:text-slate-200">&larr; Semua champion</a>

    <header class="relative mt-3 flex min-h-48 items-end overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 sm:min-h-56">
        @if ($splash)
            <img src="{{ $splash }}" alt="" class="absolute inset-0 size-full object-cover object-[center_20%]">
        @endif
        <span class="absolute inset-0 bg-linear-to-r from-slate-950/95 from-15% via-slate-950/60 to-transparent"></span>
        <div class="relative p-4 sm:p-5">
            <h1 class="text-3xl font-bold tracking-tight text-white">{{ $title }}</h1>
            <p class="text-xs text-slate-300">{{ $lane ? $lane.' · ' : '' }}{{ $who }}</p>
            @if ($build)
                <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-2 tabular-nums">
                    @foreach ([
                        ['game', $build['games'], 'text-white'],
                        ['winrate', $build['winrate'].'%', $tone($build['winrate'])],
                        ['KDA', \App\Support\Format::number($build['kda'], 2), 'text-white'],
                        ['CS/menit', \App\Support\Format::number($build['cs_per_minute'], 1), 'text-white'],
                        ['damage/menit', \App\Support\Format::number($build['damage_per_minute'], 0), 'text-white'],
                    ] as [$label, $value, $colour])
                        <div class="flex flex-col-reverse">
                            <dt class="text-[11px] text-slate-300">{{ $label }}</dt>
                            <dd class="text-xl font-bold leading-tight {{ $colour }}">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </header>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap gap-2" aria-label="Filter member">
            @php
                $chip = fn (bool $on) => 'flex items-center gap-2 rounded-full border text-xs font-bold transition '.($on ? 'border-sky-500 bg-sky-900/40 text-white' : 'border-slate-800 bg-slate-900/60 text-slate-400 hover:text-slate-200');
            @endphp
            <a href="{{ $url(null) }}" class="{{ $chip($member === null) }} px-3.5 py-2" @if ($member === null) aria-current="true" @endif>Semua member</a>
            @foreach ($chips as $entry)
                <a href="{{ $url($entry->id) }}" class="{{ $chip($member?->id === $entry->id) }} py-1 pl-1 pr-3.5" @if ($member?->id === $entry->id) aria-current="true" @endif>
                    <x-profile-icon :player="$entry" size="size-7" />{{ $entry->name }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('builds.show', $champion['champion_id']) }}">
            @if ($member)
                <input type="hidden" name="player" value="{{ $member->id }}">
            @endif
            <label for="s-mode" class="sr-only">Mode game</label>
            <select id="s-mode" name="mode" onchange="this.form.submit()"
                    class="rounded-md border border-slate-700 bg-slate-950 px-3 py-1.5 text-sm text-white focus:border-sky-500 focus:outline-none focus:ring-1 focus:ring-sky-500">
                <option value="">Semua mode</option>
                @foreach ($modes as $m)
                    <option value="{{ $m->slug() }}" @selected($mode === $m)>{{ $m->label() }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="ml-2 rounded-md border border-slate-700 px-3 py-1.5 text-sm text-slate-200">Terapkan</button></noscript>
        </form>
    </div>

    @if ($build === null)
        <div class="mt-6 rounded-xl border border-dashed border-slate-700 p-8 text-center">
            <p class="font-medium text-white">
                {{ $member ? $member->name : 'Member' }} belum pernah memainkan {{ $champion['name'] }}{{ $mode ? ' di '.$mode->label() : '' }}.
            </p>
            <p class="mt-2 text-sm text-slate-400">Coba pilih member atau mode lain, atau lihat build semua member.</p>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <a href="{{ route('builds.show', $champion['champion_id']) }}"
                   class="rounded-md bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 transition hover:bg-sky-400">Lihat semua member</a>
                <a href="{{ route('builds', array_filter(['player' => $member?->id, 'mode' => $mode?->slug()])) }}"
                   class="rounded-md border border-slate-600 px-4 py-2 text-sm font-semibold text-slate-100 transition hover:bg-slate-800">
                    Champion yang dimainkan {{ $member ? $member->name : 'member' }}
                </a>
            </div>
        </div>
    @else
        @if ($build['thin'])
            <p role="status" class="mt-3 rounded-lg border border-amber-500/30 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">
                Baru {{ $build['games'] }} game (kurang dari {{ $thinSample }}), jadi angka di bawah baru kesan awal, belum patokan.
            </p>
        @endif

        @php
            $path = $build['path'];
            $page = $build['rune_pages'][0] ?? null;
            $pair = $build['spells'][0] ?? null;
            $table = $build['skill_table'];
            $text = implode("\n", array_filter([
                "**Build {$title}** ({$who}, {$build['games']} game, {$build['winrate']}% menang)",
                $page ? 'Rune: '.collect($page['primary']['runes'])->merge($page['secondary']['runes'])->pluck('name')->implode(', ') : null,
                $pair ? 'Spell: '.collect($pair['spells'])->pluck('name')->implode(' + ') : null,
                $path['steps'] ? 'Item: '.collect($path['steps'])->pluck('name')->implode(' → ') : null,
                $table ? 'Max skill: '.implode(' → ', $table['priority']) : null,
                $url($member?->id),
            ]));
        @endphp

        {{-- The usual choices at a glance --}}
        <section class="mt-3 rounded-xl border border-amber-700/70 bg-linear-to-b from-slate-800/60 to-slate-900/60 p-4 shadow-[0_0_30px_rgba(245,158,11,0.1)]" aria-labelledby="usual-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="usual-heading" class="text-base font-semibold text-white">⭐ Build andalan {{ $member ? $member->name : 'grup' }}</h2>
                    <p class="text-xs text-slate-400">Gabungan pilihan yang paling sering, cocok di-screenshot sebelum game</p>
                </div>
                <button type="button" x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText(@js($text)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                        class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-800">
                    <span x-show="! copied">Salin untuk Discord</span><span x-show="copied" x-cloak>Disalin!</span>
                </button>
            </div>

            @php
                $label = 'mb-1.5 text-[10px] font-extrabold uppercase tracking-widest text-slate-500';
            @endphp
            <div class="mt-3 flex flex-wrap gap-x-7 gap-y-4">
                @if ($page)
                    <div>
                        <p class="{{ $label }}">Rune</p>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach (collect($page['primary']['runes'])->merge($page['secondary']['runes']) as $rune)
                                @if ($rune['icon'])
                                    <img src="{{ $rune['icon'] }}" alt="{{ $rune['name'] }}" title="{{ $rune['name'] }}" class="{{ $loop->first ? 'size-11' : 'size-8' }} rounded-full bg-slate-800 p-0.5">
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($pair)
                    <div>
                        <p class="{{ $label }}">Spell</p>
                        <div class="flex gap-1.5">
                            @foreach ($pair['spells'] as $spell)
                                @if ($spell['icon'])
                                    <img src="{{ $spell['icon'] }}" alt="{{ $spell['name'] }}" title="{{ $spell['name'] }}" class="size-8 rounded-md">
                                @else
                                    <span class="text-xs text-slate-300">{{ $spell['name'] }}</span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($path['steps'])
                    <div class="min-w-0">
                        <p class="{{ $label }}">Urutan item (rata-rata menit)</p>
                        <ol class="flex flex-wrap items-start gap-1.5">
                            @foreach ($path['steps'] as $step)
                                @unless ($loop->first)<li aria-hidden="true" class="mt-3 text-slate-600">&rarr;</li>@endunless
                                <li class="text-center text-[10px] text-slate-400" title="{{ $step['name'] }}">
                                    @if ($step['icon'])
                                        <img src="{{ $step['icon'] }}" alt="{{ $step['name'] }}" class="mx-auto size-10 rounded-lg ring-1 ring-slate-700">
                                    @else
                                        <span class="block text-xs text-slate-200">{{ $step['name'] }}</span>
                                    @endif
                                    {{ $loop->first && isset($path['start'][0]) && $step['id'] === $path['start'][0]['id'] ? 'Awal' : $step['minute'].' mnt' }}
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
                @if ($table)
                    <div>
                        <p class="{{ $label }}">Max skill</p>
                        <p class="text-lg font-extrabold">
                            @foreach ($table['priority'] as $key)
                                <span class="{{ $abilityText[$key] }}">{{ $key }}</span>
                                @unless ($loop->last)<span aria-hidden="true" class="text-slate-500">&rarr;</span>@endunless
                            @endforeach
                        </p>
                    </div>
                @endif
            </div>
        </section>

        {{-- Items --}}
        @if ($path['games'] === 0)
            <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">Belum ada data urutan item untuk pilihan ini (timeline belum diambil, atau hanya game ARAM).</p>
        @else
            <div class="mt-3 grid gap-3 md:grid-cols-3">
                @foreach (['Item awal' => $path['start'], 'Sepatu' => $path['boots'], 'Item inti pertama' => $path['first']] as $heading => $options)
                    <section class="{{ $panel }}">
                        <h2 class="text-sm font-semibold text-white">{{ $heading }}</h2>
                        <ul class="mt-1 divide-y divide-slate-800/70">
                            @forelse ($options as $item)
                                @include('builds.partials.item', ['item' => $item, 'minute' => $heading === 'Item inti pertama'])
                            @empty
                                <li class="py-2 text-xs text-slate-400">Belum ada.</li>
                            @endforelse
                        </ul>
                    </section>
                @endforeach
            </div>
            @if (count($path['later']) > 0)
                <section class="{{ $panel }} mt-3">
                    <h2 class="text-sm font-semibold text-white">Item lanjutan</h2>
                    <p class="text-xs text-slate-400">Hanya item jadi yang dibeli sesudah yang pertama; komponen tidak dihitung.</p>
                    <ul class="mt-1 grid gap-x-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($path['later'] as $item)
                            @include('builds.partials.item', ['item' => $item, 'minute' => true])
                        @endforeach
                    </ul>
                </section>
            @endif
            <p class="mt-1.5 text-xs text-slate-500">Dari {{ $path['games'] }} game dengan data timeline{{ $mode ? '' : ', tanpa ARAM' }}. Persen = winrate di game yang membeli item itu.</p>
        @endif

        {{-- Lane opponents --}}
        <div class="mt-3 grid gap-3 md:grid-cols-2">
            @foreach ([['🟢 Lawan yang sering dikalahkan', $build['matchups']['prey']], ['🔴 Lawan yang sering mengalahkan', $build['matchups']['nemesis']]] as [$heading, $opponents])
                <section class="{{ $panel }}">
                    <h2 class="text-sm font-semibold text-white">{{ $heading }}</h2>
                    <ul class="mt-1 divide-y divide-slate-800/70">
                        @forelse ($opponents as $opponent)
                            <li class="flex items-center gap-3 py-2">
                                <x-champion-icon :name="$opponent['name']" :id="$opponent['id']" size="size-9" />
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-white">{{ $names[$opponent['id']] ?? $opponent['name'] }}</span>
                                    <span class="block text-xs tabular-nums text-slate-400">menang {{ $opponent['wins'] }} dari {{ $opponent['games'] }}</span>
                                </span>
                                <span class="text-sm font-bold tabular-nums {{ $tone($opponent['winrate']) }}">{{ $opponent['winrate'] }}%</span>
                            </li>
                        @empty
                            <li class="py-2 text-xs text-slate-400">Belum ada lawan lane yang cukup sering ditemui (minimal {{ \App\Services\Stats\BuildInsights::MIN_MET }} kali).</li>
                        @endforelse
                    </ul>
                </section>
            @endforeach
        </div>

        {{-- Members side by side --}}
        <section class="{{ $panel }} mt-3" aria-labelledby="members-heading">
            <h2 id="members-heading" class="text-sm font-semibold text-white">Siapa paling jago pakai {{ $title }}</h2>
            <p class="text-xs text-slate-400">Angka emas = terbaik di grup (minimal {{ \App\Services\Stats\BuildInsights::MIN_GAMES_FOR_BEST }} game)</p>
            <div class="mt-2 overflow-x-auto">
                <table class="w-full whitespace-nowrap text-left text-sm tabular-nums">
                    <thead class="text-[10px] uppercase tracking-widest text-slate-500">
                        <tr>
                            @foreach (['Member', 'Game', 'Winrate', 'KDA', 'CS/mnt', 'Dmg/mnt', 'Item pertama'] as $column)
                                <th scope="col" class="py-1.5 pr-3 font-bold">{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($build['members'] as $row)
                            <tr @class(['border-t border-slate-800', 'bg-sky-900/25' => $member?->id === $row['player']->id])>
                                <td class="py-2 pr-3">
                                    <a href="{{ $url($row['player']->id) }}" class="flex items-center gap-2 font-semibold text-white hover:underline">
                                        <x-profile-icon :player="$row['player']" size="size-8" />{{ $row['player']->name }}
                                    </a>
                                </td>
                                @foreach ([
                                    'games' => $row['games'],
                                    'winrate' => $row['winrate'].'%',
                                    'kda' => \App\Support\Format::number($row['kda'], 2),
                                    'cs' => \App\Support\Format::number($row['cs'], 1),
                                    'damage' => \App\Support\Format::number($row['damage'], 0),
                                ] as $key => $value)
                                    <td @class(['py-2 pr-3', 'font-extrabold text-amber-400' => in_array($key, $row['best'], true), 'text-slate-200' => ! in_array($key, $row['best'], true)])>{{ $value }}</td>
                                @endforeach
                                <td class="py-2 pr-3">
                                    @if ($row['item'] && $row['item']['icon'])
                                        <img src="{{ $row['item']['icon'] }}" alt="{{ $row['item']['name'] }}" title="{{ $row['item']['name'] }}" loading="lazy" class="size-8 rounded-md ring-1 ring-slate-700">
                                    @else
                                        <span class="text-xs text-slate-500">{{ $row['item']['name'] ?? '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Runes --}}
        <section class="mt-6" aria-labelledby="runes-heading">
            <h2 id="runes-heading" class="text-lg font-semibold text-white">Rune paling sering</h2>

            @if (count($build['rune_pages']) === 0)
                <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">Belum ada data rune untuk game ini.</p>
            @else
                <div class="mt-3 grid gap-3 lg:grid-cols-3">
                    @foreach ($build['rune_pages'] as $runePage)
                        <article class="{{ $panel }}">
                            <p class="flex items-baseline justify-between text-sm tabular-nums">
                                <span class="font-semibold text-white">{{ $runePage['games'] }} game</span>
                                <span class="font-semibold {{ $tone($runePage['winrate']) }}">{{ $runePage['winrate'] }}% win</span>
                            </p>

                            @foreach ([$runePage['primary'], $runePage['secondary']] as $tree)
                                <div class="mt-3">
                                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-500">
                                        @if ($tree['icon'])<img src="{{ $tree['icon'] }}" alt="" class="size-4">@endif
                                        {{ $tree['name'] }}
                                    </p>
                                    <ul class="mt-1.5 flex flex-wrap gap-1.5">
                                        @foreach ($tree['runes'] as $rune)
                                            <li title="{{ $rune['name'] }}">
                                                @if ($rune['icon'])
                                                    <img src="{{ $rune['icon'] }}" alt="{{ $rune['name'] }}" loading="lazy" class="size-9 rounded-full bg-slate-800 p-0.5 ring-1 ring-slate-700">
                                                @else
                                                    <span class="text-xs text-slate-400">{{ $rune['name'] }}</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach

                            <p class="mt-3 text-xs text-slate-500">
                                Shard: {{ collect($runePage['shards'])->pluck('name')->implode(' · ') }}
                            </p>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Ability order takes the wide column; the compact spells and the top players sit beside it --}}
        <div class="mt-6 grid gap-4 lg:grid-cols-[minmax(0,1fr)_17rem]">
            <aside class="order-2 space-y-4">
                {{-- Summoner spells: one slim line per pair --}}
                <section class="rounded-xl border border-slate-800 bg-slate-900/50 p-3" aria-labelledby="spells-heading">
                    <h2 id="spells-heading" class="text-sm font-semibold text-white">Spell yang sering dipakai</h2>
                    @forelse ($build['spells'] as $spellPair)
                        <div class="mt-2 flex items-center gap-2" title="{{ collect($spellPair['spells'])->pluck('name')->implode(' + ') }}">
                            <span class="flex gap-0.5">
                                @foreach ($spellPair['spells'] as $spell)
                                    @if ($spell['icon'])
                                        <img src="{{ $spell['icon'] }}" alt="{{ $spell['name'] }}" loading="lazy" class="size-7 rounded bg-slate-800 ring-1 ring-slate-700">
                                    @else
                                        <span class="flex size-7 items-center justify-center rounded bg-slate-800 text-[9px] text-slate-400 ring-1 ring-slate-700">{{ mb_substr($spell['name'], 0, 3) }}</span>
                                    @endif
                                @endforeach
                            </span>
                            <span class="flex-1 text-xs tabular-nums text-slate-500">{{ $spellPair['games'] }} game</span>
                            <span class="text-xs font-semibold tabular-nums {{ $tone($spellPair['winrate']) }}">{{ $spellPair['winrate'] }}%</span>
                        </div>
                    @empty
                        <p class="mt-2 text-xs text-slate-400">Belum ada data spell.</p>
                    @endforelse
                </section>

                {{-- Top players on this champion: more than TOP_PLAYER_MIN_GAMES games, best winrate first --}}
                <section class="rounded-xl border border-slate-800 bg-slate-900/50 p-3" aria-labelledby="who-heading">
                    <div class="flex items-baseline justify-between">
                        <h2 id="who-heading" class="text-sm font-semibold text-white">Top Players</h2>
                        <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">WR</span>
                    </div>
                    @if (count($build['players']) === 0)
                        <p class="mt-2 text-xs text-slate-400">Belum ada member dengan lebih dari {{ $topMinGames }} game di champion ini.</p>
                    @endif
                    <ul class="mt-1 divide-y divide-slate-800/70">
                        @foreach ($build['players'] as $entry)
                            <li class="flex items-center gap-3 py-2 text-sm">
                                <x-profile-icon :player="$entry['player']" size="size-9" />
                                <a href="{{ route('players.show', $entry['player']) }}" class="min-w-0 flex-1 truncate font-medium text-white hover:underline">{{ $entry['player']->name }}</a>
                                <span class="text-xs tabular-nums text-slate-500">{{ $entry['games'] }} game</span>
                                <span class="w-12 text-right font-semibold tabular-nums {{ $tone($entry['winrate']) }}">{{ $entry['winrate'] }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </aside>

            {{-- Skill order: one row per ability, one column per level --}}
            <section class="order-1 min-w-0 rounded-xl border border-slate-800 bg-slate-900/50 p-4" aria-labelledby="skills-heading">
                <h2 id="skills-heading" class="flex flex-wrap items-center gap-x-3 gap-y-1 text-lg font-semibold uppercase tracking-wide text-white">
                    Ability order
                    @if ($table)
                        <span class="flex items-center gap-1.5 text-sm font-medium normal-case tracking-normal text-slate-500">
                            Max:
                            @foreach ($table['priority'] as $key)
                                <span class="font-bold {{ $abilityText[$key] }}">{{ $key }}</span>
                                @unless ($loop->last)<span aria-hidden="true">&rarr;</span>@endunless
                            @endforeach
                        </span>
                    @endif
                </h2>

                @if ($table)
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full border-separate border-spacing-y-1 text-xs">
                            <thead>
                                <tr>
                                    <th class="w-10"></th>
                                    @for ($level = 1; $level <= $table['levels']; $level++)
                                        <th class="min-w-7 px-0.5 text-center font-medium tabular-nums text-slate-500">{{ $level }}</th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (['Q', 'W', 'E', 'R'] as $index => $key)
                                    @php
                                        $ability = $table['abilities'][$index] ?? null;
                                    @endphp
                                    <tr>
                                        <th scope="row" class="pr-2 text-left">
                                            @if ($ability && $ability['icon'])
                                                <img src="{{ $ability['icon'] }}" alt="{{ $key }}: {{ $ability['name'] }}" title="{{ $ability['name'] }}" loading="lazy" class="size-8 rounded-md ring-1 ring-slate-700">
                                            @else
                                                <span class="flex size-8 items-center justify-center rounded-md bg-slate-800 font-bold {{ $abilityText[$key] }}">{{ $key }}</span>
                                            @endif
                                        </th>
                                        @for ($level = 1; $level <= $table['levels']; $level++)
                                            <td class="h-8 border-l border-slate-800/60 px-0.5 text-center">
                                                @if (in_array($level, $table['grid'][$key], true))
                                                    <span class="inline-flex size-6 items-center justify-center rounded font-bold {{ $abilityChip[$key] }}">{{ $key }}</span>
                                                @endif
                                            </td>
                                        @endfor
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        Urutan dari game yang paling mirip pola umum, dari {{ $table['games'] }} game dengan data timeline. Skill yang di-max lebih dulu ada di baris Max.
                    </p>
                @else
                    <p class="mt-2 text-sm text-slate-400">Belum ada data urutan skill (timeline belum diambil).</p>
                @endif
            </section>
        </div>
        <p class="mt-4 text-xs text-slate-500">Dari game member grup saja, jadi sampelnya kecil. Ini bukan statistik global.</p>
    @endif
@endsection
