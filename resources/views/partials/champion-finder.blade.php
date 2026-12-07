{{-- "Cari Champion" pop-up body. $finder comes from App\Services\Stats\ChampionFinder. --}}
@if (! $finder['ready'])
    <p class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">{{ $finder['message'] }}</p>
@else
    <div x-data="{ lane: '{{ $finder['main']['position'] }}' }">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="text-xs font-bold text-slate-400">Gaya mainmu:</span>
            @foreach ($finder['style'] as $chip)
                <span class="rounded-full border border-sky-500/40 bg-sky-500/10 px-2.5 py-0.5 text-xs font-bold text-sky-200">{{ $chip }}</span>
            @endforeach
        </div>

        {{-- One tab per lane: the main lane first --}}
        <div class="no-scrollbar mt-4 flex gap-1.5 overflow-x-auto" role="tablist" aria-label="Pilih lane">
            @foreach ($finder['sections'] as $section)
                <button type="button" role="tab" @click="lane = '{{ $section['position'] }}'" :aria-selected="lane === '{{ $section['position'] }}'"
                        class="shrink-0 rounded-lg border border-slate-800 px-3 py-1.5 text-[13px] font-bold text-slate-400 outline-none hover:text-slate-200 focus-visible:ring-2 focus-visible:ring-sky-400 aria-selected:border-sky-700 aria-selected:bg-sky-900 aria-selected:text-sky-100">
                    {{ $section['label'] }}@if ($section['is_main']) <span class="text-[11px] font-extrabold text-amber-300">· lane utama</span>@endif
                </button>
            @endforeach
        </div>

        @foreach ($finder['sections'] as $section)
            <ul x-show="lane === '{{ $section['position'] }}'" @if (! $section['is_main']) x-cloak @endif class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($section['cards'] as $card)
                    <li>
                        <a href="{{ route('learn.champion', $card['id']) }}" title="Buka halaman {{ $card['name'] }}"
                           class="flex h-full gap-3 rounded-xl border border-slate-800 bg-slate-950/40 p-3 outline-none transition hover:-translate-y-0.5 hover:border-sky-500 hover:bg-slate-900 focus-visible:ring-2 focus-visible:ring-sky-400">
                            <div class="h-fit shrink-0">
                                <x-champion-icon :name="$card['name']" :id="$card['id']" size="size-14" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-bold text-white">{{ $card['name'] }}</p>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @foreach ($card['lanes'] as $lane)
                                        <span @class([
                                            'rounded-md px-1.5 py-px text-[11px] font-extrabold',
                                            'bg-sky-500 text-slate-950' => $lane === $card['lane'],
                                            'bg-slate-800 text-slate-300' => $lane !== $card['lane'],
                                        ])>{{ $lane }}</span>
                                    @endforeach
                                    @foreach ($card['tags'] as $tag)
                                        <span class="rounded-md border border-slate-700 px-1.5 py-px text-[11px] font-bold text-slate-400">{{ $tag }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($card['chips'] as $chip)
                                        <span @class([
                                            'rounded-full px-2.5 py-1 text-xs font-bold',
                                            'bg-amber-500/20 text-amber-300' => $chip['tone'] === 'hot',
                                            'bg-sky-500/20 text-sky-300' => $chip['tone'] === 'trait',
                                        ])>{{ $chip['text'] }}</span>
                                    @endforeach
                                </div>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </div>
@endif
