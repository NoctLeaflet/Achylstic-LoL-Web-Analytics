@extends('layouts.app')

@section('title', 'Login Admin · '.config('app.name'))

@section('content')
    @php
        $ddragon = app(\App\Services\Riot\DataDragonService::class);
        $field = 'mt-1.5 block w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white placeholder-slate-500 focus:border-indigo-400 focus:outline-none focus:ring-1 focus:ring-indigo-400';
    @endphp

    <div class="mx-auto mt-2 w-full max-w-md sm:mt-8">
        <div class="relative overflow-hidden rounded-3xl border border-indigo-900 bg-[#0f0b2e]">
            <img src="{{ $ddragon->championSplash('Ryze') }}" alt=""
                 class="h-40 w-full object-cover object-[center_20%] [mask-image:linear-gradient(#000_45%,transparent)] sm:h-44">

            <div class="relative -mt-14 px-5 pb-6 sm:px-6">
                <img src="{{ asset('images/logo.webp') }}" alt="{{ config('app.name') }}" class="mx-auto w-52">
                <h1 class="mt-1 text-center text-xl font-bold tracking-tight text-white">Login Admin</h1>
                <p class="mt-1 text-center text-xs text-slate-400">Khusus admin untuk mengelola daftar teman di leaderboard.</p>

                <form method="POST" action="{{ route('admin.login.store') }}" class="mt-4 space-y-4"
                      x-data="{ busy: false }" @submit="busy = true">
                    @csrf

                    <div>
                        <label for="username" class="block text-xs font-bold text-slate-300">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                               required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="50" class="{{ $field }}">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-300">Password</label>
                        <input id="password" name="password" type="password"
                               required autocomplete="current-password" maxlength="200" class="{{ $field }}">
                    </div>

                    @if ($errors->any())
                        <p role="alert" class="rounded-xl border border-rose-500/30 bg-rose-500/10 px-3 py-2 text-sm text-rose-200">
                            {{ $errors->first() }}
                        </p>
                    @endif

                    <button type="submit" x-bind:disabled="busy"
                            class="w-full rounded-xl border border-indigo-400 bg-indigo-600 px-4 py-3 text-sm font-bold text-white shadow-[0_0_18px_#6366f155] transition hover:-translate-y-0.5 hover:bg-indigo-500 disabled:opacity-60">
                        Masuk
                    </button>
                </form>
            </div>
        </div>

        <p class="mt-4 text-center text-sm">
            <a href="{{ route('leaderboard') }}" class="text-slate-400 hover:text-slate-200">&larr; Kembali ke leaderboard</a>
        </p>
    </div>
@endsection
