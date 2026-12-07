@extends('layouts.app')

@section('title', 'Daftar member · '.config('app.name'))

@section('content')
    @php
        $field = 'mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-pink-400 focus:outline-none focus:ring-1 focus:ring-pink-400';
    @endphp

    <div class="mx-auto mt-2 w-full max-w-md sm:mt-8">
        <div class="rounded-3xl border border-slate-800 bg-slate-900 p-5 sm:p-6">
            <h1 class="text-2xl font-bold tracking-tight text-white">Buat akun member</h1>
            <p class="mt-1 text-sm text-slate-400">Akun harus disetujui admin dulu supaya tidak semua orang bisa masuk.</p>

            <form method="POST" action="{{ route('member.register.store') }}" class="mt-4 space-y-4" x-data="{ busy: false }" @submit="busy = true">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-bold text-slate-300">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required maxlength="20"
                           autocomplete="username" autocapitalize="none" spellcheck="false" class="{{ $field }}">
                    <p class="mt-1 text-[11.5px] text-slate-500">Huruf kecil, angka, dan garis bawah. Dipakai untuk login.</p>
                    @error('username') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="display_name" class="block text-xs font-bold text-slate-300">Nama profil</label>
                    <input id="display_name" name="display_name" type="text" value="{{ old('display_name') }}" required maxlength="30"
                           autocomplete="nickname" class="{{ $field }}">
                    <p class="mt-1 text-[11.5px] text-slate-500">Nama yang tampil di papan skor dan taruhan.</p>
                    @error('display_name') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-300">Password</label>
                    <input id="password" name="password" type="password" required minlength="8" maxlength="100" autocomplete="new-password" class="{{ $field }}">
                    <p class="mt-1 text-[11.5px] text-slate-500">Minimal 8 karakter.</p>
                    @error('password') <p class="mt-1 text-xs text-rose-300">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-300">Ulangi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required maxlength="100" autocomplete="new-password" class="{{ $field }}">
                </div>

                <button type="submit" x-bind:disabled="busy"
                        class="w-full rounded-xl border border-pink-500 bg-pink-800 px-4 py-3 text-sm font-bold text-white transition hover:bg-pink-700 disabled:opacity-60">
                    Kirim permintaan akun
                </button>
            </form>

            <p class="mt-4 text-center text-xs text-slate-400">Sudah punya akun? <a href="{{ route('member.login') }}" class="font-bold text-sky-300 hover:underline">Masuk</a></p>
        </div>
    </div>
@endsection
