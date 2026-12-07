@extends('layouts.app')

@section('title', 'Masuk · '.config('app.name'))

@section('content')
    @php
        $field = 'mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-pink-400 focus:outline-none focus:ring-1 focus:ring-pink-400';
    @endphp

    <div class="mx-auto mt-2 w-full max-w-md sm:mt-8">
        <div class="rounded-3xl border border-slate-800 bg-slate-900 p-5 sm:p-6">
            <h1 class="text-2xl font-bold tracking-tight text-white">Masuk</h1>

            <form method="POST" action="{{ route('member.login.store') }}" class="mt-4 space-y-4" x-data="{ busy: false }" @submit="busy = true">
                @csrf

                <div>
                    <label for="username" class="block text-xs font-bold text-slate-300">Username</label>
                    <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus maxlength="50"
                           autocomplete="username" autocapitalize="none" spellcheck="false" class="{{ $field }}">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-300">Password</label>
                    <input id="password" name="password" type="password" required maxlength="200" autocomplete="current-password" class="{{ $field }}">
                </div>

                @if ($errors->any())
                    <p role="alert" class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">{{ $errors->first() }}</p>
                @endif

                <button type="submit" x-bind:disabled="busy"
                        class="w-full rounded-xl border border-pink-500 bg-pink-800 px-4 py-3 text-sm font-bold text-white transition hover:bg-pink-700 disabled:opacity-60">
                    Masuk
                </button>
            </form>

            <p class="mt-4 text-center text-xs text-slate-400">Belum punya akun? <a href="{{ route('member.register') }}" class="font-bold text-sky-300 hover:underline">Daftar</a></p>
        </div>
    </div>
@endsection
