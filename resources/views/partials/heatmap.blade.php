{{-- "Peta panas" of the player page: where the player stands early on, dies and kills. Props: $player, $queueParam. --}}
@php
    $ddragon = app(\App\Services\Riot\DataDragonService::class);
    $mapUrl = $ddragon->version() ? 'https://ddragon.leagueoflegends.com/cdn/'.$ddragon->version().'/img/map/map11.png' : null;
    $chip = 'rounded-full border px-3 py-1 text-xs font-bold transition';
@endphp

<section class="mt-6" aria-labelledby="heatmap-heading" x-data="playerHeatmap(@js(route('players.heatmap', $player)), @js($queueParam))">
    <h2 id="heatmap-heading" class="text-lg font-semibold text-white">🔥 Peta panas</h2>
    <p class="mb-3 text-xs text-slate-500">Dari semua game Summoner's Rift yang tersimpan: merah dan kuning = sering di sana. Posisi tercatat sekali per menit.</p>

    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Jenis peta">
        @foreach (\App\Services\Stats\PlayerHeatmap::MODES as $key => $label)
            <button type="button" @click="pick('{{ $key }}')" :aria-pressed="mode === '{{ $key }}'"
                    :class="mode === '{{ $key }}' ? 'border-amber-400 bg-amber-500/20 text-white' : 'border-slate-700 bg-slate-900 text-slate-300 hover:border-slate-500'"
                    class="{{ $chip }}">{{ $label }}{{ $key === 'early' ? ' (menit 1–5)' : '' }}</button>
        @endforeach
    </div>

    <div x-show="chosen" x-cloak class="mt-2 flex flex-wrap items-center gap-2">
        <label class="sr-only" for="heat-role">Role</label>
        <select id="heat-role" x-model="role" @change="load()" class="rounded-lg border border-slate-700 bg-slate-950 px-2 py-1.5 text-xs text-white focus:border-amber-400 focus:outline-none">
            <option value="">Semua role</option>
            @foreach (\App\Services\Stats\Lanes::LABELS as $key => $label)
                <option value="{{ $key }}" x-show="roles['{{ $key }}']">{{ $label }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="heat-champion">Champion</label>
        <select id="heat-champion" x-model="champion" @change="load()" class="rounded-lg border border-slate-700 bg-slate-950 px-2 py-1.5 text-xs text-white focus:border-amber-400 focus:outline-none">
            <option value="">Semua champion</option>
            <template x-for="(info, id) in champions" :key="id">
                <option :value="id" x-text="`${info.name} (${info.games})`"></option>
            </template>
        </select>
        <span class="text-xs text-slate-400"><b class="text-slate-200" x-text="games"></b> game · <b class="text-slate-200" x-text="count"></b> titik</span>
    </div>

    <div class="relative mx-auto mt-3 aspect-square w-full max-w-md overflow-hidden rounded-xl border border-slate-800 bg-slate-950">
        @if ($mapUrl)
            <img src="{{ $mapUrl }}" alt="Peta Summoner's Rift" loading="lazy" class="absolute inset-0 size-full object-cover opacity-70">
        @endif
        <canvas x-ref="canvas" class="absolute inset-0 size-full" role="img" aria-label="Peta panas posisi pemain"></canvas>
        <p x-show="loading" x-cloak class="absolute inset-x-0 bottom-2 text-center text-xs text-slate-300">Memuat…</p>
        <p x-show="failed" x-cloak class="absolute inset-x-3 top-1/2 -translate-y-1/2 rounded-lg bg-slate-950/90 p-3 text-center text-sm text-rose-300">Peta panas gagal dimuat. Coba muat ulang halaman.</p>
        <p x-show="loaded && !failed && count === 0" x-cloak class="absolute inset-x-3 top-1/2 -translate-y-1/2 rounded-lg bg-slate-950/90 p-3 text-center text-sm text-slate-300">Belum ada data untuk pilihan ini. Peta terisi dari game Summoner's Rift yang timeline-nya sudah tersimpan.</p>
    </div>

    {{-- What the map says: the busiest parts and one or two sentences --}}
    <div x-show="zones.length > 0" x-cloak class="mx-auto mt-3 max-w-md rounded-xl border border-slate-800 bg-slate-900/50 p-3">
        <template x-for="line in insights" :key="line">
            <p class="mb-2 text-sm text-slate-200" x-text="line"></p>
        </template>
        <ul class="space-y-1" aria-label="Bagian peta yang paling sering">
            <template x-for="zone in zones.slice(0, 4)" :key="zone.zone">
                <li class="flex items-center gap-2 text-xs">
                    <span class="w-24 shrink-0 text-slate-300" x-text="zone.label"></span>
                    <span class="h-2 flex-1 overflow-hidden rounded-full bg-slate-800"><i class="block h-full rounded-full bg-amber-400" :style="`width: ${zone.percent}%`"></i></span>
                    <span class="w-9 text-right tabular-nums text-slate-400" x-text="zone.percent + '%'"></span>
                </li>
            </template>
        </ul>
    </div>
</section>