{{-- "Cara main" tab of the betting popup. Every number comes from the config, so it follows the real rules. --}}
@php
    $rules = config('betting');
    $match = config('wallet.match');
    $odds = fn (float $chance) => number_format(\App\Services\Betting\Odds::price($chance), 2, ',', '.').'x';
    $decimal = fn (float $n) => number_format($n, 2, ',', '.').'x';
    $example = \App\Services\Betting\Odds::price(0.5);
    $card = 'rounded-2xl border border-slate-800 bg-slate-950/60 p-3.5';
    $title = 'text-sm font-bold text-white';
@endphp

<div class="space-y-3 text-[13px] leading-relaxed text-slate-300">
    <section class="{{ $card }}">
        <h3 class="{{ $title }}">🎯 Cara bertaruh</h3>
        <ol class="mt-1.5 list-decimal space-y-1 pl-5">
            <li>Tunggu teman mulai bermain, gamenya muncul di tab <b>Pasang</b>.</li>
            <li>Pilih besar taruhan (minimal <b>{{ $rules['min_stake'] }}</b> koin, tanpa batas atas selain saldomu).</li>
            <li>Tebak siapa yang menang sebelum menit ke-<b>{{ $rules['window_minutes'] }}</b> game.</li>
            <li>Tunggu game selesai. Kalau tebakanmu benar, koin masuk otomatis ke dompet.</li>
        </ol>
    </section>

    <section class="{{ $card }}">
        <h3 class="{{ $title }}">🧮 Apa itu odds?</h3>
        <p class="mt-1.5">Odds adalah pengali taruhanmu. Rumusnya: <b>koin diterima = taruhan × odds</b>, sudah termasuk modalmu.</p>
        <p class="mt-2 rounded-xl border border-amber-700/50 bg-amber-950/40 px-3 py-2 text-amber-100">
            Contoh: pasang <b>100</b> di odds <b>{{ $decimal($example) }}</b>.
            Benar: terima <b>{{ \App\Services\Betting\Bets::payout(100, $example) }}</b> (untung {{ \App\Services\Betting\Bets::payout(100, $example) - 100 }}).
            Salah: 100 koin hilang.
        </p>
        <p class="mt-2">Odds <b>kecil</b> berarti tebakan itu lebih mungkin terjadi, jadi untungnya sedikit. Odds <b>besar</b> berarti lebih berisiko, tetapi hadiahnya lebih besar.</p>
    </section>

    <section class="{{ $card }}">
        <h3 class="{{ $title }}">📊 Dari mana angka odds?</h3>
        <p class="mt-1.5">
            Sistem melihat winrate <b>{{ $rules['odds']['recent_games'] }} game terakhir</b> teman yang bermain (remake tidak dihitung).
            Pemain yang datanya masih sedikit dianggap mendekati 50%. Kalau teman melawan teman, kekuatan kedua sisi dibandingkan.
        </p>
        <table class="mt-2 w-full text-center tabular-nums">
            <thead class="text-[11px] uppercase text-slate-500">
                <tr><th scope="col" class="py-1 font-medium">Peluang menurut sistem</th><th scope="col" class="py-1 font-medium">Odds</th><th scope="col" class="py-1 font-medium">100 koin jadi</th></tr>
            </thead>
            <tbody>
                @foreach ([0.75, 0.6, 0.5, 0.4, 0.2] as $chance)
                    <tr class="border-t border-slate-800">
                        <td class="py-1">{{ $chance * 100 }}%</td>
                        <td class="py-1 font-bold text-white">{{ $odds($chance) }}</td>
                        <td class="py-1 text-emerald-300">{{ \App\Services\Betting\Bets::payout(100, \App\Services\Betting\Odds::price($chance)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-2 text-slate-400">Odds paling kecil {{ $decimal($rules['odds']['min']) }}, paling besar {{ $decimal($rules['odds']['max']) }}. Ada potongan sistem {{ $rules['odds']['margin'] * 100 }}%, itu sebabnya peluang 50% tidak tepat 2,00x.</p>
    </section>

    <section class="{{ $card }}">
        <h3 class="{{ $title }}">📜 Aturan penting</h3>
        <ul class="mt-1.5 list-disc space-y-1 pl-5">
            <li>Lawanmu selalu <b>sistem</b>, bukan member lain. Taruhan orang lain tidak mengubah hadiahmu, dan kamu tetap bisa bertaruh walaupun sendirian.</li>
            <li>Odds <b>terkunci</b> saat kamu memasang.</li>
            <li>Satu taruhan per game dan <b>tidak bisa dibatalkan</b>. Beberapa teman dalam game yang sama dihitung satu game.</li>
            <li>Kamu <b>tidak boleh menebak kekalahan timmu sendiri</b>.</li>
            <li>Game remake, atau yang tidak tercatat dalam {{ $rules['refund_after_hours'] }} jam, koinmu <b>dikembalikan</b>.</li>
        </ul>
    </section>

    <section class="{{ $card }}">
        <h3 class="{{ $title }}">💰 Koin habis?</h3>
        <ul class="mt-1.5 list-disc space-y-1 pl-5">
            <li>Klaim bonus harian atau dana darurat di <a href="{{ route('member.wallet') }}" class="font-bold text-sky-300 underline">dompet</a>.</li>
            <li>Mainkan akunmu yang sudah tertaut: menang <b>+{{ $match['play'] + $match['win'] }}</b>, kalah <b>+{{ $match['play'] + $match['loss'] }}</b>.</li>
        </ul>
        <p class="mt-2 text-slate-500">Poro Coin hanya koin mainan, tidak bisa ditukar uang.</p>
    </section>
</div>
