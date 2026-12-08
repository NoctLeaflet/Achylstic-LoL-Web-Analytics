{{-- Button above the running games on the Live page, and the betting popup it opens. --}}
@php
    $member = auth('member')->user();
    $games = collect($betting['games']);
    $openGames = $games->where('open', true);
    $bettors = $openGames->sum(fn ($g) => $g['win_count'] + $g['lose_count']);
    $nf = fn (int $n) => number_format($n, 0, ',', '.');
    $x = fn (float $odds) => number_format($odds, 2, ',', '.').'x';
    // Opens again only right after a bet (or a refused one), never on the page's own reloads.
    $startOpen = $errors->has('stake') || session('bet_status');
    $startTab = 'pasang';
    $chip = 'rounded-full border border-slate-700 bg-slate-950 px-3 py-1 text-xs font-bold text-slate-300 hover:border-amber-400 hover:text-amber-300';
@endphp

@if (! $member)
    <a href="{{ route('member.login') }}" class="mt-3.5 flex items-center gap-3 rounded-2xl border border-amber-700/60 bg-gradient-to-r from-amber-900/70 to-amber-950/70 px-4 py-3 text-white transition hover:border-amber-500">
        <span class="text-2xl" aria-hidden="true">🎰</span>
        <span class="min-w-0 flex-1"><b class="block">Taruhan teman</b><span class="text-xs text-amber-100/70">Masuk dengan akun member untuk bertaruh Poro Coin</span></span>
        <span class="rounded-full bg-black/25 px-3 py-1 text-xs font-bold">Masuk untuk bertaruh</span>
    </a>
@else
    <div x-data="{ open: {{ $startOpen ? 'true' : 'false' }}, tab: '{{ $startTab }}' }"
         x-effect="document.documentElement.dataset.betOpen = open ? '1' : ''"
         @keydown.escape.window="open = false">

        <button type="button" @click="open = true; if ({{ $games->isEmpty() && $betting['mine']->isEmpty() ? 'true' : 'false' }}) tab = 'cara'"
                @class([
                    'mt-3.5 flex w-full items-center gap-3 rounded-2xl border px-4 py-3 text-left text-white transition',
                    'border-amber-600 bg-gradient-to-r from-amber-800 to-amber-950 hover:border-amber-400' => $openGames->isNotEmpty(),
                    'border-slate-700 bg-slate-900 text-slate-400' => $openGames->isEmpty(),
                ])>
            <span class="text-2xl" aria-hidden="true">🎰</span>
            <span class="min-w-0 flex-1">
                <b class="block">Taruhan teman</b>
                <span class="text-xs {{ $openGames->isNotEmpty() ? 'text-amber-100/80' : 'text-slate-500' }}">
                    @if ($openGames->isNotEmpty())
                        {{ $openGames->count() }} game dibuka · ditutup {{ \App\Support\Format::duration($openGames->min('closes_in')) }} lagi · {{ $bettors }} penebak
                    @elseif ($games->isNotEmpty())
                        Taruhan sudah ditutup. Lihat taruhanmu.
                    @else
                        Belum ada game untuk ditebak. Lihat cara mainnya.
                    @endif
                </span>
            </span>
            <span class="rounded-full bg-black/25 px-3 py-1 text-xs font-bold">Buka</span>
        </button>

        <div x-show="open" x-cloak x-transition.opacity.duration.150ms
             class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="open = false">
            <div class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Taruhan teman">
                <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
                    <h2 class="flex-1 text-lg font-bold text-white">🎰 Taruhan teman</h2>
                    <span class="flex items-center gap-1.5 text-sm font-extrabold text-amber-300"><x-poro-coin /> {{ $nf($member->coins) }}</span>
                    <button type="button" @click="open = false" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
                </div>

                <div class="flex flex-wrap gap-1 px-4 pt-3" role="tablist">
                    @foreach (['pasang' => 'Pasang', 'saya' => 'Taruhanku ('.$betting['mine']->count().')', 'peringkat' => 'Peringkat', 'cara' => 'Cara main'] as $key => $label)
                        <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                                class="rounded-lg px-3 py-1.5 text-xs font-bold text-slate-400 hover:text-white aria-selected:bg-sky-900 aria-selected:text-sky-200">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="overflow-y-auto px-4 pb-5 pt-3">
                    @if (session('bet_status'))
                        <p role="status" class="mb-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-200">{{ session('bet_status') }}</p>
                    @endif
                    @error('stake')
                        <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">{{ $message }}</p>
                    @enderror

                    {{-- Place a bet --}}
                    <div x-show="tab === 'pasang'" class="space-y-3">
                        @forelse ($betting['games'] as $game)
                            @php
                                // One card per match: several friends in the same game share it.
                                $mine = $game['mine'];
                                $names = fn (array $lives) => collect($lives)->map(fn ($l) => $l->player->name)->join(', ', ' & ');
                                $allyNames = $names($game['allies']);
                                $rivalNames = $names($game['rivals']);
                                $versus = $game['rivals'] !== [];
                                $winLabel = $versus ? $allyNames.' MENANG' : 'MENANG';
                                $loseLabel = $versus ? $rivalNames.' MENANG' : 'KALAH';
                                $pickText = fn (string $side) => $side === 'win' ? $allyNames.' menang' : ($versus ? $rivalNames.' menang' : $allyNames.' kalah');
                            @endphp
                            <section class="rounded-2xl border border-slate-800 bg-slate-950/60 p-3.5"
                                     x-data="{ stake: {{ min(100, max($betting['min'], $member->coins)) }}, balance: {{ $member->coins }}, odds: { win: {{ (int) round($game['odds_win'] * 100) }}, lose: {{ (int) round($game['odds_lose'] * 100) }} }, left: {{ $game['open'] ? $game['closes_in'] : 0 }},
                                        fmt(n) { return Number(n).toLocaleString('id-ID') },
                                        pays(side) { return Math.floor((Number(this.stake) || 0) * this.odds[side] / 100) } }"
                                     x-init="setInterval(() => { if (left > 0) left-- }, 1000)">
                                <div class="flex items-center gap-3">
                                    <div class="flex shrink-0 -space-x-3">
                                        @foreach (array_merge($game['allies'], $game['rivals']) as $seat)
                                            <x-profile-icon :player="$seat->player" size="size-11" />
                                        @endforeach
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="flex flex-wrap items-center gap-x-2 font-bold text-white">
                                            @foreach (array_merge($game['allies'], $game['rivals']) as $seat)
                                                @if (! $loop->first)
                                                    <span class="text-slate-500">{{ $versus && $loop->index === count($game['allies']) ? 'vs' : '&' }}</span>
                                                @endif
                                                <span>{{ $seat->player->name }}
                                                    @if ($seat->champion_id && isset($championNames[$seat->champion_id]))
                                                        <span class="text-xs font-medium text-slate-400">{{ $championNames[$seat->champion_id] }}</span>
                                                    @endif
                                                </span>
                                            @endforeach
                                        </p>
                                        <p class="text-xs text-rose-300">🔴 {{ $game['queue'] }} · {{ \App\Support\Format::duration($game['elapsed']) }}</p>
                                    </div>
                                    <div class="text-right text-[11px] text-slate-400">
                                        <span x-show="left > 0">Ditutup lagi</span><span x-show="left <= 0" x-cloak>Taruhan</span>
                                        <b class="block text-xl tabular-nums" :class="left > 0 ? 'text-amber-300' : 'text-slate-500'"
                                           x-text="left > 0 ? String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0') : 'DITUTUP'">{{ $game['open'] ? \App\Support\Format::duration($game['closes_in']) : 'DITUTUP' }}</b>
                                    </div>
                                </div>

                                <div class="mt-3 grid grid-cols-2 gap-2">
                                    <div class="rounded-xl border border-emerald-700/50 bg-slate-900 p-2.5">
                                        <p class="flex justify-between text-xs font-bold text-slate-300">✅ {{ $winLabel }}</p>
                                        <p class="text-xl font-black text-emerald-300">{{ $x($game['odds_win']) }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $game['win_count'] }} penebak · {{ $nf($game['win']) }} koin</p>
                                    </div>
                                    <div class="rounded-xl border border-rose-700/50 bg-slate-900 p-2.5">
                                        <p class="text-xs font-bold text-slate-300">{{ $versus ? '✅' : '❌' }} {{ $loseLabel }}</p>
                                        <p class="text-xl font-black text-rose-300">{{ $x($game['odds_lose']) }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $game['lose_count'] }} penebak · {{ $nf($game['lose']) }} koin</p>
                                    </div>
                                </div>
                                <p class="mt-2 text-[11.5px] text-slate-500">Odds = pengali taruhanmu, terkunci saat dipasang. <button type="button" @click="tab = 'cara'" class="font-bold text-sky-300 underline">Cara hitungnya</button></p>

                                @if ($mine)
                                    <p class="mt-3 rounded-xl border border-amber-700/50 bg-amber-950/40 px-3 py-2 text-sm text-amber-100">
                                        Taruhanmu: {{ $pickText($game['mine_side']) }} · <b>{{ $nf($mine->stake) }}</b> di {{ $x($mine->odds) }}. Jika benar kamu terima <b>{{ $nf(\App\Services\Betting\Bets::payout($mine->stake, $mine->odds)) }}</b>.
                                        Dibayar setelah game selesai.
                                    </p>
                                @elseif (! $game['open'])
                                    <p class="mt-3 rounded-xl border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-400">Waktu taruhan habis.</p>
                                @elseif ($member->coins < $betting['min'])
                                    <p class="mt-3 rounded-xl border border-amber-700/50 bg-amber-950/40 px-3 py-2 text-sm text-amber-100">
                                        Saldo kamu kurang dari {{ $betting['min'] }}. Klaim bonus harian atau dana darurat di <a href="{{ route('member.wallet') }}" class="font-bold underline">dompet</a> dulu.
                                    </p>
                                @else
                                    <form method="POST" action="{{ route('bets.store') }}" class="mt-3" x-show="left > 0">
                                        @csrf
                                        <input type="hidden" name="live_game" value="{{ $game['live']->id }}">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach ([100, 250, 500, 1000] as $amount)
                                                @if ($amount <= $member->coins)
                                                    <button type="button" class="{{ $chip }}" :class="stake == {{ $amount }} && 'border-amber-400 text-amber-300'" @click="stake = {{ $amount }}">{{ $nf($amount) }}</button>
                                                @endif
                                            @endforeach
                                            <button type="button" class="{{ $chip }}" @click="stake = balance">All-in {{ $nf($member->coins) }}</button>
                                        </div>
                                        <label class="mt-2 block text-xs font-bold text-slate-300">Besar taruhan
                                            <input type="number" name="stake" x-model.number="stake" min="{{ $betting['min'] }}" max="{{ $member->coins }}" step="1" inputmode="numeric" required
                                                   class="mt-1 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white focus:border-amber-400 focus:outline-none">
                                        </label>
                                        <p class="mt-2 text-[11.5px] text-slate-500">
                                            Jika benar kamu terima: {{ $winLabel }} <b class="text-emerald-300" x-text="fmt(pays('win'))"></b> · {{ $loseLabel }} <b class="text-rose-300" x-text="fmt(pays('lose'))"></b>. Jika salah, taruhanmu hilang.
                                        </p>
                                        <div class="mt-2 grid grid-cols-2 gap-2">
                                            <button type="submit" name="side" value="win" @disabled($game['no_win'])
                                                    @class(['rounded-xl border px-3 py-2.5 text-sm font-extrabold', 'border-emerald-600 bg-emerald-800 text-white hover:bg-emerald-700' => ! $game['no_win'], 'cursor-not-allowed border-slate-700 bg-slate-900 text-slate-500' => $game['no_win']])>
                                                Tebak {{ $winLabel }}
                                            </button>
                                            <button type="submit" name="side" value="lose" @disabled($game['no_lose'])
                                                    @class(['rounded-xl border px-3 py-2.5 text-sm font-extrabold', 'border-rose-600 bg-rose-900 text-white hover:bg-rose-800' => ! $game['no_lose'], 'cursor-not-allowed border-slate-700 bg-slate-900 text-slate-500' => $game['no_lose']])>
                                                {{ $game['no_lose'] ? 'Kalah tidak boleh' : 'Tebak '.$loseLabel }}
                                            </button>
                                        </div>
                                        @if ($game['no_lose'] || $game['no_win'])
                                            <p class="mt-1.5 text-[11.5px] text-slate-500">Kamu tidak boleh menebak kekalahan timmu sendiri.</p>
                                        @endif
                                    </form>
                                @endif

                                @if ($game['bettors'])
                                    <p class="mt-2.5 text-xs text-slate-400">Sudah menebak:
                                        @foreach ($game['bettors'] as $b)
                                            <b class="text-slate-200">{{ $b['name'] }}</b><x-member-title :item="$b['title'] ?? null" class="ml-0.5" /> {{ $versus ? '· '.$pickText($b['side']) : ($b['side'] === 'win' ? 'menang' : 'kalah') }} {{ $nf($b['stake']) }}{{ $loop->last ? '' : ' ·' }}
                                        @endforeach
                                    </p>
                                @endif
                            </section>
                        @empty
                            <p class="rounded-2xl border border-dashed border-slate-700 px-4 py-8 text-center text-sm text-slate-400">Belum ada teman yang bermain. Cek lagi nanti.</p>
                        @endforelse
                        <p class="text-[11.5px] leading-relaxed text-slate-500">
                            Taruhan dibuka sampai menit ke-{{ config('betting.window_minutes') }} game. Lawanmu selalu sistem; menang dibayar taruhan x odds. Minimal {{ $betting['min'] }}, tanpa batas atas selain saldomu. Tidak bisa dibatalkan, satu taruhan per game. Game remake atau yang tidak tercatat dalam {{ config('betting.refund_after_hours') }} jam dikembalikan.
                        </p>
                    </div>

                    <div x-show="tab === 'cara'" x-cloak>
                        @include('partials.betting-guide')
                    </div>

                    {{-- My bets --}}
                    <div x-show="tab === 'saya'" x-cloak>
                        @forelse ($betting['mine'] as $bet)
                            @php
                                $running = $bet->status !== 'settled';
                                [$tag, $tagClass] = match (true) {
                                    $running => ['berjalan', 'bg-amber-950 text-amber-300'],
                                    $bet->outcome === 'won' => ['menang', 'bg-emerald-950 text-emerald-300'],
                                    $bet->outcome === 'lost' => ['kalah', 'bg-rose-950 text-rose-300'],
                                    default => ['dikembalikan', 'bg-slate-800 text-slate-300'],
                                };
                            @endphp
                            <div class="flex flex-wrap items-center gap-x-3 border-t border-slate-800 py-2.5 first:border-t-0">
                                <div class="min-w-36 flex-1">
                                    <p class="font-semibold text-white">{{ $bet->player->name }} {{ $bet->side === 'win' ? 'menang' : 'kalah' }} <span class="rounded-full px-2 py-px text-[11px] font-extrabold {{ $tagClass }}">{{ $tag }}</span></p>
                                    <p class="text-xs text-slate-400">
                                        {{ $bet->created_at->copy()->setTimezone(\App\Services\Fun\DailyGuess::TIMEZONE)->translatedFormat('j M H.i') }} · taruhan {{ $nf($bet->stake) }} di {{ $x($bet->odds) }}
                                    </p>
                                </div>
                                @if ($running)
                                    <span class="font-extrabold text-slate-300">{{ $nf($bet->matched ?? $bet->stake) }}</span>
                                @elseif ($bet->outcome === 'won')
                                    <span class="font-extrabold text-emerald-400">+{{ $nf($bet->payout - $bet->matched) }}</span>
                                @elseif ($bet->outcome === 'lost')
                                    <span class="font-extrabold text-rose-400">−{{ $nf($bet->matched) }}</span>
                                @else
                                    <span class="font-extrabold text-slate-400">±0</span>
                                @endif
                            </div>
                        @empty
                            <p class="rounded-2xl border border-dashed border-slate-700 px-4 py-8 text-center text-sm text-slate-400">Kamu belum pernah bertaruh.</p>
                        @endforelse
                        <p class="mt-3 text-[11.5px] text-slate-500">Hasil dibayar otomatis beberapa menit setelah match tersimpan. Semua tercatat di riwayat dompet.</p>
                    </div>

                    {{-- Weekly ranking --}}
                    <div x-show="tab === 'peringkat'" x-cloak>
                        <h3 class="text-sm font-bold text-white">🏆 Untung terbesar minggu ini</h3>
                        @forelse ($betting['ranking'] as $row)
                            <div @class(['flex items-center gap-3 border-t border-slate-800 py-2 first-of-type:border-t-0', 'text-amber-200' => $row['me']])>
                                <b class="w-6 text-amber-300">{{ $loop->iteration }}</b>
                                <span class="flex-1">{{ $row['name'] }}{{ $row['me'] ? ' (kamu)' : '' }}</span>
                                <span @class(['font-extrabold', 'text-emerald-400' => $row['net'] > 0, 'text-rose-400' => $row['net'] < 0, 'text-slate-400' => $row['net'] === 0])>{{ $row['net'] > 0 ? '+' : ($row['net'] < 0 ? '−' : '±') }}{{ $nf(abs($row['net'])) }}</span>
                            </div>
                        @empty
                            <p class="mt-2 rounded-2xl border border-dashed border-slate-700 px-4 py-8 text-center text-sm text-slate-400">Belum ada taruhan yang selesai minggu ini.</p>
                        @endforelse
                        <p class="mt-3 text-[11.5px] text-slate-500">Selisih taruhan yang sudah selesai sejak Senin (WIB).</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
