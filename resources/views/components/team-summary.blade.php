@props(['teams', 'timeline' => null])

@php
    $byTeam = collect($teams)->keyBy('team_id');
    $everyone = collect($teams)->flatMap(fn (array $team) => $team['participants']);

    // Chart choices: key => [label, [participant field, ...]]. Two fields are drawn on the same scale.
    $charts = [
        'damage' => ['Damage vs Gold', ['damage', 'gold']],
        'taken' => ['Damage diterima', ['damage_taken']],
        'vision' => ['Vision score', ['vision']],
        'cs' => ['CS', ['cs']],
    ];
    $barColor = [100 => 'bg-sky-400', 200 => 'bg-rose-400'];
    $objectives = ['turret' => 'Turret', 'inhibitor' => 'Inhibitor', 'dragon' => 'Dragon', 'baron' => 'Baron', 'herald' => 'Rift Herald', 'grub' => 'Void Grub'];
    $short = fn (float $n) => $n >= 1000 ? number_format($n / 1000, 1).'k' : (string) round($n);
@endphp

{{-- Both teams side by side with their totals, and one bar per champion in between. --}}
<div class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-[14rem_minmax(0,1fr)_14rem]" x-data="{ chart: 'damage' }">
    @foreach ([100, 200] as $teamId)
        @continue(! $byTeam->has($teamId))
        @php $team = $byTeam[$teamId]; @endphp
        <section aria-label="Ringkasan {{ $team['name'] }}" @class([
            'rounded-xl border p-3 sm:p-4',
            'border-sky-500/30 bg-sky-500/5 lg:col-start-1 lg:row-start-1' => $teamId === 100,
            'border-rose-500/30 bg-rose-500/5 text-right lg:col-start-3 lg:row-start-1' => $teamId === 200,
        ])>
            <h2 @class(['text-sm font-bold uppercase tracking-wide', 'text-sky-300' => $teamId === 100, 'text-rose-300' => $teamId === 200])>{{ $team['name'] }}</h2>

            @if ($timeline)
                <ul @class(['mt-2 flex flex-wrap gap-x-3 gap-y-1', 'justify-end' => $teamId === 200])>
                    @foreach ($objectives as $key => $label)
                        <li class="flex items-center gap-1 text-sm font-semibold tabular-nums {{ $timeline['totals'][$teamId][$key] > 0 ? 'text-slate-100' : 'text-slate-600' }}" title="{{ $label }}">
                            <img src="{{ \App\Services\Stats\MatchTimeline::icon($key, $teamId) }}" alt="{{ $label }}" class="size-5 object-contain">
                            {{ $timeline['totals'][$teamId][$key] }}
                        </li>
                    @endforeach
                </ul>
            @endif

            <dl class="mt-3 space-y-2">
                <div>
                    <dt class="text-[11px] uppercase tracking-wide text-slate-500">K / D / A</dt>
                    <dd class="text-lg font-semibold tabular-nums text-white">{{ $team['kills'] }} / {{ $team['deaths'] }} / {{ $team['assists'] }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wide text-slate-500">Total gold</dt>
                    <dd class="text-lg font-semibold tabular-nums text-amber-200">{{ number_format($team['gold']) }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wide text-slate-500">Total damage</dt>
                    <dd class="text-lg font-semibold tabular-nums text-white">{{ number_format($team['damage']) }}</dd>
                </div>
            </dl>
        </section>
    @endforeach

    <section aria-label="Perbandingan per champion" class="col-span-2 flex flex-col rounded-xl border border-slate-800 bg-slate-900/50 p-3 sm:p-4 lg:col-span-1 lg:col-start-2 lg:row-start-1">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <select x-model="chart" aria-label="Pilih angka yang dibandingkan"
                    class="rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1 text-sm font-semibold text-white outline-none focus-visible:ring-2 focus-visible:ring-sky-400">
                @foreach ($charts as $key => [$label])
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <p x-show="chart === 'damage'" class="flex items-center gap-3 text-[11px] text-slate-400">
                <span><span class="mr-1 inline-block size-2 rounded-sm bg-sky-400"></span><span class="mr-1 inline-block size-2 rounded-sm bg-rose-400"></span>damage</span>
                <span><span class="mr-1 inline-block size-2 rounded-sm bg-amber-300"></span>gold</span>
            </p>
        </div>

        @foreach ($charts as $key => [$label, $fields])
            @php $max = max(1, ...$everyone->flatMap(fn (array $p) => array_map(fn (string $f) => $p[$f], $fields))->all()); @endphp
            <div x-show="chart === '{{ $key }}'" @if ($key !== 'damage') x-cloak @endif class="mt-3 flex flex-1 flex-col">
                <p class="flex justify-between text-[11px] tabular-nums">
                    @foreach ($teams as $team)
                        <span class="{{ $team['team_id'] === 100 ? 'text-sky-300' : 'text-rose-300' }}">Rata-rata {{ $short(collect($team['participants'])->avg($fields[0])) }}</span>
                    @endforeach
                </p>
                <div class="mt-1 flex min-h-36 flex-1 items-stretch justify-center gap-3 sm:gap-6">
                    @foreach ($teams as $team)
                        <div class="flex flex-1 items-stretch justify-around gap-1">
                            @foreach ($team['participants'] as $p)
                                <div class="flex min-w-0 flex-col items-center"
                                     title="{{ $p['name'] }} ({{ $p['champion_name'] }}): {{ implode(' · ', array_map(fn (string $f) => number_format($p[$f]).' '.($f === 'damage_taken' ? 'damage diterima' : $f), $fields)) }}">
                                    <span class="text-[10px] tabular-nums text-slate-400">{{ $short($p[$fields[0]]) }}</span>
                                    <div class="flex w-full flex-1 items-end justify-center gap-0.5">
                                        @foreach ($fields as $index => $field)
                                            <span class="w-2 rounded-t sm:w-3 {{ $index === 0 ? $barColor[$team['team_id']] ?? 'bg-slate-400' : 'bg-amber-300' }}"
                                                  style="height: {{ max(2, round($p[$field] / $max * 100, 1)) }}%"></span>
                                        @endforeach
                                    </div>
                                    <x-champion-icon :name="$p['champion_name']" :id="$p['champion_id']" size="size-6 sm:size-8" class="mt-1" />
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>
</div>
