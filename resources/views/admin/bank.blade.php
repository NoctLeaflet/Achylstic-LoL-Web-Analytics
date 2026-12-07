@extends('layouts.app')

@section('title', 'Bank · '.config('app.name'))

@section('content')
    @php
        $nf = fn (int $n) => number_format($n, 0, ',', '.');
        $tz = \App\Services\Fun\DailyGuess::TIMEZONE;
        $field = 'mt-1.5 block w-full min-w-0 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-amber-400 focus:outline-none';
        $btn = 'rounded-lg border px-3 py-1.5 text-xs font-bold transition hover:-translate-y-0.5';
        $cap = 'text-[10px] font-extrabold uppercase tracking-widest text-pink-400';
        $stats = [
            ['Koin beredar', $nf($summary['circulation']), 'text-amber-300'],
            ['Utang aktif', $nf($summary['debt']), 'text-white'],
            ['Saldo minus', $summary['negative'], $summary['negative'] > 0 ? 'text-rose-400' : 'text-white'],
            ['Menunggu persetujuan', $summary['pending'], 'text-white'],
        ];
    @endphp

    <h1 class="text-2xl font-bold tracking-tight text-white">Admin</h1>
    @include('admin._tabs', ['active' => 'bank'])

    @if (session('status'))
        <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert" class="mt-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ $errors->first() }}</p>
    @endif

    <dl class="mt-3 grid grid-cols-2 gap-2.5 lg:grid-cols-4">
        @foreach ($stats as [$label, $value, $tone])
            <div class="rounded-2xl border border-slate-800 bg-slate-900 px-3.5 py-2.5">
                <dt class="text-[10px] uppercase tracking-wider text-slate-500">{{ $label }}</dt>
                <dd class="text-xl font-extrabold {{ $tone }}">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-3 grid items-start gap-3 lg:grid-cols-[1.4fr_1fr]">
        <div class="space-y-3">
            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="{{ $cap }}">Permintaan pinjaman @if ($pending->isNotEmpty())<span class="ml-1 rounded-full bg-amber-950 px-2 py-px text-amber-300">{{ $pending->count() }}</span>@endif</h2>
                @forelse ($pending as $loan)
                    @php $member = $loan->member; @endphp
                    <div class="mt-2.5 rounded-2xl border border-amber-800/50 bg-amber-950/20 p-3">
                        <p class="font-bold text-white">{{ $member->display_name }} <span class="rounded-full bg-slate-800 px-2 py-px text-[11px] font-bold text-slate-300">{{ '@'.$member->username }}</span></p>
                        <p class="text-xs text-slate-500">Diajukan {{ $loan->created_at->copy()->setTimezone($tz)->diffForHumans() }}</p>
                        <dl class="my-2.5 grid grid-cols-2 gap-2 text-xs text-slate-400 sm:grid-cols-3">
                            <div>Pinjam<dd class="text-sm font-bold text-white">{{ $nf($loan->amount) }}</dd></div>
                            <div>Kembali (bunga {{ $terms['rate'] }}%)<dd class="text-sm font-bold text-white">{{ $nf($loan->total) }}</dd></div>
                            <div>Tenggat<dd class="text-sm font-bold text-white">{{ $loan->term_days }} hari</dd></div>
                            <div>Saldo sekarang<dd class="text-sm font-bold text-white">{{ $nf($member->coins) }}</dd></div>
                            <div>Wilayah<dd class="text-sm font-bold text-white">{{ $regionCounts[$member->id] ?? 0 }}</dd></div>
                            <div>Pinjaman sebelumnya<dd class="text-sm font-bold text-white">{{ ($history[$member->id]['repaid'] ?? 0) }} lunas, {{ ($history[$member->id]['short'] ?? 0) }} kurang</dd></div>
                        </dl>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.bank.approve', $loan) }}">@csrf
                                <button class="{{ $btn }} border-emerald-600 bg-emerald-900 text-emerald-100">Setujui dan cairkan</button></form>
                            <form method="POST" action="{{ route('admin.bank.reject', $loan) }}">@csrf
                                <button class="{{ $btn }} border-rose-800 bg-rose-950 text-rose-200">Tolak</button></form>
                        </div>
                    </div>
                @empty
                    <p class="mt-2.5 rounded-xl border border-dashed border-slate-700 p-4 text-center text-sm text-slate-500">Tidak ada permintaan yang menunggu.</p>
                @endforelse
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="{{ $cap }}">Pinjaman berjalan</h2>
                @forelse ($running as $loan)
                    <div class="flex flex-wrap items-center gap-x-3 border-t border-slate-800 py-2.5 first-of-type:border-t-0">
                        <div class="min-w-40 flex-1">
                            <p class="font-bold text-white">{{ $loan->member->display_name }}<x-debtor-tag :member="$loan->member" /></p>
                            <p class="text-xs text-slate-500">Pinjam {{ $nf($loan->amount) }} · kembali {{ $nf($loan->total) }} · jatuh tempo {{ $loan->due_at->copy()->setTimezone($tz)->translatedFormat('j M H.i') }} ({{ $loan->due_at->diffForHumans() }})</p>
                        </div>
                        <span class="rounded-full bg-amber-950 px-2.5 py-0.5 text-[11px] font-extrabold text-amber-300">aktif</span>
                    </div>
                @empty
                    <p class="mt-2.5 text-sm text-slate-500">Tidak ada pinjaman yang berjalan.</p>
                @endforelse
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="{{ $cap }}">Saldo minus</h2>
                @forelse ($negative as $row)
                    <div class="flex items-center gap-3 border-t border-slate-800 py-2.5 first-of-type:border-t-0">
                        <p class="min-w-0 flex-1 font-bold text-white">{{ $row->display_name }}<x-debtor-tag :member="$row" /></p>
                        <span class="rounded-full bg-rose-950 px-2.5 py-0.5 text-[11px] font-extrabold text-rose-300">{{ $nf($row->coins) }}</span>
                    </div>
                @empty
                    <p class="mt-2.5 text-sm text-slate-500">Tidak ada member dengan saldo minus.</p>
                @endforelse
            </section>
        </div>

        <div class="space-y-3">
            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="{{ $cap }}">Beri koin ke member</h2>
                <form method="POST" action="{{ route('admin.bank.grant') }}" class="mt-2">@csrf
                    <label for="grant_member" class="block text-xs font-bold text-slate-300">Member</label>
                    <select id="grant_member" name="member" required class="{{ $field }}">
                        <option value="">Pilih member</option>
                        @foreach ($members as $m)
                            <option value="{{ $m->id }}" @selected(old('member') == $m->id)>{{ $m->display_name }} ({{ $nf($m->coins) }})</option>
                        @endforeach
                    </select>
                    <label for="grant_amount" class="mt-3 block text-xs font-bold text-slate-300">Jumlah</label>
                    <input id="grant_amount" name="amount" type="number" min="1" max="100000" required value="{{ old('amount') }}" class="{{ $field }}">
                    <label for="grant_note" class="mt-3 block text-xs font-bold text-slate-300">Catatan (tampil di riwayat member)</label>
                    <input id="grant_note" name="note" type="text" maxlength="80" value="{{ old('note') }}" placeholder="Hadiah turnamen kecil" class="{{ $field }}">
                    <button class="mt-3.5 rounded-xl border border-amber-600 bg-amber-800 px-4 py-2 text-sm font-extrabold text-white hover:bg-amber-700">Kirim koin</button>
                </form>
                <p class="mt-2 text-xs text-slate-500">Tercatat di riwayat dengan tipe terpisah (hadiah admin), bukan pinjaman.</p>
                @if ($grants->isNotEmpty())
                    <div class="mt-3 border-t border-slate-800 pt-2">
                        @foreach ($grants as $row)
                            <p class="flex justify-between gap-2 py-0.5 text-xs text-slate-400"><span class="truncate">{{ $row->member->display_name }} · {{ $row->created_at->copy()->setTimezone($tz)->translatedFormat('j M H.i') }}</span><b class="text-emerald-400">+{{ $nf($row->amount) }}</b></p>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h2 class="{{ $cap }}">Aturan bank</h2>
                <ul class="mt-2 list-disc space-y-0.5 pl-5 text-sm text-slate-400">
                    <li>Maksimal pinjaman {{ $nf($terms['max']) }} koin</li>
                    <li>Bunga {{ $terms['rate'] }}% sekali (flat)</li>
                    <li>Tenggat {{ $terms['min_days'] }} sampai {{ $terms['max_days'] }} hari, dihitung dari persetujuan</li>
                    <li>Satu pinjaman aktif per member</li>
                    <li>Ditagih otomatis; kalau kurang, saldo minus dan wilayah disita secukupnya</li>
                </ul>
            </section>
        </div>
    </div>
@endsection
