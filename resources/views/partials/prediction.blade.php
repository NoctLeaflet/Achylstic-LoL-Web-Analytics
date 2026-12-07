{{-- Button and popup of the weekly prediction (who is the climber of the week). Data comes from a view composer. --}}
@php
    $member = auth('member')->user();
    $p = $prediction;
    $nf = fn (int $n) => number_format($n, 0, ',', '.');
    $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    $startOpen = $errors->has('prediction') || session('prediction_status');
    $mineId = $p['mine']?->player_id;
    $last = $p['last'];
@endphp

<div x-data="{ open: {{ $startOpen ? 'true' : 'false' }}, tab: '{{ $p['open'] ? 'tebak' : 'sebaran' }}' }" @keydown.escape.window="open = false">
    <button type="button" @click="open = true"
            class="flex w-full items-center gap-3 rounded-2xl border border-violet-700/70 bg-gradient-to-r from-violet-900/70 to-slate-900 px-4 py-3 text-left text-white transition hover:border-violet-400">
        <span class="text-2xl" aria-hidden="true">🔮</span>
        <span class="min-w-0 flex-1">
            <b class="block">Prediksi mingguan</b>
            <span class="text-xs text-violet-100/80">
                @if ($p['open'] && $p['mine']) Tebakanmu: {{ $p['mine']->player->name }} · ditutup {{ \App\Support\Format::remaining($p['left']) }} lagi
                @elseif ($p['open']) Siapa climber minggu ini? Hadiah {{ $nf($p['reward']) }} koin · ditutup {{ \App\Support\Format::remaining($p['left']) }} lagi
                @else Tebakan minggu ini sudah ditutup. Hasil keluar Senin pagi. @endif
            </span>
        </span>
        <span class="rounded-full bg-violet-600 px-3 py-1 text-xs font-bold">Buka</span>
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="open = false">
        <div class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Prediksi mingguan">
            <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
                <h2 class="flex-1 text-lg font-bold text-white">🔮 Prediksi mingguan</h2>
                <button type="button" @click="open = false" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
            </div>

            <div class="flex gap-1 px-4 pt-3" role="tablist">
                @foreach (['tebak' => 'Tebak', 'sebaran' => 'Sebaran', 'hasil' => 'Hasil & papan'] as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold text-slate-400 hover:text-white aria-selected:bg-sky-900 aria-selected:text-sky-200">{{ $label }}</button>
                @endforeach
            </div>

            <div class="overflow-y-auto px-4 pb-5 pt-3 text-sm">
                @if (session('prediction_status'))
                    <p role="status" class="mb-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-emerald-200">{{ session('prediction_status') }}</p>
                @endif
                @error('prediction')
                    <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-rose-200">{{ $message }}</p>
                @enderror

                {{-- Tab: guess --}}
                <div x-show="tab === 'tebak'">
                    <div class="flex flex-wrap justify-between gap-1 text-xs text-slate-400">
                        <span><b class="text-slate-200">Minggu {{ $p['week']->translatedFormat('j') }} – {{ $p['ends']->translatedFormat('j M') }}</b> · hadiah <b class="text-amber-300">{{ $nf($p['reward']) }} koin</b></span>
                        <span>@if ($p['open']) ditutup {{ $p['closes']->translatedFormat('l H.i') }} · sisa {{ \App\Support\Format::remaining($p['left']) }} @else ditutup @endif</span>
                    </div>
                    <p class="mt-1.5 text-xs text-slate-400">Siapa climber of the week (LP naik terbanyak di Solo/Duo)? Gratis, boleh ganti pilihan sampai ditutup.</p>

                    @if (! $member)
                        <a href="{{ route('member.login') }}" class="mt-3 block rounded-xl border border-violet-700 bg-violet-950/60 px-4 py-3 text-center font-bold text-violet-100 hover:border-violet-400">Masuk dengan akun member untuk menebak</a>
                    @elseif (! $p['open'])
                        <p class="mt-3 rounded-xl border border-dashed border-slate-700 px-4 py-4 text-center text-slate-400">Tebakan minggu ini sudah ditutup. Lihat tab Sebaran.</p>
                    @else
                        <form method="POST" action="{{ route('predictions.store') }}" x-data="{ pick: {{ $mineId ?? 'null' }} }">
                            @csrf
                            <input type="hidden" name="player" :value="pick">
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                @foreach ($p['options'] as $option)
                                    <button type="button" @click="pick = {{ $option['player']->id }}"
                                            :class="pick === {{ $option['player']->id }} ? 'border-amber-600 bg-amber-950/30' : 'border-slate-800 bg-slate-950/60 hover:border-slate-600'"
                                            class="flex items-center gap-2.5 rounded-xl border px-3 py-2 text-left">
                                        <x-profile-icon :player="$option['player']" size="size-9" />
                                        <span class="min-w-0 flex-1">
                                            <b class="block truncate text-white">{{ $option['player']->name }}
                                                @if ($mineId === $option['player']->id) <span class="ml-1 rounded-full bg-amber-950 px-1.5 text-[10px] font-extrabold text-amber-300">pilihanmu</span> @endif
                                            </b>
                                            <small class="block text-[11.5px] text-slate-500">{{ $option['rank'] ?? 'belum ada rank' }}@if ($option['gain'] !== null) · {{ $option['gain'] >= 0 ? '+' : '−' }}{{ abs($option['gain']) }} LP @endif</small>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                            <button type="submit" :disabled="pick === null" class="mt-3 w-full rounded-xl border border-amber-600 bg-amber-800 px-4 py-2.5 font-extrabold text-white hover:bg-amber-700 disabled:cursor-not-allowed disabled:border-slate-700 disabled:bg-slate-950 disabled:text-slate-500">Simpan tebakan</button>
                            <p class="mt-2 text-[11.5px] text-slate-500">Boleh memilih dirimu sendiri. Seri: semua yang seri menang. Tebakan berani (pemenang dipilih kurang dari {{ $p['bold'] }}% penebak): hadiah +{{ $nf($p['bonus']) }}.</p>
                        </form>
                    @endif
                </div>

                {{-- Tab: spread of the guesses --}}
                <div x-show="tab === 'sebaran'" x-cloak>
                    @if ($p['open'])
                        <p class="rounded-xl border border-dashed border-slate-700 px-4 py-6 text-center text-slate-400">Sebaran tebakan baru terlihat setelah tebakan ditutup ({{ $p['closes']->translatedFormat('l H.i') }}), supaya tidak ada yang ikut-ikutan. Sejauh ini {{ $p['total'] }} penebak.</p>
                    @elseif ($p['spread'] === [])
                        <p class="rounded-xl border border-dashed border-slate-700 px-4 py-6 text-center text-slate-400">Minggu ini belum ada yang menebak.</p>
                    @else
                        <p class="text-xs text-slate-400">Sebaran {{ $p['total'] }} penebak minggu ini. Hasil keluar Senin pagi.</p>
                        @foreach ($p['spread'] as $row)
                            <div class="mt-2.5">
                                <div class="flex justify-between text-sm"><span class="text-white">{{ $row['player']->name }} @if ($mineId === $row['player']->id) <span class="ml-1 rounded-full bg-amber-950 px-1.5 text-[10px] font-extrabold text-amber-300">pilihanmu</span> @endif</span><b class="text-slate-300">{{ $row['count'] }}</b></div>
                                <div class="mt-1 h-2 overflow-hidden rounded-full bg-slate-800"><i class="block h-full bg-sky-400" style="width: {{ round($row['count'] / max($p['total'], 1) * 100) }}%"></i></div>
                            </div>
                        @endforeach
                    @endif
                </div>

                {{-- Tab: last result and the board --}}
                <div x-show="tab === 'hasil'" x-cloak>
                    @if ($last)
                        <div class="rounded-xl border border-emerald-700/50 bg-gradient-to-br from-emerald-950/60 to-slate-900 px-3.5 py-3">
                            <b class="text-white">Minggu {{ $last['start']->translatedFormat('j M') }} – {{ $last['start']->addDays(6)->translatedFormat('j M') }}:
                                @if ($last['winners']->isEmpty()) tidak ada yang naik LP @else {{ $last['winners']->pluck('name')->join(' dan ') }} naik +{{ $last['week']->gain }} LP @endif</b>
                            <p class="mt-0.5 text-xs text-slate-300">
                                @if ($last['guess'] === null) Kamu tidak menebak minggu itu.
                                @elseif ($last['guess']->correct) Tebakanmu benar <span class="ml-1 rounded-full bg-emerald-950 px-2 py-px text-[11px] font-extrabold text-emerald-300">+{{ $nf($last['guess']->reward) }} koin</span>
                                @else Tebakanmu ({{ $last['chosen']?->name }}) belum tepat. @endif
                            </p>
                        </div>
                    @else
                        <p class="rounded-xl border border-dashed border-slate-700 px-4 py-4 text-center text-slate-400">Belum ada minggu yang selesai.</p>
                    @endif

                    <h3 class="mb-0.5 mt-4 text-sm font-bold text-white">Papan penebak</h3>
                    @forelse ($p['board'] as $row)
                        <div class="flex items-center gap-2.5 border-t border-slate-800 py-2 first-of-type:border-t-0">
                            <b class="w-5 text-slate-400">{{ $loop->iteration }}</b>
                            <div class="min-w-0 flex-1"><p class="truncate font-semibold text-white">{{ $row['member']->display_name }}<x-member-title :item="$row['member']->title_key" />@if ($row['badges'] > 0) <span class="ml-1 rounded-full bg-amber-950 px-1.5 py-px text-[10px] font-extrabold text-amber-300" title="Lencana pencapaian">🏅 {{ $row['badges'] }}</span>@endif</p><p class="text-xs text-slate-400">benar {{ $row['right'] }} dari {{ $row['weeks'] }} minggu</p></div>
                            @if ($row['streak'] >= 2) <span class="rounded-full bg-emerald-950 px-2 py-px text-[11px] font-extrabold text-emerald-300">🔥 {{ $row['streak'] }} beruntun</span> @endif
                        </div>
                    @empty
                        <p class="text-xs text-slate-500">Papan terisi setelah minggu pertama selesai.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
