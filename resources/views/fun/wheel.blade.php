@extends('layouts.app')

@section('title', 'Roda hadiah · '.config('app.name'))
@section('description', 'Putar roda sekali sehari, hadiah koin langsung masuk ke dompet Poro Coin.')

@section('content')
    @php
        // The slices of the wheel: a pie slice each, starting at the top and going clockwise.
        $size = 360 / max(count($config['prizes']), 1);
        $point = fn (float $deg) => number_format(100 * cos(deg2rad($deg - 90)), 2, '.', '').' '.number_format(100 * sin(deg2rad($deg - 90)), 2, '.', '');
        $slices = [];

        foreach ($config['prizes'] as $i => $prize) {
            $slices[] = $prize + [
                'mid' => ($i + 0.5) * $size - 90,
                'path' => 'M0 0 L'.$point($i * $size).' A100 100 0 '.($size > 180 ? 1 : 0).' 1 '.$point(($i + 1) * $size).' Z',
            ];
        }

        $average = collect($config['prizes'])->sum(fn ($p) => $p['amount'] * $p['weight']) / max(collect($config['prizes'])->sum('weight'), 1);
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    @endphp

    <x-page-hero accent="#fbbf24" eyebrow="🎡 Roda hadiah" title="Roda hadiah" splash="Gangplank">
        <x-slot:lead>Putar sekali sehari. Hadiahnya langsung masuk dompet Poro Coin. Ganti hari pukul 00.00 WIB.</x-slot:lead>
    </x-page-hero>
    <div class="mt-3.5">@include('fun._tabs')</div>

    <div x-data="prizeWheel(@js($config + ['token' => csrf_token()]))" class="mt-4 grid items-start gap-4 lg:grid-cols-[1.1fr_1fr]">
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
            <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400">Roda hari ini</h2>

            <div class="relative mx-auto my-4 aspect-square w-full max-w-sm">
                <div class="absolute -top-3 left-1/2 z-10 -translate-x-1/2 text-3xl text-amber-400 drop-shadow" aria-hidden="true">▼</div>
                <div class="size-full rounded-full border-[6px] border-slate-800 shadow-[0_0_50px_-12px_#f472b6]"
                     :style="`transform: rotate(${angle}deg); transition: ${spinning ? 'transform 4.5s cubic-bezier(.12,.7,.1,1)' : 'none'}`">
                    <svg viewBox="-100 -100 200 200" class="size-full rounded-full" role="img" aria-label="Roda hadiah">
                        @foreach ($slices as $slice)
                            <path d="{{ $slice['path'] }}" fill="{{ $slice['color'] }}" stroke="#020617" stroke-width="0.6"></path>
                            {{-- A drawn coin instead of an emoji: not every system has the coin emoji. --}}
                            <g transform="rotate({{ $slice['mid'] }}) translate(90 0)">
                                <text text-anchor="end" dominant-baseline="middle" font-size="9" font-weight="800" fill="#fff">{{ $slice['amount'] }}</text>
                                <circle cx="{{ -(strlen((string) $slice['amount']) * 5.6 + 6) }}" cy="0" r="3.6" fill="#fbbf24" stroke="#b45309" stroke-width="0.8"></circle>
                            </g>
                        @endforeach
                    </svg>
                </div>
                <div class="absolute inset-[40%] grid place-items-center rounded-full border-4 border-amber-400 bg-slate-950 text-xl" aria-hidden="true">🎡</div>
            </div>

            <div class="text-center">
                @if (! $member)
                    <button type="button" disabled class="cursor-not-allowed rounded-xl border border-slate-700 bg-slate-950 px-6 py-2.5 text-base font-extrabold text-slate-500">🎡 Putar roda!</button>
                    <div class="mt-3 rounded-2xl border border-dashed border-slate-600 p-4">
                        <b class="block text-white">Masuk dulu untuk memutar</b>
                        <span class="text-sm text-slate-400">Hadiah masuk ke dompet Poro Coin, jadi butuh akun member.</span>
                        <div class="mt-3 flex justify-center gap-2">
                            <a href="{{ route('member.login') }}" class="rounded-lg border border-sky-500 bg-sky-900 px-4 py-1.5 text-sm font-bold text-sky-100">Masuk</a>
                            <a href="{{ route('member.register') }}" class="rounded-lg border border-pink-600 bg-pink-800 px-4 py-1.5 text-sm font-bold text-white">Daftar</a>
                        </div>
                    </div>
                @else
                    <button type="button" @click="spin()" :disabled="spinning || ! canSpin"
                            class="rounded-xl border px-6 py-2.5 text-base font-extrabold transition enabled:border-pink-500 enabled:bg-pink-800 enabled:text-white enabled:hover:bg-pink-700 disabled:cursor-not-allowed disabled:border-slate-700 disabled:bg-slate-950 disabled:text-slate-500"
                            x-text="canSpin || spinning ? '🎡 Putar roda!' : 'Sudah diputar hari ini'"></button>
                    <p x-show="canSpin && ! spinning" class="mt-1.5 text-xs text-slate-400">1 putaran gratis hari ini</p>
                    <p x-show="! canSpin && ! spinning" x-cloak class="mt-1.5 text-xs text-slate-400">Putaran berikutnya dalam <span x-text="remaining()"></span></p>
                    <p x-show="error" x-cloak role="alert" class="mt-2 text-sm text-rose-300" x-text="error"></p>

                    <div x-show="won && ! spinning" x-cloak aria-live="polite"
                         :class="won?.jackpot ? 'border-amber-300' : 'border-amber-500/70'"
                         class="mt-4 rounded-2xl border-2 bg-linear-to-br from-amber-950/60 to-slate-900 p-4">
                        <div class="text-5xl" x-text="won?.jackpot ? '🏆' : '🎉'"></div>
                        <b class="mt-1 block text-lg text-white" x-text="justWon ? (won?.jackpot ? 'JACKPOT! Kamu dapat ' : 'Kamu dapat ') + won.amount + ' koin!' : 'Hasil hari ini: ' + won?.amount + ' koin'"></b>
                        <p class="mt-1 text-sm text-slate-300" x-show="justWon">Sudah masuk ke dompetmu. Putar lagi besok.</p>
                        <a href="{{ route('member.wallet') }}" class="mt-3 inline-block rounded-lg border border-sky-500 bg-sky-900 px-4 py-1.5 text-sm font-bold text-sky-100">Lihat dompet</a>
                    </div>
                @endif
            </div>
        </section>

        <div class="space-y-3">
            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400">Hadiah dan peluangnya</h2>
                <div class="mt-2">
                    @foreach ($config['prizes'] as $prize)
                        <div class="flex items-center gap-2.5 border-t border-slate-800 py-1.5 first:border-t-0">
                            <i class="size-3.5 flex-none rounded" style="background:{{ $prize['color'] }}"></i>
                            <b class="flex-1 text-sm text-white">{{ $prize['amount'] }} koin @if ($prize['jackpot']) <span class="ml-1 rounded-full bg-amber-950 px-2 py-px text-[11px] font-extrabold text-amber-300">Jackpot</span> @endif</b>
                            <span class="text-xs text-slate-400">{{ rtrim(rtrim(number_format($prize['chance'], 1, ',', ''), '0'), ',') }}%</span>
                        </div>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-slate-500">Rata-rata hadiah sekitar {{ round($average) }} koin per putaran. Hasil ditentukan server, bukan di layar.</p>
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="text-[10px] font-extrabold uppercase tracking-widest text-pink-400">Hasil terakhir dari teman</h2>
                @forelse ($recent as $row)
                    <div class="flex items-center gap-2.5 border-t border-slate-800 py-2 first-of-type:border-t-0">
                        <x-member-avatar :member="$row->member" size="size-8 rounded-full text-xs" />
                        <div class="min-w-0 flex-1">
                            <b class="block truncate text-sm text-white">{{ $row->member->display_name }}</b>
                            <small class="text-xs text-slate-500">{{ $row->created_at->copy()->setTimezone($tz)->diffForHumans() }}</small>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold {{ $row->amount >= config('prize_wheel.jackpot') ? 'bg-amber-900 text-amber-200' : 'bg-amber-950 text-amber-300' }}">+{{ $row->amount }}@if ($row->amount >= config('prize_wheel.jackpot')) · Jackpot @endif</span>
                    </div>
                @empty
                    <p class="mt-2 text-sm text-slate-500">Belum ada yang memutar. Jadilah yang pertama.</p>
                @endforelse
            </section>
        </div>
    </div>

    <script>
        function prizeWheel(config) {
            const size = 360 / config.prizes.length;
            const stopAt = (index) => 360 - (index + 0.5) * size;

            return {
                ...config,
                angle: config.won ? stopAt(config.won.index) : 0,
                spinning: false, justWon: false, error: '', left: config.seconds,
                init() {
                    setInterval(() => { if (this.left > 0) this.left--; }, 1000);
                },
                remaining() {
                    const hours = Math.floor(this.left / 3600), minutes = Math.floor((this.left % 3600) / 60);

                    return hours > 0 ? `${hours} jam ${minutes} menit` : `${Math.max(minutes, 1)} menit`;
                },
                async spin() {
                    if (this.spinning || !this.canSpin) return;
                    this.error = '';
                    let data;

                    try {
                        const response = await fetch(this.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': this.token, Accept: 'application/json' }, credentials: 'same-origin' });
                        data = await response.json();

                        if (!response.ok) {
                            this.error = data.message || 'Gagal memutar roda. Coba lagi.';
                            if (response.status === 422) this.canSpin = false;
                            return;
                        }
                    } catch (e) {
                        this.error = 'Gagal menghubungi server. Coba lagi.';
                        return;
                    }

                    // The server already chose the prize: a few full turns, then stop with that slice under the pin.
                    const target = (stopAt(data.prize.index) % 360 + 360) % 360;
                    this.angle = this.angle - (this.angle % 360) + 360 * 5 + target;
                    this.spinning = true;
                    this.canSpin = false;
                    this.left = data.seconds;

                    setTimeout(() => {
                        this.spinning = false;
                        this.won = data.prize;
                        this.justWon = true;
                    }, 4700);
                },
            };
        }
    </script>
@endsection
