{{-- Content of the "Champion vs level sendiri" pop-up. $championForm comes from App\Services\Stats\ChampionForm. --}}
@if ($championForm['modes'] === [])
    <p class="rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">Belum ada game yang bisa dibandingkan. Butuh minimal {{ \App\Services\Stats\ChampionForm::MIN_GAMES }} game dengan satu champion.</p>
@else
    <div x-data="champLevel(@js($championForm))">
        <p class="text-sm text-slate-400">
            Di champion mana {{ $player->name }} lebih jago daripada biasanya? Tiap gelembung adalah satu champion: makin ke atas winrate-nya makin tinggi, makin ke kanan makin banyak game. Garis putus-putus adalah winrate seluruh game (level dasarnya); gelembung di atas garis berarti lebih kuat dari biasanya. Warna membandingkan dengan winrate di champion lainnya.
        </p>

        <div class="mt-3 flex flex-wrap items-center gap-2">
            <div class="inline-flex overflow-hidden rounded-lg border border-slate-700" role="tablist" aria-label="Mode game">
                <template x-for="(item, key) in modes" :key="key">
                    <button type="button" role="tab" @click="mode = key" :aria-selected="mode === key"
                            class="px-3 py-1 text-xs font-bold text-slate-400 hover:text-white aria-selected:bg-sky-900 aria-selected:text-sky-200" x-text="item.label"></button>
                </template>
            </div>
            <div class="inline-flex overflow-hidden rounded-lg border border-slate-700" role="group" aria-label="Minimal game">
                <template x-for="n in minimums" :key="n">
                    <button type="button" @click="min = n" :aria-pressed="min === n"
                            class="px-3 py-1 text-xs font-bold text-slate-400 hover:text-white aria-pressed:bg-sky-900 aria-pressed:text-sky-200" x-text="'Min ' + n + ' game'"></button>
                </template>
            </div>
            <span class="text-xs text-slate-500" x-text="current.games + ' game dihitung · ' + shown.length + ' champion'"></span>
        </div>

        <template x-if="shown.length === 0">
            <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400">Belum ada champion dengan minimal <span x-text="min"></span> game di mode ini. Coba turunkan batas minimalnya.</p>
        </template>

        <div x-show="shown.length > 0">
            <div class="relative mt-3 h-80 rounded-xl border border-slate-800 bg-slate-950/60 p-2 sm:h-[26rem]"><canvas x-ref="canvas" role="img" aria-label="Grafik champion dibanding level sendiri"></canvas></div>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11.5px] text-slate-400">
                <span><i class="mr-1 inline-block size-2.5 rounded-full bg-emerald-400"></i>Di atas level sendiri</span>
                <span><i class="mr-1 inline-block size-2.5 rounded-full bg-rose-400"></i>Di bawah level sendiri</span>
                <span><i class="mr-1 inline-block size-2.5 rounded-full bg-slate-400"></i>Seimbang (selisih kurang dari {{ \App\Services\Stats\ChampionForm::EVEN_GAP }} poin)</span>
                <span>Ke kanan = makin banyak game</span>
            </div>

            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach (['best' => ['💪 Paling di atas level', 'text-emerald-400'], 'worst' => ['🧱 Paling di bawah level', 'text-rose-400']] as $list => [$title, $color])
                    <div class="rounded-xl border border-slate-800 bg-slate-950/40 px-3.5 py-2.5">
                        <h3 class="text-sm font-bold text-white">{{ $title }}</h3>
                        <template x-for="champion in {{ $list }}" :key="champion.id">
                            <div class="flex items-center gap-2.5 border-t border-slate-800 py-2 first-of-type:border-t-0">
                                <img :src="champion.icon" alt="" loading="lazy" class="size-8 rounded-full bg-slate-800 object-cover">
                                <div class="min-w-0 flex-1">
                                    <b class="block truncate text-sm text-white" x-text="champion.name"></b>
                                    <small class="block text-[11.5px] text-slate-500" x-text="champion.winrate + '% di sini · ' + champion.other + '% di lainnya · ' + champion.games + ' game'"></small>
                                </div>
                                <b class="{{ $color }}" x-text="sign(champion.delta)"></b>
                            </div>
                        </template>
                        <p x-show="{{ $list }}.length === 0" class="py-2 text-xs text-slate-500">Belum ada.</p>
                    </div>
                @endforeach
            </div>

            <p x-show="best.length || worst.length" class="mt-3 rounded-xl border border-sky-700/60 bg-sky-950/50 px-3.5 py-2.5 text-sm text-sky-100">
                💡
                <template x-if="best.length"><span><b x-text="best[0].name"></b> adalah andalannya: <span x-text="best[0].winrate + '% di sana vs ' + best[0].other + '% di champion lain (' + sign(best[0].delta) + ' poin dari ' + best[0].games + ' game).'"></span></span></template>
                <template x-if="worst.length"><span> Hati-hati dengan <b x-text="worst[0].name"></b>: <span x-text="worst[0].winrate + '% vs ' + worst[0].other + '% (' + sign(worst[0].delta) + ' poin).'"></span></span></template>
            </p>
        </div>

        <p class="mt-3 text-xs text-slate-500">Winrate "champion lain" dihitung dari semua game {{ $player->name }} dengan champion selain yang dipilih, pada mode yang dipilih. Game kurang dari 5 menit (remake) tidak dihitung. Sedikit game berarti angka mudah meleset, jadi champion di bawah batas minimal disembunyikan.</p>
    </div>
@endif
