@extends('layouts.app')

@section('title', 'Match '.$match['match_id'].' · '.config('app.name'))
@section('image', route('og.match', ['gameMatch' => $match['match_id'], 'v' => now()->format('YmdH')]))

@section('content')
    <x-back-link :fallback="route('leaderboard')" />

    @php
        $winner = collect($teams)->firstWhere('win', true);
    @endphp

    {{-- Header --}}
    <div class="mt-3 rounded-xl border border-slate-800 bg-slate-900/50 p-4 sm:p-5">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <h1 class="text-2xl font-semibold tracking-tight text-white">{{ $match['queue'] }}</h1>
            @if ($match['is_remake'])
                <span class="rounded-md bg-slate-500/20 px-2 py-0.5 text-xs font-semibold text-slate-300 ring-1 ring-inset ring-slate-500/40">Remake</span>
            @elseif ($winner)
                <span @class(['text-lg font-semibold', 'text-sky-300' => $winner['team_id'] === 100, 'text-rose-300' => $winner['team_id'] !== 100])>{{ $winner['name'] }} menang</span>
            @endif
        </div>
        <p class="mt-1 text-sm text-slate-400">
            {{ \App\Support\Format::duration($match['duration']) }}
            <span class="text-slate-600">·</span>
            <time datetime="{{ $match['started_at']->toIso8601String() }}" title="{{ $match['started_at']->toDayDateTimeString() }} UTC">{{ $match['started_at']->diffForHumans() }}</time>
            @if ($match['version'])
                <span class="text-slate-600">·</span> Patch {{ implode('.', array_slice(explode('.', $match['version']), 0, 2)) }}
            @endif
        </p>
        @if ($mvp)
            <p class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-300">
                <x-score-badge badge="MVP" />
                <span class="font-medium text-white">{{ $mvp['name'] }}</span>
                <span class="text-slate-500">{{ $mvp['champion_name'] }} · skor {{ $mvp['score'] }}</span>
            </p>
        @endif
        <p class="mt-1 text-xs text-slate-600">{{ $match['match_id'] }}</p>
    </div>

    <x-team-summary :teams="$teams" :timeline="$timeline" />

    @php
        // Lanes that can be compared (empty for ARAM and remakes).
        $matchupPositions = array_column($matchups, 'position');
    @endphp

    {{--
        One Alpine scope for the whole page:
          open     = the participant whose build panel is shown
          matchup  = the lane shown in the radar pop-up (null = closed); ?vs=TOP in the URL opens it right away
          metricsOpen = whether the Metrics (gold/damage/exp/cs per minute) pop-up is shown
          tab      = "score" (scoreboard) or "timeline"; ?timeline in the URL starts on the timeline
    --}}
    <div x-data="{
            open: null,
            matchup: null,
            metricsOpen: false,
            lanesOpen: false,
            performanceOpen: false,
            tab: 'score',
            perfId: @js($performance[0]['id'] ?? null),
            returnFocus: null,
            toggle(id) {
                this.open = this.open === id ? null : id;
                if (this.open !== null) {
                    this.$nextTick(() => document.getElementById('build-' + id)?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
                }
            },
            openMatchup(position, event) {
                this.returnFocus = event ? event.currentTarget : document.activeElement;
                this.matchup = position;
                this.$nextTick(() => this.$refs.matchupClose && this.$refs.matchupClose.focus());
            },
            closeMatchup() {
                this.matchup = null;
                this.$nextTick(() => this.returnFocus && this.returnFocus.focus());
            },
            init() {
                const lane = new URLSearchParams(window.location.search).get('vs');
                if (lane && @js($matchupPositions).includes(lane)) { this.matchup = lane; }
                if (@js($metrics !== null) && new URLSearchParams(window.location.search).has('metrics')) { this.metricsOpen = true; }
                if (@js($lanes !== []) && new URLSearchParams(window.location.search).has('lanes')) { this.lanesOpen = true; }
                if (@js($performance !== []) && new URLSearchParams(window.location.search).has('performance')) { this.performanceOpen = true; }
                if (@js($timeline !== null) && new URLSearchParams(window.location.search).has('timeline')) { this.tab = 'timeline'; }
            },
         }"
         x-effect="document.body.classList.toggle('overflow-hidden', matchup !== null || metricsOpen || lanesOpen || performanceOpen)">
        <div class="mt-5 flex items-end justify-between gap-3 border-b border-slate-800">
            <div class="flex gap-1" role="tablist">
                @foreach (array_filter(['score' => 'Scoreboard', 'timeline' => $timeline !== null ? 'Timeline' : null]) as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'border-sky-400 text-white' : 'border-transparent text-slate-400 hover:text-slate-200'"
                            class="-mb-px border-b-2 px-3 py-2 text-sm font-semibold outline-none transition focus-visible:ring-2 focus-visible:ring-sky-400">{{ $label }}</button>
                @endforeach
            </div>

            @if ($metrics !== null || $lanes !== [] || $performance !== [] || $matchups !== [])
                <div class="relative pb-1.5" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape="menu = false">
                    <button type="button" @click="menu = ! menu" :aria-expanded="menu"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 px-3 py-1.5 text-sm font-medium text-slate-200 outline-none transition hover:border-slate-500 focus-visible:ring-2 focus-visible:ring-sky-400">
                        Analisis
                        <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 8l4 4 4-4" /></svg>
                    </button>
                    <div x-show="menu" x-cloak @click="menu = false"
                         class="absolute right-0 z-30 mt-1 w-52 overflow-hidden rounded-xl border border-slate-700 bg-slate-900 py-1 shadow-2xl shadow-black/50">
                        @php $item = 'block w-full px-4 py-2 text-left text-sm text-slate-200 hover:bg-slate-800'; @endphp
                        @if ($matchups !== [])
                            <button type="button" @click="openMatchup('{{ $matchups[0]['position'] }}', $event)" class="{{ $item }}">Compare lane</button>
                        @endif
                        @if ($lanes !== [])
                            <button type="button" @click="lanesOpen = true" class="{{ $item }}">Lanes</button>
                        @endif
                        @if ($metrics !== null)
                            <button type="button" @click="metricsOpen = true" class="{{ $item }}">Metrics</button>
                        @endif
                        @if ($performance !== [])
                            <button type="button" @click="performanceOpen = true" class="{{ $item }}">Performance</button>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div x-show="tab === 'score'">
        <p class="mt-3 text-xs text-slate-500" title="Skor adalah penilaian kami dari KDA, partisipasi kill, damage, vision, gold, dan CS dibanding 9 pemain lain di match ini, normalnya 0-100 dan bisa lebih dari 100 untuk permainan luar biasa (bukan skor resmi Riot).">
            Klik seorang pemain untuk melihat item, urutan skill, dan rune-nya. <span class="cursor-help underline decoration-dotted">Apa itu Skor?</span>
        </p>
        @foreach ($teams as $team)
            <section class="mt-6" aria-labelledby="team-{{ $team['team_id'] }}">
                <div class="mb-2 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="team-{{ $team['team_id'] }}" class="flex items-center gap-2 text-lg font-semibold text-white">
                        {{ $team['name'] }}
                        <span @class([
                            'rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset',
                            'bg-slate-500/20 text-slate-300 ring-slate-500/40' => $match['is_remake'],
                            'bg-emerald-500/15 text-emerald-300 ring-emerald-500/30' => ! $match['is_remake'] && $team['win'],
                            'bg-rose-500/15 text-rose-300 ring-rose-500/30' => ! $match['is_remake'] && ! $team['win'],
                        ])>{{ $match['is_remake'] ? 'Remake' : ($team['win'] ? 'Win' : 'Lose') }}</span>
                    </h2>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-800 bg-slate-900/50">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-800 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="py-2.5 pl-2 pr-1 font-medium sm:pl-4 sm:pr-3">Pemain</th>
                                <th scope="col" class="whitespace-nowrap px-2 py-2.5 text-center font-medium">Skor</th>
                                <th scope="col" class="whitespace-nowrap px-2 py-2.5 font-medium">K / D / A</th>
                                <th scope="col" class="hidden whitespace-nowrap px-2 py-2.5 text-right font-medium sm:table-cell">CS</th>
                                <th scope="col" class="hidden whitespace-nowrap px-2 py-2.5 font-medium sm:table-cell">Damage</th>
                                <th scope="col" class="hidden whitespace-nowrap px-2 py-2.5 text-right font-medium md:table-cell">Gold</th>
                                <th scope="col" class="hidden whitespace-nowrap px-2 py-2.5 text-right font-medium md:table-cell">Vision</th>
                                <th scope="col" class="hidden px-4 py-2.5 font-medium lg:table-cell">Item</th>
                                <th scope="col" class="sticky right-0 bg-slate-900 py-2.5 pl-1 pr-2 sm:pl-2 sm:pr-3"><span class="sr-only">Detail</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($team['participants'] as $participant)
                                <tr @click="toggle({{ $participant['id'] }})"
                                    :class="open === {{ $participant['id'] }} ? 'bg-slate-800/70' : ''"
                                    @class([
                                        'cursor-pointer border-b border-slate-800/70 transition last:border-0 hover:bg-slate-800/50',
                                        'bg-sky-500/10' => $participant['player'] !== null,
                                        'glow-row-mvp' => $participant['badge'] === 'MVP',
                                        'glow-row-ace' => $participant['badge'] === 'ACE',
                                    ])>
                                    <td class="w-full max-w-0 py-2.5 pl-2 pr-1 sm:w-auto sm:max-w-none sm:pl-4 sm:pr-3">
                                        <div class="flex items-center gap-2 sm:gap-3">
                                            <button type="button" @click.stop="toggle({{ $participant['id'] }})"
                                                    :aria-expanded="open === {{ $participant['id'] }}"
                                                    aria-controls="build-{{ $participant['id'] }}"
                                                    aria-label="Lihat build {{ $participant['name'] }} ({{ $participant['champion_name'] }})"
                                                    class="rounded-lg outline-none focus-visible:ring-2 focus-visible:ring-sky-400">
                                                <x-champion-icon :name="$participant['champion_name']" :id="$participant['champion_id']" size="size-9" />
                                            </button>
                                            <div class="min-w-0 flex-1">
                                                {{-- Not a link: clicking a name opens the detail. The profile link is inside it. --}}
                                                <span class="block truncate font-medium {{ $participant['player'] ? 'text-sky-300' : 'text-slate-200' }}">{{ $participant['name'] }}</span>
                                                <span class="block truncate text-xs text-slate-500">
                                                    {{ $participant['champion_name'] }}
                                                    @if ($participant['position'])
                                                        <span class="text-slate-600">·</span> {{ ucfirst(strtolower($participant['position'])) }}
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap px-2 py-2.5 text-center">
                                        <span @class([
                                            'text-base font-semibold tabular-nums',
                                            'text-emerald-300' => $participant['score'] >= 70,
                                            'text-slate-100' => $participant['score'] >= 45 && $participant['score'] < 70,
                                            'text-rose-300' => $participant['score'] < 45,
                                        ])>{{ $participant['score'] }}</span>
                                        @if ($participant['badge'] || $participant['rank'])
                                            <span class="mt-0.5 flex items-center justify-center gap-1">
                                                @if ($participant['badge'])
                                                    <x-score-badge :badge="$participant['badge']" />
                                                @endif
                                                @if ($participant['rank'] && ! $participant['badge'])
                                                    <span class="rounded-full bg-slate-800 px-1.5 py-0.5 text-[11px] font-semibold text-slate-300" title="Urutan skor di match ini">{{ \App\Support\Format::ordinal($participant['rank']) }}</span>
                                                @endif
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-2 py-2.5 tabular-nums">
                                        <span class="font-medium text-white">{{ $participant['kills'] }} / {{ $participant['deaths'] }} / {{ $participant['assists'] }}</span>
                                        {{-- The CS column is hidden on small screens, so CS is shown here instead. --}}
                                        <span class="block text-xs text-slate-500">{{ \App\Support\Format::number($participant['kda'], 2) }} KDA<span class="sm:hidden"> · {{ $participant['cs'] }} CS</span></span>
                                    </td>

                                    <td class="hidden whitespace-nowrap px-2 py-2.5 text-right tabular-nums text-slate-300 sm:table-cell">
                                        {{ $participant['cs'] }}
                                        <span class="block text-xs text-slate-500">{{ \App\Support\Format::number($participant['cs_per_min']) }}/mnt</span>
                                    </td>

                                    <td class="hidden whitespace-nowrap px-2 py-2.5 tabular-nums text-slate-300 sm:table-cell">
                                        {{ number_format($participant['damage']) }}
                                        <span class="mt-1 block h-1.5 w-20 overflow-hidden rounded-full bg-slate-800" aria-hidden="true">
                                            <span class="block h-full rounded-full bg-rose-400/80" style="width: {{ $participant['damage_share'] }}%"></span>
                                        </span>
                                    </td>

                                    <td class="hidden whitespace-nowrap px-2 py-2.5 text-right tabular-nums text-slate-300 md:table-cell">{{ number_format($participant['gold']) }}</td>
                                    <td class="hidden whitespace-nowrap px-2 py-2.5 text-right tabular-nums text-slate-300 md:table-cell">{{ $participant['vision'] }}</td>

                                    <td class="hidden px-4 py-2.5 lg:table-cell">
                                        <div class="flex gap-0.5" aria-hidden="true">
                                            @foreach ($participant['items'] as $itemId)
                                                <x-item-icon :id="$itemId" />
                                            @endforeach
                                        </div>
                                    </td>

                                    <td class="sticky right-0 bg-slate-900/95 py-2.5 pl-1 pr-2 text-right sm:pl-2 sm:pr-3">
                                        <button type="button" @click.stop="toggle({{ $participant['id'] }})"
                                                :aria-expanded="open === {{ $participant['id'] }}" aria-controls="build-{{ $participant['id'] }}"
                                                aria-label="Detail {{ $participant['name'] }}"
                                                :class="open === {{ $participant['id'] }} ? 'border-sky-400 bg-sky-500/20 text-sky-200' : 'border-slate-700 text-slate-300'"
                                                class="grid size-8 place-items-center rounded-lg border text-lg leading-none outline-none transition hover:border-sky-400 hover:text-white focus-visible:ring-2 focus-visible:ring-sky-400">
                                            <span aria-hidden="true" x-text="open === {{ $participant['id'] }} ? '−' : '+'">+</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- The build panels of this team. They sit outside the table so they do not scroll sideways with it. --}}
                @foreach ($team['participants'] as $participant)
                    <div x-show="open === {{ $participant['id'] }}" x-cloak id="build-{{ $participant['id'] }}" class="mt-3">
                        <x-build-panel :participant="$participant" :has-matchup="$participant['position'] && in_array($participant['position'], $matchupPositions, true)" />
                    </div>
                @endforeach
            </section>
        @endforeach
        </div>

        @if ($timeline !== null)
            <div x-show="tab === 'timeline'" x-cloak>
                <x-match-timeline :timeline="$timeline" />
            </div>
        @endif

        @if ($matchups !== [])
            <x-matchup-modal :matchups="$matchups" />
        @endif

        @if ($metrics !== null)
            <x-metrics-modal :metrics="$metrics" />
        @endif

        @if ($lanes !== [])
            <x-lanes-modal :lanes="$lanes" />
        @endif

        @if ($performance !== [])
            <x-performance-modal :performance="$performance" :match="$match" />
        @endif

    </div>
@endsection
