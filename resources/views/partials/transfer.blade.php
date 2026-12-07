{{-- Button and popup to send Poro Coin to another member. Data comes from WalletController::show(). --}}
@php
    $nf = fn (int $n) => number_format($n, 0, ',', '.');
    $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    $failed = $errors->hasAny(['transfer', 'to', 'amount', 'note']);
    $done = session('transfer_done');
    $a = $allowance;
    $quick = array_values(array_filter(config('transfers.quick'), fn ($n) => $n <= max($a['left'], 0) && $n <= $member->coins));
    $max = min($a['left'], $member->coins);
    $field = 'mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-amber-400 focus:outline-none focus:ring-1 focus:ring-amber-400';
@endphp

<div x-data="{ open: {{ $failed || $done ? 'true' : 'false' }}, tab: '{{ $done ? 'riwayat' : 'kirim' }}', to: {{ (int) old('to', 0) ?: 'null' }}, amount: '{{ old('amount') }}', names: @js($recipients->pluck('display_name', 'id')) }" @keydown.escape.window="open = false" class="mt-3">
    <button type="button" @click="open = true"
            class="inline-flex items-center gap-2 rounded-xl border border-amber-600 bg-amber-950/40 px-4 py-2 text-sm font-bold text-amber-300 hover:bg-amber-900/40">💸 Kirim koin</button>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="fixed inset-0 z-40 flex items-end justify-center bg-slate-950/80 sm:items-center sm:p-4" @click.self="open = false">
        <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl border border-slate-700 bg-slate-900 shadow-2xl sm:rounded-3xl" role="dialog" aria-modal="true" aria-label="Kirim koin">
            <div class="flex items-center gap-3 border-b border-slate-800 px-4 py-3">
                <h2 class="flex-1 text-lg font-bold text-white">💸 Kirim koin</h2>
                <span class="inline-flex items-center gap-1 rounded-full border border-amber-700/50 bg-amber-950 px-3 py-1 text-xs font-bold text-amber-300"><x-poro-coin size="size-4" /> {{ $nf($member->coins) }}</span>
                <button type="button" @click="open = false" class="grid size-8 place-items-center rounded-full border border-slate-700 text-slate-400 hover:text-white" aria-label="Tutup">✕</button>
            </div>

            <div class="flex gap-1 px-4 pt-3" role="tablist">
                @foreach (['kirim' => 'Kirim', 'riwayat' => 'Riwayat kirim'] as $key => $label)
                    <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold text-slate-400 hover:text-white aria-selected:bg-sky-900 aria-selected:text-sky-200">{{ $label }}</button>
                @endforeach
            </div>

            <div class="overflow-y-auto px-4 pb-5 pt-3 text-sm">
                @if ($done)
                    <p role="status" class="mb-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-3 py-2 text-emerald-200">✅ {{ session('status') }} Saldomu sekarang {{ $nf($member->coins) }}. Sisa batas hari ini {{ $nf($a['left']) }} koin.</p>
                @endif
                @foreach (['transfer', 'to', 'amount', 'note'] as $key)
                    @error($key)
                        <p role="alert" class="mb-3 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-rose-200">{{ $message }}</p>
                    @enderror
                @endforeach

                <div x-show="tab === 'kirim'">
                    @if ($recipients->isEmpty())
                        <p class="rounded-xl border border-dashed border-slate-700 px-4 py-4 text-center text-slate-400">Belum ada member lain yang bisa menerima koin.</p>
                    @else
                        <form method="POST" action="{{ route('member.wallet.send') }}">
                            @csrf
                            <input type="hidden" name="to" :value="to">
                            <p class="text-xs font-bold text-slate-300">Kirim ke siapa?</p>
                            <div class="mt-1.5 grid max-h-52 gap-2 overflow-y-auto sm:grid-cols-2">
                                @foreach ($recipients as $r)
                                    <button type="button" @click="to = {{ $r->id }}"
                                            :class="to === {{ $r->id }} ? 'border-amber-600 bg-amber-950/30' : 'border-slate-800 bg-slate-950/60 hover:border-slate-600'"
                                            class="flex items-center gap-2.5 rounded-xl border px-3 py-2 text-left">
                                        <x-member-avatar :member="$r" size="size-8 rounded-xl text-sm" />
                                        <span class="min-w-0"><b class="block truncate text-white">{{ $r->display_name }}</b><small class="block truncate text-[11px] text-slate-500">{{ '@'.$r->username }}</small></span>
                                    </button>
                                @endforeach
                            </div>

                            <label for="transfer-amount" class="mt-3 block text-xs font-bold text-slate-300">Jumlah</label>
                            <input id="transfer-amount" name="amount" type="number" inputmode="numeric" min="{{ $a['min'] }}" max="{{ max($max, $a['min']) }}" x-model="amount" required class="{{ $field }}">
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($quick as $n)
                                    <button type="button" @click="amount = {{ $n }}" :class="Number(amount) === {{ $n }} ? 'border-amber-600 bg-amber-950 text-amber-300' : 'border-slate-700 text-slate-400'" class="rounded-full border px-3 py-0.5 text-xs font-bold">{{ $n }}</button>
                                @endforeach
                                @if ($max >= $a['min'])
                                    <button type="button" @click="amount = {{ $max }}" :class="Number(amount) === {{ $max }} ? 'border-amber-600 bg-amber-950 text-amber-300' : 'border-slate-700 text-slate-400'" class="rounded-full border px-3 py-0.5 text-xs font-bold">Maks</button>
                                @endif
                            </div>

                            <label for="transfer-note" class="mt-3 block text-xs font-bold text-slate-300">Catatan (boleh kosong)</label>
                            <input id="transfer-note" name="note" type="text" maxlength="{{ config('transfers.note_max') }}" value="{{ old('note') }}" placeholder="Mis. traktir kemenangan" class="{{ $field }}">

                            <div class="mt-3 rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2.5">
                                <div class="flex justify-between"><b class="text-xs text-white">Batas kirim hari ini</b><b class="text-xs text-amber-300">{{ $nf($a['sent']) }} / {{ $nf($a['limit']) }}</b></div>
                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-800"><i class="block h-full bg-amber-400" style="width: {{ round(min($a['sent'] / max($a['limit'], 1), 1) * 100) }}%"></i></div>
                                <p class="mt-1 text-[11.5px] text-slate-500">Sisa {{ $nf($a['left']) }} koin hari ini, kembali penuh pukul 00.00 WIB.</p>
                            </div>

                            <button type="submit" :disabled="to === null || !amount"
                                    class="mt-3 w-full rounded-xl border border-amber-600 bg-amber-800 px-4 py-2.5 font-extrabold text-white hover:bg-amber-700 disabled:cursor-not-allowed disabled:border-slate-700 disabled:bg-slate-950 disabled:text-slate-500">
                                <span x-text="to === null ? 'Pilih penerima dulu' : 'Kirim ' + (amount || 0) + ' koin ke ' + names[to]"></span>
                            </button>
                            <p class="mt-2 text-[11.5px] text-slate-500">Minimal {{ $a['min'] }} koin, tanpa potongan. Koin yang sudah terkirim tidak bisa ditarik kembali. Saldomu tidak boleh jadi minus.</p>
                        </form>
                    @endif
                </div>

                <div x-show="tab === 'riwayat'" x-cloak>
                    <p class="text-xs text-slate-400">Kiriman dan terimaan koin antar member. Tercatat juga di riwayat dompet.</p>
                    @forelse ($transferHistory as $row)
                        <div class="flex items-center gap-2.5 border-t border-slate-800 py-2.5 first-of-type:border-t-0">
                            <span class="text-xl" aria-hidden="true">{{ $row->amount < 0 ? '📤' : '📥' }}</span>
                            <div class="min-w-0 flex-1"><p class="truncate font-semibold text-white">{{ $row->label }}</p><p class="text-xs text-slate-400">{{ $row->created_at->copy()->setTimezone($tz)->translatedFormat('j M H.i') }}</p></div>
                            <b @class(['text-emerald-400' => $row->amount >= 0, 'text-rose-400' => $row->amount < 0])>{{ $row->amount >= 0 ? '+' : '−' }}{{ $nf(abs($row->amount)) }}</b>
                        </div>
                    @empty
                        <p class="mt-3 rounded-xl border border-dashed border-slate-700 px-4 py-4 text-center text-slate-400">Belum ada kiriman atau terimaan.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
