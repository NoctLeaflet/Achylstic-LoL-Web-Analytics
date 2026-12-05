{{-- One item option of the build page. Needs $item (of BuildInsights) and $minute (bool: show the usual minute). --}}
<li class="flex items-center gap-3 py-2">
    @if ($item['icon'])
        <img src="{{ $item['icon'] }}" alt="" loading="lazy" class="size-9 shrink-0 rounded-md ring-1 ring-slate-700">
    @endif
    <span class="min-w-0 flex-1">
        <span class="block truncate text-sm font-semibold text-white" title="{{ $item['name'] }}">{{ $item['name'] }}</span>
        <span class="block text-xs tabular-nums text-slate-400">{{ $item['games'] }} game{{ $minute ? ' · menit '.$item['minute'] : '' }}</span>
    </span>
    <span @class(['text-sm font-bold tabular-nums', 'text-emerald-400' => $item['winrate'] >= 50, 'text-rose-400' => $item['winrate'] < 50])>{{ $item['winrate'] }}%</span>
</li>
