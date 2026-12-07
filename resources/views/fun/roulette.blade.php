@extends('layouts.app')

@section('title', 'Roulette tantangan · '.config('app.name'))
@section('description', 'Putar untuk mendapat champion, role, dan aturan aneh untuk game berikutnya. Kirim hasilnya ke teman lewat link.')

@section('content')
    <x-page-hero accent="#38bdf8" eyebrow="🎰 Roulette" :title="$shared ? 'Tantangan dari temanmu' : 'Roulette tantangan'" splash="TwistedFate">
        <x-slot:lead>{{ $shared ? 'Seseorang mengirim tantangan ini. Mau coba juga?' : 'Putar untuk mendapat champion, role, dan aturan aneh untuk game berikutnya. Mau main bareng? Kirim link hasilnya ke teman.' }}</x-slot:lead>
    </x-page-hero>
    <div class="mt-3.5">@include('fun._tabs')</div>

    @if (! $ready)
        <p class="mt-5 rounded-xl border border-amber-900 bg-amber-950/40 p-4 text-sm text-amber-200">Daftar champion belum bisa diambil dari Data Dragon. Coba lagi beberapa menit lagi.</p>
    @else
        <div x-data="roulette(@js($config))">
            <div class="mt-3 flex flex-wrap gap-1.5">
                <template x-for="(info, key) in levels" :key="key">
                    <button type="button" @click="setLevel(key)" :aria-pressed="level === key"
                            :class="level === key ? 'border-pink-400 bg-pink-950 text-pink-200' : 'border-slate-800 bg-slate-900 text-slate-400'"
                            class="rounded-full border px-3.5 py-1.5 text-xs font-bold">
                        <span x-text="info.icon + ' ' + info.label + ' (' + info.rules + ' aturan)'"></span>
                    </button>
                </template>
            </div>

            <div class="mt-3 grid gap-3 lg:grid-cols-[1.1fr_1fr_1.3fr]">
                {{-- Champion --}}
                <section :class="locks.champion ? 'border-amber-400' : 'border-slate-800'" class="relative min-h-44 rounded-2xl border bg-slate-900 p-4">
                    <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400">Champion</h2>
                    <button type="button" @click="locks.champion = ! locks.champion" :aria-pressed="locks.champion" :aria-label="locks.champion ? 'Buka kunci champion' : 'Kunci champion'" class="absolute right-3 top-2.5 text-base" x-text="locks.champion ? '🔒' : '🔓'"></button>
                    <div class="mt-2 flex flex-col items-center text-center">
                        <img :src="champion.icon" :alt="champion.name" :class="spinning && ! locks.champion ? 'scale-95 opacity-70' : ''" class="size-24 rounded-2xl border-[3px] border-pink-400 shadow-[0_0_36px_-8px_#f472b6] transition">
                        <b class="mt-2 text-xl text-white" x-text="champion.name"></b>
                        <span class="text-xs capitalize text-slate-400" x-text="champion.title"></span>
                    </div>
                </section>

                {{-- Role --}}
                <section :class="locks.role ? 'border-amber-400' : 'border-slate-800'" class="relative min-h-44 rounded-2xl border bg-slate-900 p-4">
                    <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400">Role</h2>
                    <button type="button" @click="locks.role = ! locks.role" :aria-pressed="locks.role" :aria-label="locks.role ? 'Buka kunci role' : 'Kunci role'" class="absolute right-3 top-2.5 text-base" x-text="locks.role ? '🔒' : '🔓'"></button>
                    <div class="grid h-32 place-items-center text-center">
                        <div>
                            <span class="block text-5xl" x-text="roles[role].icon"></span>
                            <b class="text-2xl text-white" x-text="roles[role].label"></b>
                        </div>
                    </div>
                </section>

                {{-- Rules --}}
                <section :class="locks.rules ? 'border-amber-400' : 'border-slate-800'" class="relative min-h-44 rounded-2xl border bg-slate-900 p-4">
                    <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400" x-text="'Aturan ' + levels[level].label.toLowerCase()"></h2>
                    <button type="button" @click="locks.rules = ! locks.rules" :aria-pressed="locks.rules" :aria-label="locks.rules ? 'Buka kunci aturan' : 'Kunci aturan'" class="absolute right-3 top-2.5 text-base" x-text="locks.rules ? '🔒' : '🔓'"></button>
                    <ul class="mt-2 space-y-1.5">
                        <template x-for="number in picked" :key="number">
                            <li class="rounded-lg border border-pink-900 bg-pink-950/40 px-3 py-2 text-sm text-pink-100">
                                <span class="mr-1.5" x-text="rules[number][0]"></span><span x-text="rules[number][1]"></span>
                            </li>
                        </template>
                    </ul>
                </section>
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                <button type="button" @click="spin(true)" :disabled="spinning" class="rounded-xl border border-pink-500 bg-pink-800 px-5 py-2.5 text-base font-extrabold text-white disabled:opacity-60">🎰 Putar semua</button>
                <button type="button" @click="spin(false)" :disabled="spinning" class="rounded-lg border border-sky-500 bg-sky-900 px-4 py-2 text-sm font-bold text-sky-100 disabled:opacity-60">🔁 Putar yang tidak dikunci</button>
                <button type="button" @click="copy()" class="rounded-lg border border-sky-500 bg-sky-900 px-4 py-2 text-sm font-bold text-sky-100"><span x-text="copied ? '✅ Link tersalin' : '🔗 Salin link tantangan'"></span></button>
            </div>
            <div class="mt-3 break-all rounded-lg border border-dashed border-slate-700 px-3 py-2 text-xs text-slate-400" x-text="link()"></div>

            <div class="mt-4 grid items-start gap-3 sm:grid-cols-2">
                <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                    <h2 class="text-sm font-semibold text-white">Cara mainnya</h2>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm text-slate-300">
                        <li>Kunci 🔒 bagian yang kamu suka, putar sisanya.</li>
                        <li>Tidak ada pemenang resmi: yang penting ketawa.</li>
                        <li>Link menyimpan hasilnya, jadi satu tim bisa dapat tantangan yang sama.</li>
                    </ul>
                </section>
                <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                    <h2 class="text-sm font-semibold text-white">Putaran terakhirmu <span class="text-xs font-normal text-slate-500">(tersimpan di browser ini)</span></h2>
                    <p x-show="history.length === 0" class="mt-1.5 text-sm text-slate-500">Belum ada putaran.</p>
                    <template x-for="(item, index) in history" :key="index">
                        <a :href="link(item)" class="mt-1.5 flex items-center gap-2 rounded-xl border border-slate-800 bg-slate-950/60 p-1.5 text-sm text-slate-300">
                            <img :src="byId(item.c).icon" alt="" class="size-8 rounded-lg">
                            <span><b class="text-white" x-text="byId(item.c).name"></b> · <span x-text="roles[item.r].label"></span> · <span x-text="item.a.map(n => rules[n][1]).join(' / ')"></span></span>
                        </a>
                    </template>
                </section>
            </div>

            @if ($shared)
                <noscript><p class="mt-3 text-sm text-slate-400">Aktifkan JavaScript untuk memutar tantanganmu sendiri.</p></noscript>
            @endif
        </div>

        <script>
            function roulette(config) {
                return {
                    ...config,
                    champion: config.champions.find(c => c.id === Number(config.start.champion)) || config.champions[0], role: config.start.role, picked: config.start.rules, level: config.start.level,
                    locks: { champion: false, role: false, rules: false },
                    spinning: false, copied: false, history: [],
                    init() {
                        try { this.history = JSON.parse(localStorage.getItem('roulette.history') || '[]'); } catch (e) { this.history = []; }
                        // A shared link keeps the challenge of the friend; a fresh page remembers its own first roll.
                        @if (! $shared) this.remember(); @endif
                    },
                    byId(id) { return this.champions.find(c => c.id === Number(id)) || this.champions[0]; },
                    roll(keys, count) {
                        const pool = keys.slice(); const out = [];
                        while (out.length < count && pool.length) out.push(pool.splice(Math.floor(Math.random() * pool.length), 1)[0]);
                        return out;
                    },
                    pick(all) {
                        if (all || ! this.locks.champion) this.champion = this.champions[Math.floor(Math.random() * this.champions.length)];
                        if (all || ! this.locks.role) this.role = Object.keys(this.roles)[Math.floor(Math.random() * Object.keys(this.roles).length)];
                        if (all || ! this.locks.rules) this.picked = this.roll(this.rules.map((r, i) => i), this.levels[this.level].rules);
                    },
                    spin(all) {
                        if (this.spinning) return;
                        if (all) this.locks = { champion: false, role: false, rules: false };
                        this.spinning = true;
                        let ticks = 0;
                        const timer = setInterval(() => {
                            this.pick(false);
                            if (++ticks >= 12) { clearInterval(timer); this.spinning = false; this.remember(); }
                        }, 90);
                    },
                    setLevel(key) {
                        this.level = key;
                        const count = this.levels[key].rules;
                        if (this.picked.length > count) this.picked = this.picked.slice(0, count);
                        else if (this.picked.length < count) this.picked = [...this.picked, ...this.roll(this.rules.map((r, i) => i).filter(i => ! this.picked.includes(i)), count - this.picked.length)];
                        this.remember(false);
                    },
                    state() { return { c: this.champion.id, r: this.role, a: this.picked, l: this.level }; },
                    link(item) { const s = item || this.state(); return `${this.url}?c=${s.c}&r=${s.r}&a=${s.a.join(',')}&l=${s.l || this.level}`; },
                    remember(save = true) {
                        history.replaceState(null, '', this.link());
                        if (! save) return;
                        this.history = [this.state(), ...this.history.filter(h => this.link(h) !== this.link())].slice(0, 5);
                        localStorage.setItem('roulette.history', JSON.stringify(this.history));
                    },
                    async copy() {
                        try { await navigator.clipboard.writeText(this.link()); this.copied = true; setTimeout(() => this.copied = false, 2000); } catch (e) { window.prompt('Salin link ini:', this.link()); }
                    },
                };
            }
        </script>
    @endif
@endsection
