{{-- A champion's usual build in one line: keystone, item path, spells. Needs $champion (of GroupBuilds::overview) and the sizes $key, $item, $spell. --}}
<span class="flex flex-wrap items-center gap-x-2 gap-y-1">
    @if ($champion['keystone'])
        <img src="{{ $champion['keystone']['icon'] }}" alt="{{ $champion['keystone']['name'] }}" title="{{ $champion['keystone']['name'] }}" loading="lazy" class="{{ $key }} shrink-0 rounded-full bg-slate-800 p-0.5">
    @endif
    @if ($champion['steps'])
        <span class="flex items-center gap-0.5">
            @foreach ($champion['steps'] as $step)
                @unless ($loop->first)<span aria-hidden="true" class="text-[10px] text-slate-600">›</span>@endunless
                @if ($step['icon'])
                    <img src="{{ $step['icon'] }}" alt="{{ $step['name'] }}" title="{{ $step['name'] }}" loading="lazy" class="{{ $item }} rounded-md ring-1 ring-slate-700">
                @endif
            @endforeach
        </span>
    @endif
    <span class="flex gap-0.5">
        @foreach ($champion['spells'] as $used)
            @if ($used['icon'])
                <img src="{{ $used['icon'] }}" alt="{{ $used['name'] }}" title="{{ $used['name'] }}" loading="lazy" class="{{ $spell }} rounded">
            @endif
        @endforeach
    </span>
</span>
