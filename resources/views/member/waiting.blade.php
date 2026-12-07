@extends('layouts.app')

@section('title', 'Permintaan terkirim · '.config('app.name'))

@section('content')
    <div class="mx-auto mt-2 w-full max-w-md text-center sm:mt-8">
        <div class="rounded-3xl border border-slate-800 bg-slate-900 p-6">
            <div class="text-5xl" aria-hidden="true">⏳</div>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-white">Permintaan terkirim</h1>
            <p class="mt-2 text-sm text-slate-400">
                Akun <b class="text-white">{{ $username }}</b> menunggu persetujuan admin. Kamu bisa masuk setelah disetujui.
                Lupa password? Hubungi admin, karena reset dilakukan manual.
            </p>
            <a href="{{ route('home') }}" class="mt-4 block rounded-xl border border-slate-700 bg-slate-950 px-4 py-2.5 text-sm font-bold text-white hover:border-slate-500">Kembali ke beranda</a>
        </div>
    </div>
@endsection
