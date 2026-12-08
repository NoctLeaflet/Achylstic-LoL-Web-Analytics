@props(['participant', 'hasMatchup' => false])

@php
    $build = $participant['build'];
    $skills = $build['skills'];
    $runes = $build['runes'];

    // Full class names on purpose: Tailwind only generates classes it can find in the source.
    $skillColors = ['Q' => 'bg-rose-500', 'W' => 'bg-violet-500', 'E' => 'bg-sky-500', 'R' => 'bg-amber-500'];
    $skillText = ['Q' => 'text-rose-300', 'W' => 'text-violet-300', 'E' => 'text-sky-300', 'R' => 'text-amber-300'];
@endphp

{{-- The build of one player: items over time, skill order and runes. Shown when the player is clicked in the scoreboard. --}}
<div class="rounded-xl border border-slate-700 bg-slate-900 p-4 sm:p-5">
    <div class="flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <x-champion-icon :name="$participant['champion_name']" :id="$participant['champion_id']" size="size-12" />
            <div class="min-w-0">
                <p class="truncate text-base font-semibold text-white">{{ $participant['name'] }}</p>
                <p class="truncate text-sm text-slate-400">
                    {{ $participant['champion_name'] }}
                    <span class="text-slate-600">·</span>
                    Skor <span class="font-semibold text-slate-200">{{ $participant['score'] }}</span>
                    @if ($participant['badge'])
                        <x-score-badge :badge="$participant['badge']" />
                    @endif
                </p>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @if ($participant['player'])
                <a href="{{ route('players.show', $participant['player']) }}"
                   class="rounded-md border border-slate-700 px-2.5 py-1 text-xs font-medium text-slate-300 hover:border-slate-500 hover:text-white">Profil</a>
            @endif
            @if ($hasMatchup)
                <button type="button" @click="openMatchup('{{ $participant['position'] }}', $event)"
                        class="inline-flex items-center gap-1.5 rounded-md border border-sky-500/40 bg-sky-500/10 px-2.5 py-1 text-xs font-medium text-sky-300 hover:bg-sky-500/20">
                    <svg class="size-3.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M10 2l7 4v8l-7 4-7-4V6z" /><path d="M10 6l3.5 2v4L10 14l-3.5-2V8z" /></svg>
                    <span class="hidden sm:inline">Compare dengan lawan lane</span>
                    <span class="sm:hidden">Compare</span>
                </button>
            @endif
            <button type="button" @click="open = null"
                    class="rounded-md border border-slate-700 px-2.5 py-1 text-xs font-medium text-slate-300 hover:border-slate-500 hover:text-white">
                Tutup
            </button>
        </div>
    </div>

    {{-- Laning phase, wards and the per-minute numbers --}}
    @php
        $details = $build['details'];
        $laning = $details['laning'];
        $signed = fn (int $n) => ($n > 0 ? '+' : '').number_format($n, 0, ',', '.');
        $tone = fn (int $n) => $n > 0 ? 'text-emerald-300' : ($n < 0 ? 'text-rose-300' : 'text-slate-300');
    @endphp
    @php
        $card = 'rounded-xl border border-slate-800 bg-slate-950/50 p-3';
        $title = 'text-xs font-bold uppercase tracking-wide text-slate-300';
        $missing = array_keys(array_filter(['Laning phase' => ! $laning, 'Wards' => ! $details['wards']]));
    @endphp
    {{-- Only the blocks that have data, stretched over the full width. --}}
    <div class="mt-4 flex flex-wrap gap-2.5">
        @if ($laning)
            <section class="{{ $card }} min-w-64 flex-[4]" aria-label="Laning phase">
                <h3 class="{{ $title }}">⚔️ Laning phase <span class="font-medium normal-case text-slate-500">(menit {{ \App\Services\Stats\ParticipantDetails::LANING_MINUTE }}, lawan {{ $laning['opponent'] }})</span></h3>
                <div class="mt-2 grid grid-cols-4 gap-1 text-center">
                    @foreach ([['cs', 'CS diff'], ['gold', 'Gold diff'], ['xp', 'XP diff'], ['level', 'Level diff']] as [$key, $label])
                        <div><b class="block text-base tabular-nums {{ $tone($laning[$key]) }}">{{ $signed($laning[$key]) }}</b><small class="text-[10.5px] text-slate-500">{{ $label }}</small></div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="{{ $card }} min-w-64 flex-[4]" aria-label="Statistik per menit">
            <h3 class="{{ $title }}">📊 Per menit</h3>
            <div class="mt-2 grid grid-cols-4 gap-1 text-center">
                @foreach ([['cs', 'CS/m'], ['vision', 'VS/m'], ['damage', 'DMG/m'], ['gold', 'Gold/m']] as [$key, $label])
                    <div><b class="block text-base tabular-nums text-white">{{ number_format($details['global'][$key], $details['global'][$key] >= 100 ? 0 : 1, ',', '.') }}</b><small class="text-[10.5px] text-slate-500">{{ $label }}</small></div>
                @endforeach
            </div>
        </section>

        @if ($details['wards'])
            <section class="{{ $card }} min-w-52 flex-[3]" aria-label="Wards">
                <h3 class="{{ $title }}">👁️ Wards</h3>
                <div class="mt-2 grid grid-cols-3 gap-1 text-center">
                    @foreach ([['placed', 'dipasang'], ['killed', 'dihancurkan'], ['control', 'control ward']] as [$key, $label])
                        <div><b class="block text-base tabular-nums text-white">{{ $details['wards'][$key] }}</b><small class="text-[10.5px] text-slate-500">{{ $label }}</small></div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
    @if ($missing !== [])
        <p class="mt-1.5 text-[11px] text-slate-500">Belum tersedia untuk match ini. <span class="text-slate-600">({{ implode(', ', $missing) }})</span></p>
    @endif

    {{-- Left: what was bought, levelled and cast. Right: the runes and pings. --}}
    <div class="mt-3 grid items-start gap-2.5 lg:grid-cols-[minmax(0,1fr)_23rem]">
    <div class="min-w-0 space-y-2.5">
    {{-- Items --}}
    <section class="rounded-xl border border-slate-800 bg-slate-950/50 p-3" aria-label="Urutan item">
        <h3 class="mb-2 text-sm font-semibold text-white">Item</h3>

        @if (! $build['has_timeline'])
            <p class="text-sm text-slate-500">
                Urutan item belum tersedia untuk match ini. Jalankan <code class="text-sky-300">php artisan riot:sync-timelines</code>.
            </p>
        @elseif ($build['items'] === [])
            <p class="text-sm text-slate-500">Tidak ada pembelian item yang tercatat.</p>
        @else
            <div class="flex flex-wrap items-start gap-x-1.5 gap-y-3">
                @foreach ($build['items'] as $group)
                    <div class="flex items-start gap-1.5">
                        <div class="flex flex-col items-center gap-1">
                            <div class="flex gap-0.5">
                                @foreach ($group['items'] as $item)
                                    <x-item-icon :id="$item['id']" size="size-8" :title="$item['name']" />
                                @endforeach
                            </div>
                            <span class="text-xs tabular-nums text-slate-500">{{ $group['minute'] }}m</span>
                        </div>
                        @unless ($loop->last)
                            <span class="mt-1.5 text-slate-600" aria-hidden="true">&rsaquo;</span>
                        @endunless
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Skill order --}}
    @if ($skills)
        <section class="rounded-xl border border-slate-800 bg-slate-950/50 p-3" aria-label="Urutan skill">
            <h3 class="mb-2 flex flex-wrap items-center gap-2 text-sm font-semibold text-white">
                Urutan skill
                <span class="flex items-center gap-1 text-xs font-medium text-slate-500">
                    @foreach ($skills['priority'] as $key)
                        <span class="{{ $skillText[$key] }} font-semibold">{{ $key }}</span>
                        @unless ($loop->last)
                            <span aria-hidden="true">&rsaquo;</span>
                        @endunless
                    @endforeach
                </span>
            </h3>

            <div class="overflow-x-auto">
                <table class="w-full border-separate border-spacing-0.5 text-[11px]">
                    @foreach ($skillColors as $key => $color)
                        <tr>
                            <th scope="row" class="w-4 pr-2 text-left font-semibold {{ $skillText[$key] }}">{{ $key }}</th>
                            @for ($level = 1; $level <= $skills['levels']; $level++)
                                @php
                                    $taken = in_array($level, $skills['grid'][$key], true);
                                @endphp
                                <td @class([
                                    'h-5 min-w-5 rounded text-center font-semibold tabular-nums',
                                    $color.' text-white' => $taken,
                                    'bg-slate-800/70' => ! $taken,
                                ])>{{ $taken ? $level : '' }}</td>
                            @endfor
                        </tr>
                    @endforeach
                </table>
            </div>
        </section>
    @endif

    {{-- Casts per ability --}}
    @if ($details['spells'])
        <section class="rounded-xl border border-slate-800 bg-slate-950/50 p-3" aria-label="Spell casted">
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-300">✨ Spell casted</h3>
            <div class="mt-2 grid grid-cols-6 gap-1.5">
                @foreach ($details['spells'] as $spell)
                    <div @class(['text-center', 'border-l border-slate-800 pl-1.5' => $spell['key'] === 'D'])>
                        @if ($spell['icon'])
                            <img src="{{ $spell['icon'] }}" alt="{{ $spell['name'] }}" title="{{ $spell['name'] }}" loading="lazy" class="mx-auto size-9 rounded-md bg-slate-800">
                        @else
                            <span class="mx-auto grid size-9 place-items-center rounded-md bg-slate-800 text-xs font-bold text-slate-300">{{ $spell['key'] }}</span>
                        @endif
                        <b class="mt-1 block text-sm tabular-nums text-white">{{ $spell['count'] }}</b>
                        <small class="text-[10.5px] text-slate-500">{{ $spell['key'] }}</small>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
    </div>

    <div class="min-w-0 space-y-2.5">
    {{-- Runes --}}
    <section class="rounded-xl border border-slate-800 bg-slate-950/50 p-3" aria-label="Rune">
        <h3 class="mb-2 text-sm font-semibold text-white">Rune</h3>

        @if ($runes === null)
            <p class="text-sm text-slate-500">Data rune tidak tersedia untuk match ini.</p>
        @else
            <div class="grid grid-cols-2 gap-2">
                @foreach (['primary' => 'Utama', 'secondary' => 'Sekunder'] as $slot => $label)
                    <div>
                        @if ($runes[$slot])
                            <p class="mb-2 flex items-center justify-center gap-1.5 text-xs font-medium text-slate-300" title="Rune {{ strtolower($label) }}">
                                <img src="{{ $runes[$slot]['icon'] }}" alt="" class="size-4" loading="lazy">
                                {{ $runes[$slot]['name'] }}
                            </p>
                            <div class="space-y-1.5">
                                @foreach ($runes[$slot]['rows'] as $row)
                                    <div class="flex items-center justify-center gap-1.5">
                                        @foreach ($row as $rune)
                                            <img src="{{ $rune['icon'] }}" alt="{{ $rune['name'] }}" title="{{ $rune['name'] }}" loading="lazy"
                                                 @class([
                                                     'rounded-full bg-slate-800',
                                                     'size-9' => $slot === 'primary' && $loop->parent->first,
                                                     'size-7' => ! ($slot === 'primary' && $loop->parent->first),
                                                     'ring-2 ring-amber-400' => $rune['selected'],
                                                     'opacity-30 grayscale' => ! $rune['selected'],
                                                 ])>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-center text-sm text-slate-500">Rune {{ strtolower($label) }} tidak tersedia.</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="sr-only">Rune shard</p>
            <ul class="mt-3 flex flex-wrap justify-center gap-x-3 gap-y-1.5 border-t border-slate-800 pt-2.5">
                @foreach ($runes['shards'] as $shard)
                    <li class="flex items-center gap-1.5 text-xs text-slate-300">
                        @if ($shard['icon'])
                            <img src="{{ $shard['icon'] }}" alt="" class="size-5 rounded-full bg-slate-800 ring-2 ring-amber-400" loading="lazy">
                        @endif
                        {{ $shard['name'] }}
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
    @if ($details['pings'])
        <section class="rounded-xl border border-slate-800 bg-slate-950/50 p-3" aria-label="Pings">
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-300">📍 Pings</h3>
            <div class="mt-2 grid grid-cols-4 gap-x-1 gap-y-2 text-center">
                @foreach ($details['pings'] as $ping)
                    <div title="{{ $ping['label'] }}"><img src="{{ $ping['icon'] }}" alt="" loading="lazy" class="mx-auto size-7 object-contain"><b class="block text-sm tabular-nums text-white">{{ $ping['count'] }}</b><small class="block truncate text-[10.5px] text-slate-500">{{ $ping['label'] }}</small></div>
                @endforeach
            </div>
        </section>
    @endif
    </div>
    </div>
</div>
