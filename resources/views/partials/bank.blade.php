{{-- Bank Poro on the wallet page. Needs $member, $bank and $nf. --}}
@php
    $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
    $t = $bank['terms'];
    $active = $bank['active'];
    $pending = $bank['pending'];
    $input = 'mt-1.5 block w-full max-w-60 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-base font-bold text-white focus:border-amber-400 focus:outline-none';
    $chip = 'rounded-xl border px-3.5 py-1.5 text-sm font-bold transition';
@endphp

<section id="bank" class="mt-3.5 rounded-2xl border border-slate-800 bg-slate-900 p-4">
    <div class="flex flex-wrap items-center gap-2">
        <h2 class="flex-1 font-bold text-white">🏦 Bank Poro</h2>
        @if ($member->coins < 0)
            <span class="rounded-full bg-rose-950 px-2.5 py-0.5 text-[11px] font-extrabold text-rose-300">saldo minus</span>
        @elseif ($active)
            <span class="rounded-full bg-amber-950 px-2.5 py-0.5 text-[11px] font-extrabold text-amber-300">pinjaman aktif</span>
        @elseif ($pending)
            <span class="rounded-full bg-amber-950 px-2.5 py-0.5 text-[11px] font-extrabold text-amber-300">menunggu persetujuan admin</span>
        @else
            <span class="rounded-full bg-slate-800 px-2.5 py-0.5 text-[11px] font-extrabold text-slate-400">tidak ada pinjaman</span>
        @endif
    </div>

    @if ($errors->has('loan'))
        <p role="alert" class="mt-2 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">{{ $errors->first('loan') }}</p>
    @endif

    @if ($bank['seized'] && $bank['seized']->settled_at->gt(now()->subDays(7)))
        <p class="mt-3 rounded-xl border border-rose-800/60 bg-rose-950/40 px-3 py-2 text-sm text-rose-100">
            Pinjamanmu ditagih {{ $bank['seized']->settled_at->copy()->setTimezone($tz)->translatedFormat('j M H.i') }}: saldo kurang {{ $nf($bank['seized']->shortfall) }}, jadi {{ $bank['seized']->seized }} wilayah disita dan kembali netral.
        </p>
    @endif

    @if ($active)
        <div class="mt-3 grid grid-cols-3 gap-2.5 text-center">
            <div class="rounded-xl border border-slate-800 bg-slate-950 p-2.5"><small class="block text-[10px] uppercase tracking-wider text-slate-500">Dipinjam</small><b class="text-lg text-white">{{ $nf($active->amount) }}</b></div>
            <div class="rounded-xl border border-slate-800 bg-slate-950 p-2.5"><small class="block text-[10px] uppercase tracking-wider text-slate-500">Dikembalikan</small><b class="text-lg text-amber-300">{{ $nf($active->total) }}</b></div>
            <div class="rounded-xl border border-slate-800 bg-slate-950 p-2.5"><small class="block text-[10px] uppercase tracking-wider text-slate-500">Jatuh tempo</small><b class="text-lg text-white">{{ $active->due_at->diffForHumans(['parts' => 2, 'short' => true, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</b></div>
        </div>
        <p class="mt-2 text-xs text-slate-400">{{ $active->due_at->copy()->setTimezone($tz)->translatedFormat('j M Y, H.i') }} WIB · dipotong otomatis dari saldo.</p>
        @if ($member->coins >= $active->total)
            <p class="mt-3 rounded-xl border border-sky-800/70 bg-sky-950/50 px-3 py-2 text-sm text-sky-100">Saldomu {{ $nf($member->coins) }} cukup untuk melunasi {{ $nf($active->total) }}. Jangan habiskan sebelum tenggat.</p>
        @else
            <p class="mt-3 rounded-xl border border-rose-800/70 bg-rose-950/50 px-3 py-2 text-sm text-rose-100">Saldomu {{ $nf($member->coins) }} belum cukup untuk {{ $nf($active->total) }}. Kalau masih kurang saat jatuh tempo, saldo jadi minus dan wilayahmu disita secukupnya.</p>
        @endif
        <div class="mt-3 flex flex-wrap gap-2 text-xs">
            <span class="rounded-full border border-rose-800/70 px-3 py-1 text-rose-300">🔒 Kirim koin dikunci</span>
            <span class="rounded-full border border-rose-800/70 px-3 py-1 text-rose-300">🔒 Pinjaman baru dikunci</span>
            <span class="rounded-full border border-slate-700 px-3 py-1 text-slate-400">✔ Taruhan dan belanja masih bisa</span>
        </div>
    @elseif ($pending)
        <p class="mt-3 rounded-xl border border-sky-800/70 bg-sky-950/50 px-3 py-2 text-sm text-sky-100">Permintaanmu menunggu admin: pinjam <b>{{ $nf($pending->amount) }}</b>, kembali <b>{{ $nf($pending->total) }}</b>, tenggat {{ $pending->term_days }} hari setelah disetujui.</p>
        <p class="mt-2 text-xs text-slate-400">Koin masuk ke dompet begitu disetujui. Tenggat dihitung dari saat disetujui.</p>
        <form method="POST" action="{{ route('member.wallet.borrow.cancel') }}" class="mt-3">@csrf @method('DELETE')
            <button class="rounded-lg border border-rose-800 bg-rose-950 px-3 py-1.5 text-xs font-bold text-rose-200">Batalkan permintaan</button></form>
    @elseif ($bank['blocked'])
        <p class="mt-3 text-sm text-slate-400">{{ $bank['blocked'] }}</p>
    @else
        @if ($bank['rejected'])
            <p class="mt-3 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-slate-300">Permintaan pinjamanmu terakhir ditolak admin. Kamu boleh mengajukan lagi.</p>
        @endif
        <p class="mt-2 text-sm text-slate-400">Butuh koin? Ajukan pinjaman ke bank. Admin harus menyetujui dulu. Pemilik utang terbesar bergelar <span class="rounded-full bg-pink-950 px-2 py-px text-[11px] font-extrabold text-pink-300 ring-1 ring-pink-700">💸 Penghoetang</span>.</p>

        {{-- The form stays closed until the member decides to borrow. --}}
        <div x-data="{ open: {{ $errors->has('loan') ? 'true' : 'false' }} }">
        <button type="button" x-show="! open" @click="open = true; $nextTick(() => $refs.loan.scrollIntoView({ behavior: 'smooth', block: 'nearest' }))" :aria-expanded="open"
                class="mt-3 rounded-xl border border-amber-600 bg-amber-800 px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-amber-700">💰 Pinjam koin</button>

        <div x-show="open" x-cloak x-ref="loan">
        <form method="POST" action="{{ route('member.wallet.borrow') }}"
              x-data="{ amount: {{ min(1000, $t['max']) }}, days: 3, rate: {{ $t['rate'] }}, min: {{ $t['min'] }}, max: {{ $t['max'] }},
                        get interest() { return Math.ceil(this.amount * this.rate / 100); },
                        get total() { return Number(this.amount) + this.interest; },
                        get valid() { return Number.isInteger(Number(this.amount)) && this.amount >= this.min && this.amount <= this.max; },
                        fmt(n) { return Number(n).toLocaleString('id-ID'); },
                        get due() { return new Date(Date.now() + this.days * 864e5).toLocaleString('id-ID', { timeZone: '{{ $tz }}', day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); } }">
            @csrf
            <label for="loan_amount" class="mt-3 block text-xs font-bold text-slate-300">Berapa yang dipinjam? <span class="font-normal text-slate-500">({{ $nf($t['min']) }} sampai {{ $nf($t['max']) }})</span></label>
            <input id="loan_amount" name="amount" type="number" inputmode="numeric" x-model.number="amount" min="{{ $t['min'] }}" max="{{ $t['max'] }}" step="1" required class="{{ $input }}">
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach ($t['presets'] as $preset)
                    <button type="button" @click="amount = {{ $preset }}" :class="amount == {{ $preset }} ? 'border-amber-500 bg-amber-800 text-white' : 'border-slate-700 bg-slate-950 text-slate-300'" class="{{ $chip }}">{{ $nf($preset) }}</button>
                @endforeach
            </div>

            <p class="mt-4 text-xs font-bold text-slate-300">Jatuh tempo dalam berapa hari?</p>
            <input type="hidden" name="days" :value="days">
            <div class="mt-1.5 flex flex-wrap gap-1.5">
                @for ($d = $t['min_days']; $d <= $t['max_days']; $d++)
                    <button type="button" @click="days = {{ $d }}" :class="days == {{ $d }} ? 'border-amber-500 bg-amber-800 text-white' : 'border-slate-700 bg-slate-950 text-slate-300'" class="{{ $chip }} min-w-10">{{ $d }}</button>
                @endfor
            </div>

            <div class="mt-4 rounded-xl border border-dashed border-slate-600 px-3.5 py-2.5 text-sm">
                <div class="flex justify-between py-0.5 text-slate-300"><span>Kamu menerima</span><b class="text-white" x-text="valid ? fmt(amount) : '-'"></b></div>
                <div class="flex justify-between py-0.5 text-slate-300"><span>Bunga {{ $t['rate'] }}% (sekali)</span><b class="text-white" x-text="valid ? fmt(interest) : '-'"></b></div>
                <div class="mt-1 flex justify-between border-t border-slate-800 pt-1.5 font-extrabold text-amber-300"><span>Dikembalikan ± <span x-text="due"></span> WIB</span><b x-text="valid ? fmt(total) : '-'"></b></div>
                <p class="mt-1 text-[11px] text-slate-500">Tenggat dihitung dari saat admin menyetujui.</p>
            </div>

            <ul class="mt-3 list-disc space-y-0.5 pl-5 text-xs text-slate-400">
                <li>Dipotong <b class="text-slate-200">otomatis</b> dari saldo saat jatuh tempo. Tidak bisa dicicil.</li>
                <li>Kalau saldo kurang, saldo menjadi <b class="text-slate-200">minus</b> dan wilayahmu disita secukupnya untuk menutup utang.</li>
                <li>Selama pinjaman aktif: <b class="text-slate-200">Kirim koin dikunci</b>, dan kamu tidak bisa meminjam lagi.</li>
            </ul>

            <button :disabled="! valid" class="mt-4 rounded-xl border border-amber-600 bg-amber-800 px-5 py-2.5 text-sm font-extrabold text-white transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:border-slate-700 disabled:bg-slate-950 disabled:text-slate-500">Ajukan pinjaman</button>
        </form>
        <button type="button" @click="open = false" class="mt-2 text-xs font-bold text-slate-400 underline hover:text-white">Tutup tanpa meminjam</button>
        </div>
        </div>
    @endif
</section>
