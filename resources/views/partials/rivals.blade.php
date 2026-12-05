{{-- "Nemesis dan mangsa": lane opponents this player mostly loses to / mostly beats (App\Services\Stats\LaneRivals). --}}
@php
    $groups = [
        'nemesis' => ['Nemesis', '💀', 'border-rose-500/30', 'from-rose-950/80 text-rose-300', 'text-rose-400', 'bad'],
        'prey' => ['Mangsa', '🎯', 'border-emerald-500/30', 'from-emerald-950/80 text-emerald-300', 'text-emerald-400', 'good'],
    ];
@endphp

<section class="mt-6" aria-labelledby="rivals-heading">
    <h2 id="rivals-heading" class="text-lg font-semibold text-white">Nemesis dan mangsa</h2>
    <p class="mt-1 text-xs text-slate-500">Lawan satu lane, minimal {{ \App\Services\Stats\LaneRivals::MIN_GAMES }} kali bertemu ({{ $queueLabel }}). Persen = winrate {{ $player->name }}.</p>

    @if (count($rivals['nemesis']) + count($rivals['prey']) === 0)
        <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-5 text-center text-sm text-slate-400">
            Belum ada lawan yang cukup sering ditemui. Main lagi, nanti musuh bebuyutanmu muncul sendiri.
        </p>
    @endif

    @foreach ($groups as $key => [$title, $icon, $border, $head, $rate, $tone])
        @if (count($rivals[$key]) > 0)
            <div class="mt-3 overflow-hidden rounded-xl border bg-slate-900/50 {{ $border }}">
                <h3 class="flex items-center gap-2 bg-gradient-to-r to-transparent px-4 py-2 text-xs font-extrabold uppercase tracking-wide {{ $head }}">
                    <span aria-hidden="true">{{ $icon }}</span> {{ $title }}
                </h3>

                <ul class="divide-y divide-slate-800/70">
                    @foreach ($rivals[$key] as $rival)
                        <li class="flex items-center gap-3 px-4 py-2.5">
                            <x-champion-icon :name="$rival['champion_name']" :id="$rival['champion_id']" :size="$loop->first ? 'size-12' : 'size-10'" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-white">{{ $rival['champion_name'] }}</p>
                                <p class="flex items-center gap-1 text-xs text-slate-500">
                                    <x-role-icon :role="$rival['position']" class="size-3.5" />
                                    {{ $rival['games'] }} kali bertemu · KDA {{ \App\Support\Format::number($rival['kda'], 2) }}
                                </p>
                                <div class="mt-1.5 flex h-1.5 overflow-hidden rounded-full bg-slate-800" aria-hidden="true">
                                    <div class="h-full bg-emerald-400" style="width: {{ $rival['wins'] / $rival['games'] * 100 }}%"></div>
                                    <div class="h-full bg-rose-400" style="width: {{ $rival['losses'] / $rival['games'] * 100 }}%"></div>
                                </div>
                            </div>
                            <p class="text-right text-lg font-extrabold tabular-nums {{ $rate }}">
                                {{ $rival['winrate'] }}%
                                <span class="block text-xs font-semibold text-slate-400">{{ $rival['wins'] }}W {{ $rival['losses'] }}L</span>
                            </p>
                        </li>
                    @endforeach
                </ul>

                @if ($rivals['jokes'][$key])
                    <x-quip :joke="['tone' => $tone, 'text' => $rivals['jokes'][$key]]" class="mx-3 mb-3" />
                @endif
            </div>
        @endif
    @endforeach
</section>
