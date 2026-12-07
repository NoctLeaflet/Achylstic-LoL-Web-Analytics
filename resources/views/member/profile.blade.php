@extends('layouts.app')

@section('title', 'Profil member · '.config('app.name'))

@section('content')
    @php
        $field = 'mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-pink-400 focus:outline-none focus:ring-1 focus:ring-pink-400';
        $button = 'rounded-xl border border-slate-700 bg-slate-900 px-4 py-2.5 text-sm font-bold text-slate-200 transition hover:border-slate-500';
    @endphp

    <h1 class="text-2xl font-bold tracking-tight text-white">Profil member</h1>

    @if (session('status'))
        <p role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</p>
    @endif

    <div class="mt-4 grid items-start gap-4 lg:grid-cols-[1fr_1.2fr]">
        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
            <div class="flex items-center gap-3">
                <span class="grid size-14 place-items-center rounded-2xl border-2 border-amber-700 bg-slate-800 text-2xl font-extrabold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->display_name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <h2 class="truncate text-xl font-bold text-white">{{ $member->display_name }}</h2>
                    <p class="truncate text-sm text-slate-400">{{ '@'.$member->username }} · bergabung {{ $member->created_at->translatedFormat('j M Y') }}</p>
                </div>
            </div>

            <a href="{{ route('member.wallet') }}" class="mt-4 flex items-center justify-between gap-2 rounded-xl border border-amber-700/50 bg-amber-950/40 px-3 py-2.5 text-sm font-bold text-amber-300 hover:bg-amber-900/50">
                <span class="flex items-center gap-2"><x-poro-coin /> {{ number_format($member->coins, 0, ',', '.') }} Poro Coin</span>
                <span class="text-xs font-medium text-amber-200/70">Buka dompet &rarr;</span>
            </a>
            <p class="mt-2 rounded-xl border border-dashed border-slate-700 px-3 py-2.5 text-[12.5px] text-slate-500">🎯 Skor Tebak dan Kuis akan ikut akun ini nanti.</p>

            <details class="mt-4 rounded-xl border border-slate-800 bg-slate-950/60 p-3" @if ($errors->any()) open @endif>
                <summary class="cursor-pointer text-sm font-bold text-slate-200">Ganti nama profil dan password</summary>

                <form method="POST" action="{{ route('member.profile.update') }}" class="mt-3">
                    @csrf
                    @method('PATCH')
                    <label for="display_name" class="block text-xs font-bold text-slate-300">Nama profil</label>
                    <input id="display_name" name="display_name" type="text" value="{{ old('display_name', $member->display_name) }}" required maxlength="30" class="{{ $field }}">
                    @error('display_name') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                    <button type="submit" class="{{ $button }} mt-2">Simpan nama</button>
                </form>

                <form method="POST" action="{{ route('member.password.update') }}" class="mt-4 space-y-3 border-t border-slate-800 pt-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-300">Password lama</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="{{ $field }}">
                        @error('current_password') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-300">Password baru</label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="{{ $field }}">
                        @error('password') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-slate-300">Ulangi password baru</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="{{ $field }}">
                    </div>
                    <button type="submit" class="{{ $button }}">Ganti password</button>
                </form>
            </details>

            <form method="POST" action="{{ route('member.logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="{{ $button }} w-full border-rose-800! bg-rose-950/50! text-rose-300!">Keluar</button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-800 bg-slate-900 p-5">
            <h2 class="text-base font-bold text-white">Pemain yang ditautkan</h2>

            @if ($player)
                <div class="mt-3 flex items-center gap-3">
                    <x-profile-icon :player="$player" size="size-12" />
                    <div class="min-w-0">
                        <a href="{{ route('players.show', $player) }}" class="text-base font-bold text-white hover:underline">{{ $player->name }}</a>
                        <span class="ml-1 rounded-full bg-emerald-950 px-2 py-0.5 text-[11px] font-extrabold text-emerald-300">tertaut</span>
                        <p class="truncate text-sm text-slate-400">{{ $player->riot_id }} · {{ $rank }}</p>
                    </div>
                </div>

                <dl class="mt-3 grid grid-cols-3 gap-2">
                    @foreach ([['Game', $stats['games']], ['Winrate', $stats['winrate'] !== null ? $stats['winrate'].'%' : '-'], ['KDA', $stats['kda'] ?? '-']] as [$label, $value])
                        <div class="rounded-xl border border-slate-800 bg-slate-950/60 px-3 py-2">
                            <dt class="text-[10px] uppercase tracking-wider text-slate-500">{{ $label }}</dt>
                            <dd class="text-lg font-bold text-white">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <p class="mt-3 text-xs text-slate-500">Tautan dibuat oleh admin. Hubungi admin kalau salah pemain.</p>
            @else
                <p class="mt-3 rounded-xl border border-dashed border-slate-700 px-4 py-5 text-sm text-slate-400">
                    Akunmu belum ditautkan ke pemain. Minta admin menautkan.
                </p>
            @endif
        </section>
    </div>
@endsection
