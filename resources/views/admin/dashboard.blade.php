@extends('layouts.app')

@section('title', 'Admin · '.config('app.name'))

@section('content')
    @php
        $ddragon = app(\App\Services\Riot\DataDragonService::class);
        $field = 'block w-full min-w-0 rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white placeholder-slate-500 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-400';
        $button = 'shrink-0 rounded-xl border border-slate-700 bg-slate-900 px-3.5 py-2 text-sm font-bold text-slate-200 transition hover:-translate-y-0.5 hover:border-slate-500 disabled:opacity-60';
        $mainButton = 'rounded-xl border border-indigo-400 bg-indigo-600 px-4 py-2 text-sm font-bold text-white shadow-[0_0_18px_#6366f155] transition hover:-translate-y-0.5 hover:bg-indigo-500 disabled:opacity-60';
        $running = $sync && $sync['state'] === 'running';
    @endphp

    {{-- Banner with the health of the background work --}}
    <section class="relative overflow-hidden rounded-3xl border border-blue-900 bg-[#0a1030] p-5 sm:p-6">
        <img src="{{ $ddragon->championSplash('Ryze') }}" alt="" class="absolute inset-0 size-full object-cover object-[center_22%] opacity-55">
        <span class="absolute inset-0" aria-hidden="true" style="background:linear-gradient(90deg,#0a1030f5 30%,#0a103099 70%,#02061755)"></span>

        <div class="relative">
            <p class="text-[11px] font-black uppercase tracking-[0.14em] text-blue-300"><span aria-hidden="true">⚙️</span> Ruang kendali</p>
            <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-white sm:text-3xl">Halo, {{ auth('admin')->user()->username }}</h1>
            <p class="mt-1 text-sm text-slate-300">Kelola siapa saja yang tampil di leaderboard dan pantau kesehatan sinkronisasi.</p>

            <dl class="mt-4 grid grid-cols-2 gap-2.5 lg:grid-cols-4">
                @foreach ($health as $card)
                    <div class="fx-lift flex flex-col rounded-2xl border bg-slate-950/75 px-3.5 py-3"
                         style="--fx:{{ $card['color'] }};border-color:{{ $card['color'] }};box-shadow:inset 0 -20px 30px -22px {{ $card['color'] }}">
                        <dt class="flex items-center gap-2 text-[10px] uppercase tracking-wider text-slate-300">
                            <span class="size-2 shrink-0 rounded-full" style="background:{{ $card['color'] }};box-shadow:0 0 0 4px {{ $card['color'] }}40" aria-hidden="true"></span>
                            {{ $card['label'] }}
                        </dt>
                        <dd class="mt-1 text-lg font-bold leading-tight" style="color:{{ $card['color'] }}">{{ $card['value'] }}</dd>
                        <dd class="text-[11px] text-slate-400">{{ $card['detail'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    @php $waitingMembers = \App\Models\Member::where('status', \App\Models\Member::WAITING)->count(); @endphp
    <a href="{{ route('admin.members') }}" class="mt-3.5 flex items-center justify-between gap-3 rounded-2xl border border-pink-800 bg-pink-950/40 px-4 py-3 text-sm text-pink-100 transition hover:border-pink-600">
        <span><span aria-hidden="true">👤</span> <b>Anggota</b>: setujui akun baru dan tautkan ke pemain</span>
        @if ($waitingMembers > 0)
            <span class="rounded-full bg-amber-500 px-2.5 py-0.5 text-xs font-extrabold text-slate-950">{{ $waitingMembers }} menunggu</span>
        @else
            <span aria-hidden="true">&rarr;</span>
        @endif
    </a>

    @if (session('status'))
        <p role="status" class="mt-3.5 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
            {{ session('status') }}
        </p>
    @endif

    @if ($errors->has('player'))
        <p role="alert" class="mt-3.5 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
            {{ $errors->first('player') }}
        </p>
    @endif

    @if ($errors->has('display_name'))
        <p role="alert" class="mt-3.5 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">
            {{ $errors->first('display_name') }}
        </p>
    @endif

    @unless ($scheduler['alive'])
        <div role="alert" class="mt-3.5 flex gap-3.5 rounded-2xl border border-amber-700 bg-gradient-to-r from-amber-950/80 to-slate-900 p-4 text-sm">
            <span class="text-2xl leading-none" aria-hidden="true">⏸️</span>
            <div class="min-w-0">
                <p class="font-bold text-amber-300">Penjadwal (scheduler) tidak berjalan.</p>
                <p class="mt-1 text-amber-100/75">
                    {{ $scheduler['last'] ? 'Terakhir aktif '.$scheduler['last']->diffForHumans().'.' : 'Belum pernah terdeteksi aktif.' }}
                    Tanpa itu rank dan match tidak diperbarui otomatis, dan bot Discord tidak mendapat kabar baru.
                    Jalankan salah satu ini dan biarkan jendelanya terbuka.
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-300" x-data="{ copied: false }">
                    <code class="rounded-lg border border-slate-700 bg-slate-950 px-2 py-1 text-slate-200">start-achylstic.bat</code>
                    atau
                    <code class="rounded-lg border border-slate-700 bg-slate-950 px-2 py-1 text-slate-200">php artisan schedule:work</code>
                    <button type="button" class="{{ $button }} px-3! py-1! text-xs!"
                            @click="navigator.clipboard?.writeText('php artisan schedule:work').then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <span x-text="copied ? '✅ Tersalin' : '📋 Salin'">📋 Salin</span>
                    </button>
                </div>
            </div>
        </div>
    @endunless

    @if ($keyRejection)
        <div role="alert" class="mt-3.5 flex gap-3.5 rounded-2xl border border-rose-700 bg-gradient-to-r from-rose-950/80 to-slate-900 p-4 text-sm">
            <span class="text-2xl leading-none" aria-hidden="true">🔑</span>
            <div class="min-w-0">
                <p class="font-bold text-rose-300">API key Riot ditolak (HTTP {{ $keyRejection['status'] }}), sejak {{ $keyRejection['since']->diffForHumans() }}.</p>
                <p class="mt-1 text-rose-100/75">
                    Key kedaluwarsa atau tidak valid, jadi rank dan match tidak diperbarui. Ambil key baru di developer.riotgames.com,
                    isi <code class="rounded bg-slate-950/60 px-1">RIOT_API_KEY</code> di file <code class="rounded bg-slate-950/60 px-1">.env</code>,
                    lalu tekan Sinkron sekarang. Peringatan ini hilang sendiri setelah Riot menerima key.
                </p>
            </div>
        </div>
    @endif

    @error('sync')
        <p role="alert" class="mt-3.5 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ $message }}</p>
    @enderror

    <div class="mt-3.5 grid gap-3.5 lg:grid-cols-[1fr_1.7fr]">
        {{-- Sync now --}}
        <section class="flex flex-col rounded-2xl border border-indigo-700 bg-gradient-to-b from-indigo-950/70 to-slate-900 to-70% p-5">
            <h2 class="text-lg font-bold text-white"><span aria-hidden="true">🔄</span> Sinkronisasi data</h2>
            <p class="mt-1.5 text-sm text-slate-400">
                @if ($running)
                    <span class="font-bold text-amber-300">Sedang berjalan</span> sejak {{ $sync['at']->diffForHumans() }}. Muat ulang halaman ini nanti untuk melihat hasilnya.
                @elseif ($sync && $sync['state'] === 'failed')
                    <span class="font-bold text-rose-300">Gagal</span> {{ $sync['at']->diffForHumans() }}: {{ $sync['message'] }}
                @elseif ($sync)
                    <span class="font-bold text-emerald-300">Selesai</span> {{ $sync['at']->diffForHumans() }}.
                    @if ($sync['message'])
                        <span class="text-amber-300">{{ $sync['message'] }}</span>
                    @endif
                @else
                    Ambil data terbaru dari Riot sekarang, tanpa menunggu jadwal otomatis.
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-500">
                Snapshot rank terakhir: {{ $lastRankSnapshot ? \Illuminate\Support\Carbon::parse($lastRankSnapshot)->diffForHumans() : 'belum ada' }}.
                Backup database terakhir: {{ $backup ? $backup['at']->diffForHumans() : 'belum ada' }}.
            </p>
            <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="Yang diambil">
                @foreach (['Rank', 'Match', 'Timeline', 'Mastery'] as $part)
                    <li class="rounded-full border border-slate-700 bg-slate-950 px-2.5 py-0.5 text-[11px] text-slate-300">{{ $part }}</li>
                @endforeach
            </ul>

            <form method="POST" action="{{ route('admin.sync') }}" class="mt-auto pt-4" x-data="{ busy: false }" @submit="busy = true">
                @csrf
                <button type="submit" x-bind:disabled="busy || {{ $running ? 'true' : 'false' }}" class="{{ $mainButton }} w-full py-3! text-base!">
                    Sinkron sekarang
                </button>
            </form>
        </section>

        {{-- Add a friend --}}
        <section class="rounded-2xl border border-cyan-800 bg-gradient-to-b from-cyan-950/60 to-slate-900 to-70% p-5">
            <h2 class="text-lg font-bold text-white"><span aria-hidden="true">➕</span> Tambah teman</h2>
            <p class="mt-1.5 text-sm text-slate-400">Masukkan Riot ID persis seperti di game. Akunnya dicek ke Riot saat tombol ditekan.</p>

            <form method="POST" action="{{ route('admin.players.store') }}"
                  class="mt-4 grid gap-3 sm:grid-cols-2 min-[74rem]:grid-cols-[1.4fr_1.1fr_1.1fr_auto] sm:items-end"
                  x-data="{ busy: false }" @submit="busy = true">
                @csrf

                <div>
                    <label for="riot_id" class="mb-1.5 block text-xs font-bold text-slate-300">Riot ID</label>
                    <input id="riot_id" name="riot_id" type="text" value="{{ old('riot_id') }}" placeholder="Nama#1234"
                           required autocomplete="off" spellcheck="false" maxlength="60" class="{{ $field }}">
                </div>

                <div>
                    <label for="nickname" class="mb-1.5 block text-xs font-bold text-slate-300">
                        Nama panggilan <span class="font-normal text-slate-500">(opsional)</span>
                    </label>
                    <input id="nickname" name="nickname" type="text" value="{{ old('nickname') }}" placeholder="Nama di grup"
                           autocomplete="off" maxlength="30" class="{{ $field }}">
                </div>

                <div>
                    <label for="platform" class="mb-1.5 block text-xs font-bold text-slate-300">Server</label>
                    <select id="platform" name="platform" class="{{ $field }}">
                        @foreach ($platforms as $code => $label)
                            <option value="{{ $code }}" @selected(old('platform', $defaultPlatform) === $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" x-bind:disabled="busy" class="{{ $mainButton }}">
                    <span x-show="! busy">Tambah</span>
                    <span x-show="busy" x-cloak>Mengecek ke Riot…</span>
                </button>

                @if ($errors->hasAny(['riot_id', 'nickname', 'platform']))
                    <div role="alert" class="space-y-1 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200 sm:col-span-2 min-[74rem]:col-span-full">
                        @foreach (['riot_id', 'nickname', 'platform'] as $name)
                            @foreach ($errors->get($name) as $message)
                                <p>{{ $message }}</p>
                            @endforeach
                        @endforeach
                    </div>
                @endif
            </form>

            <p class="mt-3 text-xs leading-relaxed text-slate-500">
                Rank dan match pemain baru langsung diambil di latar belakang. Kalau belum muncul, tekan Sinkron sekarang.
            </p>
        </section>
    </div>

    {{-- Current players, with a search box and a shown/hidden filter --}}
    @php
        $shown = $players->where('is_active', true)->count();
        $hidden = $players->count() - $shown;
        $index = $players->map(fn ($p) => [
            'text' => mb_strtolower($p->name.' '.$p->riot_id),
            'state' => $p->is_active ? 'shown' : 'hidden',
        ])->values()->all();
    @endphp
    <section class="mt-7" x-data="{ q: '', show: 'all', index: @js($index),
        match(i) { const p = this.index[i]; return (this.show === 'all' || this.show === p.state) && p.text.includes(this.q.trim().toLowerCase()) } }">
        <div class="flex flex-wrap items-center gap-2.5">
            <h2 class="mr-auto text-lg font-bold text-white">
                <span aria-hidden="true">👥</span> Pemain <span class="font-medium text-slate-500">({{ $players->count() }})</span>
            </h2>
            @if ($players->isNotEmpty())
                <label for="player_search" class="sr-only">Cari pemain</label>
                <input id="player_search" type="search" x-model="q" placeholder="🔍 Cari pemain..." autocomplete="off" class="{{ $field }} sm:w-56!">
                <div class="flex gap-0.5 rounded-xl border border-slate-800 bg-slate-900 p-1" role="group" aria-label="Saring pemain">
                    @foreach (['all' => 'Semua '.$players->count(), 'shown' => 'Tampil '.$shown, 'hidden' => 'Disembunyikan '.$hidden] as $value => $label)
                        <button type="button" @click="show = '{{ $value }}'" :aria-pressed="show === '{{ $value }}'"
                                class="rounded-lg px-2.5 py-1 text-xs text-slate-400 transition hover:text-white aria-pressed:bg-indigo-900 aria-pressed:font-bold aria-pressed:text-indigo-200">{{ $label }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($players->isEmpty())
            <div class="mt-3 rounded-2xl border border-dashed border-slate-700 p-8 text-center">
                <p class="font-medium text-white">Belum ada pemain.</p>
                <p class="mt-2 text-sm text-slate-400">Tambahkan teman pertamamu lewat formulir di atas.</p>
            </div>
        @else
            <ul class="mt-3 grid gap-3 lg:grid-cols-2">
                @foreach ($players as $player)
                    @php
                        $profile = $profiles[$player->id];
                        $color = \App\Services\Stats\RankScore::color($profile['tier']);
                    @endphp
                    <li x-show="match({{ $loop->index }})"
                        @class(['fx-lift flex flex-col rounded-2xl border border-slate-800 bg-slate-900', 'opacity-60' => ! $player->is_active])
                        style="--fx:{{ $color }}">
                        @if ($profile['splash'])
                            <img src="{{ $profile['splash'] }}" alt="" loading="lazy"
                                 @class(['fx-zoom pointer-events-none absolute right-0 top-0 h-24 w-3/5 object-cover object-[center_20%] opacity-45 [mask-image:linear-gradient(90deg,transparent,#000_75%),linear-gradient(#000_55%,transparent)] [mask-composite:intersect]', 'grayscale' => ! $player->is_active])>
                        @endif

                        <div class="relative flex items-center gap-3 p-3.5 pb-2.5">
                            <x-profile-icon :player="$player" size="size-14" :class="'ring-[3px]!'.($player->is_active ? '' : ' grayscale')" style="--tw-ring-color:{{ $color }};box-shadow:0 0 0 3px {{ $color }}" />
                            <div class="min-w-0 [text-shadow:0_1px_4px_#000]">
                                <a href="{{ route('players.show', $player) }}" class="block truncate text-lg font-bold text-white hover:underline">{{ $player->name }}</a>
                                <p class="truncate text-xs text-slate-400">
                                    {{ $player->riot_id }} · {{ strtoupper($player->platform) }} · {{ $player->participations_count }} match
                                </p>
                                <p class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full border bg-slate-950 px-2 text-[11px] font-bold" style="border-color:{{ $color }};color:{{ $profile['tier'] ? $color : '#94a3b8' }}">{{ $profile['rank'] }}</span>
                                    @unless ($player->is_active)
                                        <span class="rounded-full bg-slate-800 px-2 text-[11px] text-slate-300">Disembunyikan</span>
                                    @endunless
                                </p>
                            </div>
                        </div>

                        <div class="relative space-y-2 px-3.5 pb-3">
                            <form method="POST" action="{{ route('admin.players.update', $player) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PATCH')
                                <label for="display_name_{{ $player->id }}" class="sr-only">Nama panggilan {{ $player->riot_id }}</label>
                                <input id="display_name_{{ $player->id }}" name="display_name" type="text"
                                       value="{{ $player->display_name }}" placeholder="Nama panggilan" maxlength="30" autocomplete="off" class="{{ $field }}">
                                <button type="submit" class="{{ $button }}">Simpan</button>
                            </form>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('admin.players.goal', $player) }}" class="min-w-0 flex-1">
                                    @csrf
                                    @method('PATCH')
                                    <label for="goal_{{ $player->id }}" class="sr-only">Target rank {{ $player->riot_id }}</label>
                                    <select id="goal_{{ $player->id }}" name="goal" onchange="this.form.submit()" class="{{ $field }}">
                                        <option value="">🎯 Tanpa target</option>
                                        @foreach ($goalOptions as $value => $label)
                                            <option value="{{ $value }}" @selected($player->goal_tier && $value === $player->goal_tier.':'.$player->goal_division)>🎯 Target {{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <noscript><button type="submit" class="{{ $button }} mt-1">Simpan target</button></noscript>
                                </form>

                                <form method="POST" action="{{ route('admin.players.toggle', $player) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" @class([$button, 'hover:border-rose-500! hover:text-rose-300' => $player->is_active, 'border-emerald-600! text-emerald-300!' => ! $player->is_active])>
                                        <span aria-hidden="true">{{ $player->is_active ? '🙈' : '👁️' }}</span> {{ $player->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        {{-- Less common actions, kept out of the way --}}
                        <details class="relative mt-auto border-t border-slate-800 px-3.5 py-2.5 text-sm">
                            <summary class="cursor-pointer text-xs text-slate-500 hover:text-slate-300">Lainnya (server, Riot ID, hapus)</summary>
                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('admin.players.platform', $player) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="platform_{{ $player->id }}" class="text-xs text-slate-400">Server</label>
                                    <select id="platform_{{ $player->id }}" name="platform" onchange="this.form.submit()" class="{{ $field }} w-auto! py-1!">
                                        @foreach ($platforms as $code => $label)
                                            <option value="{{ $code }}" @selected($player->platform === $code)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>

                                <form method="POST" action="{{ route('admin.players.refresh', $player) }}">
                                    @csrf
                                    <button type="submit" class="{{ $button }} px-3! py-1! text-xs!"><span aria-hidden="true">🔄</span> Segarkan Riot ID dari Riot</button>
                                </form>

                                <form method="POST" action="{{ route('admin.players.destroy', $player) }}"
                                      onsubmit="return confirm('Hapus {{ e($player->name) }} secara permanen? Riwayat rank, pencapaian, dan target ikut hilang. Match tetap tersimpan. Ini tidak bisa dibatalkan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="{{ $button }} border-rose-800! bg-rose-950/50! px-3! py-1! text-xs! text-rose-300!"><span aria-hidden="true">🗑️</span> Hapus permanen</button>
                                </form>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>

            <p class="mt-3 rounded-2xl border border-dashed border-slate-700 p-6 text-center text-sm text-slate-400" x-cloak
               x-show="! index.some((p, i) => match(i))">Tidak ada pemain yang cocok.</p>

            <p class="mt-3 text-xs text-slate-500">
                Pemain yang disembunyikan hilang dari leaderboard dan Compare, dan tidak di-sync lagi. Datanya tetap tersimpan.
            </p>
        @endif
    </section>
@endsection
