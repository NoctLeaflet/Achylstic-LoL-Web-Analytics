@extends('layouts.app')

@section('title', 'Anggota · '.config('app.name'))

@section('content')
    @php
        $field = 'block min-w-0 rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-xs text-white focus:border-indigo-400 focus:outline-none';
        $btn = 'rounded-lg border px-3 py-1.5 text-xs font-bold transition hover:-translate-y-0.5';
        $tabs = ['aktif' => 'Aktif', 'menunggu' => 'Menunggu', 'nonaktif' => 'Nonaktif'];
        $statusBadge = [
            'waiting' => ['menunggu', 'bg-amber-950 text-amber-300'],
            'approved' => ['aktif', 'bg-emerald-950 text-emerald-300'],
            'rejected' => ['ditolak', 'bg-slate-800 text-slate-300'],
            'inactive' => ['nonaktif', 'bg-slate-800 text-slate-300'],
        ];
    @endphp

    @include('admin._banner')
    @include('admin._tabs', ['active' => 'member'])
    <p class="mt-3 text-sm text-slate-400">Setujui permintaan akun dan tautkan akun member ke pemain.</p>

    @if (session('status'))
        <div role="status" class="mt-3 rounded-2xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
            {{ session('status') }}
            @if (session('new_password'))
                <code class="mt-1 block w-fit select-all rounded-lg bg-slate-950 px-3 py-1.5 text-base font-bold text-white">{{ session('new_password') }}</code>
                <span class="mt-1 block text-xs text-emerald-300/80">Password ini hanya tampil sekali. Minta member menggantinya setelah masuk.</span>
            @endif
        </div>
    @endif

    @if ($errors->any())
        <p role="alert" class="mt-3 rounded-2xl border border-rose-500/30 bg-rose-500/10 px-4 py-3 text-sm text-rose-200">{{ $errors->first() }}</p>
    @endif

    <div class="mt-4 inline-flex gap-1 rounded-xl border border-slate-800 bg-slate-900/60 p-1" role="tablist">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.members', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
               @class(['rounded-lg px-3 py-1.5 text-xs font-bold', 'bg-sky-900 text-sky-200' => $tab === $key, 'text-slate-400 hover:text-white' => $tab !== $key])>{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
    </div>

    <section class="mt-3 rounded-2xl border border-slate-800 bg-slate-900 p-4">
        <h2 class="text-base font-bold text-white">{{ ['aktif' => 'Anggota aktif', 'menunggu' => 'Menunggu persetujuan', 'nonaktif' => 'Ditolak dan nonaktif'][$tab] }}</h2>

        @forelse ($members as $member)
            @php [$badgeText, $badgeClass] = $statusBadge[$member->status]; @endphp
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-slate-800 py-3 first-of-type:border-t-0">
                <span class="grid size-8 place-items-center rounded-full border-2 border-amber-700 bg-slate-800 text-xs font-extrabold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->display_name, 0, 1)) }}</span>
                <div class="min-w-40 flex-1">
                    <p class="font-bold text-white">{{ $member->display_name }} <span class="rounded-full px-2 py-px text-[11px] font-extrabold {{ $badgeClass }}">{{ $badgeText }}</span></p>
                    <p class="text-xs text-slate-400">
                        {{ '@'.$member->username }} ·
                        @if ($member->status === 'approved')
                            @if ($member->player)
                                tertaut ke <b class="text-white">{{ $member->player->name }} ({{ $member->player->riot_id }})</b>
                            @else
                                <i class="text-amber-300">belum tertaut</i>
                            @endif

                        @else
                            daftar {{ $member->created_at->translatedFormat('j M Y H.i') }}
                        @endif
                    </p>
                    @foreach ($member->extraPlayers as $alt)
                        <span class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                            + akun tambahan: <b class="text-white">{{ $alt->name }} ({{ $alt->riot_id }})</b>
                            <form method="POST" action="{{ route('admin.members.alts.remove', [$member, $alt]) }}" class="inline">@csrf @method('DELETE')
                                <button class="text-rose-300 underline hover:text-rose-200">lepas</button></form>
                        </span>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    @if ($member->status === 'waiting')
                        <form method="POST" action="{{ route('admin.members.approve', $member) }}">@csrf
                            <button class="{{ $btn }} border-emerald-600 bg-emerald-900 text-emerald-100">Setujui</button></form>
                        <form method="POST" action="{{ route('admin.members.reject', $member) }}">@csrf
                            <button class="{{ $btn }} border-rose-800 bg-rose-950 text-rose-200">Tolak</button></form>
                    @elseif ($member->status === 'approved')
                        <form method="POST" action="{{ route('admin.members.link', $member) }}" class="flex items-center gap-1.5">
                            @csrf @method('PATCH')
                            <label for="link_{{ $member->id }}" class="sr-only">Pemain untuk {{ $member->display_name }}</label>
                            <select id="link_{{ $member->id }}" name="player_id" class="{{ $field }}">
                                <option value="">{{ $member->player ? '— lepas tautan —' : 'Pilih pemain' }}</option>
                                @if ($member->player)
                                    <option value="{{ $member->player_id }}" selected>{{ $member->player->name }} (sekarang)</option>
                                @endif
                                @foreach ($freePlayers as $player)
                                    <option value="{{ $player->id }}">{{ $player->name }} ({{ $player->riot_id }})</option>
                                @endforeach
                            </select>
                            <button class="{{ $btn }} border-slate-600 bg-slate-800 text-white">{{ $member->player ? 'Ganti tautan' : 'Tautkan' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.members.alts.add', $member) }}" class="flex items-center gap-1.5">
                            @csrf
                            <label for="alt_{{ $member->id }}" class="sr-only">Akun tambahan untuk {{ $member->display_name }}</label>
                            <select id="alt_{{ $member->id }}" name="player_id" class="{{ $field }}">
                                <option value="">Akun tambahan...</option>
                                @foreach ($freePlayers as $player)
                                    <option value="{{ $player->id }}">{{ $player->name }} ({{ $player->riot_id }})</option>
                                @endforeach
                            </select>
                            <button class="{{ $btn }} border-slate-600 bg-slate-800 text-white">Tambah</button>
                        </form>                        <form method="POST" action="{{ route('admin.members.reset', $member) }}" onsubmit="return confirm('Buat password baru untuk {{ e($member->display_name) }}? Password lamanya tidak berlaku lagi.')">@csrf
                            <button class="{{ $btn }} border-slate-700 bg-slate-900 text-slate-200">Reset password</button></form>
                        <form method="POST" action="{{ route('admin.members.deactivate', $member) }}">@csrf
                            <button class="{{ $btn }} border-rose-800 bg-rose-950 text-rose-200">Nonaktifkan</button></form>
                    @elseif ($member->status === \App\Models\Member::REJECTED)
                        {{-- A rejected sign-up has no data worth keeping, so the only action is to delete it. --}}
                        <form method="POST" action="{{ route('admin.members.destroy', $member) }}" onsubmit="return confirm('Hapus akun {{ e($member->display_name) }} secara permanen?')">@csrf @method('DELETE')
                            <button class="{{ $btn }} border-rose-700 bg-rose-900 text-rose-100">Hapus</button></form>
                    @else
                        <form method="POST" action="{{ route('admin.members.reactivate', $member) }}">@csrf
                            <button class="{{ $btn }} border-emerald-600 bg-emerald-900 text-emerald-100">Aktifkan lagi</button></form>
                    @endif
                </div>
            </div>
        @empty
            <p class="mt-3 rounded-xl border border-dashed border-slate-700 p-5 text-center text-sm text-slate-400">Tidak ada akun di sini.</p>
        @endforelse

        @if ($tab === 'aktif')
            <p class="mt-2 text-xs text-slate-500">Pemain yang sudah ditautkan ke akun lain tidak muncul di daftar pilihan (satu pemain, satu akun).</p>
        @endif
    </section>
@endsection
