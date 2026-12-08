@props(['tags', 'plain' => false])

{{--
    The tags of a player, wrapping onto more rows when they do not fit. Hover shows why; on phones a tap does the same.
    plain: labels only, for cards that are saved as a picture.
--}}
@if ($tags !== [])
    @php
        // Full class names on purpose: Tailwind only generates classes it can find in the source.
        $colors = [
            'green' => 'border-emerald-500/40 bg-emerald-950/85 text-emerald-300',
            'amber' => 'border-amber-500/40 bg-amber-950/85 text-amber-300',
            'red' => 'border-rose-500/40 bg-rose-950/85 text-rose-300',
        ];
    @endphp
    @if ($plain)
        <ul {{ $attributes->class('flex flex-wrap gap-1.5') }} aria-label="Tag pemain">
            @foreach ($tags as $tag)
                <li title="{{ $tag['reason'] }}" class="rounded-md border px-2.5 py-1 text-xs font-bold {{ $colors[$tag['color']] ?? $colors['amber'] }}">{{ $tag['name'] }}</li>
            @endforeach
        </ul>
    @else
    <div {{ $attributes->class('relative ml-auto min-w-64 flex-1') }} x-data="{ tag: null }" @click.outside="tag = null">
        <ul class="flex flex-wrap justify-end gap-1.5" aria-label="Tag pemain">
            @foreach ($tags as $tag)
                <li>
                    <button type="button" title="{{ $tag['reason'] }}" @click="tag = tag === '{{ $tag['key'] }}' ? null : '{{ $tag['key'] }}'"
                            class="rounded-md border px-2.5 py-1 text-xs font-bold outline-none transition hover:brightness-125 focus-visible:ring-2 focus-visible:ring-sky-400 {{ $colors[$tag['color']] ?? $colors['amber'] }}">{{ $tag['name'] }}</button>
                </li>
            @endforeach
        </ul>
        @foreach ($tags as $tag)
            <p x-show="tag === '{{ $tag['key'] }}'" x-cloak
               class="absolute bottom-full right-0 z-20 mb-1.5 w-64 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-xs leading-relaxed text-slate-200 shadow-xl">{{ $tag['reason'] }}</p>
        @endforeach
    </div>
    @endif
@endif
