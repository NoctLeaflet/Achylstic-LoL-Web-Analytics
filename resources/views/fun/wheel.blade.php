@extends('layouts.app')

@section('title', 'Roda hukuman · '.config('app.name'))
@section('description', 'Pilih korbannya, putar rodanya, dan hukuman lucunya wajib dijalankan.')

@section('content')
    @php
        // The slices of the wheel: a pie slice each, starting at the top and going clockwise.
        $colors = ['#9d174d', '#0c4a6e', '#065f46', '#7c2d12', '#4c1d95', '#134e4a', '#831843', '#1e3a8a'];
        $size = 360 / max(count($config['punishments']), 1);
        $point = fn (float $deg) => number_format(100 * cos(deg2rad($deg - 90)), 2, '.', '').' '.number_format(100 * sin(deg2rad($deg - 90)), 2, '.', '');
        $slices = [];

        foreach ($config['punishments'] as $i => $punishment) {
            $slices[] = $punishment + [
                'color' => $colors[$i % count($colors)],
                'mid' => ($i + 0.5) * $size - 90,
                'path' => 'M0 0 L'.$point($i * $size).' A100 100 0 '.($size > 180 ? 1 : 0).' 1 '.$point(($i + 1) * $size).' Z',
            ];
        }
    @endphp

    @include('fun._tabs')

    <h1 class="text-2xl font-semibold tracking-tight text-white">🎡 Roda hukuman dan nasib</h1>
    <p class="mt-1 text-sm text-slate-400">Pilih korbannya, putar rodanya, dan hukumannya wajib dijalankan. Kalah beruntun tidak lagi sekadar sedih.</p>

    @if ($config['players'] === [])
        <p class="mt-5 rounded-xl border border-slate-800 bg-slate-900 p-4 text-sm text-slate-300">Belum ada teman yang terdaftar.</p>
    @else
        <div x-data="wheel(@js($config))" class="mt-4 grid items-start gap-4 lg:grid-cols-[1.1fr_1fr]">
            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400">Roda hukuman</h2>

                <div class="relative mx-auto my-3 aspect-square w-full max-w-sm">
                    <div class="absolute -top-3 left-1/2 z-10 -translate-x-1/2 text-3xl text-amber-400 drop-shadow" aria-hidden="true">▼</div>
                    <div class="size-full rounded-full border-[6px] border-slate-800 shadow-[0_0_50px_-12px_#f472b6]"
                         :style="`transform: rotate(${angle}deg); transition: ${spinning ? 'transform 4s cubic-bezier(.12,.7,.1,1)' : 'none'}`">
                        <svg viewBox="-100 -100 200 200" class="size-full rounded-full" role="img" aria-label="Roda hukuman">
                            @foreach ($slices as $slice)
                                <path d="{{ $slice['path'] }}" fill="{{ $slice['color'] }}" stroke="#020617" stroke-width="0.6"></path>
                                <text transform="rotate({{ $slice['mid'] }}) translate(88 0)" text-anchor="end" dominant-baseline="middle" font-size="7.5" font-weight="700" fill="#fff">{{ $slice['icon'] }} {{ $slice['title'] }}</text>
                            @endforeach
                        </svg>
                    </div>
                    <div class="absolute inset-[40%] grid place-items-center rounded-full border-4 border-amber-400 bg-slate-950 text-xl" aria-hidden="true">🎡</div>
                </div>

                <div class="text-center">
                    <button type="button" @click="spin()" :disabled="spinning" class="rounded-xl border border-pink-500 bg-pink-800 px-6 py-2.5 text-base font-extrabold text-white disabled:opacity-60">🎡 Putar roda!</button>
                </div>

                <div class="mt-4 rounded-2xl border-2 border-amber-400 bg-linear-to-br from-amber-950/60 to-slate-900 p-4 text-center" x-show="result" x-cloak aria-live="polite">
                    <div class="text-5xl" x-text="result?.icon"></div>
                    <b class="mt-1 block text-lg text-white" x-text="result ? victimName() + ' harus: ' + result.title.toLowerCase() : ''"></b>
                    <p class="mt-1 text-sm text-slate-200" x-text="result?.text"></p>
                    <button type="button" @click="copy()" class="mt-3 rounded-lg border border-sky-500 bg-sky-900 px-4 py-2 text-sm font-bold text-sky-100"><span x-text="copied ? '✅ Link tersalin' : '🔗 Salin link hukuman'"></span></button>
                </div>
                <p x-show="! result" class="mt-3 text-center text-xs text-slate-500">Pilih korban di samping, lalu putar rodanya.</p>
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400">Siapa korbannya?</h2>
                <p class="mt-1 text-sm text-slate-400">Saran dari data kalian. Pilih salah satu, atau pilih siapa saja.</p>

                <template x-for="item in suggestions" :key="item.id">
                    <button type="button" @click="victim = item.id; result = null" :aria-pressed="victim === item.id"
                            :class="victim === item.id ? 'border-pink-400 bg-pink-950/50' : 'border-slate-800 bg-slate-950/60'"
                            class="mt-2 flex w-full items-center gap-3 rounded-xl border p-2.5 text-left">
                        <span class="grid size-9 flex-none place-items-center rounded-full border-2 border-amber-700 bg-slate-800 font-extrabold text-white" x-text="item.name.charAt(0).toUpperCase()"></span>
                        <span>
                            <b class="block text-sm text-white">
                                <span x-text="item.name"></span> <span class="font-bold text-rose-400" x-text="'· ' + item.reason"></span>
                            </b>
                            <small class="text-xs text-slate-400" x-text="item.detail"></small>
                        </span>
                    </button>
                </template>
                <p x-show="suggestions.length === 0" class="mt-2 text-sm text-slate-500">Belum ada saran: belum ada yang kalah beruntun atau cukup bermain minggu ini.</p>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    <template x-for="player in players" :key="player.id">
                        <button type="button" @click="victim = player.id; result = null" :aria-pressed="victim === player.id"
                                :class="victim === player.id ? 'border-pink-400 bg-pink-950 text-pink-200' : 'border-slate-800 bg-slate-950 text-slate-400'"
                                class="rounded-full border px-3 py-1 text-xs font-bold" x-text="player.name"></button>
                    </template>
                    <button type="button" @click="victim = players[Math.floor(Math.random() * players.length)].id; result = null" class="rounded-full border border-slate-800 bg-slate-950 px-3 py-1 text-xs font-bold text-slate-400">🎲 Acak siapa saja</button>
                </div>

                <p class="mt-3 text-xs text-slate-500">Hanya saran. Hukumannya bercanda dan tidak dicatat di mana pun.</p>
            </section>
        </div>

        <script>
            function wheel(config) {
                const size = 360 / config.punishments.length;

                return {
                    ...config,
                    victim: config.start ? config.start.victim : (config.suggestions[0]?.id ?? config.players[0].id),
                    result: config.start ? config.punishments[config.start.punishment] : null,
                    angle: 0, spinning: false, copied: false, chosen: config.start ? config.start.punishment : null,
                    init() {
                        // A shared result opens with the wheel already stopped on it.
                        if (this.chosen !== null) this.angle = 360 - (this.chosen + 0.5) * size;
                    },
                    victimName() { return (this.players.find(p => p.id === this.victim) || {}).name; },
                    spin() {
                        if (this.spinning) return;
                        this.result = null;
                        this.chosen = Math.floor(Math.random() * this.punishments.length);
                        const target = (360 - (this.chosen + 0.5) * size + 360) % 360;
                        // A few full turns, then stop with the chosen slice under the pin.
                        this.angle = this.angle - (this.angle % 360) + 360 * 5 + target;
                        this.spinning = true;
                        setTimeout(() => {
                            this.spinning = false;
                            this.result = this.punishments[this.chosen];
                            history.replaceState(null, '', this.link());
                        }, 4200);
                    },
                    link() { return `${this.url}?p=${this.chosen}&v=${this.victim}`; },
                    async copy() {
                        try { await navigator.clipboard.writeText(this.link()); this.copied = true; setTimeout(() => this.copied = false, 2000); } catch (e) { window.prompt('Salin link ini:', this.link()); }
                    },
                };
            }
        </script>
    @endif
@endsection
